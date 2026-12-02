<?php
/**
 * Template Name: Contact (Dz Build)
 */
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();
the_post();
$phone = dz_opt( 'phone' ); $mail = dz_opt( 'email' ); $wa = dz_opt( 'whatsapp' );
$address = dz_opt_l( 'address', 'Alger, Algérie' ); $hours = dz_opt_l( 'hours', '' );
$map_q = dz_opt( 'map_query' ) ?: dz_opt( 'address_fr' );

get_template_part( 'template-parts/page-hero', null, [ 'kicker' => dz_t( 'contact_kicker' ), 'title' => get_the_title(), 'sub' => dz_t( 'contact_sub' ) ] );
?>
<section class="section contact-section">
	<div class="container contact-grid">
		<div class="contact-info">
			<?php
			$cards = [];
			if ( $phone ) $cards[] = [ 'info_phone', $phone, 'tel:' . preg_replace( '/[^\d+]/', '', $phone ), 'phone', true ];
			if ( $mail ) $cards[] = [ 'info_email', $mail, 'mailto:' . $mail, 'mail', true ];
			if ( $wa ) $cards[] = [ 'info_whatsapp', '+' . preg_replace( '/\D/', '', $wa ), 'https://wa.me/' . preg_replace( '/\D/', '', $wa ), 'chat', true ];
			$cards[] = [ 'info_address', $address, 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $map_q ), 'pin', false ];
			if ( $hours ) $cards[] = [ 'info_hours', $hours, '', 'clock', false ];
			$ic = [
				'phone' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
				'mail'  => '<path d="M3 5h18v14H3z"/><path d="M3 6l9 7 9-7"/>',
				'chat'  => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/>',
				'pin'   => '<path d="M12 21s-7-6.2-7-11a7 7 0 1 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
				'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
			];
			foreach ( $cards as [ $label, $value, $href, $icon, $ltr ] ) : ?>
				<div class="info-card" data-reveal>
					<span class="info-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?php echo $ic[ $icon ]; ?></svg></span>
					<div>
						<span class="info-label"><?php dz_e( $label ); ?></span>
						<?php if ( $href ) : ?><a class="info-value" href="<?php echo esc_url( $href ); ?>"<?php echo $ltr ? ' dir="ltr"' : ''; ?><?php echo str_starts_with( $href, 'http' ) ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $value ); ?></a>
						<?php else : ?><span class="info-value"><?php echo esc_html( $value ); ?></span><?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
			<p class="contact-hint" data-reveal><?php dz_e( 'contact_quote_hint' ); ?> <a href="<?php echo esc_url( dz_anchor( 'devis' ) ); ?>"><?php dz_e( 'contact_quote_link' ); ?> →</a></p>
		</div>

		<div class="contact-card" data-slide-in>
			<h2><?php dz_e( 'form_title' ); ?></h2>
			<?php get_template_part( 'template-parts/contact-form' ); ?>
		</div>
	</div>
</section>

<?php if ( $map_q ) : ?>
<section class="map-section" data-reveal>
	<div class="container">
		<header class="section-head section-head--row">
			<h2><?php dz_e( 'map_title' ); ?></h2>
			<a class="btn btn--dark btn--sm" href="https://www.google.com/maps/search/?api=1&query=<?php echo rawurlencode( $map_q ); ?>" target="_blank" rel="noopener"><?php dz_e( 'map_open' ); echo dz_arrow(); ?></a>
		</header>
		<div class="map-frame">
			<iframe title="<?php echo esc_attr( dz_t( 'map_title' ) ); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
				src="https://maps.google.com/maps?q=<?php echo rawurlencode( $map_q ); ?>&z=14&hl=<?php echo esc_attr( dz_lang() ); ?>&output=embed"></iframe>
		</div>
	</div>
</section>
<?php endif; ?>

<?php if ( trim( get_the_content() ) ) : ?>
<section class="section"><div class="container container--narrow prose"><?php the_content(); ?></div></section>
<?php endif; ?>
<?php get_footer();
