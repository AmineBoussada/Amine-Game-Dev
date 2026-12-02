<?php if ( ! defined( 'ABSPATH' ) ) exit;
$phone = dz_opt( 'phone' ); $wa = dz_opt( 'whatsapp' ); $mail = dz_opt( 'email' );
$social = array_filter( [ 'Facebook' => dz_opt( 'facebook' ), 'Instagram' => dz_opt( 'instagram' ), 'LinkedIn' => dz_opt( 'linkedin' ) ] );
?>
</main>

<footer class="site-footer">
	<div class="container footer-grid">
		<div>
			<a class="brand brand--footer" href="<?php echo esc_url( dz_home() ); ?>">
				<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/logo-mark-light.png' ); ?>" alt="" width="38" height="42">
				<span class="brand-name">Dz <b>Build</b></span>
			</a>
			<p class="muted"><?php dz_e( 'footer_about' ); ?></p>
		</div>
		<div>
			<h3><?php dz_e( 'footer_links' ); ?></h3>
			<ul class="plain">
				<li><a href="<?php echo esc_url( dz_page_url( 'services' ) ); ?>"><?php dz_e( 'nav_services' ); ?></a></li>
				<li><a href="<?php echo esc_url( dz_projects_url() ); ?>"><?php dz_e( 'nav_projects' ); ?></a></li>
				<li><a href="<?php echo esc_url( dz_page_url( 'about' ) ); ?>"><?php dz_e( 'nav_about' ); ?></a></li>
				<li><a href="<?php echo esc_url( dz_page_url( 'contact' ) ); ?>"><?php dz_e( 'nav_contact' ); ?></a></li>
			</ul>
		</div>
		<div>
			<h3><?php dz_e( 'footer_contact' ); ?></h3>
			<ul class="plain">
				<?php if ( $phone ) : ?><li><a href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', $phone ) ); ?>" dir="ltr"><?php echo esc_html( $phone ); ?></a></li><?php endif; ?>
				<?php if ( $wa ) : ?><li><a href="https://wa.me/<?php echo esc_attr( preg_replace( '/\D/', '', $wa ) ); ?>" target="_blank" rel="noopener">WhatsApp</a></li><?php endif; ?>
				<?php if ( $mail ) : ?><li><a href="mailto:<?php echo esc_attr( $mail ); ?>"><?php echo esc_html( $mail ); ?></a></li><?php endif; ?>
				<li><?php echo esc_html( dz_opt_l( 'address', 'Alger, Algérie' ) ); ?></li>
			</ul>
		</div>
		<div>
			<h3><?php dz_e( 'footer_hours' ); ?></h3>
			<p class="muted"><?php echo esc_html( dz_opt_l( 'hours', 'Dim – Jeu : 8h – 17h' ) ); ?></p>
			<?php if ( $social ) : ?>
				<h3 class="mt"><?php dz_e( 'footer_follow' ); ?></h3>
				<ul class="plain inline"><?php foreach ( $social as $n => $u ) : ?><li><a href="<?php echo esc_url( $u ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $n ); ?></a></li><?php endforeach; ?></ul>
			<?php endif; ?>
		</div>
	</div>
	<div class="footer-word" aria-hidden="true" data-word="Dz Build"></div>
	<div class="container footer-bottom">
		<span>© <?php echo esc_html( date( 'Y' ) ); ?> Dz Build. <?php dz_e( 'rights' ); ?></span>
		<a href="#top" class="to-top"><?php echo dz_is_ar() ? 'للأعلى' : 'Haut de page'; ?> ↑</a>
	</div>
</footer>

<?php if ( $wa ) : ?>
<a class="wa-float" href="https://wa.me/<?php echo esc_attr( preg_replace( '/\D/', '', $wa ) ); ?>" target="_blank" rel="noopener" aria-label="WhatsApp">
	<svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.2 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7a11 11 0 0 1-4.6-4c-.4-.5-1.1-1.5-1.1-2.8s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 1.9c.1.2.1.4 0 .6l-.4.6-.3.4c-.1.2-.3.3-.1.6.2.3.7 1.2 1.6 1.9 1.1.9 2 1.2 2.3 1.4.3.1.4.1.6-.1l.8-1c.2-.3.4-.2.6-.1l1.8.9c.3.1.4.2.5.3.1.2.1.8-.1 1.5z"/></svg>
</a>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
