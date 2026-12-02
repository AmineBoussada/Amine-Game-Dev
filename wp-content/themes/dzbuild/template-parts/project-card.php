<?php if ( ! defined( 'ABSPATH' ) ) exit;
$loc = get_post_meta( get_the_ID(), 'dzb_location', true );
$year = get_post_meta( get_the_ID(), 'dzb_year', true );
$terms = get_the_terms( get_the_ID(), 'project_cat' );
$cat = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : '';
?>
<a class="card-project" href="<?php the_permalink(); ?>">
	<div class="card-media<?php echo has_post_thumbnail() ? '' : ' is-ph'; ?>">
		<?php if ( has_post_thumbnail() ) the_post_thumbnail( 'dzb-card', [ 'loading' => 'lazy', 'sizes' => '(max-width: 640px) 90vw, (max-width: 1024px) 46vw, 380px' ] ); else echo dz_icon( 'building', 56 ); ?>
		<?php if ( $cat ) : ?><span class="chip"><?php echo esc_html( $cat ); ?></span><?php endif; ?>
	</div>
	<div class="card-body">
		<h3><?php the_title(); ?></h3>
		<p class="meta"><?php echo esc_html( trim( $loc . ( $year ? ' · ' . $year : '' ), ' ·' ) ); ?></p>
		<span class="card-go"><?php echo dz_arrow(); ?></span>
	</div>
</a>
