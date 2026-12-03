<?php
/**
 * SEO: titles, descriptions, sharing previews (WhatsApp/Facebook), icons, structured data,
 * sitemap, old-address redirects.  No plugin needed.
 *
 * Edit the page titles and descriptions in lw_seo_pages() below.
 *
 * @package lewendewoord
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Title (what Google shows as the blue link) and description (the grey text under it) per page.
 * Keys are page slugs; "home" is the front page.
 */
function lw_seo_pages() {
	return array(
		'home'            => array(
			'title'       => 'Lewende Woord Kuruman | ’n Vernuwingsgemeente in Kuruman',
			'description' => 'Lewende Woord Kuruman is ’n Vernuwingsgemeente: een in liefde, een in hart, een in doel. Elke Sondag om 09:30, Duikerweg 28, Kuruman. Almal welkom!',
		),
		'wie-is-ons'      => array(
			'title'       => 'Wie is Ons | Lewende Woord Kuruman',
			'description' => 'Leer Lewende Woord Kuruman ken: ons visie en missie, geloofsbelydenis, leiers, kenwaardes en die betekenis van ons embleem.',
		),
		'bedieninge'      => array(
			'title'       => 'Bedieninge | Lewende Woord Kuruman',
			'description' => 'Raak betrokke by ’n bediening: aanbiddingspan, Dream Team, kinderkerk, jeug, selgroepe, vrouebediening en mediaspan.',
		),
		'die-span'        => array(
			'title'       => 'Die Span | Lewende Woord Kuruman',
			'description' => 'Ontmoet die voltydse span van Lewende Woord Kuruman. Die kantoor is oop Maandag tot Donderdag, 08:00 tot 14:00. Kom kuier gerus!',
		),
		'lidmaatskap'     => array(
			'title'       => 'Lidmaatskap | Lewende Woord Kuruman',
			'description' => 'Raak deel van die Lewende Woord familie in Kuruman. Vul die lidmaatskap-vorm in en ons kontak jou binnekort.',
		),
		'bydrae'          => array(
			'title'       => 'Bydrae | Lewende Woord Kuruman',
			'description' => 'Saai in die Koninkryk in. Ondersteun Lewende Woord Kuruman met jou bydrae en help om lig en hoop van Kuruman tot in die omgewing te bring.',
		),
		'kontak-ons'      => array(
			'title'       => 'Kontak Ons | Lewende Woord Kuruman',
			'description' => 'Kontak Lewende Woord Kuruman by Duikerweg 28, Kuruman. Bel 084 252 9491 of stuur vir ons ’n boodskap. Ons hoor graag van jou!',
		),
		'komende-gebeure' => array(
			'title'       => 'Komende Gebeure | Lewende Woord Kuruman',
			'description' => 'Sien al die komende gebeure en geleenthede by Lewende Woord Kuruman en wees deel van ons gemeente.',
		),
	);
}

/** Key of the current page in lw_seo_pages(), or '' if it isn't one of ours. */
function lw_seo_key() {
	if ( is_front_page() ) {
		return 'home';
	}
	if ( is_page() ) {
		$slug = get_post_field( 'post_name', get_queried_object_id() );
		return isset( lw_seo_pages()[ $slug ] ) ? $slug : '';
	}
	return '';
}

function lw_seo_data() {
	$key   = lw_seo_key();
	$pages = lw_seo_pages();
	$d     = $key ? $pages[ $key ] : $pages['home'];
	return array(
		'title'       => $key ? $d['title'] : '',
		'description' => $d['description'],
	);
}

function lw_seo_asset( $file ) {
	return get_template_directory_uri() . '/assets/images/seo/' . $file;
}

/* ---------- Language ---------- */
add_filter(
	'language_attributes',
	function ( $output ) {
		return preg_replace( '/lang="[^"]*"/', 'lang="af-ZA"', $output );
	}
);

/* ---------- Title ---------- */
add_filter(
	'pre_get_document_title',
	function ( $title ) {
		$d = lw_seo_data();
		return $d['title'] ? $d['title'] : $title;
	}
);

/* ---------- Never let the Local/test copy be indexed ---------- */
add_filter(
	'wp_robots',
	function ( $robots ) {
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		if ( preg_match( '/(\.local|\.test|\.localhost|^localhost)$/i', $host ) ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
			unset( $robots['index'], $robots['follow'] );
		}
		return $robots;
	},
	99
);

/* ---------- <head> tags ---------- */
// We provide our own icons; stop a WordPress "Site Icon" from adding a second set.
remove_action( 'wp_head', 'wp_site_icon', 99 );

function lw_seo_icons() {
	?>
<link rel="icon" href="<?php echo esc_url( lw_seo_asset( 'favicon.ico' ) ); ?>" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="<?php echo esc_url( lw_seo_asset( 'favicon-32.png' ) ); ?>">
<link rel="icon" type="image/png" sizes="16x16" href="<?php echo esc_url( lw_seo_asset( 'favicon-16.png' ) ); ?>">
<link rel="apple-touch-icon" sizes="180x180" href="<?php echo esc_url( lw_seo_asset( 'apple-touch-icon.png' ) ); ?>">
<link rel="manifest" href="<?php echo esc_url( lw_seo_asset( 'site.webmanifest' ) ); ?>">
<meta name="theme-color" content="#063e4b">
	<?php
}
add_action( 'wp_head', 'lw_seo_icons', 2 );
add_action( 'login_head', 'lw_seo_icons' );
add_action( 'admin_head', 'lw_seo_icons' );

