<?php
/**
 * Site footer.
 *
 * @package lewendewoord
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<footer class="site-footer">
	<span class="site-footer__line" aria-hidden="true"></span>
	<p class="site-footer__text">Kom wees deel van ons Lewende Woord familie!</p>
	<span class="site-footer__line" aria-hidden="true"></span>

	<ul class="social" aria-label="Sosiale media">
		<li>
			<a href="<?php echo esc_url( lw_social_url( 'facebook' ) ); ?>" target="_blank" rel="noopener" aria-label="Facebook">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M24 12a12 12 0 1 0-13.9 11.9v-8.4h-3V12h3V9.4c0-3 1.8-4.7 4.5-4.7 1.3 0 2.7.2 2.7.2v3h-1.5c-1.5 0-2 .9-2 1.9V12h3.4l-.5 3.5h-2.9v8.4A12 12 0 0 0 24 12Z"/></svg>
			</a>
		</li>
		<li>
			<a href="<?php echo esc_url( lw_social_url( 'youtube' ) ); ?>" target="_blank" rel="noopener" aria-label="YouTube">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 0 0 .5 6.2 31 31 0 0 0 0 12a31 31 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 0 0 2.1-2.1A31 31 0 0 0 24 12a31 31 0 0 0-.5-5.8ZM9.6 15.6V8.4l6.2 3.6Z"/></svg>
			</a>
		</li>
		<li>
			<a href="<?php echo esc_url( lw_social_url( 'instagram' ) ); ?>" target="_blank" rel="noopener" aria-label="Instagram">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" d="M7 2h10a5 5 0 0 1 5 5v10a5 5 0 0 1-5 5H7a5 5 0 0 1-5-5V7a5 5 0 0 1 5-5Z"/><circle cx="12" cy="12" r="4.2" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.6" cy="6.4" r="1.3" fill="currentColor"/></svg>
			</a>
		</li>
	</ul>
</footer>

<?php wp_footer(); ?>
</body>
</html>
