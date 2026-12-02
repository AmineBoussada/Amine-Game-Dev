<?php
/**
 * En-tête des pages intérieures. $args : kicker, title, sub, image (URL, facultatif), crumb (bool).
 */
if ( ! defined( 'ABSPATH' ) ) exit;
$a = wp_parse_args( $args ?? [], [ 'kicker' => '', 'title' => '', 'sub' => '', 'image' => '', 'crumb' => true ] );
?>
<section class="page-hero<?php echo $a['image'] ? ' page-hero--img' : ''; ?>">
	<?php if ( $a['image'] ) : ?>
		<div class="page-hero-bg" data-parallax="0.25" style="background-image:url(<?php echo esc_url( $a['image'] ); ?>)"></div>
		<div class="page-hero-shade"></div>
	<?php endif; ?>
	<div class="container">
		<?php if ( $a['crumb'] ) : ?>
			<nav class="crumbs" data-anim="hero-in" aria-label="<?php echo dz_is_ar() ? 'مسار التنقل' : 'Fil d\'Ariane'; ?>">
				<a href="<?php echo esc_url( dz_home() ); ?>"><?php dz_e( 'nav_home' ); ?></a><span aria-hidden="true">/</span><span><?php echo esc_html( $a['title'] ); ?></span>
			</nav>
		<?php endif; ?>
		<?php if ( $a['kicker'] ) : ?><span class="kicker" data-anim="hero-in"><?php echo esc_html( $a['kicker'] ); ?></span><?php endif; ?>
		<h1 data-anim="hero-in"><?php echo esc_html( $a['title'] ); ?></h1>
		<?php if ( $a['sub'] ) : ?><p class="lead" data-anim="hero-in"><?php echo esc_html( $a['sub'] ); ?></p><?php endif; ?>
	</div>
</section>
