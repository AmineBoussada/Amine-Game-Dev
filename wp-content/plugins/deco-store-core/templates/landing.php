<?php
/**
 * Landing page template (rendered by the Déco Store Core plugin inside the
 * theme's header and footer). Reads only the prepared view model.
 *
 * @package DecoStore
 */

defined( 'ABSPATH' ) || exit;

$ds_core_vm = \DecoStore\Landing\Router::view_model();
get_header();
\DecoStore\Landing\SectionRenderer::reset();

$ds_core_sections = '';
$ds_core_has_h1   = false;
foreach ( $ds_core_vm['config']['sections'] as $ds_core_section ) {
	$ds_core_html = \DecoStore\Landing\SectionRenderer::render( $ds_core_vm, $ds_core_section );
	if ( 'hero' === $ds_core_section['type'] && '' !== $ds_core_html ) {
		$ds_core_has_h1 = true;
	}
	$ds_core_sections .= $ds_core_html;
}
?>
<main id="content" class="ds-main ds-lp <?php echo esc_attr( $ds_core_vm['class'] ); ?>">
	<?php if ( $ds_core_vm['preview'] ) : ?>
		<p class="ds-lp-preview-banner" role="status"><?php esc_html_e( 'نسخة تجريبية — غير منشورة. لا يمكن إرسال طلب من هذه المعاينة.', 'deco-store-core' ); ?></p>
	<?php endif; ?>
	<div class="ds-lp__page">
		<?php if ( ! $ds_core_has_h1 ) : ?>
			<h1 class="screen-reader-text"><?php echo esc_html( $ds_core_vm['product']['name'] ); ?></h1>
		<?php endif; ?>
		<?php echo $ds_core_sections; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by SectionRenderer. ?>
	</div>
	<?php if ( $ds_core_vm['config']['cta']['sticky'] && $ds_core_vm['product']['sellable'] ) : ?>
		<div class="ds-lp-sticky" data-ds-sticky hidden>
			<a class="ds-lp-sticky__btn" href="#ds-lp-order" data-ds-to-form>
				<?php echo \DecoStore\Landing\SectionRenderer::icon( 'cart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?>
				<span><?php echo esc_html( $ds_core_vm['cta'] ); ?><small><?php esc_html_e( 'الدفع عند الاستلام', 'deco-store-core' ); ?></small></span>
			</a>
		</div>
	<?php endif; ?>
	<a class="ds-lp-totop" href="#content" data-ds-totop hidden aria-label="<?php esc_attr_e( 'العودة إلى أعلى الصفحة', 'deco-store-core' ); ?>">
		<?php echo \DecoStore\Landing\SectionRenderer::icon( 'up' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?>
	</a>
</main>
<?php
// Keep WooCommerce's product structured data (JSON-LD), printed in the footer.
if ( function_exists( 'WC' ) && WC()->structured_data ) {
	WC()->structured_data->generate_product_data( wc_get_product( $ds_core_vm['product']['id'] ) );
}
get_footer();
