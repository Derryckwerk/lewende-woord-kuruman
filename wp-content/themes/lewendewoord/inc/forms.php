<?php
/**
 * Website forms: Lidmaatskap-vorm and Kontak Ons.
 *
 * Each submission sends two emails through Brevo:
 *   1. to the church admin, with everything the visitor filled in (Reply-To = the visitor);
 *   2. a thank-you / confirmation to the visitor.
 *
 * SECRETS: the Brevo SMTP login and key are NOT in this code. Add them to wp-config.php:
 *   define( 'LW_SMTP_USER', 'your Brevo login email' );
 *   define( 'LW_SMTP_KEY',  'your Brevo SMTP key' );
 *
 * @package lewendewoord
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Both emails are sent FROM this address (it must be a verified sender in Brevo).
if ( ! defined( 'LW_MAIL_FROM' ) ) {
	define( 'LW_MAIL_FROM', 'admin@lewendewoordkur.com' );
}
if ( ! defined( 'LW_MAIL_FROM_NAME' ) ) {
	define( 'LW_MAIL_FROM_NAME', 'Lewende Woord Kuruman' );
}
// The church admin mailbox that receives every form.
if ( ! defined( 'LW_ADMIN_EMAIL' ) ) {
	define( 'LW_ADMIN_EMAIL', 'admin@lewendewoordkur.com' );
}

/**
 * Send all site email through Brevo SMTP (only when the key is set in wp-config.php).
 */
function lw_smtp( $phpmailer ) {
	if ( ! defined( 'LW_SMTP_USER' ) || ! defined( 'LW_SMTP_KEY' ) ) {
		return;
	}
	$phpmailer->isSMTP();
	$phpmailer->Host       = 'smtp-relay.brevo.com';
	// Optional in wp-config.php if the host blocks port 587: define( 'LW_SMTP_PORT', 2525 ); or 465 (add LW_SMTP_SECURE 'ssl').
	$phpmailer->Port       = defined( 'LW_SMTP_PORT' ) ? (int) LW_SMTP_PORT : 587;
	$phpmailer->SMTPAuth   = true;
	$phpmailer->SMTPSecure = defined( 'LW_SMTP_SECURE' ) ? LW_SMTP_SECURE : ( 465 === $phpmailer->Port ? 'ssl' : 'tls' );
	$phpmailer->Timeout    = 12; // fail fast instead of hanging the form for minutes.
	$phpmailer->Username   = LW_SMTP_USER;
	$phpmailer->Password   = LW_SMTP_KEY;
	$phpmailer->CharSet    = 'UTF-8';
	// Envelope sender = verified sender.
	$phpmailer->Sender = LW_MAIL_FROM;
}
add_action( 'phpmailer_init', 'lw_smtp' );

/**
 * Write mail failures to the server error log (cPanel > Errors) to make problems easy to find.
 */
