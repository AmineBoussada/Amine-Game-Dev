<?php
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();
$current = is_tax( 'project_cat' ) ? get_queried_object() : null;
$terms = get_terms( [ 'taxonomy' => 'project_cat', 'hide_empty' => true ] );
get_template_part( 'template-parts/page-hero', null, [
	'kicker' => dz_t( 'projects_kicker' ),
	'title'  => $current ? $current->name : dz_t( 'archive_title' ),
	'sub'    => dz_t( 'archive_sub' ),
	'image_id' => dz_demo_media_id( 'grand-chantier.webp' ),
	'image'  => dz_demo_media_id( 'grand-chantier.webp' ) ? '' : dz_demo_img( 'grand-chantier.webp' ),
] );
?>
<section class="section">
	<div class="container">
		<?php if ( ! is_wp_error( $terms ) && count( $terms ) > 1 ) : ?>
		<nav class="filters" aria-label="<?php echo esc_attr( dz_t( 'filter_label' ) ); ?>" data-reveal>
			<a class="filter<?php echo $current ? '' : ' is-active'; ?>" href="<?php echo esc_url( dz_projects_url() ); ?>" data-filter="*"<?php echo $current ? '' : ' aria-current="true"'; ?>><?php dz_e( 'filter_all' ); ?></a>
			<?php foreach ( $terms as $t ) : $on = $current && $current->term_id === $t->term_id; ?>
				<a class="filter<?php echo $on ? ' is-active' : ''; ?>" href="<?php echo esc_url( get_term_link( $t ) ); ?>" data-filter="<?php echo esc_attr( $t->slug ); ?>"<?php echo $on ? ' aria-current="true"' : ''; ?>><?php echo esc_html( $t->name ); ?><sup><?php echo (int) $t->count; ?></sup></a>
			<?php endforeach; ?>
		</nav>
		<?php endif; ?>

		<?php if ( have_posts() ) : ?>
			<h2 class="screen-reader-text"><?php dz_e( 'projects_title' ); ?></h2>
			<div class="grid-projects" id="projects-grid">
				<?php while ( have_posts() ) : the_post();
					$pt = get_the_terms( get_the_ID(), 'project_cat' );
					$slugs = ( $pt && ! is_wp_error( $pt ) ) ? implode( ' ', wp_list_pluck( $pt, 'slug' ) ) : ''; ?>
					<div class="grid-item" data-cats="<?php echo esc_attr( $slugs ); ?>" data-reveal><?php get_template_part( 'template-parts/project-card' ); ?></div>
				<?php endwhile; ?>
			</div>
			<div class="pager"><?php the_posts_pagination( [ 'mid_size' => 1, 'prev_text' => '‹', 'next_text' => '›' ] ); ?></div>
		<?php else : ?><p><?php dz_e( 'not_found_t' ); ?></p><?php endif; ?>
	</div>
</section>
<?php get_template_part( 'template-parts/cta-band' ); ?>
<?php get_footer();
