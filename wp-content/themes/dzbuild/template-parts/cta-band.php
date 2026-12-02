<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<section class="cta-band">
	<div class="container cta-inner" data-reveal>
		<div>
			<h2><?php dz_e( 'cta_title' ); ?></h2>
			<p><?php dz_e( 'cta_text' ); ?></p>
		</div>
		<div class="cta-actions">
			<a class="btn btn--dark" href="<?php echo esc_url( dz_anchor( 'devis' ) ); ?>"><?php dz_e( 'cta_quote' ); echo dz_arrow(); ?></a>
			<a class="btn btn--outline" href="<?php echo esc_url( dz_page_url( 'contact' ) ); ?>"><?php dz_e( 'cta_contact' ); ?></a>
		</div>
	</div>
</section>
