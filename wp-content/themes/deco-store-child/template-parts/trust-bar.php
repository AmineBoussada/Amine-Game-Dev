<?php
/**
 * Trust bar: up to three short items from the Customizer.
 *
 * @package DecoStoreChild
 */

defined( 'ABSPATH' ) || exit;

/**
 * Icon that matches the item's words (payment, delivery, support), else a tick.
 *
 * @param string $text Item text.
 * @param string $fallback Icon when no word matches.
 * @return string
 */
$ds_icon_for = static function ( $text, $fallback ) {
	foreach ( array(
		'دفع'    => 'wallet',
		'توصيل'  => 'truck',
		'شحن'    => 'truck',
		'دعم'    => 'headset',
		'مساعدة' => 'headset',
		'مكتب'   => 'store',
	) as $word => $icon ) {
		if ( false !== mb_strpos( $text, $word ) ) {
			return $icon;
		}
	}
	return $fallback;
};
$ds_items    = array(
	array( $ds_icon_for( (string) ds_child_get( 'trust_1' ), 'wallet' ), ds_child_get( 'trust_1' ) ),
	array( $ds_icon_for( (string) ds_child_get( 'trust_2' ), 'truck' ), ds_child_get( 'trust_2' ) ),
	array( $ds_icon_for( (string) ds_child_get( 'trust_3' ), 'check' ), ds_child_get( 'trust_3' ) ),
);
$ds_items    = array_filter(
	$ds_items,
	static function ( $item ) {
		return '' !== $item[1];
	}
);
if ( empty( $ds_items ) ) {
	return;
}
?>
<ul class="ds-trust">
	<?php foreach ( $ds_items as $ds_item ) : ?>
		<li class="ds-trust__item">
			<span class="ds-trust__icon"><?php ds_child_the_icon( $ds_item[0] ); ?></span>
			<span class="ds-trust__text"><?php echo esc_html( $ds_item[1] ); ?></span>
		</li>
	<?php endforeach; ?>
</ul>
