<?php
if ( ! defined( 'ABSPATH' ) ) exit;
get_header(); ?>
<section class="page-hero"><div class="container">
	<span class="kicker">404</span><h1><?php dz_e( 'not_found' ); ?></h1><p class="lead"><?php dz_e( 'not_found_t' ); ?></p>
	<a class="btn btn--yellow" href="<?php echo esc_url( dz_home() ); ?>"><?php dz_e( 'home' ); echo dz_arrow(); ?></a>
</div></section>
<?php get_footer();
