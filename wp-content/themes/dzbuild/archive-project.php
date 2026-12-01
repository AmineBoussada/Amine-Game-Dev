<?php
if ( ! defined( 'ABSPATH' ) ) exit;
get_header(); ?>
<section class="page-hero">
	<div class="container">
		<span class="kicker"><?php dz_e( 'projects_kicker' ); ?></span>
		<h1><?php dz_e( 'archive_title' ); ?></h1>
		<p class="lead"><?php dz_e( 'archive_sub' ); ?></p>
	</div>
</section>
<section class="section">
	<div class="container">
		<?php if ( have_posts() ) : ?>
			<div class="grid-projects">
				<?php while ( have_posts() ) : the_post(); ?><div data-reveal><?php get_template_part( 'template-parts/project-card' ); ?></div><?php endwhile; ?>
			</div>
			<div class="pager"><?php the_posts_pagination( [ 'mid_size' => 1, 'prev_text' => '‹', 'next_text' => '›' ] ); ?></div>
		<?php else : ?><p><?php dz_e( 'not_found_t' ); ?></p><?php endif; ?>
	</div>
</section>
<?php get_footer();
