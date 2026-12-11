<?php
/**
 * Dashboard: system status and setup checklist.
 *
 * @package DecoStore
 */

namespace DecoStore\Admin;

use DecoStore\Core\Capabilities;
use DecoStore\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the status page.
 */
class DashboardPage {

	/**
	 * Render the page.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) {
			wp_die( esc_html__( 'ليست لديك صلاحية عرض هذه الصفحة.', 'deco-store-core' ), '', array( 'response' => 403 ) );
		}
		$checks = StatusChecks::run();
		$labels = array(
			StatusChecks::OK   => '✓ ' . __( 'سليم', 'deco-store-core' ),
			StatusChecks::WARN => '! ' . __( 'تنبيه', 'deco-store-core' ),
			StatusChecks::FAIL => '✕ ' . __( 'مشكلة', 'deco-store-core' ),
		);
		$status = Settings::get( 'initial_order_status' );
		$fails  = count(
			array_filter(
				$checks,
				static function ( $c ) {
					return StatusChecks::FAIL === $c['status'];
				}
			)
		);
		$warns  = count(
			array_filter(
				$checks,
				static function ( $c ) {
					return StatusChecks::WARN === $c['status'];
				}
			)
		);
		?>
		<div class="wrap ds-admin">
			<h1><?php esc_html_e( 'Déco Store — لوحة التحكم', 'deco-store-core' ); ?></h1>
			<p class="ds-lead"><?php esc_html_e( 'حالة النظام وقائمة الإعداد. لا تغيّر هذه الصفحة أي بيانات.', 'deco-store-core' ); ?></p>

			<div class="ds-summary">
				<span class="ds-pill ds-pill--<?php echo $fails ? 'fail' : 'ok'; ?>">
					<?php
					echo $fails
						/* translators: %d: number of problems. */
						? esc_html( sprintf( _n( '%d مشكلة', '%d مشاكل', $fails, 'deco-store-core' ), $fails ) )
						: esc_html__( 'لا توجد مشاكل', 'deco-store-core' );
					?>
				</span>
				<span class="ds-pill ds-pill--<?php echo $warns ? 'warn' : 'ok'; ?>">
					<?php
					echo $warns
						/* translators: %d: number of warnings. */
						? esc_html( sprintf( _n( '%d تنبيه', '%d تنبيهات', $warns, 'deco-store-core' ), $warns ) )
						: esc_html__( 'لا توجد تنبيهات', 'deco-store-core' );
					?>
				</span>
				<span class="ds-pill">
					<?php
					/* translators: %s: order status label. */
					echo esc_html( sprintf( __( 'حالة الطلب الجديد: %s', 'deco-store-core' ), 'processing' === $status ? __( 'قيد المعالجة', 'deco-store-core' ) : __( 'معلّق', 'deco-store-core' ) ) );
					?>
				</span>
			</div>

