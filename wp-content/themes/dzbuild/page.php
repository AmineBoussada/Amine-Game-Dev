<?php
if ( ! defined( 'ABSPATH' ) ) exit;
get_header(); while ( have_posts() ) : the_post(); ?>
<section class="page-hero page-hero--tight"><div class="container"><h1><?php the_title(); ?></h1></div></section>
<section class="section"><div class="container container--narrow prose"><?php the_content(); ?></div></section>
<?php endwhile; get_footer();
