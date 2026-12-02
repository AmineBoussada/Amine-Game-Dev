<?php
/** Bandeau de mots défilant (métiers). Le contenu est doublé pour une boucle continue. */
if ( ! defined( 'ABSPATH' ) ) exit;
$items = array_map( 'get_the_title', get_posts( [ 'post_type' => 'service', 'numberposts' => 8, 'orderby' => 'menu_order title', 'order' => 'ASC' ] ) );
if ( ! $items ) return;
?>
<div class="marquee" aria-hidden="true">
	<div class="marquee-track">
		<?php for ( $k = 0; $k < 2; $k++ ) : foreach ( $items as $it ) : ?>
			<span><?php echo esc_html( $it ); ?></span><i>✦</i>
		<?php endforeach; endfor; ?>
	</div>
</div>