			<?php
			self::render_today();
			if ( current_user_can( Capabilities::MANAGE_INVENTORY ) ) {
				echo '<h2>' . esc_html__( 'المخزون', 'deco-store-core' ) . '</h2>';
				InventoryPage::render_tiles();
			}
			self::render_latest();
			self::render_links();
			?>
			<h2><?php esc_html_e( 'حالة النظام', 'deco-store-core' ); ?></h2>
			<table class="widefat striped ds-status" role="table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'البند', 'deco-store-core' ); ?></th>
						<th scope="col"><?php esc_html_e( 'الحالة', 'deco-store-core' ); ?></th>
						<th scope="col"><?php esc_html_e( 'التفاصيل', 'deco-store-core' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $checks as $check ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( $check['label'] ); ?></th>
						<td><span class="ds-badge ds-badge--<?php echo esc_attr( $check['status'] ); ?>"><?php echo esc_html( $labels[ $check['status'] ] ); ?></span></td>
						<td><?php echo esc_html( $check['message'] ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Today's figures (Phase 8).
	 *
	 * @return void
	 */
	private static function render_today() {
		$today   = wp_date( 'Y-m-d' );
		$f       = ReportsPage::figures(
			array(
				'from' => $today,
				'to'   => $today,
				'days' => 1,
			),
			false
		);
		$on_hold = count(
			wc_get_orders(
				array(
					'status' => 'on-hold',
					'limit'  => 500,
					'return' => 'ids',
				)
			)
		);
		$tiles   = array(
			array( __( 'طلبات اليوم', 'deco-store-core' ), number_format_i18n( $f['totals']['orders'] ), ReportsPage::url_for( 'sales', 'today' ) ),
			array( __( 'إيرادات اليوم', 'deco-store-core' ), ReportsPage::money( $f['totals']['revenue'] ), ReportsPage::url_for( 'sales', 'today' ) ),
			array( __( 'بانتظار التأكيد (معلّق)', 'deco-store-core' ), number_format_i18n( $on_hold ), self::orders_url( 'wc-on-hold' ) ),
		);
		echo '<h2>' . esc_html__( 'اليوم', 'deco-store-core' ) . '</h2><div class="ds-tiles">';
		foreach ( $tiles as $t ) {
			echo '<a class="ds-tile" href="' . esc_url( $t[2] ) . '"><span class="ds-tile__n">' . esc_html( $t[1] ) . '</span><span class="ds-tile__l">' . esc_html( $t[0] ) . '</span></a>';
		}
		echo '</div>';
	}

	/**
	 * WooCommerce orders list URL (either storage).
	 *
	 * @param string $status Status filter ('' = all).
	 * @return string
	 */
	private static function orders_url( $status = '' ) {
		$hpos = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
		$url  = $hpos ? admin_url( 'admin.php?page=wc-orders' ) : admin_url( 'edit.php?post_type=shop_order' );
		if ( '' !== $status ) {
			$url = add_query_arg( $hpos ? 'status' : 'post_status', $status, $url );
		}
		return $url;
	}

	/**
	 * Latest orders.
	 *
	 * @return void
	 */
	private static function render_latest() {
		$orders = wc_get_orders(
			array(
				'limit'   => 10,
				'orderby' => 'date',
				'order'   => 'DESC',
				'type'    => 'shop_order',
			)
		);
		echo '<h2>' . esc_html__( 'آخر الطلبات', 'deco-store-core' ) . '</h2>';
		if ( ! $orders ) {
			echo '<p>' . esc_html__( 'لا توجد طلبات بعد.', 'deco-store-core' ) . '</p>';
			return;
		}
		echo '<div class="ds-table-wrap"><table class="widefat striped ds-latest"><thead><tr><th scope="col">' . esc_html__( 'الطلب', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'التاريخ', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'الحالة', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'الولاية', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'المبلغ', 'deco-store-core' ) . '</th></tr></thead><tbody>';
		foreach ( $orders as $o ) {
			$delivery = json_decode( (string) $o->get_meta( '_ds_delivery_snapshot' ), true );
			$created  = $o->get_date_created();
			echo '<tr><td><a href="' . esc_url( $o->get_edit_order_url() ) . '">#' . esc_html( $o->get_order_number() ) . '</a></td><td>' . esc_html( $created ? wp_date( 'Y-m-d H:i', $created->getTimestamp() ) : '' ) . '</td><td>' . esc_html( wc_get_order_status_name( $o->get_status() ) ) . '</td><td>' . esc_html( is_array( $delivery ) && ! empty( $delivery['wilaya'] ) ? $delivery['wilaya'] : '—' ) . '</td><td>' . wp_kses_post( wc_price( $o->get_total(), array( 'currency' => $o->get_currency() ) ) ) . '</td></tr>';
		}
		echo '</tbody></table></div><p><a href="' . esc_url( self::orders_url() ) . '">' . esc_html__( 'كل الطلبات', 'deco-store-core' ) . '</a></p>';
	}

	/**
	 * Quick links (only screens the user may open).
	 *
	 * @return void
	 */
	private static function render_links() {
		$links = array(
			array( Capabilities::VIEW_REPORTS, 'deco-store-reports', __( 'التقارير', 'deco-store-core' ) ),
			array( Capabilities::MANAGE_INVENTORY, 'deco-store-inventory', __( 'المخزون', 'deco-store-core' ) ),
			array( Capabilities::MANAGE_OFFERS, 'deco-store-offers', __( 'العروض', 'deco-store-core' ) ),
			array( Capabilities::MANAGE_DELIVERY, 'deco-store-delivery', __( 'التوصيل', 'deco-store-core' ) ),
			array( Capabilities::MANAGE_FORMS, 'deco-store-forms', __( 'النماذج', 'deco-store-core' ) ),
			array( Capabilities::MANAGE_SUPPLIERS, 'deco-store-suppliers', __( 'الموردون', 'deco-store-core' ) ),
		);
		echo '<h2>' . esc_html__( 'روابط سريعة', 'deco-store-core' ) . '</h2><p class="ds-actions">';
		foreach ( $links as $l ) {
			if ( current_user_can( $l[0] ) ) {
				echo '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=' . $l[1] ) ) . '">' . esc_html( $l[2] ) . '</a>';
			}
		}
		echo '<a class="button" href="' . esc_url( admin_url( 'post-new.php?post_type=product' ) ) . '">' . esc_html__( '+ منتج جديد', 'deco-store-core' ) . '</a></p>';
	}
}
