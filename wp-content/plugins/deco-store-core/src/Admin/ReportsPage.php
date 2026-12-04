<?php
/**
 * Déco Store > Reports (`ds_view_reports`): sales, offers, delivery by
 * wilaya, stock and purchases, margin (`ds_view_costs` only: the tab, its
 * figures and its CSV are refused server-side without it). Period in the
 * store's time zone, optional comparison with the previous period of the
 * same length, CSV per table. Figures come from WooCommerce orders
 * (Reports/OrderRows) and are defined in Reports/Aggregator.
 *
 * @package DecoStore
 */

namespace DecoStore\Admin;

use DecoStore\Core\Capabilities;
use DecoStore\Delivery\DeliveryService;
use DecoStore\Delivery\Money;
use DecoStore\Inventory\PurchaseService;
use DecoStore\Inventory\SupplierRepository;
use DecoStore\Landing\TemplateRegistry;
use DecoStore\Reports\Aggregator;
use DecoStore\Reports\OrderRows;
use DecoStore\Reports\Range;

defined( 'ABSPATH' ) || exit;

/**
 * Reports admin.
 */
class ReportsPage {

	const SLUG = 'deco-store-reports';

	/**
	 * Hooks outside the page.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_post_ds_report_csv', array( __CLASS__, 'csv' ) );
	}

	/**
	 * Add the sub-menu.
	 *
	 * @param string $parent_slug Parent menu slug.
	 * @return void
	 */
	public static function register_menu( $parent_slug ) {
		$hook = add_submenu_page(
			$parent_slug,
			__( 'التقارير', 'deco-store-core' ),
			__( 'التقارير', 'deco-store-core' ),
			Capabilities::VIEW_REPORTS,
			self::SLUG,
			array( __CLASS__, 'render' )
		);
		if ( $hook ) {
			add_action( 'load-' . $hook, array( __CLASS__, 'guard' ) );
		}
	}

	/**
	 * Refuse the margin tab before any output (a real 403 response).
	 *
	 * @return void
	 */
	public static function guard() {
		$req = self::request();
		if ( 'margin' === $req['tab'] && ! current_user_can( Capabilities::VIEW_COSTS ) ) {
			wp_die( esc_html__( 'ليست لديك صلاحية عرض التكاليف والهوامش.', 'deco-store-core' ), '', array( 'response' => 403 ) );
		}
	}

	/**
	 * Tabs the current user may open.
	 *
	 * @return array<string,string>
	 */
	public static function tabs() {
		$tabs = array(
			'sales'    => __( 'المبيعات', 'deco-store-core' ),
			'offers'   => __( 'العروض', 'deco-store-core' ),
			'delivery' => __( 'التوصيل والولايات', 'deco-store-core' ),
			'stock'    => __( 'المخزون والمشتريات', 'deco-store-core' ),
		);
		if ( current_user_can( Capabilities::VIEW_COSTS ) ) {
			$tabs['margin'] = __( 'الهامش', 'deco-store-core' );
		}
		return $tabs;
	}

