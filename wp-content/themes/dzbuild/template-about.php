<?php
/**
 * Template Name: À propos (Dz Build)
 */
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();
the_post();
$img_id = has_post_thumbnail() ? get_post_thumbnail_id() : dz_demo_media_id( 'residence-livree.webp' );
$gallery = new WP_Query( [ 'post_type' => 'project', 'posts_per_page' => 10, 'meta_key' => '_thumbnail_id' ] );
$stats = [ [ dz_opt( 'stat_years' ), 'stat_years', '+' ], [ dz_opt( 'stat_projects' ), 'stat_projects', '+' ], [ dz_opt( 'stat_team' ), 'stat_team', '+' ], [ dz_opt( 'stat_wilayas' ), 'stat_wilayas', '' ] ];

get_template_part( 'template-parts/page-hero', null, [ 'kicker' => dz_t( 'about_hero_kicker' ), 'title' => get_the_title(), 'sub' => dz_t( 'about_hero_sub' ), 'image_id' => $img_id, 'image' => $img_id ? '' : dz_demo_img( 'residence-livree.webp' ) ] );
?>

<!-- HISTOIRE -->
<section class="section">
	<div class="container story">
		<div class="story-media">
			<figure class="img-reveal" data-img-reveal><?php
				$sid = dz_demo_media_id( 'chantier-ingenieurs.webp' );
				if ( $sid ) echo wp_get_attachment_image( $sid, 'dzb-card', false, [ 'alt' => '', 'loading' => 'lazy', 'sizes' => '(max-width: 1024px) 92vw, 560px', 'data-parallax-img' => '' ] );
				else echo '<img src="' . esc_url( dz_demo_img( 'chantier-ingenieurs.webp' ) ) . '" alt="" loading="lazy" data-parallax-img>';
			?></figure>
			<div class="years-badge" data-reveal><b><span class="count" data-to="<?php echo (int) dz_opt( 'stat_years' ); ?>">0</span>+</b><span><?php dz_e( 'years_badge' ); ?></span></div>
		</div>
		<div class="story-text" data-reveal>
			<span class="kicker"><?php dz_e( 'story_kicker' ); ?></span>
			<h2><?php dz_e( 'about_hero_title' ); ?></h2>
			<h3 class="story-sub"><?php dz_e( 'story_title' ); ?></h3>
			<p class="lead-dark"><?php dz_e( 'story_p1' ); ?></p>
			<p class="lead-dark"><?php dz_e( 'story_p2' ); ?></p>
		</div>
	</div>
</section>

<?php get_template_part( 'template-parts/marquee' ); ?>

<!-- CHIFFRES -->
<section class="stats">
	<div class="container stats-grid">
		<?php foreach ( $stats as [ $n, $label, $suffix ] ) : ?>
		<div class="stat" data-reveal>
			<div class="stat-n"><span class="count" data-to="<?php echo (int) $n; ?>">0</span><?php echo esc_html( $suffix ); ?></div>
			<div class="stat-l"><?php dz_e( $label ); ?></div>
		</div>
		<?php endforeach; ?>
	</div>
</section>

<!-- REPÈRES (slider) -->
<section class="section section--dark">
	<div class="container">
		<header class="section-head section-head--row" data-reveal>
			<div><span class="kicker"><?php dz_e( 'timeline_kicker' ); ?></span><h2><?php dz_e( 'timeline_title' ); ?></h2></div>
			<div class="hero-arrows"><button class="arrow-btn tl-prev" aria-label="<?php echo dz_is_ar() ? 'السابق' : 'Précédent'; ?>">‹</button><button class="arrow-btn tl-next" aria-label="<?php echo dz_is_ar() ? 'التالي' : 'Suivant'; ?>">›</button></div>
		</header>
		<div class="swiper timeline-swiper" data-reveal>
			<div class="swiper-wrapper">
				<?php for ( $m = 1; $m <= 5; $m++ ) : ?>
				<div class="swiper-slide">
					<article class="milestone">
						<span class="milestone-year"><?php dz_e( "m{$m}_y" ); ?></span>
						<span class="milestone-dot"></span>
						<p><?php dz_e( "m{$m}" ); ?></p>
					</article>
				</div>
				<?php endfor; ?>
			</div>
			<div class="swiper-pagination timeline-progress"></div>
		</div>
	</div>
</section>

<!-- VALEURS -->
<section class="section">
	<div class="container">
		<header class="section-head" data-reveal><span class="kicker"><?php dz_e( 'values_kicker' ); ?></span><h2><?php dz_e( 'values_title' ); ?></h2></header>
		<div class="values-grid">
			<?php $vicons = [ 'building', 'tools', 'plan', 'home' ]; for ( $v = 1; $v <= 4; $v++ ) : ?>
			<article class="value" data-reveal>
				<div class="service-icon"><?php echo dz_icon( $vicons[ $v - 1 ], 30 ); ?></div>
				<h3><?php dz_e( "v{$v}_t" ); ?></h3>
				<p><?php dz_e( "v{$v}_d" ); ?></p>
			</article>
			<?php endfor; ?>
		</div>
	</div>
</section>

<!-- GALERIE (slider coverflow) -->
<?php if ( $gallery->have_posts() ) : ?>
<section class="section section--dark gallery-section">
	<div class="container">
		<header class="section-head" data-reveal><span class="kicker"><?php dz_e( 'gallery_kicker' ); ?></span><h2><?php dz_e( 'gallery_title' ); ?></h2></header>
	</div>
	<div class="swiper cover-swiper" data-reveal>
		<div class="swiper-wrapper">
			<?php while ( $gallery->have_posts() ) : $gallery->the_post(); ?>
			<div class="swiper-slide">
				<a class="cover-card" href="<?php the_permalink(); ?>">
					<?php the_post_thumbnail( 'dzb-card', [ 'loading' => 'lazy', 'sizes' => '(max-width: 640px) 86vw, 760px' ] ); ?>
					<span class="cover-cap"><b><?php the_title(); ?></b><small><?php echo esc_html( get_post_meta( get_the_ID(), 'dzb_location', true ) ); ?></small></span>
				</a>
			</div>
			<?php endwhile; wp_reset_postdata(); ?>
		</div>
		<div class="swiper-pagination cover-pagination"></div>
	</div>
</section>
<?php endif; ?>

<?php if ( trim( get_the_content() ) ) : ?>
<section class="section"><div class="container container--narrow prose"><?php the_content(); ?></div></section>
<?php endif; ?>

<?php get_template_part( 'template-parts/cta-band' ); ?>
<?php get_footer();