add_action(
	'wp_mail_failed',
	function ( $error ) {
		error_log( 'Lewende Woord mail failed: ' . $error->get_error_message() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
	}
);

/**
 * Hidden fields + spam protection that every form prints.
 *
 * @param string $form "lidmaatskap" or "kontak".
 */
function lw_form_fields( $form ) {
	$t = time();
	?>
	<input type="hidden" name="action" value="lw_form">
	<input type="hidden" name="lw_form" value="<?php echo esc_attr( $form ); ?>">
	<input type="hidden" name="lw_t" value="<?php echo esc_attr( $t . '.' . wp_hash( 'lw' . $t ) ); ?>">
	<div class="hp" aria-hidden="true">
		<label>Los hierdie veld leeg <input type="text" name="lw_website" value="" tabindex="-1" autocomplete="off"></label>
	</div>
	<?php
}

/**
 * Message to show on the page for a given form (non-JavaScript fallback).
 */
function lw_form_status( $form ) {
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( ! isset( $_GET['lw_status'], $_GET['lw_f'] ) || $_GET['lw_f'] !== $form ) {
		return array( '', '' );
	}
	// phpcs:ignore WordPress.Security.NonceVerification
	$ok = 'ok' === $_GET['lw_status'];
	return array( $ok ? 'ok' : 'error', $ok ? lw_msg_ok( $form ) : lw_msg_error() );
}

function lw_msg_ok( $form ) {
	return 'lidmaatskap' === $form
		? 'Dankie! Ons het jou vorm ontvang en jy kry nou ’n bevestigings-e-pos. Ons kontak jou binnekort.'
		: 'Dankie! Ons het jou boodskap ontvang en sal so gou as moontlik antwoord. Kyk gerus in jou e-pos vir ’n bevestiging.';
}

function lw_msg_error() {
	return 'Jammer, iets het skeefgeloop en ons kon nie jou boodskap stuur nie. Probeer asseblief weer, of bel ons by 084 252 9491.';
}

/**
 * Handle a submission.
 */
function lw_handle_form() {
	$form = isset( $_POST['lw_form'] ) ? sanitize_key( wp_unslash( $_POST['lw_form'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$ajax = isset( $_POST['lw_ajax'] ); // phpcs:ignore WordPress.Security.NonceVerification

	$finish = function ( $ok, $message, $code = 200 ) use ( $form, $ajax ) {
		if ( $ajax ) {
			wp_send_json( array( 'ok' => $ok, 'message' => $message ), $code );
		}
		$back = wp_get_referer() ? remove_query_arg( array( 'lw_status', 'lw_f' ), wp_get_referer() ) : home_url( '/' );
		wp_safe_redirect( add_query_arg( array( 'lw_status' => $ok ? 'ok' : 'error', 'lw_f' => $form ), $back ) . '#vorm' );
		exit;
	};

	if ( ! in_array( $form, array( 'lidmaatskap', 'kontak' ), true ) ) {
		$finish( false, lw_msg_error(), 400 );
	}

	// Spam checks: honeypot, signed timestamp (a human takes at least 3 seconds), simple rate limit.
	// phpcs:disable WordPress.Security.NonceVerification
	if ( ! empty( $_POST['lw_website'] ) ) {
		$finish( true, lw_msg_ok( $form ) ); // pretend success so bots learn nothing.
	}
	$token = isset( $_POST['lw_t'] ) ? sanitize_text_field( wp_unslash( $_POST['lw_t'] ) ) : '';
	$parts = explode( '.', $token );
	if ( 2 !== count( $parts ) || ! hash_equals( wp_hash( 'lw' . $parts[0] ), $parts[1] ) || ( time() - (int) $parts[0] ) < 3 ) {
		$finish( false, lw_msg_error(), 400 );
	}
	$ip_key = 'lw_rate_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : 'x' );
	$count  = (int) get_transient( $ip_key );
	if ( $count >= 5 ) {
		$finish( false, 'Te veel pogings. Wag asseblief ’n paar minute en probeer weer.', 429 );
	}
	set_transient( $ip_key, $count + 1, 10 * MINUTE_IN_SECONDS );

	$get = function ( $key, $max = 200 ) {
		$v = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
		return mb_substr( trim( $v ), 0, $max );
	};
	$get_area = function ( $key, $max = 3000 ) {
		$v = isset( $_POST[ $key ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) : '';
		return mb_substr( trim( $v ), 0, $max );
	};
	// phpcs:enable WordPress.Security.NonceVerification

	$email = sanitize_email( $get( 'epos', 120 ) );
	if ( ! is_email( $email ) ) {
		$finish( false, 'Gee asseblief ’n geldige e-posadres.', 422 );
	}

	if ( 'lidmaatskap' === $form ) {
		$stages = array(
			'besoeker' => 'Besoeker – slegs ’n besoeker, wil nie op hierdie stadium meer inligting ontvang nie',
			'bywoner'  => 'Bywoner – nog nie besluit oor my geestelike tuiste nie, maar geniet dit hier',
			'betrokke' => 'Betrokke raak – wil graag betrokke raak by die Lewende Woord Kuruman Familie',
		);
		$stage_key = $get( 'stadium', 20 );
		$first     = $get( 'voornaam', 80 );
		$last      = $get( 'van', 80 );
		$phone     = $get( 'foon', 40 );
		if ( ! $first || ! $last || ! $phone || ! isset( $stages[ $stage_key ] ) ) {
			$finish( false, 'Vul asseblief al die verpligte velde in.', 422 );
		}
		$name   = $first . ' ' . $last;
		$label  = 'Lidmaatskap-vorm';
		$fields = array(
			'Voornaam'                     => $first,
			'Van'                          => $last,
			'E-posadres'                   => $email,
			'Foonnommer'                   => $phone,
			'Tipe nommer'                  => $get( 'foontipe', 20 ),
			'Waar is jy op hierdie stadium?' => $stages[ $stage_key ],
			'Iets wat jy met ons wil deel' => $get_area( 'boodskap' ),
		);
		$subject_admin = 'Lidmaatskap-vorm: ' . $name;
		$subject_user  = 'Dankie – ons het jou lidmaatskap-vorm ontvang';
		$intro_user    = 'Baie dankie dat jy die lidmaatskap-vorm ingevul het. Ons het dit ontvang en iemand van ons span sal binnekort met jou kontak maak.';
	} else {
		$name    = $get( 'naam', 120 );
		$subject = $get( 'opskrif', 150 );
		$message = $get_area( 'boodskap' );
		if ( ! $name || ! $subject || ! $message ) {
			$finish( false, 'Vul asseblief al die verpligte velde in.', 422 );
		}
		$label  = 'Kontak Ons';
		$fields = array(
			'Naam en van' => $name,
			'E-posadres'  => $email,
			'Foonnommer'  => $get( 'foon', 40 ),
			'Opskrif'     => $subject,
			'Boodskap'    => $message,
		);
		$subject_admin = 'Kontak Ons: ' . $subject;
		$subject_user  = 'Dankie – ons het jou boodskap ontvang';
		$intro_user    = 'Baie dankie dat jy ons kontak. Ons het jou boodskap ontvang en sal so gou as moontlik antwoord.';
	}

	// Strip line breaks from anything that goes into an email header.
	$name_h = trim( preg_replace( '/[\r\n]+/', ' ', $name ) );
	$from   = LW_MAIL_FROM_NAME . ' <' . LW_MAIL_FROM . '>';

	// 1) Email to the admin.
	$rows = '';
	$text = $label . "\n\n";
	foreach ( $fields as $k => $v ) {
		if ( '' === $v ) {
			continue;
		}
		$rows .= '<tr><td style="padding:8px 14px;border-bottom:1px solid #e3ebef;color:#5b6f78;font-size:13px;vertical-align:top;white-space:nowrap">' . esc_html( $k ) . '</td><td style="padding:8px 14px;border-bottom:1px solid #e3ebef;color:#0b2a36;font-size:15px">' . nl2br( esc_html( $v ) ) . '</td></tr>';
		$text .= $k . ': ' . $v . "\n";
	}
	$admin_html = lw_email_html(
		$label,
		'<p style="margin:0 0 16px">Daar is ’n nuwe inskrywing op die webwerf:</p><table role="presentation" cellspacing="0" cellpadding="0" style="width:100%;border:1px solid #e3ebef;border-radius:8px">' . $rows . '</table><p style="margin:16px 0 0;color:#5b6f78;font-size:13px">Druk “Antwoord” om direk met ' . esc_html( $name_h ) . ' te skakel.</p>'
	);
	$admin_sent = lw_send(
		LW_ADMIN_EMAIL,
		$subject_admin,
		$admin_html,
		$text,
		array(
			'From: ' . $from,
			'Reply-To: ' . $name_h . ' <' . $email . '>',
		)
	);

	// 2) Confirmation to the visitor.
	$user_html = lw_email_html(
		'Dankie, ' . $name_h . '!',
		'<p style="margin:0 0 14px">' . esc_html( $intro_user ) . '</p><p style="margin:0 0 14px">Het jy dringend hulp nodig? Bel ons gerus by <strong>084 252 9491</strong>.</p><p style="margin:0">Seën,<br><strong>Lewende Woord Kuruman</strong></p>'
	);
	$user_text = "Dankie, {$name_h}!\n\n{$intro_user}\n\nHet jy dringend hulp nodig? Bel ons gerus by 084 252 9491.\n\nSeën,\nLewende Woord Kuruman";
	lw_send(
		$email,
		$subject_user,
		$user_html,
		$user_text,
		array(
			'From: ' . $from,
			'Reply-To: ' . LW_ADMIN_EMAIL,
		)
	);

	// What matters is that the church received the message.
	if ( ! $admin_sent ) {
		$finish( false, lw_msg_error(), 500 );
	}
	$finish( true, lw_msg_ok( $form ) );
}
add_action( 'admin_post_nopriv_lw_form', 'lw_handle_form' );
add_action( 'admin_post_lw_form', 'lw_handle_form' );

/**
 * Send an HTML email with a plain-text alternative.
 */
function lw_send( $to, $subject, $html, $text, $headers ) {
	// Preferred when set in wp-config.php: send through Brevo's web API (port 443), which works even when
	// the host blocks outgoing SMTP ports.  define( 'LW_BREVO_API_KEY', 'xkeysib-...' );
	if ( defined( 'LW_BREVO_API_KEY' ) ) {
		return lw_send_api( $to, $subject, $html, $text, $headers );
	}

	$headers[] = 'Content-Type: text/html; charset=UTF-8';
	$alt       = function ( $phpmailer ) use ( $text ) {
		$phpmailer->AltBody = $text;
	};
	add_action( 'phpmailer_init', $alt );
	$ok = wp_mail( $to, $subject, $html, $headers );
	remove_action( 'phpmailer_init', $alt );
	return $ok;
}

/**
 * Send one email through the Brevo API.
 */
function lw_send_api( $to, $subject, $html, $text, $headers ) {
	$reply = null;
	foreach ( $headers as $h ) {
		if ( 0 === stripos( $h, 'Reply-To:' ) ) {
			$v = trim( substr( $h, 9 ) );
			if ( preg_match( '/^(.*)<([^>]+)>$/', $v, $m ) ) {
				$reply = array( 'email' => trim( $m[2] ), 'name' => trim( $m[1], " \"'" ) ?: trim( $m[2] ) );
			} else {
				$reply = array( 'email' => $v );
			}
		}
	}
	$payload = array(
		'sender'      => array( 'name' => LW_MAIL_FROM_NAME, 'email' => LW_MAIL_FROM ),
		'to'          => array( array( 'email' => $to ) ),
		'subject'     => $subject,
		'htmlContent' => $html,
		'textContent' => $text,
	);
	if ( $reply ) {
		$payload['replyTo'] = $reply;
	}
	$res = wp_remote_post(
		'https://api.brevo.com/v3/smtp/email',
		array(
			'timeout' => 15,
			'headers' => array(
				'api-key'      => LW_BREVO_API_KEY,
				'accept'       => 'application/json',
				'content-type' => 'application/json',
			),
			'body'    => wp_json_encode( $payload ),
		)
	);
	if ( is_wp_error( $res ) ) {
		error_log( 'Lewende Woord Brevo API failed: ' . $res->get_error_message() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		return false;
	}
	$code = wp_remote_retrieve_response_code( $res );
	if ( $code < 200 || $code >= 300 ) {
		error_log( 'Lewende Woord Brevo API error ' . $code . ': ' . wp_remote_retrieve_body( $res ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		return false;
	}
	return true;
}

/**
 * Simple branded email wrapper.
 */
function lw_email_html( $title, $body ) {
	return '<!doctype html><html lang="af"><head><meta charset="utf-8"><link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&display=swap" rel="stylesheet"></head><body style="margin:0;padding:24px;background:#eef3f6;font-family:Arial,Helvetica,sans-serif">'
		. '<div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #dbe5ea">'
		. '<div style="background:#052f40;padding:24px 26px 26px;color:#ffffff;font-family:Poppins,Arial,sans-serif">'
		. '<table role="presentation" cellspacing="0" cellpadding="0" style="border-collapse:collapse"><tr>'
		. '<td style="vertical-align:middle;padding:0 14px 0 0"><img src="' . esc_url( lw_image( 'email/logo-white.png' ) ) . '" width="105" height="52" alt="" style="display:block;border:0;width:105px;height:52px"></td>'
		. '<td style="vertical-align:middle;border-left:1px solid #5d7f8c;padding:0 0 0 14px"><div style="font-size:21px;font-weight:700;line-height:1.1;color:#ffffff;white-space:nowrap">LEWENDE WOORD</div><div style="margin-top:5px;font-size:12px;font-weight:500;letter-spacing:7px;color:#ffffff">KURUMAN</div></td>'
		. '</tr></table>'
		. '<div style="margin-top:22px;font-size:30px;font-weight:600;line-height:1.15;letter-spacing:1px;color:#ffffff"><span style="display:inline-block;width:12px;height:12px;border-radius:50%;background:#e8232b;margin-right:12px;vertical-align:middle"></span>' . esc_html( $title ) . '</div></div>'
		. '<div style="padding:24px 26px;color:#0b2a36;font-size:15px;line-height:1.6">' . $body . '</div>'
		. '<div style="padding:16px 26px;background:#f4f8fa;color:#5b6f78;font-size:12px">Duikerweg 28, Kuruman &middot; 084 252 9491 &middot; admin@lewendewoordkur.com</div>'
		. '</div></body></html>';
}
