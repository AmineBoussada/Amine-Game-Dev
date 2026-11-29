<?php
/**
 * Déco Store > Inventory (`ds_manage_inventory`): availability and stock
 * quick edit, stock movement ledger (with CSV), low stock, lines waiting for
 * the supplier, and the ledger/stock reconciliation report.
 * No cost is shown here; supplier names only with `ds_manage_suppliers`.
 * Every write is POST + nonce + capability, then redirect.
 *
 * @package DecoStore
 */

namespace DecoStore\Admin;

use DecoStore\Core\Capabilities;
use DecoStore\Inventory\Availability;
use DecoStore\Inventory\AvailabilityService;
use DecoStore\Inventory\Ledger;
use DecoStore\Inventory\OrderHooks;
use DecoStore\Inventory\ProcurementState;
use DecoStore\Inventory\Reconciler;
use DecoStore\Inventory\SupplierRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Inventory admin.
 */
class InventoryPage {

	const SLUG     = 'deco-store-inventory';
	const NONCE    = 'ds_inventory';
	const PER_PAGE = 20;
	const MAX_QTY  = 999999;

	/**
	 * Hooks outside the page itself.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_post_ds_ledger_csv', array( __CLASS__, 'ledger_csv' ) );
	}

	/**
	 * Add the sub-menu and its POST handler.
	 *
	 * @param string $parent_slug Parent menu slug.
	 * @return void
	 */
	public static function register_menu( $parent_slug ) {
		$hook = add_submenu_page(
			$parent_slug,
			__( 'المخزون', 'deco-store-core' ),
			__( 'المخزون', 'deco-store-core' ),
			Capabilities::MANAGE_INVENTORY,
			self::SLUG,
			array( __CLASS__, 'render' )
		);
		if ( $hook ) {
			add_action( 'load-' . $hook, array( __CLASS__, 'handle_post' ) );
		}
	}

	/**
	 * Tabs.
	 *
	 * @return array<string,string>
	 */
	private static function tabs() {
		return array(
			'availability' => __( 'التوفر', 'deco-store-core' ),
			'ledger'       => __( 'سجل الحركة', 'deco-store-core' ),
			'low'          => __( 'مخزون منخفض', 'deco-store-core' ),
			'pending'      => __( 'بانتظار الشراء', 'deco-store-core' ),
			'tools'        => __( 'أدوات', 'deco-store-core' ),
		);
	}

