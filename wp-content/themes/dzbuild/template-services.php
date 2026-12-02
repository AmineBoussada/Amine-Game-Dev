<?php
/**
 * Template Name: Services (Dz Build)
 */
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();
the_post();
$img_id = has_post_thumbnail() ? get_post_thumbnail_id() : dz_demo_media_id( 'chantier-grue.webp' );
$services = get_posts( [ 'post_type' => 'service', 'numberposts' => 20, 'orderby' => 'menu_order title', 'order' => 'ASC' ] );

get_template_part( 'template-parts/page-hero', null, [ 'kicker' => dz_t( 'services_hero_kicker' ), 'title' => get_the_title(), 'sub' => dz_t( 'services_hero_sub' ), 'image_id' => $img_id, 'image' => $img_id ? '' : dz_demo_img( 'chantier-grue.webp' ) ] );
get_template_part( 'template-parts/marquee' );
?>

<!-- Sommaire (puces) -->
<nav class="svc-index container" aria-label="<?php echo esc_attr( dz_t( 'services_hero_kicker' ) ); ?>" data-reveal>
	<?php foreach ( $services as $i => $s ) : ?>
		<a href="#svc-<?php echo (int) $s->ID; ?>"><span><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span><?php echo esc_html( get_the_title( $s ) ); ?></a>
	<?php endforeach; ?>
</nav>

<section class="section svc-list">
	<div class="container">
		<?php foreach ( $services as $i => $s ) :
			$icon = get_post_meta( $s->ID, 'dzb_icon', true ) ?: 'building';
			$content = trim( $s->post_content );
		?>
		<article class="svc-row<?php echo $i % 2 ? ' is-flip' : ''; ?>" id="svc-<?php echo (int) $s->ID; ?>">
			<figure class="img-reveal svc-media" data-img-reveal>
				<?php if ( has_post_thumbnail( $s ) ) echo get_the_post_thumbnail( $s, 'dzb-card', [ 'loading' => 'lazy', 'sizes' => '(max-width: 1024px) 92vw, 620px', 'data-parallax-img' => '' ] ); else echo '<div class="svc-ph">' . dz_icon( $icon, 72 ) . '</div>'; ?>
				<span class="svc-num"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span>
			</figure>
			<div class="svc-text" data-reveal>
				<div class="service-icon"><?php echo dz_icon( $icon, 30 ); ?></div>
				<h2><?php echo esc_html( get_the_title( $s ) ); ?></h2>
				<p class="lead-dark"><?php echo esc_html( get_the_excerpt( $s ) ); ?></p>
				<?php if ( $content ) : ?><div class="prose prose--sm"><?php echo wp_kses_post( wpautop( $content ) ); ?></div><?php endif; ?>
				<a class="btn btn--dark btn--sm" href="<?php echo esc_url( dz_anchor( 'devis' ) ); ?>"><?php dz_e( 'service_quote' ); echo dz_arrow(); ?></a>
			</div>
		</article>
		<?php endforeach; ?>
	</div>
</section>

<?php get_template_part( 'template-parts/process' ); ?>
<?php if ( trim( get_the_content() ) ) : ?>
<section class="section"><div class="container container--narrow prose"><?php the_content(); ?></div></section>
<?php endif; ?>
<?php get_template_part( 'template-parts/cta-band' ); ?>
<?php get_footer();