function lw_seo_head() {
	$d     = lw_seo_data();
	$title = wp_get_document_title();
	$url   = is_front_page() ? home_url( '/' ) : ( is_singular() ? get_permalink() : home_url( add_query_arg( array() ) ) );
	$image = lw_seo_asset( 'og-image.jpg' );
	?>
<meta name="description" content="<?php echo esc_attr( $d['description'] ); ?>">
<meta property="og:type" content="website">
<meta property="og:locale" content="af_ZA">
<meta property="og:site_name" content="Lewende Woord Kuruman">
<meta property="og:title" content="<?php echo esc_attr( $title ); ?>">
<meta property="og:description" content="<?php echo esc_attr( $d['description'] ); ?>">
<meta property="og:url" content="<?php echo esc_url( $url ); ?>">
<meta property="og:image" content="<?php echo esc_url( $image ); ?>">
<meta property="og:image:type" content="image/jpeg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Lewende Woord Kuruman – Welkom. Een in liefde. Een in hart. Een in doel.">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?php echo esc_attr( $title ); ?>">
<meta name="twitter:description" content="<?php echo esc_attr( $d['description'] ); ?>">
<meta name="twitter:image" content="<?php echo esc_url( $image ); ?>">
	<?php
}
add_action( 'wp_head', 'lw_seo_head', 3 );

/* ---------- Structured data (helps Google show the church properly) ---------- */
function lw_seo_schema() {
	if ( ! is_front_page() && ! is_page( 'kontak-ons' ) ) {
		return;
	}
	$home  = home_url( '/' );
	$graph = array(
		array(
			'@type'        => 'Church',
			'@id'          => $home . '#church',
			'name'         => 'Lewende Woord Kuruman',
			'alternateName' => 'Lewende Woord Kur',
			'description'  => 'Lewende Woord Kuruman is ’n Vernuwingsgemeente. Elke Sondag om 09:30 is daar ’n diens by Duikerweg 28, Kuruman.',
			'url'          => $home,
			'logo'         => lw_seo_asset( 'icon-512.png' ),
			'image'        => lw_seo_asset( 'og-image.jpg' ),
			'telephone'    => '+27842529491',
			'email'        => 'admin@lewendewoordkur.com',
			'inLanguage'   => 'af-ZA',
			'address'      => array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => 'Duikerweg 28',
				'addressLocality' => 'Kuruman',
				'postalCode'      => '8460',
				'addressRegion'   => 'Northern Cape',
				'addressCountry'  => 'ZA',
			),
			'sameAs'       => array(
				lw_social_url( 'facebook' ),
				lw_social_url( 'youtube' ),
				lw_social_url( 'instagram' ),
			),
		),
		array(
			'@type'      => 'WebSite',
			'@id'        => $home . '#website',
			'url'        => $home,
			'name'       => 'Lewende Woord Kuruman',
			'inLanguage' => 'af-ZA',
			'publisher'  => array( '@id' => $home . '#church' ),
		),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
}
add_action( 'wp_head', 'lw_seo_schema', 4 );

/* ---------- /favicon.ico (browsers ask for it automatically) ---------- */
remove_action( 'do_faviconico', 'do_favicon' );
add_action(
	'do_faviconico',
	function () {
		$file = get_template_directory() . '/assets/images/seo/favicon.ico';
		if ( is_readable( $file ) ) {
			header( 'Content-Type: image/x-icon' );
			header( 'Cache-Control: public, max-age=604800' );
			readfile( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			exit;
		}
	}
);

/* ---------- Sitemap (/wp-sitemap.xml): only our real pages ---------- */
add_filter(
	'wp_sitemaps_add_provider',
	function ( $provider, $name ) {
		return in_array( $name, array( 'users', 'taxonomies' ), true ) ? false : $provider;
	},
	10,
	2
);
add_filter(
	'wp_sitemaps_post_types',
	function ( $types ) {
		unset( $types['post'] ); // no blog on this site.
		return $types;
	}
);
add_filter(
	'wp_sitemaps_posts_query_args',
	function ( $args, $post_type ) {
		if ( 'page' === $post_type ) {
			$ids = array();
			foreach ( array_keys( lw_seo_pages() ) as $slug ) {
				$p = get_page_by_path( $slug );
				if ( $p ) {
					$ids[] = $p->ID;
				}
			}
			$args['post__in'] = $ids ? $ids : array( 0 );
		}
		return $args;
	},
	10,
	2
);
// Put the home page first (the front page is not a "page" post on this site).
add_filter(
	'wp_sitemaps_posts_pre_url_list',
	function ( $list, $post_type, $page_num ) {
		if ( 'page' !== $post_type || 1 !== (int) $page_num ) {
			return $list;
		}
		$urls = array( array( 'loc' => home_url( '/' ) ) );
		foreach ( array_keys( lw_seo_pages() ) as $slug ) {
			$p = get_page_by_path( $slug );
			if ( $p && 'home' !== $slug ) {
				$urls[] = array( 'loc' => get_permalink( $p ), 'lastmod' => get_post_modified_time( 'c', true, $p ) );
			}
		}
		return $urls;
	},
	10,
	3
);

/* ---------- Old Wix addresses -> new pages (keeps Google ranking and saved links working) ---------- */
add_action(
	'template_redirect',
	function () {
		if ( ! is_404() ) {
			return;
		}
		$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' ); // phpcs:ignore
		$map  = array(
			'who-we-are'        => 'wie-is-ons',
			'event'             => 'bedieninge',
			'kinderkerk'        => 'bedieninge',
			'livingyouth'       => 'bedieninge',
			'copy-of-bedieninge' => 'die-span',
			'copy-of-die-span'  => 'bydrae',
			'contact'           => 'kontak-ons',
			'event-list'        => 'komende-gebeure',
		);
		if ( isset( $map[ $path ] ) ) {
			wp_safe_redirect( home_url( '/' . $map[ $path ] . '/' ), 301 );
			exit;
		}
	},
	1
);
