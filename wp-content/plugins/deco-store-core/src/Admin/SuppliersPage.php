<?php
/**
 * Déco Store > Suppliers (`ds_manage_suppliers`, administrators by default):
 * supplier records, purchases (create, receive in full or in part, cancel).
 * Unit costs are shown and typed only with `ds_view_costs`.
 * Every write is POST + nonce + capability, then redirect.
 *
 * @package DecoStore
 */

namespace DecoStore\Admin;

use DecoStore\Core\Capabilities;
use DecoStore\Delivery\DeliveryService;
use DecoStore\Delivery\Money;
use DecoStore\Inventory\PurchaseService;
use DecoStore\Inventory\SupplierRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Suppliers and purchases admin.
 */
class SuppliersPage {

	const SLUG       = 'deco-store-suppliers';
	const NONCE      = 'ds_suppliers';
	const FORM_LINES = 5;

	/**
	 * Hooks outside the page.
	 *
	 * @return void
	 */
	public static function init() {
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
			__( 'الموردون والمشتريات', 'deco-store-core' ),
			__( 'الموردون', 'deco-store-core' ),
			Capabilities::MANAGE_SUPPLIERS,
			self::SLUG,
			array( __CLASS__, 'render' )
		);
		if ( $hook ) {
			add_action( 'load-' . $hook, array( __CLASS__, 'handle_post' ) );
		}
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
	 * Arabic error texts.
	 *
	 * @param string $code Code.
	 * @return string
	 */
	private static function error_text( $code ) {
		$map = array(
			'name_required'     => __( 'اسم المورد مطلوب.', 'deco-store-core' ),
			'bad_email'         => __( 'البريد الإلكتروني غير صالح.', 'deco-store-core' ),
			'supplier_required' => __( 'اختر مورداً نشطاً.', 'deco-store-core' ),
			'bad_date'          => __( 'تاريخ الشراء غير صالح.', 'deco-store-core' ),
			'bad_product'       => __( 'منتج غير صالح في أحد السطور.', 'deco-store-core' ),
			'bad_qty'           => __( 'الكمية يجب أن تكون عدداً صحيحاً موجباً.', 'deco-store-core' ),
			'bad_cost'          => __( 'سعر الشراء غير صالح (رقم موجب بعدد خانات العملة).', 'deco-store-core' ),
			'no_lines'          => __( 'أضف سطراً واحداً على الأقل.', 'deco-store-core' ),
			'lot_closed'        => __( 'هذا السطر مستلم أو ملغى.', 'deco-store-core' ),
		);
		return isset( $map[ $code ] ) ? $map[ $code ] : $code;
	}