	/**
	 * Page URL.
	 *
	 * @param array $args Query args.
	 * @return string
	 */
	public static function url( array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::SLUG ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Handle a POST, then redirect.
	 *
	 * @return void
	 */
	public static function handle_post() {
		if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Compared to a constant.
			return;
		}
		if ( ! current_user_can( Capabilities::MANAGE_INVENTORY ) ) {
			wp_die( esc_html__( 'ليست لديك صلاحية إدارة المخزون.', 'deco-store-core' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::NONCE );
		$action = isset( $_POST['ds_action'] ) ? sanitize_key( wp_unslash( $_POST['ds_action'] ) ) : '';
		$args   = array();
		if ( 'save_availability' === $action ) {
			$rows = isset( $_POST['rows'] ) && is_array( $_POST['rows'] ) ? wp_unslash( $_POST['rows'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is validated in save_rows().
			self::save_rows( $rows );
			$args = array(
				'tab'   => 'availability',
				'paged' => isset( $_POST['paged'] ) ? absint( $_POST['paged'] ) : 1,
				's'     => isset( $_POST['s'] ) ? sanitize_text_field( wp_unslash( $_POST['s'] ) ) : '',
			);
		} elseif ( 'cancel_lines' === $action ) {
			$items = isset( $_POST['items'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['items'] ) ) : array();
			$done  = 0;
			foreach ( $items as $item_id ) {
				$done += OrderHooks::set_status( $item_id, ProcurementState::CANCELLED ) ? 1 : 0;
			}
			/* translators: %d: number of lines. */
			Notices::add( 'inventory', $done ? 'success' : 'error', $done ? sprintf( __( 'تم إلغاء %d من سطور الشراء.', 'deco-store-core' ), $done ) : __( 'لم يُحدَّد أي سطر قابل للإلغاء.', 'deco-store-core' ) );
			$args = array( 'tab' => 'pending' );
		} elseif ( 'baseline' === $action ) {
			$n = self::baseline();
			/* translators: %d: number of items. */
			Notices::add( 'inventory', 'success', sprintf( __( 'تم تسجيل الرصيد الحالي كنقطة بداية لـ %d عنصر.', 'deco-store-core' ), $n ) );
			$args = array( 'tab' => 'tools' );
		}
		wp_safe_redirect( self::url( $args ) );
		exit;
	}

	/**
	 * Save availability rows; stock only when nobody changed it meanwhile.
	 *
	 * @param array $rows id => state, lead, stock, orig.
	 * @return void
	 */
	private static function save_rows( array $rows ) {
		$saved     = 0;
		$conflicts = array();
		$invalid   = array();
		foreach ( array_slice( $rows, 0, 200, true ) as $id => $row ) {
			$product = wc_get_product( absint( $id ) );
			if ( ! $product || ! is_array( $row ) || ! in_array( $product->get_type(), array( 'simple', 'variable', 'variation' ), true ) ) {
				continue;
			}
			$changed = false;
			$state   = isset( $row['state'] ) ? Availability::normalize( (string) $row['state'] ) : '';
			if ( '' === $state && ! $product->is_type( 'variation' ) && isset( $row['state'] ) ) {
				$state = Availability::IN_STOCK;
			}
			$lead         = isset( $row['lead'] ) ? (string) $row['lead'] : null;
			$lead_changed = null !== $lead && (string) $product->get_meta( Availability::META_LEAD, true, 'edit' ) !== \DecoStore\Core\Text::line( $lead, 120 );
			if ( AvailabilityService::own( $product ) !== $state || $lead_changed ) {
				AvailabilityService::apply( $product, $state, $lead );
				$product->save();
				$changed = true;
			}
			if ( isset( $row['stock'], $row['orig'] ) && $product->managing_stock() && $product->get_stock_managed_by_id() === $product->get_id() ) {
				$new  = trim( (string) $row['stock'] );
				$orig = (string) $row['orig'];
				if ( $new !== $orig ) {
					if ( ! preg_match( '/^-?\d{1,6}$/', $new ) || abs( (int) $new ) > self::MAX_QTY ) {
						$invalid[] = $product->get_name();
					} elseif ( (string) (int) $product->get_stock_quantity() !== $orig ) {
						$conflicts[] = $product->get_name();
					} else {
						Ledger::with_context(
							'manual',
							'user',
							get_current_user_id(),
							'',
							static function () use ( $product, $new ) {
								wc_update_product_stock( $product, (int) $new, 'set' );
							}
						);
						$changed = true;
					}
				}
			}
			$saved += $changed ? 1 : 0;
		}
		/* translators: %d: number of items. */
		Notices::add( 'inventory', 'success', sprintf( __( 'تم حفظ %d عنصر.', 'deco-store-core' ), $saved ) );
		if ( $conflicts ) {
			Notices::add( 'inventory', 'warning', __( 'لم يُحفظ المخزون لأنه تغيّر في الأثناء (طلب جديد؟)، راجع القيمة الحالية: ', 'deco-store-core' ) . implode( '، ', $conflicts ) );
		}
		if ( $invalid ) {
			Notices::add( 'inventory', 'error', __( 'كمية غير صالحة (أرقام صحيحة فقط): ', 'deco-store-core' ) . implode( '، ', $invalid ) );
		}
	}

	/**
	 * Managed-stock items (products and variations that hold their own stock).
	 *
	 * @param int $limit Max.
	 * @return \WC_Product[]
	 */
	private static function managed_items( $limit = 2000 ) {
		$items = wc_get_products(
			array(
				'limit'        => (int) $limit,
				'type'         => array( 'simple', 'variable', 'variation' ),
				'status'       => array( 'publish', 'draft', 'private', 'pending' ),
				'manage_stock' => true,
				'orderby'      => 'ID',
				'order'        => 'ASC',
			)
		);
		return array_values(
			array_filter(
				$items,
				static function ( $p ) {
					return $p->managing_stock() && $p->get_stock_managed_by_id() === $p->get_id();
				}
			)
		);
	}

	/**
	 * Ledger key of an item.
	 *
	 * @param \WC_Product $p Product.
	 * @return string
	 */
	private static function key( $p ) {
		return $p->is_type( 'variation' ) ? $p->get_parent_id() . ':' . $p->get_id() : $p->get_id() . ':0';
	}

	/**
	 * Record the current stock as starting point for items with no history.
	 *
	 * @return int Items recorded.
	 */
	private static function baseline() {
		$balances = Ledger::last_balances();
		$n        = 0;
		foreach ( self::managed_items() as $p ) {
			if ( ! array_key_exists( self::key( $p ), $balances ) ) {
				$var = $p->is_type( 'variation' );
				Ledger::record( $var ? $p->get_parent_id() : $p->get_id(), $var ? $p->get_id() : 0, 0, 'correction', 'baseline', 0, (int) $p->get_stock_quantity(), __( 'نقطة بداية', 'deco-store-core' ) );
				++$n;
			}
		}
		return $n;
	}

	/**
	 * Low-stock items (stock at or below their threshold).
	 *
	 * @return \WC_Product[]
	 */
	private static function low_items() {
		$default = (int) get_option( 'woocommerce_notify_low_stock_amount', 2 );
		return array_values(
			array_filter(
				self::managed_items(),
				static function ( $p ) use ( $default ) {
					$limit = function_exists( 'wc_get_low_stock_amount' ) ? (int) wc_get_low_stock_amount( $p ) : $default;
					return (int) $p->get_stock_quantity() <= $limit;
				}
			)
		);
	}

	/**
	 * Counters for the tiles (also used by the dashboard).
	 *
	 * @return array{low:int,waiting:int,unavailable:int}
	 */
	public static function counts() {
		$unavailable = get_posts(
			array(
				'post_type'      => array( 'product', 'product_variation' ),
				'post_status'    => array( 'publish', 'private', 'draft' ),
				'posts_per_page' => 1000, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- Count for an admin tile, ids only.
				'fields'         => 'ids',
				'meta_key'       => Availability::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Admin screen only.
				'meta_value'     => Availability::UNAVAILABLE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Admin screen only.
			)
		);
		return array(
			'low'         => count( self::low_items() ),
			'waiting'     => count( OrderHooks::waiting_lines() ),
			'unavailable' => count( $unavailable ),
		);
	}

	/**
	 * Stat tiles.
	 *
	 * @return void
	 */
	public static function render_tiles() {
		$c     = self::counts();
		$tiles = array(
			array( 'low', __( 'مخزون منخفض', 'deco-store-core' ), $c['low'] ),
			array( 'pending', __( 'بانتظار الشراء', 'deco-store-core' ), $c['waiting'] ),
			array( 'availability', __( 'غير متوفر', 'deco-store-core' ), $c['unavailable'] ),
		);
		echo '<div class="ds-tiles">';
		foreach ( $tiles as $t ) {
			echo '<a class="ds-tile' . ( $t[2] ? ' ds-tile--alert' : '' ) . '" href="' . esc_url( self::url( array( 'tab' => $t[0] ) ) ) . '"><span class="ds-tile__n">' . esc_html( number_format_i18n( $t[2] ) ) . '</span><span class="ds-tile__l">' . esc_html( $t[1] ) . '</span></a>';
		}
		echo '</div>';
	}

	/**
	 * Supplier name of an item (with its product's as fallback).
	 *
	 * @param \WC_Product $p Product.
	 * @return string
	 */
	private static function supplier_name( $p ) {
		$id = (int) $p->get_meta( '_ds_supplier_id', true, 'edit' );
		if ( ! $id && $p->get_parent_id() ) {
			$parent = wc_get_product( $p->get_parent_id() );
			$id     = $parent ? (int) $parent->get_meta( '_ds_supplier_id', true, 'edit' ) : 0;
		}
		$s = $id ? SupplierRepository::get( $id ) : null;
		return $s ? $s['name'] : '—';
	}

	/**
	 * The page.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( Capabilities::MANAGE_INVENTORY ) ) {
			wp_die( esc_html__( 'ليست لديك صلاحية إدارة المخزون.', 'deco-store-core' ), '', array( 'response' => 403 ) );
		}
		$tabs = self::tabs();
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'availability'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation.
		$tab  = isset( $tabs[ $tab ] ) ? $tab : 'availability';
		echo '<div class="wrap ds-admin ds-inventory">';
		echo '<h1>' . esc_html__( 'Déco Store — المخزون', 'deco-store-core' ) . '</h1>';
		Notices::render( 'inventory' );
		self::render_tiles();
		echo '<nav class="nav-tab-wrapper" aria-label="' . esc_attr__( 'أقسام المخزون', 'deco-store-core' ) . '">';
		foreach ( $tabs as $key => $label ) {
			echo '<a class="nav-tab' . ( $key === $tab ? ' nav-tab-active' : '' ) . '" href="' . esc_url( self::url( array( 'tab' => $key ) ) ) . '"' . ( $key === $tab ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>';
		}
		echo '</nav>';
		switch ( $tab ) {
			case 'ledger':
				self::render_ledger();
				break;
			case 'low':
				self::render_low();
				break;
			case 'pending':
				self::render_pending();
				break;
			case 'tools':
				self::render_tools();
				break;
			default:
				self::render_availability();
		}
		echo '</div>';
	}

	/**
	 * Availability tab.
	 *
	 * @return void
	 */
	private static function render_availability() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only list filters.
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		// phpcs:enable
		$query = array(
			'post_type'      => 'product',
			'post_status'    => array( 'publish', 'draft', 'private', 'pending' ),
			'posts_per_page' => self::PER_PAGE,
			'paged'          => $paged,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'fields'         => 'ids',
		);
		if ( '' !== $search ) {
			$query['s'] = $search;
		}
		$q         = new \WP_Query( $query );
		$labels    = Availability::labels();
		$suppliers = current_user_can( Capabilities::MANAGE_SUPPLIERS );
		echo '<form method="get" class="ds-search"><input type="hidden" name="page" value="' . esc_attr( self::SLUG ) . '"><input type="hidden" name="tab" value="availability">';
		echo '<label for="ds-inv-s" class="screen-reader-text">' . esc_html__( 'بحث عن منتج', 'deco-store-core' ) . '</label><input type="search" id="ds-inv-s" name="s" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr__( 'بحث عن منتج', 'deco-store-core' ) . '"> <button class="button">' . esc_html__( 'بحث', 'deco-store-core' ) . '</button></form>';
		if ( ! $q->posts ) {
			echo '<p>' . esc_html__( 'لا توجد منتجات.', 'deco-store-core' ) . '</p>';
			return;
		}
		echo '<form method="post" class="ds-inv-form">';
		wp_nonce_field( self::NONCE );
		echo '<input type="hidden" name="ds_action" value="save_availability"><input type="hidden" name="paged" value="' . esc_attr( (string) $paged ) . '"><input type="hidden" name="s" value="' . esc_attr( $search ) . '">';
		echo '<div class="ds-table-wrap"><table class="widefat striped ds-inv-table"><thead><tr>';
		echo '<th scope="col">' . esc_html__( 'المنتج', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'التوفر', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'المخزون', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'حد التنبيه', 'deco-store-core' ) . '</th>';
		if ( $suppliers ) {
			echo '<th scope="col">' . esc_html__( 'المورد', 'deco-store-core' ) . '</th>';
		}
		echo '<th scope="col">' . esc_html__( 'نص مدة التوصيل (اختياري)', 'deco-store-core' ) . '</th></tr></thead><tbody>';
		foreach ( $q->posts as $pid ) {
			$product = wc_get_product( $pid );
			if ( ! $product ) {
				continue;
			}
			self::render_row( $product, $labels, $suppliers, false );
			if ( $product->is_type( 'variable' ) ) {
				foreach ( $product->get_children() as $vid ) {
					$variation = wc_get_product( $vid );
					if ( $variation ) {
						self::render_row( $variation, $labels, $suppliers, true );
					}
				}
			}
		}
		echo '</tbody></table></div>';
		echo '<p><button type="submit" class="button button-primary">' . esc_html__( 'حفظ التغييرات', 'deco-store-core' ) . '</button></p></form>';
		if ( $q->max_num_pages > 1 ) {
			echo '<p class="ds-pages">';
			for ( $i = 1; $i <= $q->max_num_pages; $i++ ) {
				echo $i === $paged ? '<strong>' . esc_html( (string) $i ) . '</strong> ' : '<a href="' . esc_url(
					self::url(
						array(
							'tab'   => 'availability',
							'paged' => $i,
							's'     => $search,
						)
					)
				) . '">' . esc_html( (string) $i ) . '</a> ';
			}
			echo '</p>';
		}
	}

	/**
	 * One availability row.
	 *
	 * @param \WC_Product $p         Product or variation.
	 * @param array       $labels    State labels.
	 * @param bool        $suppliers Show the supplier column.
	 * @param bool        $child     Variation row.
	 * @return void
	 */
	private static function render_row( $p, array $labels, $suppliers, $child ) {
		$id   = $p->get_id();
		$name = 'rows[' . $id . ']';
		$own  = AvailabilityService::own( $p );
		echo '<tr' . ( $child ? ' class="ds-inv-child"' : '' ) . ' data-id="' . esc_attr( (string) $id ) . '">';
		echo '<td>' . ( $child ? '↳ ' : '' ) . '<a href="' . esc_url( (string) get_edit_post_link( $child ? $p->get_parent_id() : $id ) ) . '">' . esc_html( wp_strip_all_tags( $p->get_name() ) ) . '</a></td>';
		echo '<td><label class="screen-reader-text" for="ds-st-' . esc_attr( (string) $id ) . '">' . esc_html__( 'التوفر', 'deco-store-core' ) . '</label><select id="ds-st-' . esc_attr( (string) $id ) . '" name="' . esc_attr( $name ) . '[state]">';
		if ( $child ) {
			echo '<option value="">' . esc_html__( 'مثل المنتج', 'deco-store-core' ) . '</option>';
		}
		foreach ( $labels as $value => $label ) {
			$selected = $own === $value || ( ! $child && '' === $own && Availability::IN_STOCK === $value );
			echo '<option value="' . esc_attr( $value ) . '"' . selected( $selected, true, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></td><td>';
		if ( $p->managing_stock() && $p->get_stock_managed_by_id() === $id ) {
			$qty = (string) (int) $p->get_stock_quantity();
			echo '<label class="screen-reader-text" for="ds-q-' . esc_attr( (string) $id ) . '">' . esc_html__( 'المخزون', 'deco-store-core' ) . '</label><input type="number" step="1" dir="ltr" class="small-text" id="ds-q-' . esc_attr( (string) $id ) . '" name="' . esc_attr( $name ) . '[stock]" value="' . esc_attr( $qty ) . '"><input type="hidden" name="' . esc_attr( $name ) . '[orig]" value="' . esc_attr( $qty ) . '">';
		} elseif ( $p->managing_stock() ) {
			echo esc_html__( 'يتبع المنتج', 'deco-store-core' );
		} else {
			echo '<span class="description">' . esc_html__( 'غير متتبَّع', 'deco-store-core' ) . '</span>';
		}
		echo '</td><td>' . esc_html( $p->managing_stock() && function_exists( 'wc_get_low_stock_amount' ) ? (string) wc_get_low_stock_amount( $p ) : '—' ) . '</td>';
		if ( $suppliers ) {
			echo '<td>' . esc_html( self::supplier_name( $p ) ) . '</td>';
		}
		echo '<td><label class="screen-reader-text" for="ds-l-' . esc_attr( (string) $id ) . '">' . esc_html__( 'نص مدة التوصيل', 'deco-store-core' ) . '</label><input type="text" maxlength="120" id="ds-l-' . esc_attr( (string) $id ) . '" name="' . esc_attr( $name ) . '[lead]" value="' . esc_attr( (string) $p->get_meta( Availability::META_LEAD, true, 'edit' ) ) . '"></td>';
		echo '</tr>';
	}

	/**
	 * Ledger filters from the request.
	 *
	 * @return array
	 */
	private static function ledger_filters() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only filters.
		return array(
			'product_id' => isset( $_GET['product_id'] ) ? absint( $_GET['product_id'] ) : 0,
			'reason'     => isset( $_GET['reason'] ) ? sanitize_key( wp_unslash( $_GET['reason'] ) ) : '',
			'from'       => isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '',
			'to'         => isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '',
		);
		// phpcs:enable
	}

	/**
	 * Name of an item in the ledger.
	 *
	 * @param array $row Movement.
	 * @return string
	 */
	private static function item_name( array $row ) {
		$p = wc_get_product( $row['variation_id'] ? (int) $row['variation_id'] : (int) $row['product_id'] );
		/* translators: %d: product id. */
		return $p ? wp_strip_all_tags( $p->get_name() ) : sprintf( __( 'منتج محذوف #%d', 'deco-store-core' ), (int) $row['product_id'] );
	}

	/**
	 * Reference of a movement.
	 *
	 * @param array $row Movement.
	 * @return string HTML.
	 */
	private static function reference( array $row ) {
		if ( 'order' === $row['ref_type'] && $row['ref_id'] ) {
			$order = wc_get_order( (int) $row['ref_id'] );
			/* translators: %s: order number. */
			$label = sprintf( __( 'الطلب #%s', 'deco-store-core' ), $order ? $order->get_order_number() : (string) $row['ref_id'] );
			return $order ? '<a href="' . esc_url( $order->get_edit_order_url() ) . '">' . esc_html( $label ) . '</a>' : esc_html( $label );
		}
		if ( 'lot' === $row['ref_type'] ) {
			/* translators: %d: purchase line id. */
			return esc_html( sprintf( __( 'شراء #%d', 'deco-store-core' ), (int) $row['ref_id'] ) . ( '' !== $row['note'] ? ' — ' . $row['note'] : '' ) );
		}
		return esc_html( '' !== $row['note'] ? $row['note'] : '—' );
	}

	/**
	 * Ledger tab.
	 *
	 * @return void
	 */
	private static function render_ledger() {
		$f       = self::ledger_filters();
		$paged   = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only.
		$result  = Ledger::query( $f, $paged, 50 );
		$reasons = Ledger::reasons();
		echo '<form method="get" class="ds-filters"><input type="hidden" name="page" value="' . esc_attr( self::SLUG ) . '"><input type="hidden" name="tab" value="ledger">';
		echo '<label>' . esc_html__( 'رقم المنتج', 'deco-store-core' ) . ' <input type="number" min="0" name="product_id" class="small-text" value="' . esc_attr( $f['product_id'] ? (string) $f['product_id'] : '' ) . '"></label> ';
		echo '<label>' . esc_html__( 'السبب', 'deco-store-core' ) . ' <select name="reason"><option value="">' . esc_html__( 'الكل', 'deco-store-core' ) . '</option>';
		foreach ( $reasons as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $f['reason'], $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select></label> ';
		echo '<label>' . esc_html__( 'من', 'deco-store-core' ) . ' <input type="date" name="from" value="' . esc_attr( $f['from'] ) . '"></label> ';
		echo '<label>' . esc_html__( 'إلى', 'deco-store-core' ) . ' <input type="date" name="to" value="' . esc_attr( $f['to'] ) . '"></label> ';
		echo '<button class="button">' . esc_html__( 'تصفية', 'deco-store-core' ) . '</button> ';
		$csv = wp_nonce_url( add_query_arg( array_merge( array( 'action' => 'ds_ledger_csv' ), array_filter( $f ) ), admin_url( 'admin-post.php' ) ), 'ds_ledger_csv' );
		echo '<a class="button" href="' . esc_url( $csv ) . '">' . esc_html__( 'تصدير CSV', 'deco-store-core' ) . '</a></form>';
		if ( ! $result['rows'] ) {
			echo '<p>' . esc_html__( 'لا توجد حركات بعد. تُسجَّل كل حركة مخزون منذ تفعيل هذه المرحلة.', 'deco-store-core' ) . '</p>';
			return;
		}
		echo '<div class="ds-table-wrap"><table class="widefat striped ds-ledger"><thead><tr><th scope="col">' . esc_html__( 'التاريخ', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'المنتج', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'التغيير', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'الرصيد بعد', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'السبب', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'المرجع', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'المستخدم', 'deco-store-core' ) . '</th></tr></thead><tbody>';
		foreach ( $result['rows'] as $row ) {
			$user  = $row['user_id'] ? get_userdata( (int) $row['user_id'] ) : null;
			$delta = (int) $row['delta'];
			echo '<tr><td>' . esc_html( get_date_from_gmt( $row['created_at'], 'Y-m-d H:i' ) ) . '</td><td>' . esc_html( self::item_name( $row ) ) . '</td>';
			echo '<td class="ds-delta ' . ( $delta < 0 ? 'ds-delta--out' : 'ds-delta--in' ) . '" dir="ltr">' . esc_html( ( $delta > 0 ? '+' : '' ) . $delta ) . '</td>';
			echo '<td dir="ltr">' . esc_html( null === $row['balance_after'] ? '—' : (string) (int) $row['balance_after'] ) . '</td><td>' . esc_html( isset( $reasons[ $row['reason'] ] ) ? $reasons[ $row['reason'] ] : $row['reason'] ) . '</td>';
			echo '<td>' . self::reference( $row ) . '</td><td>' . esc_html( $user ? $user->display_name : __( 'النظام / زائر', 'deco-store-core' ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- reference() escapes.
		}
		echo '</tbody></table></div>';
		$pages = (int) ceil( $result['total'] / 50 );
		if ( $pages > 1 ) {
			echo '<p class="ds-pages">';
			$last = min( $pages, 50 );
			for ( $i = 1; $i <= $last; $i++ ) {
				echo $i === $paged ? '<strong>' . esc_html( (string) $i ) . '</strong> ' : '<a href="' . esc_url(
					self::url(
						array_merge(
							array(
								'tab'   => 'ledger',
								'paged' => $i,
							),
							array_filter( $f )
						)
					)
				) . '">' . esc_html( (string) $i ) . '</a> ';
			}
			echo '</p>';
		}
	}

	/**
	 * CSV export of the ledger (no costs in the ledger).
	 *
	 * @return void
	 */
	public static function ledger_csv() {
		if ( ! current_user_can( Capabilities::MANAGE_INVENTORY ) ) {
			wp_die( esc_html__( 'ليست لديك صلاحية إدارة المخزون.', 'deco-store-core' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'ds_ledger_csv' );
		$rows    = Ledger::query( self::ledger_filters(), 1, 0 )['rows'];
		$reasons = Ledger::reasons();
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="ds-stock-ledger-' . gmdate( 'Ymd' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming the download.
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- UTF-8 BOM for spreadsheet apps.
		fputcsv( $out, array( 'date_utc', 'product_id', 'variation_id', 'product', 'delta', 'balance_after', 'reason', 'ref_type', 'ref_id', 'user_id', 'note' ) );
		foreach ( $rows as $r ) {
			fputcsv(
				$out,
				array_map(
					array( __CLASS__, 'csv_safe' ),
					array( $r['created_at'], $r['product_id'], $r['variation_id'], self::item_name( $r ), $r['delta'], $r['balance_after'], isset( $reasons[ $r['reason'] ] ) ? $reasons[ $r['reason'] ] : $r['reason'], $r['ref_type'], $r['ref_id'], $r['user_id'], $r['note'] )
				)
			);
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Streaming the download.
		exit;
	}

	/**
	 * Neutralise spreadsheet formulas in a CSV cell.
	 *
	 * @param mixed $value Cell.
	 * @return string
	 */
	public static function csv_safe( $value ) {
		$value = (string) $value;
		return preg_match( '/^[=+\-@\t\r]/', $value ) && ! preg_match( '/^-?\d+$/', $value ) ? "'" . $value : $value;
	}

	/**
	 * Low stock tab.
	 *
	 * @return void
	 */
	private static function render_low() {
		$items = self::low_items();
		if ( ! $items ) {
			echo '<p>' . esc_html__( 'لا يوجد منتج تحت حد التنبيه.', 'deco-store-core' ) . '</p>';
			return;
		}
		$suppliers = current_user_can( Capabilities::MANAGE_SUPPLIERS );
		echo '<div class="ds-table-wrap"><table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'المنتج', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'المخزون', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'حد التنبيه', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'التوفر', 'deco-store-core' ) . '</th>' . ( $suppliers ? '<th scope="col">' . esc_html__( 'إجراء', 'deco-store-core' ) . '</th>' : '' ) . '</tr></thead><tbody>';
		$labels = Availability::labels();
		foreach ( $items as $p ) {
			$var = $p->is_type( 'variation' );
			echo '<tr><td>' . esc_html( wp_strip_all_tags( $p->get_name() ) ) . '</td><td dir="ltr">' . esc_html( (string) (int) $p->get_stock_quantity() ) . '</td><td dir="ltr">' . esc_html( (string) wc_get_low_stock_amount( $p ) ) . '</td><td>' . esc_html( $labels[ AvailabilityService::state( $p ) ] ) . '</td>';
			if ( $suppliers ) {
				echo '<td><a class="button" href="' . esc_url(
					SuppliersPage::url(
						array(
							'tab'      => 'purchases',
							'purchase' => 'new',
							'line'     => ( $var ? $p->get_parent_id() : $p->get_id() ) . ':' . ( $var ? $p->get_id() : 0 ),
						)
					)
				) . '">' . esc_html__( 'إنشاء عملية شراء', 'deco-store-core' ) . '</a></td>';
			}
			echo '</tr>';
		}
		echo '</tbody></table></div>';
	}

	/**
	 * Waiting lines tab, grouped by supplier.
	 *
	 * @return void
	 */
	private static function render_pending() {
		$lines = OrderHooks::waiting_lines();
		if ( ! $lines ) {
			echo '<p>' . esc_html__( 'لا توجد طلبات بانتظار الشراء من المورد.', 'deco-store-core' ) . '</p>';
			return;
		}
		$suppliers = current_user_can( Capabilities::MANAGE_SUPPLIERS );
		$groups    = array();
		foreach ( $lines as $l ) {
			$groups[ $suppliers ? $l['supplier_id'] : 0 ][] = $l;
		}
		$labels = ProcurementState::labels();
		echo '<p class="description">' . esc_html__( 'سطور الطلبات التي تُشترى من المورد. حالة الطلب في WooCommerce لا تتغير من هنا.', 'deco-store-core' ) . '</p>';
		foreach ( $groups as $sup => $rows ) {
			$s     = $sup ? SupplierRepository::get( $sup ) : null;
			$title = $suppliers ? ( $s ? $s['name'] : __( 'بدون مورد افتراضي', 'deco-store-core' ) ) : __( 'كل السطور', 'deco-store-core' );
			echo '<section class="ds-card ds-pending-group"><h2>' . esc_html( $title ) . '</h2>';
			// One form, two buttons: cancel (POST here) or open the purchase form with the ticked lines (GET, Suppliers screen).
			echo '<form method="post" action="' . esc_url( self::url( array( 'tab' => 'pending' ) ) ) . '">';
			wp_nonce_field( self::NONCE );
			echo '<input type="hidden" name="ds_action" value="cancel_lines">';
			if ( $suppliers ) {
				echo '<input type="hidden" name="page" value="' . esc_attr( SuppliersPage::SLUG ) . '"><input type="hidden" name="tab" value="purchases"><input type="hidden" name="purchase" value="new"><input type="hidden" name="supplier" value="' . esc_attr( (string) (int) $sup ) . '">';
			}
			echo '<div class="ds-table-wrap"><table class="widefat striped"><thead><tr><th scope="col"><span class="screen-reader-text">' . esc_html__( 'تحديد', 'deco-store-core' ) . '</span></th><th scope="col">' . esc_html__( 'الطلب', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'التاريخ', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'المنتج', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'الكمية للشراء', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'الحالة', 'deco-store-core' ) . '</th></tr></thead><tbody>';
			foreach ( $rows as $l ) {
				$order = wc_get_order( $l['order_id'] );
				echo '<tr><td>';
				if ( ProcurementState::PENDING === $l['status'] ) {
					/* translators: %s: product name. */
					echo '<input type="checkbox" name="items[]" value="' . esc_attr( (string) $l['item_id'] ) . '" aria-label="' . esc_attr( sprintf( __( 'تحديد %s', 'deco-store-core' ), wp_strip_all_tags( $l['name'] ) ) ) . '">';
				}
				echo '</td><td>' . ( $order ? '<a href="' . esc_url( $order->get_edit_order_url() ) . '">#' . esc_html( $l['order_number'] ) . '</a>' : '#' . esc_html( $l['order_number'] ) ) . ' <small>(' . esc_html( wc_get_order_status_name( $l['order_status'] ) ) . ')</small></td>';
				echo '<td>' . esc_html( $l['date'] ) . '</td><td>' . esc_html( wp_strip_all_tags( $l['name'] ) ) . '</td><td dir="ltr">' . esc_html( (string) $l['qty'] ) . '</td><td>' . esc_html( $labels[ $l['status'] ] ) . ( $l['lot_id'] ? ' <small>(' . esc_html( sprintf( /* translators: %d: purchase line id. */ __( 'شراء #%d', 'deco-store-core' ), $l['lot_id'] ) ) . ')</small>' : '' ) . '</td></tr>';
			}
			echo '</tbody></table></div><p class="ds-actions">';
			if ( $suppliers ) {
				echo '<button type="submit" class="button button-primary" formmethod="get" formaction="' . esc_url( admin_url( 'admin.php' ) ) . '">' . esc_html__( 'إنشاء عملية شراء للسطور المحددة', 'deco-store-core' ) . '</button> ';
			}
			echo '<button type="submit" class="button">' . esc_html__( 'إلغاء السطور المحددة', 'deco-store-core' ) . '</button></p></form></section>';
		}
	}

	/**
	 * Tools tab: reconciliation report.
	 *
	 * @return void
	 */
	private static function render_tools() {
		$stock = array();
		$names = array();
		foreach ( self::managed_items() as $p ) {
			$stock[ self::key( $p ) ] = (int) $p->get_stock_quantity();
			$names[ self::key( $p ) ] = wp_strip_all_tags( $p->get_name() );
		}
		$r = Reconciler::compare( Ledger::last_balances(), $stock );
		echo '<section class="ds-card"><h2>' . esc_html__( 'مطابقة السجل مع مخزون WooCommerce', 'deco-store-core' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'تقرير فقط: لا يُصحَّح شيء تلقائياً. الفرق يعني أن المخزون تغيّر خارج WooCommerce (تعديل مباشر في قاعدة البيانات أو أداة أخرى).', 'deco-store-core' ) . '</p>';
		if ( ! $r['drift'] ) {
			echo '<p class="ds-ok">✓ ' . esc_html__( 'لا توجد فروق.', 'deco-store-core' ) . '</p>';
		} else {
			echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'المنتج', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'آخر رصيد في السجل', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'المخزون الحالي', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'الفرق', 'deco-store-core' ) . '</th></tr></thead><tbody>';
			foreach ( $r['drift'] as $d ) {
				echo '<tr><td>' . esc_html( $names[ $d['key'] ] ) . '</td><td dir="ltr">' . esc_html( (string) $d['ledger'] ) . '</td><td dir="ltr">' . esc_html( (string) $d['stock'] ) . '</td><td dir="ltr">' . esc_html( ( $d['diff'] > 0 ? '+' : '' ) . $d['diff'] ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}
		if ( $r['untracked'] ) {
			/* translators: %d: number of items. */
			echo '<p>' . esc_html( sprintf( __( '%d عنصر بلا أي حركة مسجلة بعد.', 'deco-store-core' ), count( $r['untracked'] ) ) ) . '</p>';
			echo '<form method="post">';
			wp_nonce_field( self::NONCE );
			echo '<input type="hidden" name="ds_action" value="baseline"><button class="button">' . esc_html__( 'تسجيل الرصيد الحالي كنقطة بداية', 'deco-store-core' ) . '</button></form>';
		}
		echo '</section>';
	}
}