	/**
	 * Request parameters.
	 *
	 * @return array{tab:string,range:array,compare:bool}
	 */
	private static function request() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only filters (the CSV action checks its own nonce).
		$tab     = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'sales';
		$range   = Range::resolve(
			isset( $_GET['preset'] ) ? sanitize_key( wp_unslash( $_GET['preset'] ) ) : '30d',
			isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '',
			isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '',
			wp_date( 'Y-m-d' )
		);
		$compare = ! empty( $_GET['compare'] );
		// phpcs:enable
		return array(
			'tab'     => $tab,
			'range'   => $range,
			'compare' => $compare,
		);
	}

	/**
	 * Money for display.
	 *
	 * @param int $minor Minor units.
	 * @return string
	 */
	public static function money( $minor ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( Money::to_decimal( (int) $minor, DeliveryService::decimals() ) ) ), ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Basis points as a percentage.
	 *
	 * @param int|null $bp Basis points.
	 * @return string
	 */
	public static function pct( $bp ) {
		return null === $bp ? '—' : number_format_i18n( $bp / 100, 1 ) . '%';
	}

	/**
	 * Figures for a range.
	 *
	 * @param array $range Range.
	 * @param bool  $daily Fill the daily series.
	 * @return array Aggregator result + truncated.
	 */
	public static function figures( array $range, $daily = true ) {
		$costs            = current_user_can( Capabilities::VIEW_COSTS );
		$data             = OrderRows::get( $range['from'], $range['to'], $costs );
		$sets             = apply_filters( 'ds_core_report_statuses', Aggregator::default_statuses() );
		$out              = Aggregator::run( $data['rows'], is_array( $sets ) ? $sets : Aggregator::default_statuses(), $costs, $daily ? Range::days( $range['from'], $range['to'] ) : array() );
		$out['truncated'] = $data['truncated'];
		return $out;
	}

	/**
	 * Template labels (with the cases that are not a landing template).
	 *
	 * @return array<string,string>
	 */
	private static function template_labels() {
		$out = array();
		foreach ( TemplateRegistry::labels() as $id => $l ) {
			$out[ $id ] = $l[0];
		}
		$out[''] = __( 'صفحة المنتج العادية أو غير مسجَّل', 'deco-store-core' );
		return $out;
	}

	/**
	 * Delivery method labels.
	 *
	 * @param string $method Method id.
	 * @return string
	 */
	private static function method_label( $method ) {
		$map = array(
			'home'   => __( 'التوصيل إلى المنزل', 'deco-store-core' ),
			'office' => __( 'الاستلام من المكتب', 'deco-store-core' ),
			''       => __( 'غير محدد', 'deco-store-core' ),
		);
		return isset( $map[ $method ] ) ? $map[ $method ] : $method;
	}

	/**
	 * URL of this screen with the current filters.
	 *
	 * @param array $req  Request.
	 * @param array $args Overrides.
	 * @return string
	 */
	private static function url( array $req, array $args = array() ) {
		$base = array(
			'page'   => self::SLUG,
			'tab'    => $req['tab'],
			'preset' => $req['range']['preset'],
		);
		if ( 'custom' === $req['range']['preset'] ) {
			$base['from'] = $req['range']['from'];
			$base['to']   = $req['range']['to'];
		}
		if ( $req['compare'] ) {
			$base['compare'] = 1;
		}
		return add_query_arg( array_merge( $base, $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Link to a report tab and preset (dashboard).
	 *
	 * @param string $tab    Tab.
	 * @param string $preset Preset.
	 * @return string
	 */
	public static function url_for( $tab, $preset ) {
		return add_query_arg(
			array(
				'page'   => self::SLUG,
				'tab'    => $tab,
				'preset' => $preset,
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * CSV link for a table.
	 *
	 * @param array  $req   Request.
	 * @param string $table Table id.
	 * @return string HTML.
	 */
	private static function csv_link( array $req, $table ) {
		$args = array(
			'action' => 'ds_report_csv',
			'table'  => $table,
			'preset' => $req['range']['preset'],
			'from'   => $req['range']['from'],
			'to'     => $req['range']['to'],
		);
		$url  = wp_nonce_url( add_query_arg( $args, admin_url( 'admin-post.php' ) ), 'ds_report_csv' );
		return '<a class="button button-small ds-csv" href="' . esc_url( $url ) . '">' . esc_html__( 'تصدير CSV', 'deco-store-core' ) . '</a>';
	}

	/**
	 * The page.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) {
			wp_die( esc_html__( 'ليست لديك صلاحية عرض التقارير.', 'deco-store-core' ), '', array( 'response' => 403 ) );
		}
		$req  = self::request();
		$tabs = self::tabs();
		if ( 'margin' === $req['tab'] && ! isset( $tabs['margin'] ) ) {
			wp_die( esc_html__( 'ليست لديك صلاحية عرض التكاليف والهوامش.', 'deco-store-core' ), '', array( 'response' => 403 ) );
		}
		$req['tab'] = isset( $tabs[ $req['tab'] ] ) ? $req['tab'] : 'sales';
		$range      = $req['range'];
		echo '<div class="wrap ds-admin ds-reports">';
		echo '<h1>' . esc_html__( 'Déco Store — التقارير', 'deco-store-core' ) . '</h1>';
		self::render_filters( $req );
		if ( 'bad_dates' === $range['error'] ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'تواريخ الفترة المخصصة غير صالحة؛ تُعرض آخر 30 يوماً.', 'deco-store-core' ) . '</p></div>';
		} elseif ( 'too_long' === $range['error'] ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'الفترة القصوى سنة واحدة؛ قُصِّرت الفترة.', 'deco-store-core' ) . '</p></div>';
		}
		echo '<nav class="nav-tab-wrapper" aria-label="' . esc_attr__( 'أقسام التقارير', 'deco-store-core' ) . '">';
		foreach ( $tabs as $key => $label ) {
			echo '<a class="nav-tab' . ( $key === $req['tab'] ? ' nav-tab-active' : '' ) . '" href="' . esc_url( self::url( $req, array( 'tab' => $key ) ) ) . '"' . ( $key === $req['tab'] ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>';
		}
		echo '</nav>';
		/* translators: 1: start date, 2: end date, 3: number of days. */
		echo '<p class="ds-period">' . esc_html( sprintf( __( 'الفترة: من %1$s إلى %2$s (%3$d يوم) — حسب توقيت المتجر', 'deco-store-core' ), $range['from'], $range['to'], $range['days'] ) ) . '</p>';
		if ( 'stock' === $req['tab'] ) {
			self::render_stock( $req );
			echo '</div>';
			return;
		}
		$f    = self::figures( $range );
		$prev = $req['compare'] ? self::figures( Range::previous( $range ), false ) : null;
		if ( $f['truncated'] ) {
			/* translators: %d: maximum number of orders. */
			echo '<div class="notice notice-warning inline"><p>' . esc_html( sprintf( __( 'الفترة تحتوي على أكثر من %d طلب؛ اختر فترة أقصر للحصول على أرقام كاملة.', 'deco-store-core' ), OrderRows::MAX_ORDERS ) ) . '</p></div>';
		}
		switch ( $req['tab'] ) {
			case 'offers':
				self::render_offers( $req, $f, $prev );
				break;
			case 'delivery':
				self::render_delivery( $req, $f, $prev );
				break;
			case 'margin':
				self::render_margin( $req, $f, $prev );
				break;
			default:
				self::render_sales( $req, $f, $prev );
		}
		echo '</div>';
	}

	/**
	 * Period form.
	 *
	 * @param array $req Request.
	 * @return void
	 */
	private static function render_filters( array $req ) {
		$range = $req['range'];
		echo '<form method="get" class="ds-report-filters"><input type="hidden" name="page" value="' . esc_attr( self::SLUG ) . '"><input type="hidden" name="tab" value="' . esc_attr( $req['tab'] ) . '">';
		echo '<label>' . esc_html__( 'الفترة', 'deco-store-core' ) . ' <select name="preset" id="ds-r-preset">';
		foreach ( Range::presets() as $id => $label ) {
			echo '<option value="' . esc_attr( $id ) . '"' . selected( $range['preset'], $id, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></label> ';
		echo '<label>' . esc_html__( 'من', 'deco-store-core' ) . ' <input type="date" name="from" id="ds-r-from" value="' . esc_attr( $range['from'] ) . '"></label> ';
		echo '<label>' . esc_html__( 'إلى', 'deco-store-core' ) . ' <input type="date" name="to" id="ds-r-to" value="' . esc_attr( $range['to'] ) . '"></label> ';
		echo '<label><input type="checkbox" name="compare" value="1"' . checked( $req['compare'], true, false ) . '> ' . esc_html__( 'مقارنة بالفترة السابقة', 'deco-store-core' ) . '</label> ';
		echo '<button class="button button-primary">' . esc_html__( 'عرض', 'deco-store-core' ) . '</button></form>';
		// Typing a date switches the period to "custom" (works without JavaScript: the dates are only used with "custom").
		echo '<script>document.querySelectorAll("#ds-r-from,#ds-r-to").forEach(function(i){i.addEventListener("change",function(){document.getElementById("ds-r-preset").value="custom";});});</script>';
	}

	/**
	 * Stat tiles.
	 *
	 * @param array $tiles List of [label, value text, current int, previous int|null, higher is better].
	 * @return void
	 */
	private static function tiles( array $tiles ) {
		echo '<div class="ds-tiles ds-report-tiles">';
		foreach ( $tiles as $t ) {
			echo '<div class="ds-tile"><span class="ds-tile__n">' . esc_html( $t[1] ) . '</span><span class="ds-tile__l">' . esc_html( $t[0] ) . '</span>';
			if ( null !== $t[3] ) {
				$bp = Aggregator::change_bp( $t[2], $t[3] );
				if ( null === $bp ) {
					echo '<span class="ds-tile__d">' . esc_html__( 'لا توجد بيانات للمقارنة', 'deco-store-core' ) . '</span>';
				} else {
					$good  = 0 === $bp ? 'flat' : ( ( $bp > 0 ) === $t[4] ? 'up' : 'down' );
					$arrow = $bp > 0 ? '▲' : ( $bp < 0 ? '▼' : '■' );
					/* translators: %s: change in percent. */
					echo '<span class="ds-tile__d ds-tile__d--' . esc_attr( $good ) . '">' . esc_html( $arrow . ' ' . sprintf( __( '%s مقارنة بالفترة السابقة', 'deco-store-core' ), ( $bp > 0 ? '+' : '' ) . self::pct( $bp ) ) ) . '</span>';
				}
			}
			echo '</div>';
		}
		echo '</div>';
	}

	/**
	 * Sales tab.
	 *
	 * @param array      $req  Request.
	 * @param array      $f    Figures.
	 * @param array|null $prev Previous period figures.
	 * @return void
	 */
	private static function render_sales( array $req, array $f, $prev ) {
		$t = $f['totals'];
		$p = $prev ? $prev['totals'] : null;
		self::tiles(
			array(
				array( __( 'الطلبات', 'deco-store-core' ), number_format_i18n( $t['orders'] ), $t['orders'], $p ? $p['orders'] : null, true ),
				array( __( 'الإيرادات (مع التوصيل)', 'deco-store-core' ), self::money( $t['revenue'] ), $t['revenue'], $p ? $p['revenue'] : null, true ),
				array( __( 'مبيعات المنتجات', 'deco-store-core' ), self::money( $t['products'] ), $t['products'], $p ? $p['products'] : null, true ),
				array( __( 'متوسط قيمة الطلب', 'deco-store-core' ), self::money( $t['aov'] ), $t['aov'], $p ? $p['aov'] : null, true ),
				array( __( 'القطع المباعة', 'deco-store-core' ), number_format_i18n( $t['items'] ), $t['items'], $p ? $p['items'] : null, true ),
				array( __( 'نسبة الإلغاء', 'deco-store-core' ), self::pct( $t['cancel_bp'] ), $t['cancel_bp'], $p ? $p['cancel_bp'] : null, false ),
			)
		);
		if ( ! $t['orders'] && ! $t['cancelled'] ) {
			echo '<p class="ds-empty">' . esc_html__( 'لا توجد طلبات في هذه الفترة.', 'deco-store-core' ) . '</p>';
		}
		$orders  = array();
		$revenue = array();
		foreach ( $f['daily'] as $day => $v ) {
			$orders[ $day ]  = $v['orders'];
			$revenue[ $day ] = $v['revenue'];
		}
		echo '<div class="ds-charts">';
		echo Chart::columns( 'ds-ch-orders', __( 'عدد الطلبات في اليوم', 'deco-store-core' ), $orders, 'number_format_i18n' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Chart.
		echo Chart::columns( 'ds-ch-revenue', __( 'الإيرادات في اليوم', 'deco-store-core' ), $revenue, array( __CLASS__, 'money' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Chart.
		echo '</div>';
		echo '<p>' . self::csv_link( $req, 'daily' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in csv_link().

		$products = array_slice( Aggregator::sort_desc( $f['products'], 'revenue' ), 0, 20, true );
		echo '<section class="ds-card ds-report-card"><h2>' . esc_html__( 'المنتجات الأكثر مبيعاً', 'deco-store-core' ) . ' ' . self::csv_link( $req, 'products' ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in csv_link().
		if ( $products ) {
			$max = max( array_column( $products, 'revenue' ) );
			echo '<div class="ds-table-wrap"><table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'المنتج', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'الكمية', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'الطلبات', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'المبيعات (بعد الخصم)', 'deco-store-core' ) . '</th></tr></thead><tbody>';
			foreach ( $products as $key => $row ) {
				list( $pid ) = explode( ':', $key );
				$link        = get_edit_post_link( (int) $pid );
				echo '<tr><td>' . ( $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $row['name'] ) . '</a>' : esc_html( $row['name'] ) ) . '</td><td>' . esc_html( number_format_i18n( $row['qty'] ) ) . '</td><td>' . esc_html( number_format_i18n( $row['orders'] ) ) . '</td><td>' . Chart::cell_bar( $row['revenue'], $max ) . esc_html( self::money( $row['revenue'] ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cell_bar() escapes.
			}
			echo '</tbody></table></div>';
		} else {
			echo '<p>' . esc_html__( 'لا توجد مبيعات.', 'deco-store-core' ) . '</p>';
		}
		echo '</section>';

		echo '<div class="ds-columns">';
		echo '<section class="ds-card ds-report-card"><h2>' . esc_html__( 'حسب قالب صفحة الهبوط', 'deco-store-core' ) . '</h2>';
		$labels = self::template_labels();
		echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'القالب وقت الطلب', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'الطلبات', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'الحصة', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'الإيرادات', 'deco-store-core' ) . '</th></tr></thead><tbody>';
		foreach ( Aggregator::sort_desc( $f['templates'], 'orders' ) as $tpl => $row ) {
			echo '<tr><td>' . esc_html( isset( $labels[ $tpl ] ) ? $labels[ $tpl ] : $tpl ) . '</td><td>' . esc_html( number_format_i18n( $row['orders'] ) ) . '</td><td>' . esc_html( self::pct( Aggregator::div( $row['orders'] * 10000, max( 1, $t['orders'] ) ) ) ) . '</td><td>' . esc_html( self::money( $row['revenue'] ) ) . '</td></tr>';
		}
		echo '</tbody></table></section>';
		echo '<section class="ds-card ds-report-card"><h2>' . esc_html__( 'حسب حالة الطلب', 'deco-store-core' ) . '</h2><table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'الحالة', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'الطلبات', 'deco-store-core' ) . '</th></tr></thead><tbody>';
		ksort( $f['statuses'] );
		foreach ( $f['statuses'] as $status => $n ) {
			echo '<tr><td>' . esc_html( wc_get_order_status_name( $status ) ) . '</td><td>' . esc_html( number_format_i18n( $n ) ) . '</td></tr>';
		}
		echo '</tbody></table><p class="description">' . esc_html__( 'تُحتسب في الأرقام: قيد المعالجة، معلّق، مكتمل. الملغاة والفاشلة والمسترجعة تدخل في نسبة الإلغاء فقط.', 'deco-store-core' ) . '</p></section></div>';
	}

	/**
	 * Offers tab.
	 *
	 * @param array      $req  Request.
	 * @param array      $f    Figures.
	 * @param array|null $prev Previous period figures.
	 * @return void
	 */
	private static function render_offers( array $req, array $f, $prev ) {
		$t        = $f['totals'];
		$with     = 0;
		$by_offer = Aggregator::sort_desc( $f['offers'], 'orders' );
		foreach ( $by_offer as $o ) {
			$with = max( $with, $o['orders'] );
		}
		self::tiles(
			array(
				array( __( 'إجمالي الخصومات الممنوحة', 'deco-store-core' ), self::money( $t['discounts'] ), $t['discounts'], $prev ? $prev['totals']['discounts'] : null, false ),
				array( __( 'عروض مستعملة', 'deco-store-core' ), number_format_i18n( count( $by_offer ) ), count( $by_offer ), $prev ? count( $prev['offers'] ) : null, true ),
			)
		);
		echo '<section class="ds-card ds-report-card"><h2>' . esc_html__( 'أداء العروض', 'deco-store-core' ) . ' ' . self::csv_link( $req, 'offers' ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in csv_link().
		if ( ! $by_offer ) {
			echo '<p>' . esc_html__( 'لم يُطبَّق أي عرض في هذه الفترة.', 'deco-store-core' ) . '</p></section>';
			return;
		}
		echo '<div class="ds-table-wrap"><table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'العرض', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'الطلبات', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'من كل الطلبات', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'إيرادات هذه الطلبات', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'خصومات هذه الطلبات', 'deco-store-core' ) . '</th></tr></thead><tbody>';
		foreach ( $by_offer as $id => $o ) {
			echo '<tr><td>' . esc_html( $o['label'] ) . ' <small>#' . esc_html( (string) $id ) . '</small></td><td>' . Chart::cell_bar( $o['orders'], $with ) . esc_html( number_format_i18n( $o['orders'] ) ) . '</td><td>' . esc_html( self::pct( Aggregator::div( $o['orders'] * 10000, max( 1, $t['orders'] ) ) ) ) . '</td><td>' . esc_html( self::money( $o['revenue'] ) ) . '</td><td>' . esc_html( self::money( $o['discount'] ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cell_bar() escapes.
		}
		echo '</tbody></table></div><p class="description">' . esc_html__( 'خصومات الطلب الواحد تُنسب كاملة لكل عرض طُبِّق عليه، لذا قد يتجاوز مجموع العمود إجمالي الخصومات.', 'deco-store-core' ) . '</p></section>';
	}

	/**
	 * Delivery tab.
	 *
	 * @param array      $req  Request.
	 * @param array      $f    Figures.
	 * @param array|null $prev Previous period figures.
	 * @return void
	 */
	private static function render_delivery( array $req, array $f, $prev ) {
		$t = $f['totals'];
		self::tiles(
			array(
				array( __( 'رسوم التوصيل المحصّلة', 'deco-store-core' ), self::money( $t['shipping'] ), $t['shipping'], $prev ? $prev['totals']['shipping'] : null, true ),
				array( __( 'ولايات لها طلبات', 'deco-store-core' ), number_format_i18n( count( array_filter( array_column( $f['wilayas'], 'orders' ) ) ) ), 0, null, true ),
				array( __( 'طلبات ملغاة', 'deco-store-core' ), number_format_i18n( $t['cancelled'] ), $t['cancelled'], $prev ? $prev['totals']['cancelled'] : null, false ),
			)
		);
		$wilayas = Aggregator::sort_desc( $f['wilayas'], 'orders' );
		echo '<section class="ds-card ds-report-card"><h2>' . esc_html__( 'حسب الولاية', 'deco-store-core' ) . ' ' . self::csv_link( $req, 'wilayas' ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in csv_link().
		if ( ! $wilayas ) {
			echo '<p>' . esc_html__( 'لا توجد طلبات في هذه الفترة.', 'deco-store-core' ) . '</p></section>';
			return;
		}
		$max = max( array_column( $wilayas, 'orders' ) );
		echo '<div class="ds-table-wrap"><table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'الولاية', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'الطلبات', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'الإيرادات', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'رسوم التوصيل', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'ملغاة', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'نسبة الإلغاء', 'deco-store-core' ) . '</th></tr></thead><tbody>';
		foreach ( $wilayas as $w ) {
			$label = '' !== $w['label'] ? $w['label'] : __( 'غير محددة (طلب من خارج صفحات المنتج)', 'deco-store-core' );
			echo '<tr><td>' . esc_html( $label ) . '</td><td>' . Chart::cell_bar( $w['orders'], $max ) . esc_html( number_format_i18n( $w['orders'] ) ) . '</td><td>' . esc_html( self::money( $w['revenue'] ) ) . '</td><td>' . esc_html( self::money( $w['shipping'] ) ) . '</td><td>' . esc_html( number_format_i18n( $w['cancelled'] ) ) . '</td><td>' . esc_html( self::pct( Aggregator::div( $w['cancelled'] * 10000, max( 1, $w['orders'] + $w['cancelled'] ) ) ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cell_bar() escapes.
		}
		echo '</tbody></table></div></section>';
		echo '<section class="ds-card ds-report-card"><h2>' . esc_html__( 'حسب طريقة التوصيل', 'deco-store-core' ) . '</h2><table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'الطريقة', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'الطلبات', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'رسوم التوصيل', 'deco-store-core' ) . '</th></tr></thead><tbody>';
		foreach ( Aggregator::sort_desc( $f['methods'], 'orders' ) as $m => $row ) {
			echo '<tr><td>' . esc_html( self::method_label( (string) $m ) ) . '</td><td>' . esc_html( number_format_i18n( $row['orders'] ) ) . '</td><td>' . esc_html( self::money( $row['shipping'] ) ) . '</td></tr>';
		}
		echo '</tbody></table><p class="description">' . esc_html__( 'الطلبات المرفوضة عند التسليم تظهر هنا كطلبات ملغاة عندما تُلغى في WooCommerce (لا توجد حالة خاصة بالرفض بعد، القرار Q16).', 'deco-store-core' ) . '</p></section>';
	}

	/**
	 * Stock and purchases tab (current state + purchases of the period).
	 *
	 * @param array $req Request.
	 * @return void
	 */
	private static function render_stock( array $req ) {
		$c     = InventoryPage::counts();
		$units = 0;
		foreach ( wc_get_products(
			array(
				'limit'        => 2000,
				'type'         => array( 'simple', 'variation' ),
				'status'       => array( 'publish', 'private' ),
				'manage_stock' => true,
			)
		) as $p ) {
			$units += max( 0, (int) $p->get_stock_quantity() );
		}
		self::tiles(
			array(
				array( __( 'القطع في المخزون الآن', 'deco-store-core' ), number_format_i18n( $units ), 0, null, true ),
				array( __( 'مخزون منخفض', 'deco-store-core' ), number_format_i18n( $c['low'] ), 0, null, false ),
				array( __( 'سطور بانتظار الشراء', 'deco-store-core' ), number_format_i18n( $c['waiting'] ), 0, null, false ),
				array( __( 'منتجات غير متوفرة', 'deco-store-core' ), number_format_i18n( $c['unavailable'] ), 0, null, false ),
			)
		);
		if ( current_user_can( Capabilities::MANAGE_INVENTORY ) ) {
			echo '<p><a href="' . esc_url( InventoryPage::url() ) . '">' . esc_html__( 'فتح شاشة المخزون', 'deco-store-core' ) . '</a></p>';
		}
		echo '<section class="ds-card ds-report-card"><h2>' . esc_html__( 'المشتريات في الفترة', 'deco-store-core' ) . '</h2>';
		$sum = PurchaseService::summary_by_supplier( $req['range']['from'], $req['range']['to'] );
		if ( ! $sum ) {
			echo '<p>' . esc_html__( 'لا توجد مشتريات في هذه الفترة.', 'deco-store-core' ) . '</p></section>';
			return;
		}
		$names = current_user_can( Capabilities::MANAGE_SUPPLIERS );
		$costs = current_user_can( Capabilities::VIEW_COSTS );
		if ( ! $names ) {
			$all = array(
				'lines'    => 0,
				'qty'      => 0,
				'received' => 0,
				'amount'   => 0,
				'unknown'  => 0,
			);
			foreach ( $sum as $row ) {
				foreach ( $all as $k => $v ) {
					$all[ $k ] = $v + $row[ $k ];
				}
			}
			$sum = array( 0 => $all );
		}
		echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'المورد', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'سطور الشراء', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'الكمية المطلوبة', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'المستلمة', 'deco-store-core' ) . '</th>' . ( $costs ? '<th scope="col">' . esc_html__( 'المبلغ (السطور ذات السعر)', 'deco-store-core' ) . '</th>' : '' ) . '</tr></thead><tbody>';
		foreach ( $sum as $sid => $row ) {
			$s = $names && $sid ? SupplierRepository::get( $sid ) : null;
			echo '<tr><td>' . esc_html( $names ? ( $s ? $s['name'] : '—' ) : __( 'كل الموردين', 'deco-store-core' ) ) . '</td><td>' . esc_html( number_format_i18n( $row['lines'] ) ) . '</td><td>' . esc_html( number_format_i18n( $row['qty'] ) ) . '</td><td>' . esc_html( number_format_i18n( $row['received'] ) ) . '</td>';
			if ( $costs ) {
				/* translators: %d: number of lines without a price. */
				echo '<td>' . esc_html( self::money( $row['amount'] ) ) . ( $row['unknown'] ? ' <small>' . esc_html( sprintf( __( '(%d سطر بلا سعر)', 'deco-store-core' ), $row['unknown'] ) ) . '</small>' : '' ) . '</td>';
			}
			echo '</tr>';
		}
		echo '</tbody></table></section>';
	}

	/**
	 * Margin tab (cost capability).
	 *
	 * @param array      $req  Request.
	 * @param array      $f    Figures.
	 * @param array|null $prev Previous period figures.
	 * @return void
	 */
	private static function render_margin( array $req, array $f, $prev ) {
		$m = $f['margin'];
		$p = $prev ? $prev['margin'] : null;
		self::tiles(
			array(
				array( __( 'صافي الهامش', 'deco-store-core' ), self::money( $m['margin'] ), $m['margin'], $p ? $p['margin'] : null, true ),
				array( __( 'نسبة الهامش (سطور معروفة التكلفة)', 'deco-store-core' ), self::pct( $m['margin_bp'] ), (int) $m['margin_bp'], $p ? (int) $p['margin_bp'] : null, true ),
				array( __( 'مبيعات معروفة التكلفة', 'deco-store-core' ), self::money( $m['revenue_known'] ), $m['revenue_known'], $p ? $p['revenue_known'] : null, true ),
				array( __( 'تكلفة البضاعة المباعة', 'deco-store-core' ), self::money( $m['cost'] ), $m['cost'], $p ? $p['cost'] : null, false ),
			)
		);
		echo '<section class="ds-card ds-report-card"><h2>' . esc_html__( 'من هامش السطور إلى صافي الهامش', 'deco-store-core' ) . '</h2><table class="widefat"><tbody>';
		echo '<tr><th scope="row">' . esc_html__( 'هامش السطور (المبيعات − التكلفة)', 'deco-store-core' ) . '</th><td>' . esc_html( self::money( $m['lines_margin'] ) ) . '</td></tr>';
		echo '<tr><th scope="row">' . esc_html__( 'خصومات على مستوى الطلب', 'deco-store-core' ) . '</th><td>− ' . esc_html( self::money( $m['order_discounts'] ) ) . '</td></tr>';
		echo '<tr><th scope="row">' . esc_html__( 'مبالغ مسترجعة', 'deco-store-core' ) . '</th><td>− ' . esc_html( self::money( $m['refunds'] ) ) . '</td></tr>';
		echo '<tr><th scope="row"><strong>' . esc_html__( 'صافي الهامش', 'deco-store-core' ) . '</strong></th><td><strong>' . esc_html( self::money( $m['margin'] ) ) . '</strong></td></tr></tbody></table>';
		echo '<p class="description">' . esc_html__( 'التكلفة هي سعر الشراء المحفوظ مع كل سطر وقت الطلب. لا تدخل تكلفة التوصيل في الحساب. الهدايا تظهر بهامش سالب (تكلفتها).', 'deco-store-core' ) . '</p>';
		if ( $m['unknown_lines'] ) {
			/* translators: 1: number of lines, 2: amount. */
			echo '<div class="notice notice-warning inline"><p>' . esc_html( sprintf( __( '%1$d سطر بلا سعر شراء (مبيعاتها %2$s) لم تدخل في الهامش. أضف سعر الشراء في شاشة المنتج؛ الطلبات القديمة تبقى كما هي.', 'deco-store-core' ), $m['unknown_lines'], self::money( $m['unknown_revenue'] ) ) ) . '</p></div>';
		}
		echo '</section>';
		$products = Aggregator::sort_desc( $m['products'], 'margin' );
		echo '<section class="ds-card ds-report-card"><h2>' . esc_html__( 'الهامش حسب المنتج', 'deco-store-core' ) . ' ' . self::csv_link( $req, 'margin' ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in csv_link().
		if ( ! $products ) {
			echo '<p>' . esc_html__( 'لا توجد مبيعات.', 'deco-store-core' ) . '</p></section>';
			return;
		}
		echo '<div class="ds-table-wrap"><table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'المنتج', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'الكمية', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'المبيعات', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'التكلفة', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'الهامش', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'النسبة', 'deco-store-core' ) . '</th></tr></thead><tbody>';
		foreach ( $products as $row ) {
			$neg = $row['margin'] < 0;
			echo '<tr><td>' . esc_html( $row['name'] ) . ( $row['unknown_qty'] ? ' <small>' . esc_html( sprintf( /* translators: %d: quantity. */ __( '+%d بلا سعر شراء', 'deco-store-core' ), $row['unknown_qty'] ) ) . '</small>' : '' ) . '</td><td>' . esc_html( number_format_i18n( $row['qty'] ) ) . '</td><td>' . esc_html( self::money( $row['revenue'] ) ) . '</td><td>' . esc_html( self::money( $row['cost'] ) ) . '</td><td' . ( $neg ? ' class="ds-neg"' : '' ) . '>' . ( $neg ? '⚠ ' : '' ) . esc_html( self::money( $row['margin'] ) ) . '</td><td>' . esc_html( $row['revenue'] > 0 ? self::pct( Aggregator::div( $row['margin'] * 10000, $row['revenue'] ) ) : '—' ) . '</td></tr>';
		}
		echo '</tbody></table></div></section>';
	}

	/**
	 * CSV download for one table.
	 *
	 * @return void
	 */
	public static function csv() {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) {
			wp_die( esc_html__( 'ليست لديك صلاحية عرض التقارير.', 'deco-store-core' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'ds_report_csv' );
		$req   = self::request();
		$table = isset( $_GET['table'] ) ? sanitize_key( wp_unslash( $_GET['table'] ) ) : '';
		if ( 'margin' === $table && ! current_user_can( Capabilities::VIEW_COSTS ) ) {
			wp_die( esc_html__( 'ليست لديك صلاحية عرض التكاليف والهوامش.', 'deco-store-core' ), '', array( 'response' => 403 ) );
		}
		$f    = self::figures( $req['range'] );
		$d    = DeliveryService::decimals();
		$amt  = static function ( $minor ) use ( $d ) {
			return Money::to_decimal( (int) $minor, $d );
		};
		$name = 'ds-report-' . $table . '-' . $req['range']['from'] . '_' . $req['range']['to'] . '.csv';
		switch ( $table ) {
			case 'daily':
				$rows = array();
				foreach ( $f['daily'] as $day => $v ) {
					$rows[] = array( $day, $v['orders'], $amt( $v['revenue'] ) );
				}
				Csv::send( $name, array( 'date', 'orders', 'revenue' ), $rows );
				break;
			case 'products':
				$rows = array();
				foreach ( Aggregator::sort_desc( $f['products'], 'revenue' ) as $key => $r ) {
					list( $pid, $vid ) = explode( ':', $key );
					$rows[]            = array( $pid, $vid, $r['name'], $r['qty'], $r['orders'], $amt( $r['revenue'] ) );
				}
				Csv::send( $name, array( 'product_id', 'variation_id', 'product', 'qty', 'orders', 'sales' ), $rows );
				break;
			case 'offers':
				$rows = array();
				foreach ( Aggregator::sort_desc( $f['offers'], 'orders' ) as $id => $r ) {
					$rows[] = array( $id, $r['label'], $r['orders'], $amt( $r['revenue'] ), $amt( $r['discount'] ) );
				}
				Csv::send( $name, array( 'offer_id', 'offer', 'orders', 'revenue', 'discounts' ), $rows );
				break;
			case 'wilayas':
				$rows = array();
				foreach ( Aggregator::sort_desc( $f['wilayas'], 'orders' ) as $id => $r ) {
					$rows[] = array( $id, $r['label'], $r['orders'], $amt( $r['revenue'] ), $amt( $r['shipping'] ), $r['cancelled'] );
				}
				Csv::send( $name, array( 'wilaya_id', 'wilaya', 'orders', 'revenue', 'delivery_fees', 'cancelled' ), $rows );
				break;
			case 'margin':
				$rows = array();
				foreach ( Aggregator::sort_desc( $f['margin']['products'], 'margin' ) as $key => $r ) {
					list( $pid, $vid ) = explode( ':', $key );
					$rows[]            = array( $pid, $vid, $r['name'], $r['qty'], $amt( $r['revenue'] ), $amt( $r['cost'] ), $amt( $r['margin'] ), $r['unknown_qty'] );
				}
				Csv::send( $name, array( 'product_id', 'variation_id', 'product', 'qty_with_cost', 'sales', 'cost', 'margin', 'qty_without_cost' ), $rows );
				break;
		}
		wp_die( esc_html__( 'جدول غير معروف.', 'deco-store-core' ), '', array( 'response' => 400 ) );
	}
}