	/**
	 * Per-user transient key for a form kept after an error.
	 *
	 * @return string
	 */
	private static function form_key() {
		return 'ds_purchase_form_' . get_current_user_id();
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
		if ( ! current_user_can( Capabilities::MANAGE_SUPPLIERS ) ) {
			wp_die( esc_html__( 'ليست لديك صلاحية إدارة الموردين.', 'deco-store-core' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::NONCE );
		$action = isset( $_POST['ds_action'] ) ? sanitize_key( wp_unslash( $_POST['ds_action'] ) ) : '';
		$id     = isset( $_POST['supplier_id'] ) ? absint( $_POST['supplier_id'] ) : 0;
		$args   = array();
		switch ( $action ) {
			case 'save_supplier':
				$input = array();
				foreach ( array( 'name', 'phone', 'email', 'address', 'notes' ) as $k ) {
					$input[ $k ] = isset( $_POST[ $k ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $k ] ) ) : '';
				}
				$r = SupplierRepository::normalize( $input );
				if ( $r['errors'] ) {
					Notices::add( 'suppliers', 'error', implode( ' ', array_map( array( __CLASS__, 'error_text' ), $r['errors'] ) ) );
					set_transient( 'ds_supplier_form_' . get_current_user_id(), $input, 5 * MINUTE_IN_SECONDS );
					$args = array( 'supplier' => $id ? $id : 'new' );
					break;
				}
				$saved = SupplierRepository::save( $id, $r['data'] );
				Notices::add( 'suppliers', $saved ? 'success' : 'error', $saved ? __( 'تم حفظ المورد.', 'deco-store-core' ) : __( 'تعذّر الحفظ.', 'deco-store-core' ) );
				$args = $saved ? array( 'supplier' => $saved ) : array();
				break;
			case 'archive_supplier':
			case 'restore_supplier':
				$done = SupplierRepository::set_archived( $id, 'archive_supplier' === $action );
				Notices::add( 'suppliers', $done ? 'success' : 'error', $done ? __( 'تم تغيير حالة المورد.', 'deco-store-core' ) : __( 'المورد غير موجود.', 'deco-store-core' ) );
				$args = array( 'supplier' => $id );
				break;
			case 'delete_supplier':
				$done = SupplierRepository::delete( $id );
				Notices::add( 'suppliers', $done ? 'success' : 'error', $done ? __( 'تم حذف المورد.', 'deco-store-core' ) : __( 'لا يمكن حذف مورد له مشتريات أو منتجات مرتبطة: أرشِفه بدلاً من ذلك.', 'deco-store-core' ) );
				$args = $done ? array() : array( 'supplier' => $id );
				break;
			case 'create_purchase':
				$args = self::create_purchase();
				break;
			case 'receive_lot':
				$lot = isset( $_POST['lot_id'] ) ? absint( $_POST['lot_id'] ) : 0;
				$qty = isset( $_POST['qty'] ) ? absint( $_POST['qty'] ) : 0;
				$err = PurchaseService::receive( $lot, $qty, ! empty( $_POST['to_stock'] ) );
				Notices::add( 'suppliers', $err ? 'error' : 'success', $err ? self::error_text( $err ) : __( 'تم تسجيل الاستلام.', 'deco-store-core' ) );
				$args = array( 'tab' => 'purchases' );
				break;
			case 'cancel_lot':
				$lot  = isset( $_POST['lot_id'] ) ? absint( $_POST['lot_id'] ) : 0;
				$done = PurchaseService::cancel( $lot );
				Notices::add( 'suppliers', $done ? 'success' : 'error', $done ? __( 'تم إلغاء سطر الشراء.', 'deco-store-core' ) : __( 'لا يمكن إلغاء سطر استُلم منه شيء.', 'deco-store-core' ) );
				$args = array( 'tab' => 'purchases' );
				break;
		}
		wp_safe_redirect( self::url( $args ) );
		exit;
	}

	/**
	 * Create a purchase from the form.
	 *
	 * @return array Redirect args.
	 */
	private static function create_purchase() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified in handle_post().
		$costs  = current_user_can( Capabilities::VIEW_COSTS );
		$header = array(
			'supplier_id'  => isset( $_POST['supplier'] ) ? absint( $_POST['supplier'] ) : 0,
			'reference'    => isset( $_POST['reference'] ) ? sanitize_text_field( wp_unslash( $_POST['reference'] ) ) : '',
			'purchased_at' => isset( $_POST['purchased_at'] ) ? sanitize_text_field( wp_unslash( $_POST['purchased_at'] ) ) : '',
			'note'         => isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '',
		);
		$raw    = isset( $_POST['lines'] ) && is_array( $_POST['lines'] ) ? wp_unslash( $_POST['lines'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is sanitised below.
		$lines  = array();
		$typed  = array();
		foreach ( array_slice( $raw, 0, PurchaseService::MAX_LINES ) as $line ) {
			if ( ! is_array( $line ) ) {
				continue;
			}
			$item    = isset( $line['item'] ) ? sanitize_text_field( (string) $line['item'] ) : '';
			$parts   = preg_match( '/^(\d+):(\d+)$/', $item, $m ) ? array( (int) $m[1], (int) $m[2] ) : array( 0, 0 );
			$entry   = array(
				'product_id'   => $parts[0],
				'variation_id' => $parts[1],
				'qty'          => isset( $line['qty'] ) && preg_match( '/^\d{1,6}$/', trim( (string) $line['qty'] ) ) ? (int) $line['qty'] : ( isset( $line['qty'] ) && '' !== trim( (string) $line['qty'] ) ? -1 : 0 ),
				'unit_cost'    => $costs && isset( $line['unit_cost'] ) ? sanitize_text_field( (string) $line['unit_cost'] ) : '',
				'items'        => isset( $line['items'] ) ? array_map( 'absint', explode( ',', sanitize_text_field( (string) $line['items'] ) ) ) : array(),
			);
			$typed[] = array(
				'item'      => $item,
				'qty'       => isset( $line['qty'] ) ? sanitize_text_field( (string) $line['qty'] ) : '',
				'unit_cost' => $entry['unit_cost'],
				'items'     => implode( ',', array_filter( $entry['items'] ) ),
			);
			$lines[] = $entry;
		}
		$receive  = ! empty( $_POST['receive_now'] );
		$to_stock = ! empty( $_POST['to_stock'] );
		// phpcs:enable
		$valid = PurchaseService::validate( $header, $lines );
		if ( $valid['errors'] ) {
			Notices::add( 'suppliers', 'error', implode( ' ', array_map( array( __CLASS__, 'error_text' ), $valid['errors'] ) ) );
			set_transient(
				self::form_key(),
				array(
					'header'   => $header,
					'lines'    => $typed,
					'receive'  => $receive,
					'to_stock' => $to_stock,
				),
				5 * MINUTE_IN_SECONDS
			);
			return array(
				'tab'      => 'purchases',
				'purchase' => 'new',
				'kept'     => 1,
			);
		}
		$batch = PurchaseService::create( $valid );
		if ( $receive ) {
			foreach ( PurchaseService::lots() as $lot ) {
				if ( $lot['batch'] === $batch ) {
					PurchaseService::receive( $lot['id'], $lot['qty'], $to_stock );
				}
			}
		}
		Notices::add( 'suppliers', 'success', $receive ? __( 'تم تسجيل الشراء والاستلام.', 'deco-store-core' ) : __( 'تم تسجيل الشراء. سجّل الاستلام عند وصول السلع.', 'deco-store-core' ) );
		return array( 'tab' => 'purchases' );
	}

	/**
	 * The page.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( Capabilities::MANAGE_SUPPLIERS ) ) {
			wp_die( esc_html__( 'ليست لديك صلاحية إدارة الموردين.', 'deco-store-core' ), '', array( 'response' => 403 ) );
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only navigation.
		$tab      = isset( $_GET['tab'] ) && 'purchases' === $_GET['tab'] ? 'purchases' : 'suppliers';
		$supplier = isset( $_GET['supplier'] ) ? sanitize_key( wp_unslash( $_GET['supplier'] ) ) : '';
		$purchase = isset( $_GET['purchase'] ) ? sanitize_key( wp_unslash( $_GET['purchase'] ) ) : '';
		// phpcs:enable
		echo '<div class="wrap ds-admin ds-suppliers">';
		echo '<h1>' . esc_html__( 'Déco Store — الموردون والمشتريات', 'deco-store-core' ) . '</h1>';
		Notices::render( 'suppliers' );
		echo '<nav class="nav-tab-wrapper" aria-label="' . esc_attr__( 'أقسام الموردين', 'deco-store-core' ) . '">';
		foreach ( array(
			'suppliers' => __( 'الموردون', 'deco-store-core' ),
			'purchases' => __( 'المشتريات', 'deco-store-core' ),
		) as $key => $label ) {
			echo '<a class="nav-tab' . ( $key === $tab ? ' nav-tab-active' : '' ) . '" href="' . esc_url( self::url( array( 'tab' => $key ) ) ) . '"' . ( $key === $tab ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>';
		}
		echo '</nav>';
		if ( 'purchases' === $tab ) {
			if ( 'new' === $purchase ) {
				self::render_purchase_form();
			} else {
				self::render_purchases();
			}
		} elseif ( '' !== $supplier ) {
			self::render_supplier( 'new' === $supplier ? 0 : absint( $supplier ) );
		} else {
			self::render_list();
		}
		echo '</div>';
	}

	/**
	 * Suppliers list.
	 *
	 * @return void
	 */
	private static function render_list() {
		echo '<p><a class="button button-primary" href="' . esc_url( self::url( array( 'supplier' => 'new' ) ) ) . '">' . esc_html__( '+ مورد جديد', 'deco-store-core' ) . '</a></p>';
		$all = SupplierRepository::all();
		if ( ! $all ) {
			echo '<p>' . esc_html__( 'لا يوجد أي مورد بعد. أضف مورديك (لا تُنشأ أي بيانات تلقائياً).', 'deco-store-core' ) . '</p>';
			return;
		}
		echo '<div class="ds-table-wrap"><table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'المورد', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'الهاتف', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'المنتجات المرتبطة', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'الحالة', 'deco-store-core' ) . '</th></tr></thead><tbody>';
		foreach ( $all as $s ) {
			echo '<tr><td><a href="' . esc_url( self::url( array( 'supplier' => $s['id'] ) ) ) . '">' . esc_html( $s['name'] ) . '</a></td><td dir="ltr">' . esc_html( $s['phone'] ) . '</td><td>' . esc_html( (string) count( SupplierRepository::linked_products( $s['id'] ) ) ) . '</td><td>' . esc_html( SupplierRepository::ARCHIVED === $s['status'] ? __( 'مؤرشف', 'deco-store-core' ) : __( 'نشط', 'deco-store-core' ) ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
	}

	/**
	 * Small POST button.
	 *
	 * @param string $action   ds_action.
	 * @param array  $fields   Hidden fields.
	 * @param string $label    Label.
	 * @param string $css      Button class.
	 * @param string $confirm  Confirmation text ('' = none).
	 * @return string HTML.
	 */
	private static function post_button( $action, array $fields, $label, $css = 'button', $confirm = '' ) {
		$html = '<form method="post" class="ds-inline-form"' . ( '' !== $confirm ? ' onsubmit="return confirm(' . esc_attr( wp_json_encode( $confirm ) ) . ');"' : '' ) . '>' . wp_nonce_field( self::NONCE, '_wpnonce', true, false ) . '<input type="hidden" name="ds_action" value="' . esc_attr( $action ) . '">';
		foreach ( $fields as $k => $v ) {
			$html .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( (string) $v ) . '">';
		}
		return $html . '<button type="submit" class="' . esc_attr( $css ) . '">' . esc_html( $label ) . '</button></form>';
	}

	/**
	 * Supplier editor and detail.
	 *
	 * @param int $id 0 = new.
	 * @return void
	 */
	private static function render_supplier( $id ) {
		$s = $id ? SupplierRepository::get( $id ) : null;
		if ( $id && ! $s ) {
			echo '<p>' . esc_html__( 'المورد غير موجود.', 'deco-store-core' ) . '</p>';
			return;
		}
		$kept = get_transient( 'ds_supplier_form_' . get_current_user_id() );
		delete_transient( 'ds_supplier_form_' . get_current_user_id() );
		$v = is_array( $kept ) ? $kept : ( $s ? $s : array_fill_keys( array( 'name', 'phone', 'email', 'address', 'notes' ), '' ) );
		echo '<p><a href="' . esc_url( self::url() ) . '">← ' . esc_html__( 'كل الموردين', 'deco-store-core' ) . '</a></p>';
		echo '<div class="ds-columns"><section class="ds-card"><h2>' . esc_html( $s ? $s['name'] : __( 'مورد جديد', 'deco-store-core' ) ) . '</h2>';
		echo '<form method="post">';
		wp_nonce_field( self::NONCE );
		echo '<input type="hidden" name="ds_action" value="save_supplier"><input type="hidden" name="supplier_id" value="' . esc_attr( (string) $id ) . '"><table class="form-table" role="presentation">';
		$fields = array(
			'name'    => array( __( 'الاسم', 'deco-store-core' ), 'text' ),
			'phone'   => array( __( 'الهاتف', 'deco-store-core' ), 'tel' ),
			'email'   => array( __( 'البريد الإلكتروني', 'deco-store-core' ), 'email' ),
			'address' => array( __( 'العنوان', 'deco-store-core' ), 'textarea' ),
			'notes'   => array( __( 'ملاحظات داخلية', 'deco-store-core' ), 'textarea' ),
		);
		foreach ( $fields as $key => $f ) {
			echo '<tr><th scope="row"><label for="ds-sup-' . esc_attr( $key ) . '">' . esc_html( $f[0] ) . ( 'name' === $key ? ' *' : '' ) . '</label></th><td>';
			if ( 'textarea' === $f[1] ) {
				echo '<textarea id="ds-sup-' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" rows="3" class="large-text">' . esc_textarea( (string) $v[ $key ] ) . '</textarea>';
			} else {
				echo '<input type="' . esc_attr( $f[1] ) . '" id="ds-sup-' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( (string) $v[ $key ] ) . '" class="regular-text"' . ( 'name' === $key ? ' required' : '' ) . ( 'text' !== $f[1] ? ' dir="ltr"' : '' ) . '>';
			}
			echo '</td></tr>';
		}
		echo '</table><p><button type="submit" class="button button-primary">' . esc_html__( 'حفظ المورد', 'deco-store-core' ) . '</button></p></form>';
		if ( $s ) {
			echo '<p class="ds-actions">';
			if ( SupplierRepository::ARCHIVED === $s['status'] ) {
				echo self::post_button( 'restore_supplier', array( 'supplier_id' => $id ), __( 'استعادة', 'deco-store-core' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in post_button().
			} else {
				echo self::post_button( 'archive_supplier', array( 'supplier_id' => $id ), __( 'أرشفة', 'deco-store-core' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in post_button().
			}
			if ( ! SupplierRepository::has_history( $id ) ) {
				echo ' ' . self::post_button( 'delete_supplier', array( 'supplier_id' => $id ), __( 'حذف', 'deco-store-core' ), 'button button-link-delete', __( 'حذف هذا المورد نهائياً؟', 'deco-store-core' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in post_button().
			}
			echo '</p>';
		}
		echo '</section>';
		if ( $s ) {
			echo '<section class="ds-card"><h2>' . esc_html__( 'المنتجات المرتبطة', 'deco-store-core' ) . '</h2>';
			$linked = SupplierRepository::linked_products( $id );
			if ( ! $linked ) {
				echo '<p class="description">' . esc_html__( 'اربط المنتجات من شاشة المنتج، تبويب «المورد والتكلفة».', 'deco-store-core' ) . '</p>';
			} else {
				echo '<ul>';
				foreach ( $linked as $pid ) {
					$p = wc_get_product( $pid );
					if ( $p ) {
						echo '<li><a href="' . esc_url( (string) get_edit_post_link( $p->get_parent_id() ? $p->get_parent_id() : $pid ) ) . '">' . esc_html( wp_strip_all_tags( $p->get_name() ) ) . '</a></li>';
					}
				}
				echo '</ul>';
			}
			echo '<p><a class="button" href="' . esc_url(
				self::url(
					array(
						'tab'      => 'purchases',
						'purchase' => 'new',
						'supplier' => $id,
					)
				)
			) . '">' . esc_html__( '+ عملية شراء من هذا المورد', 'deco-store-core' ) . '</a></p></section>';
		}
		echo '</div>';
		if ( $s ) {
			self::render_lots_table( PurchaseService::lots( array( 'supplier_id' => $id ) ) );
		}
	}

	/**
	 * Purchasable items for the purchase form ("pid:vid" => name).
	 *
	 * @return array<string,string>
	 */
	private static function item_choices() {
		$out = array();
		foreach ( wc_get_products(
			array(
				'limit'   => 500,
				'type'    => array( 'simple', 'variation' ),
				'status'  => array( 'publish', 'draft', 'private', 'pending' ),
				'orderby' => 'title',
				'order'   => 'ASC',
			)
		) as $p ) {
			$var = $p->is_type( 'variation' );
			$out[ ( $var ? $p->get_parent_id() : $p->get_id() ) . ':' . ( $var ? $p->get_id() : 0 ) ] = wp_strip_all_tags( $p->get_name() ) . ( $p->get_sku() ? ' (' . $p->get_sku() . ')' : '' );
		}
		asort( $out );
		return $out;
	}

	/**
	 * Form prefill from waiting order lines or a product.
	 *
	 * @return array{header:array,lines:array,receive:bool,to_stock:bool}
	 */
	private static function prefill() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only prefill.
		$kept = isset( $_GET['kept'] ) ? get_transient( self::form_key() ) : false;
		delete_transient( self::form_key() );
		if ( is_array( $kept ) ) {
			return $kept;
		}
		$lines = array();
		if ( isset( $_GET['items'] ) ) {
			$groups = array();
			foreach ( array_map( 'absint', (array) wp_unslash( $_GET['items'] ) ) as $item_id ) {
				$item = \WC_Order_Factory::get_order_item( $item_id );
				if ( ! $item instanceof \WC_Order_Item_Product || 'pending' !== (string) $item->get_meta( '_ds_proc_status' ) ) {
					continue;
				}
				$key = $item->get_product_id() . ':' . $item->get_variation_id();
				if ( ! isset( $groups[ $key ] ) ) {
					$groups[ $key ] = array(
						'item'      => $key,
						'qty'       => 0,
						'unit_cost' => '',
						'items'     => array(),
					);
				}
				$groups[ $key ]['qty']    += (int) $item->get_meta( '_ds_proc_qty' );
				$groups[ $key ]['items'][] = $item_id;
			}
			foreach ( $groups as $g ) {
				$g['qty']   = (string) $g['qty'];
				$g['items'] = implode( ',', $g['items'] );
				$lines[]    = $g;
			}
		}
		if ( isset( $_GET['line'] ) && preg_match( '/^\d+:\d+$/', sanitize_text_field( wp_unslash( $_GET['line'] ) ) ) ) {
			$lines[] = array(
				'item'      => sanitize_text_field( wp_unslash( $_GET['line'] ) ),
				'qty'       => '',
				'unit_cost' => '',
				'items'     => '',
			);
		}
		$supplier = isset( $_GET['supplier'] ) ? absint( $_GET['supplier'] ) : 0;
		// phpcs:enable
		return array(
			'header'   => array(
				'supplier_id'  => $supplier,
				'reference'    => '',
				'purchased_at' => wp_date( 'Y-m-d' ),
				'note'         => '',
			),
			'lines'    => $lines,
			'receive'  => false,
			'to_stock' => true,
		);
	}

	/**
	 * New purchase form.
	 *
	 * @return void
	 */
	private static function render_purchase_form() {
		$form      = self::prefill();
		$costs     = current_user_can( Capabilities::VIEW_COSTS );
		$suppliers = SupplierRepository::choices( (int) $form['header']['supplier_id'] );
		echo '<p><a href="' . esc_url( self::url( array( 'tab' => 'purchases' ) ) ) . '">← ' . esc_html__( 'كل المشتريات', 'deco-store-core' ) . '</a></p>';
		if ( ! $suppliers ) {
			echo '<p>' . esc_html__( 'أضف مورداً أولاً.', 'deco-store-core' ) . ' <a href="' . esc_url( self::url( array( 'supplier' => 'new' ) ) ) . '">' . esc_html__( '+ مورد جديد', 'deco-store-core' ) . '</a></p>';
			return;
		}
		$choices = self::item_choices();
		$lines   = $form['lines'];
		$count   = max( self::FORM_LINES, count( $lines ) + 2 );
		echo '<section class="ds-card"><h2>' . esc_html__( 'عملية شراء جديدة', 'deco-store-core' ) . '</h2><form method="post" class="ds-purchase-form">';
		wp_nonce_field( self::NONCE );
		echo '<input type="hidden" name="ds_action" value="create_purchase"><table class="form-table" role="presentation">';
		echo '<tr><th scope="row"><label for="ds-p-sup">' . esc_html__( 'المورد', 'deco-store-core' ) . ' *</label></th><td><select id="ds-p-sup" name="supplier" required><option value="">—</option>';
		foreach ( $suppliers as $sid => $name ) {
			echo '<option value="' . esc_attr( (string) $sid ) . '"' . selected( (int) $form['header']['supplier_id'], $sid, false ) . '>' . esc_html( $name ) . '</option>';
		}
		echo '</select></td></tr>';
		echo '<tr><th scope="row"><label for="ds-p-date">' . esc_html__( 'تاريخ الشراء', 'deco-store-core' ) . ' *</label></th><td><input type="date" id="ds-p-date" name="purchased_at" required value="' . esc_attr( $form['header']['purchased_at'] ) . '"></td></tr>';
		echo '<tr><th scope="row"><label for="ds-p-ref">' . esc_html__( 'المرجع (رقم الفاتورة…)', 'deco-store-core' ) . '</label></th><td><input type="text" id="ds-p-ref" name="reference" maxlength="100" class="regular-text" value="' . esc_attr( $form['header']['reference'] ) . '"></td></tr>';
		echo '<tr><th scope="row"><label for="ds-p-note">' . esc_html__( 'ملاحظة', 'deco-store-core' ) . '</label></th><td><textarea id="ds-p-note" name="note" rows="2" class="large-text">' . esc_textarea( $form['header']['note'] ) . '</textarea></td></tr></table>';
		echo '<div class="ds-table-wrap"><table class="widefat ds-purchase-lines"><thead><tr><th scope="col">' . esc_html__( 'المنتج', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'الكمية', 'deco-store-core' ) . '</th>' . ( $costs ? '<th scope="col">' . esc_html__( 'سعر الشراء للوحدة', 'deco-store-core' ) . '</th>' : '' ) . '</tr></thead><tbody>';
		for ( $i = 0; $i < $count; $i++ ) {
			$l = isset( $lines[ $i ] ) ? $lines[ $i ] : array(
				'item'      => '',
				'qty'       => '',
				'unit_cost' => '',
				'items'     => '',
			);
			/* translators: %d: line number. */
			$row_label = sprintf( __( 'السطر %d', 'deco-store-core' ), $i + 1 );
			echo '<tr><td><select name="lines[' . esc_attr( (string) $i ) . '][item]" aria-label="' . esc_attr( $row_label . ' — ' . __( 'المنتج', 'deco-store-core' ) ) . '"><option value="">—</option>';
			foreach ( $choices as $value => $label ) {
				echo '<option value="' . esc_attr( $value ) . '"' . selected( $l['item'], $value, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select>';
			if ( '' !== $l['items'] ) {
				/* translators: %d: number of order lines. */
				echo '<input type="hidden" name="lines[' . esc_attr( (string) $i ) . '][items]" value="' . esc_attr( $l['items'] ) . '"><br><small>' . esc_html( sprintf( __( 'مرتبط بـ %d سطر طلب', 'deco-store-core' ), count( explode( ',', $l['items'] ) ) ) ) . '</small>';
			}
			echo '</td><td><input type="number" min="1" step="1" dir="ltr" class="small-text" name="lines[' . esc_attr( (string) $i ) . '][qty]" value="' . esc_attr( $l['qty'] ) . '" aria-label="' . esc_attr( $row_label . ' — ' . __( 'الكمية', 'deco-store-core' ) ) . '"></td>';
			if ( $costs ) {
				echo '<td><input type="text" inputmode="decimal" dir="ltr" class="small-text" name="lines[' . esc_attr( (string) $i ) . '][unit_cost]" value="' . esc_attr( $l['unit_cost'] ) . '" aria-label="' . esc_attr( $row_label . ' — ' . __( 'سعر الشراء', 'deco-store-core' ) ) . '"> ' . esc_html( get_woocommerce_currency_symbol() ) . '</td>';
			}
			echo '</tr>';
		}
		echo '</tbody></table></div>';
		echo '<p><label><input type="checkbox" name="receive_now" value="1"' . checked( $form['receive'], true, false ) . '> ' . esc_html__( 'استُلمت السلع الآن', 'deco-store-core' ) . '</label><br>';
		echo '<label><input type="checkbox" name="to_stock" value="1"' . checked( $form['to_stock'], true, false ) . '> ' . esc_html__( 'إضافة الكميات المستلمة إلى مخزون WooCommerce', 'deco-store-core' ) . '</label></p>';
		echo '<p><button type="submit" class="button button-primary">' . esc_html__( 'تسجيل الشراء', 'deco-store-core' ) . '</button></p></form></section>';
	}

	/**
	 * Purchases list.
	 *
	 * @return void
	 */
	private static function render_purchases() {
		$counts = PurchaseService::counts();
		echo '<p><a class="button button-primary" href="' . esc_url(
			self::url(
				array(
					'tab'      => 'purchases',
					'purchase' => 'new',
				)
			)
		) . '">' . esc_html__( '+ عملية شراء', 'deco-store-core' ) . '</a> ';
		foreach ( PurchaseService::statuses() as $k => $l ) {
			echo '<span class="ds-pill">' . esc_html( $l . ': ' . number_format_i18n( $counts[ $k ] ) ) . '</span> ';
		}
		echo '</p>';
		self::render_lots_table( PurchaseService::lots() );
	}

	/**
	 * Lots table with receive / cancel actions.
	 *
	 * @param array[] $lots Lots.
	 * @return void
	 */
	private static function render_lots_table( array $lots ) {
		if ( ! $lots ) {
			echo '<p>' . esc_html__( 'لا توجد مشتريات بعد.', 'deco-store-core' ) . '</p>';
			return;
		}
		$costs    = current_user_can( Capabilities::VIEW_COSTS );
		$statuses = PurchaseService::statuses();
		$d        = DeliveryService::decimals();
		echo '<div class="ds-table-wrap"><table class="widefat striped ds-lots"><thead><tr><th scope="col">' . esc_html__( 'التاريخ', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'المورد', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'المرجع', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'المنتج', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'الكمية', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'المستلم', 'deco-store-core' ) . '</th>' . ( $costs ? '<th scope="col">' . esc_html__( 'سعر الوحدة', 'deco-store-core' ) . '</th>' : '' ) . '<th scope="col">' . esc_html__( 'الحالة', 'deco-store-core' ) . '</th><th scope="col">' . esc_html__( 'إجراءات', 'deco-store-core' ) . '</th></tr></thead><tbody>';
		foreach ( $lots as $lot ) {
			$s    = SupplierRepository::get( $lot['supplier_id'] );
			$p    = wc_get_product( $lot['variation_id'] ? $lot['variation_id'] : $lot['product_id'] );
			$open = in_array( $lot['status'], array( 'ordered', 'partial' ), true );
			echo '<tr data-lot="' . esc_attr( (string) $lot['id'] ) . '"><td>' . esc_html( $lot['purchased_at'] ) . '</td><td>' . esc_html( $s ? $s['name'] : '—' ) . '</td><td>' . esc_html( '' !== $lot['reference'] ? $lot['reference'] : '—' ) . '</td>';
			/* translators: %d: product id. */
			echo '<td>' . esc_html( $p ? wp_strip_all_tags( $p->get_name() ) : sprintf( __( 'منتج محذوف #%d', 'deco-store-core' ), $lot['product_id'] ) ) . '</td><td dir="ltr">' . esc_html( (string) $lot['qty'] ) . '</td><td dir="ltr">' . esc_html( (string) $lot['received_qty'] ) . '</td>';
			if ( $costs ) {
				echo '<td dir="ltr">' . esc_html( null === $lot['unit_cost_minor'] ? '—' : Money::to_decimal( $lot['unit_cost_minor'], $d ) ) . '</td>';
			}
			echo '<td>' . esc_html( $statuses[ $lot['status'] ] ) . '</td><td>';
			if ( $open ) {
				$left = $lot['qty'] - $lot['received_qty'];
				echo '<form method="post" class="ds-inline-form ds-receive">' . wp_nonce_field( self::NONCE, '_wpnonce', true, false ) . '<input type="hidden" name="ds_action" value="receive_lot"><input type="hidden" name="lot_id" value="' . esc_attr( (string) $lot['id'] ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_nonce_field() output.
				echo '<label class="screen-reader-text" for="ds-rq-' . esc_attr( (string) $lot['id'] ) . '">' . esc_html__( 'الكمية المستلمة', 'deco-store-core' ) . '</label><input type="number" dir="ltr" id="ds-rq-' . esc_attr( (string) $lot['id'] ) . '" name="qty" min="1" max="' . esc_attr( (string) $left ) . '" value="' . esc_attr( (string) $left ) . '" class="small-text"> ';
				echo '<label><input type="checkbox" name="to_stock" value="1" checked> ' . esc_html__( 'إلى المخزون', 'deco-store-core' ) . '</label> <button type="submit" class="button">' . esc_html__( 'استلام', 'deco-store-core' ) . '</button></form>';
				if ( 'ordered' === $lot['status'] ) {
					echo ' ' . self::post_button( 'cancel_lot', array( 'lot_id' => $lot['id'] ), __( 'إلغاء', 'deco-store-core' ), 'button button-link-delete', __( 'إلغاء سطر الشراء هذا؟', 'deco-store-core' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in post_button().
				}
			} else {
				echo '—';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table></div>';
	}
}
