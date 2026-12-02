<?php
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();
while ( have_posts() ) : the_post();
	$id = get_the_ID();
	$loc = get_post_meta( $id, 'dzb_location', true ); $year = get_post_meta( $id, 'dzb_year', true ); $surf = get_post_meta( $id, 'dzb_surface', true );
	$terms = get_the_terms( $id, 'project_cat' ); $cat = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : '';
	$gal = array_filter( array_map( 'intval', explode( ',', (string) get_post_meta( $id, 'dzb_gallery', true ) ) ) );
	if ( has_post_thumbnail() ) array_unshift( $gal, get_post_thumbnail_id() );
	$gal = array_unique( $gal );
	$facts = array_filter( [ 'location' => $loc, 'year' => $year, 'surface' => $surf, 'category' => $cat ] );
?>
<section class="page-hero page-hero--tight">
	<div class="container">
		<a class="back" href="<?php echo esc_url( get_post_type_archive_link( 'project' ) ); ?>">← <?php dz_e( 'back_projects' ); ?></a>
		<h1><?php the_title(); ?></h1>
	</div>
</section>
<section class="section">
	<div class="container project-layout">
		<div>
			<?php if ( $gal ) : ?>
			<div class="swiper gallery-swiper">
				<div class="swiper-wrapper">
					<?php foreach ( array_values( $gal ) as $gi => $aid ) : ?><div class="swiper-slide"><?php echo wp_get_attachment_image( $aid, 'dzb-hero', false, $gi === 0 ? [ 'loading' => 'eager', 'fetchpriority' => 'high' ] : [ 'loading' => 'lazy' ] ); ?></div><?php endforeach; ?>
				</div>
				<div class="swiper-pagination"></div>
				<button class="arrow-btn gal-prev" aria-label="<?php echo dz_is_ar() ? 'السابق' : 'Précédent'; ?>">‹</button><button class="arrow-btn gal-next" aria-label="<?php echo dz_is_ar() ? 'التالي' : 'Suivant'; ?>">›</button>
			</div>
			<?php else : ?>
			<div class="gallery-ph"><?php echo dz_icon( 'building', 90 ); ?></div>
			<?php endif; ?>
			<div class="prose"><?php the_content(); ?></div>
		</div>
		<aside class="facts">
			<?php foreach ( $facts as $k => $v ) : ?><div><span><?php dz_e( $k ); ?></span><b><?php echo esc_html( $v ); ?></b></div><?php endforeach; ?>
			<a class="btn btn--yellow" href="<?php echo esc_url( dz_anchor( 'devis' ) ); ?>"><?php dz_e( 'cta_quote' ); echo dz_arrow(); ?></a>
		</aside>
	</div>
</section>
<?php
	$related = new WP_Query( [ 'post_type' => 'project', 'posts_per_page' => 3, 'post__not_in' => [ $id ] ] );
	if ( $related->have_posts() ) : ?>
<section class="section section--dark">
	<div class="container">
		<header class="section-head"><h2><?php dz_e( 'similar' ); ?></h2></header>
		<div class="grid-projects"><?php while ( $related->have_posts() ) : $related->the_post(); get_template_part( 'template-parts/project-card' ); endwhile; wp_reset_postdata(); ?></div>
	</div>
</section>
<?php endif; endwhile;
get_footer();
