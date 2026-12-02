<?php
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();

$slides = get_posts( [ 'post_type' => 'hero_slide', 'numberposts' => 6, 'orderby' => 'menu_order title', 'order' => 'ASC' ] );
if ( ! $slides ) $slides = [ null ];
$services = get_posts( [ 'post_type' => 'service', 'numberposts' => 8, 'orderby' => 'menu_order title', 'order' => 'ASC' ] );
$projects = new WP_Query( [ 'post_type' => 'project', 'posts_per_page' => 8 ] );
$testis   = get_posts( [ 'post_type' => 'testimonial', 'numberposts' => 8, 'orderby' => 'menu_order title', 'order' => 'ASC' ] );
$stats = [
	[ dz_opt( 'stat_years', 15 ), 'stat_years', '+' ],
	[ dz_opt( 'stat_projects', 240 ), 'stat_projects', '+' ],
	[ dz_opt( 'stat_team', 120 ), 'stat_team', '+' ],
	[ dz_opt( 'stat_wilayas', 18 ), 'stat_wilayas', '' ],
];
?>

<!-- HERO -->
<section class="hero" aria-label="Dz Build">
	<div class="swiper hero-swiper">
		<div class="swiper-wrapper">
			<?php foreach ( $slides as $i => $s ) :
				$title = $s ? get_the_title( $s ) : dz_t( 'hero_default_title' );
				$sub   = $s ? get_the_excerpt( $s ) : dz_t( 'hero_default_sub' );
				$img   = $s && has_post_thumbnail( $s ) ? get_the_post_thumbnail_url( $s, 'dzb-hero' ) : '';
				$img_sm = $s && has_post_thumbnail( $s ) ? get_the_post_thumbnail_url( $s, 'dzb-card' ) : '';
			?>
			<?php $ms = $s ? dzb_slide_duration_ms( $s->ID ) : 0; ?>
			<div class="swiper-slide hero-slide" data-i="<?php echo (int) $i; ?>"<?php echo $ms ? ' data-swiper-autoplay="' . (int) $ms . '"' : ''; ?>>
				<div class="hero-bg<?php echo $img ? ( $i > 0 ? ' is-lazy' : '' ) : ' is-ph'; ?>"<?php if ( $img ) echo ' style="--bg:url(' . esc_url( $img ) . ');--bg-sm:url(' . esc_url( $img_sm ?: $img ) . ')"'; ?>></div>
				<div class="hero-shade"></div>
				<div class="container hero-inner">
					<span class="pill-tag" data-hero="tag"><i></i><?php dz_e( 'hero_tag' ); ?></span>
					<h1 data-hero="title"><?php echo esc_html( $title ); ?></h1>
					<p class="lead" data-hero="sub"><?php echo esc_html( $sub ); ?></p>
					<div class="hero-cta" data-hero="cta">
						<a class="btn btn--yellow" href="<?php echo esc_url( dz_anchor( 'devis' ) ); ?>"><?php dz_e( 'cta_quote' ); echo dz_arrow(); ?></a>
						<a class="btn btn--glass" href="<?php echo esc_url( dz_anchor( 'projets' ) ); ?>"><?php dz_e( 'cta_projects' ); ?></a>
					</div>
				</div>
			</div>
			<?php endforeach; ?>
		</div>
		<div class="hero-controls container">
			<div class="hero-nav">
				<button type="button" class="hero-play" aria-pressed="false" hidden>
					<svg class="i-pause" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>
					<svg class="i-play" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.5-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z"/></svg>
				</button>
				<div class="swiper-pagination hero-pagination"></div>
			</div>
			<div class="hero-arrows">
				<button class="arrow-btn hero-prev" aria-label="<?php echo dz_is_ar() ? 'السابق' : 'Précédent'; ?>">‹</button>
				<button class="arrow-btn hero-next" aria-label="<?php echo dz_is_ar() ? 'التالي' : 'Suivant'; ?>">›</button>
			</div>
		</div>
		<div class="hero-word" aria-hidden="true" data-word="Dz Build"></div>
		<div class="hero-badge"><i></i><?php dz_e( 'badge_guarantee' ); ?></div>
	</div>
</section>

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

<!-- SERVICES -->
<section class="section" id="services">
	<div class="container">
		<header class="section-head" data-reveal>
			<span class="kicker"><?php dz_e( 'services_kicker' ); ?></span>
			<h2><?php dz_e( 'services_title' ); ?></h2>
		</header>
		<div class="services-grid">
			<?php foreach ( $services as $i => $s ) : $icon = get_post_meta( $s->ID, 'dzb_icon', true ) ?: 'building'; ?>
			<article class="service" data-reveal>
				<span class="service-n"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span>
				<div class="service-icon"><?php echo dz_icon( $icon, 30 ); ?></div>
				<h3><?php echo esc_html( get_the_title( $s ) ); ?></h3>
				<p><?php echo esc_html( get_the_excerpt( $s ) ); ?></p>
			</article>
			<?php endforeach; ?>
		</div>
		<p class="more-link" data-reveal><a class="btn btn--dark btn--sm" href="<?php echo esc_url( dz_page_url( 'services' ) ); ?>"><?php dz_e( 'services_all' ); echo dz_arrow(); ?></a></p>
	</div>
</section>

<!-- CHANTIERS -->
<section class="section section--dark" id="projets">
	<div class="container">
		<header class="section-head section-head--row" data-reveal>
			<div>
				<span class="kicker"><?php dz_e( 'projects_kicker' ); ?></span>
				<h2><?php dz_e( 'projects_title' ); ?></h2>
			</div>
			<div class="head-actions">
				<a class="btn btn--glass btn--sm" href="<?php echo esc_url( dz_projects_url() ); ?>"><?php dz_e( 'projects_all' ); ?></a>
				<div class="hero-arrows">
					<button class="arrow-btn proj-prev" aria-label="<?php echo dz_is_ar() ? 'السابق' : 'Précédent'; ?>">‹</button>
					<button class="arrow-btn proj-next" aria-label="<?php echo dz_is_ar() ? 'التالي' : 'Suivant'; ?>">›</button>
				</div>
			</div>
		</header>
		<div class="swiper proj-swiper" data-reveal>
			<div class="swiper-wrapper">
				<?php while ( $projects->have_posts() ) : $projects->the_post(); ?>
					<div class="swiper-slide"><?php get_template_part( 'template-parts/project-card' ); ?></div>
				<?php endwhile; wp_reset_postdata(); ?>
			</div>
		</div>
	</div>
</section>

<!-- À PROPOS -->
<section class="section" id="apropos">
	<div class="container about">
		<div class="about-text" data-reveal>
			<span class="kicker"><?php dz_e( 'about_kicker' ); ?></span>
			<h2><?php dz_e( 'about_title' ); ?></h2>
			<p class="lead-dark"><?php dz_e( 'about_text' ); ?></p>
			<div class="btn-row">
				<a class="btn btn--dark" href="<?php echo esc_url( dz_anchor( 'devis' ) ); ?>"><?php dz_e( 'cta_quote' ); echo dz_arrow(); ?></a>
				<a class="btn btn--outline" href="<?php echo esc_url( dz_page_url( 'about' ) ); ?>"><?php dz_e( 'about_more' ); ?></a>
			</div>
		</div>
		<div class="pillars">
			<?php for ( $p = 1; $p <= 4; $p++ ) : ?>
			<div class="pillar" data-reveal>
				<span class="pillar-n"><?php echo esc_html( sprintf( '0%d', $p ) ); ?></span>
				<div><h3><?php dz_e( "pillar{$p}_t" ); ?></h3><p><?php dz_e( "pillar{$p}_d" ); ?></p></div>
			</div>
			<?php endfor; ?>
		</div>
	</div>
</section>

<!-- MÉTHODE -->
<?php get_template_part( 'template-parts/process' ); ?>

<!-- TÉMOIGNAGES -->
<?php if ( $testis ) : ?>
<section class="section" id="temoignages">
	<div class="container">
		<header class="section-head" data-reveal>
			<span class="kicker"><?php dz_e( 'testi_kicker' ); ?></span>
			<h2><?php dz_e( 'testi_title' ); ?></h2>
		</header>
		<div class="swiper testi-swiper" data-reveal>
			<div class="swiper-wrapper">
				<?php foreach ( $testis as $t ) : ?>
				<div class="swiper-slide">
					<figure class="testi">
						<div class="stars" aria-hidden="true">★★★★★</div>
						<blockquote><?php echo esc_html( wp_strip_all_tags( $t->post_content ) ); ?></blockquote>
						<figcaption><b><?php echo esc_html( get_the_title( $t ) ); ?></b><span><?php echo esc_html( get_post_meta( $t->ID, 'dzb_role', true ) ); ?></span></figcaption>
					</figure>
				</div>
				<?php endforeach; ?>
			</div>
			<div class="swiper-pagination testi-pagination"></div>
		</div>
	</div>
</section>
<?php endif; ?>

<!-- DEVIS -->
<section class="section section--dark quote" id="devis">
	<div class="container quote-grid">
		<div data-reveal>
			<span class="kicker"><?php dz_e( 'quote_kicker' ); ?></span>
			<h2><?php dz_e( 'quote_title' ); ?></h2>
			<p class="lead"><?php dz_e( 'quote_text' ); ?></p>
			<?php $phone = dz_opt( 'phone' ); if ( $phone ) : ?>
				<a class="big-phone" href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', $phone ) ); ?>" dir="ltr"><?php echo esc_html( $phone ); ?></a>
			<?php endif; ?>
		</div>
		<div class="quote-card" data-reveal><?php get_template_part( 'template-parts/quote-form' ); ?></div>
	</div>
</section>

<?php get_footer();
