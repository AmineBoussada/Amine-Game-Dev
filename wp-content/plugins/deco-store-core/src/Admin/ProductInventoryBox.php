<?php
/**
 * WooCommerce product screen additions (Phase 7):
 * - Inventory tab: availability state and delivery-time wording
 *   (`ds_manage_inventory`), per variation too.
 * - "Supplier & cost" tab, rendered only with `ds_view_costs`: default
 *   supplier, purchase cost, price-below-cost warning, cost change log.
 * Saved through WooCommerce's own product save (its nonce is verified by
 * WooCommerce before these hooks run); capabilities are checked again here
 * and cost keys are also guarded at the metadata layer (CostGuard).
 *
 * @package DecoStore
 */

namespace DecoStore\Admin;

use DecoStore\Core\Capabilities;
use DecoStore\Delivery\DeliveryService;
use DecoStore\Delivery\Money;
use DecoStore\Inventory\Availability;
use DecoStore\Inventory\AvailabilityService;
use DecoStore\Inventory\Costs;
use DecoStore\Inventory\SupplierRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Product screen fields.
 */
class ProductInventoryBox {

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'woocommerce_product_options_stock_status', array( __CLASS__, 'render_availability' ) );
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'tabs' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'render_cost_panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product' ) );
		add_action( 'woocommerce_product_after_variable_attributes', array( __CLASS__, 'render_variation' ), 20, 3 );
		add_action( 'woocommerce_admin_process_variation_object', array( __CLASS__, 'save_variation' ), 10, 2 );
	}

	/**
	 * Availability fields in the Inventory tab.
	 *
	 * @return void
	 */
	public static function render_availability() {
		global $product_object;
		if ( ! current_user_can( Capabilities::MANAGE_INVENTORY ) || ! $product_object instanceof \WC_Product ) {
			return;
		}
		$own = AvailabilityService::own( $product_object );
		echo '<div class="options_group ds-availability-fields">';
		woocommerce_wp_select(
			array(
				'id'          => 'ds_availability',
				'label'       => __( 'التوفر (Déco Store)', 'deco-store-core' ),
				'options'     => Availability::labels(),
				'value'       => '' === $own ? Availability::IN_STOCK : $own,
				'desc_tip'    => true,
				'description' => __( '«يُطلب من المورد» يسمح بالطلب حتى دون مخزون ويضع الطلب في قائمة الشراء. «غير متوفر» يمنع الطلب.', 'deco-store-core' ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'                => 'ds_lead_time_text',
				'label'             => __( 'نص مدة التوصيل', 'deco-store-core' ),
				'value'             => (string) $product_object->get_meta( Availability::META_LEAD, true, 'edit' ),
				'desc_tip'          => true,
				'description'       => __( 'يظهر للزبون فوق نموذج الطلب عندما يُطلب المنتج من المورد. اتركه فارغاً لعدم إظهار أي نص.', 'deco-store-core' ),
				'custom_attributes' => array( 'maxlength' => '120' ),
			)
		);
		echo '</div>';
	}

	/**
	 * Add the cost tab for cost-capable users only.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function tabs( $tabs ) {
		if ( current_user_can( Capabilities::VIEW_COSTS ) ) {
			$tabs['ds_cost'] = array(
				'label'    => __( 'المورد والتكلفة', 'deco-store-core' ),
				'target'   => 'ds_cost_data',
				'class'    => array(),
				'priority' => 65,
			);
		}
		return $tabs;
	}

	/**
	 * Cost panel.
	 *
	 * @return void
	 */
	public static function render_cost_panel() {
		global $product_object;
		if ( ! current_user_can( Capabilities::VIEW_COSTS ) || ! $product_object instanceof \WC_Product ) {
			return;
		}
		$d        = DeliveryService::decimals();
		$cost     = Costs::own( $product_object );
		$supplier = (int) $product_object->get_meta( '_ds_supplier_id', true, 'edit' );
		$options  = array( '' => '—' ) + SupplierRepository::choices( $supplier );
		echo '<div id="ds_cost_data" class="panel woocommerce_options_panel hidden"><div class="options_group">';
		woocommerce_wp_select(
			array(
				'id'      => 'ds_supplier_id',
				'label'   => __( 'المورد الافتراضي', 'deco-store-core' ),
				'options' => $options,
				'value'   => $supplier ? (string) $supplier : '',
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'                => 'ds_purchase_cost',
				/* translators: %s: currency symbol. */
				'label'             => sprintf( __( 'سعر الشراء (%s)', 'deco-store-core' ), get_woocommerce_currency_symbol() ),
				'value'             => null === $cost ? '' : Money::to_decimal( $cost, $d ),
				'data_type'         => 'price',
				'desc_tip'          => true,
				'description'       => __( 'سري: لا يظهر للزبائن ولا في الواجهة البرمجية. يُحفظ مع كل طلب كما كان وقت الطلب.', 'deco-store-core' ),
				'custom_attributes' => array( 'dir' => 'ltr' ),
			)
		);
		$price = '' !== (string) $product_object->get_price() ? Money::to_minor( (string) wc_format_decimal( $product_object->get_price(), $d ), $d ) : null;
		if ( null !== $cost && null !== $price && $price < $cost && ! $product_object->is_type( 'variable' ) ) {
			echo '<p class="ds-warn">⚠ ' . esc_html__( 'سعر البيع الحالي أقل من سعر الشراء.', 'deco-store-core' ) . '</p>';
		}
		if ( $product_object->is_type( 'variable' ) ) {
			echo '<p class="description">' . esc_html__( 'يمكن تحديد سعر شراء خاص لكل متغير في تبويب المتغيرات؛ وإلا يُستعمل هذا السعر.', 'deco-store-core' ) . '</p>';
		}
		$log = array_slice( Costs::log( $product_object ), 0, 10 );
		if ( $log ) {
			echo '<div class="ds-cost-log"><p><strong>' . esc_html__( 'سجل تغييرات التكلفة', 'deco-store-core' ) . '</strong></p><ul>';
			foreach ( $log as $e ) {
				$user = ! empty( $e['user'] ) ? get_userdata( (int) $e['user'] ) : null;
				echo '<li dir="auto">' . esc_html( get_date_from_gmt( $e['at'], 'Y-m-d H:i' ) . ' — ' . ( null === $e['old'] ? '—' : $e['old'] ) . ' ← ' . ( null === $e['new'] ? '—' : $e['new'] ) . ' (' . ( 'purchase' === $e['source'] ? __( 'من المشتريات', 'deco-store-core' ) : ( $user ? $user->display_name : __( 'يدوي', 'deco-store-core' ) ) ) . ')' ) . '</li>';
			}
			echo '</ul></div>';
		}
		echo '</div></div>';
	}

	/**
	 * Parse a submitted cost.
	 *
	 * @param string $raw Raw.
	 * @return array{ok:bool,value:?int}
	 */
	private static function parse_cost( $raw ) {
		$raw = trim( (string) $raw );
		if ( '' === $raw ) {
			return array(
				'ok'    => true,
				'value' => null,
			);
		}
		$value = Money::to_minor( wc_format_decimal( $raw ), DeliveryService::decimals() );
		return array(
			'ok'    => null !== $value,
			'value' => $value,
		);
	}

	/**
	 * Save product fields.
	 *
	 * @param \WC_Product $product Product being saved.
	 * @return void
	 */
	public static function save_product( $product ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verified its product-save nonce before this hook.
		if ( current_user_can( Capabilities::MANAGE_INVENTORY ) && isset( $_POST['ds_availability'] ) ) {
			$state = Availability::normalize( sanitize_key( wp_unslash( $_POST['ds_availability'] ) ) );
			$lead  = isset( $_POST['ds_lead_time_text'] ) ? sanitize_text_field( wp_unslash( $_POST['ds_lead_time_text'] ) ) : '';
			AvailabilityService::apply( $product, '' === $state ? Availability::IN_STOCK : $state, $lead );
		}
		if ( current_user_can( Capabilities::VIEW_COSTS ) && isset( $_POST['ds_purchase_cost'] ) ) {
			$cost = self::parse_cost( sanitize_text_field( wp_unslash( $_POST['ds_purchase_cost'] ) ) );
			if ( $cost['ok'] ) {
				Costs::set( $product, $cost['value'], 'manual', false );
			} elseif ( class_exists( '\WC_Admin_Meta_Boxes' ) ) {
				\WC_Admin_Meta_Boxes::add_error( __( 'سعر الشراء غير صالح؛ لم يُحفظ.', 'deco-store-core' ) );
			}
			$supplier = isset( $_POST['ds_supplier_id'] ) ? absint( $_POST['ds_supplier_id'] ) : 0;
			if ( $supplier && SupplierRepository::get( $supplier ) ) {
				$product->update_meta_data( '_ds_supplier_id', $supplier );
			} else {
				$product->delete_meta_data( '_ds_supplier_id' );
			}
		}
		// phpcs:enable
	}

	/**
	 * Variation fields.
	 *
	 * @param int      $loop           Index.
	 * @param array    $variation_data Data.
	 * @param \WP_Post $variation      Variation post.
	 * @return void
	 */
	public static function render_variation( $loop, $variation_data, $variation ) {
		$v = wc_get_product( $variation->ID );
		if ( ! $v || ! current_user_can( Capabilities::MANAGE_INVENTORY ) ) {
			return;
		}
		echo '<div class="ds-variation-fields">';
		woocommerce_wp_select(
			array(
				'id'            => 'ds_var_availability_' . $loop,
				'name'          => 'ds_var_availability[' . $loop . ']',
				'label'         => __( 'التوفر (Déco Store)', 'deco-store-core' ),
				'options'       => array( '' => __( 'مثل المنتج', 'deco-store-core' ) ) + Availability::labels(),
				'value'         => AvailabilityService::own( $v ),
				'wrapper_class' => 'form-row form-row-first',
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'                => 'ds_var_lead_' . $loop,
				'name'              => 'ds_var_lead[' . $loop . ']',
				'label'             => __( 'نص مدة التوصيل', 'deco-store-core' ),
				'value'             => (string) $v->get_meta( Availability::META_LEAD, true, 'edit' ),
				'wrapper_class'     => 'form-row form-row-last',
				'custom_attributes' => array( 'maxlength' => '120' ),
			)
		);
		if ( current_user_can( Capabilities::VIEW_COSTS ) ) {
			$cost = Costs::own( $v );
			woocommerce_wp_text_input(
				array(
					'id'                => 'ds_var_cost_' . $loop,
					'name'              => 'ds_var_cost[' . $loop . ']',
					/* translators: %s: currency symbol. */
					'label'             => sprintf( __( 'سعر الشراء (%s) — فارغ = سعر المنتج', 'deco-store-core' ), get_woocommerce_currency_symbol() ),
					'value'             => null === $cost ? '' : Money::to_decimal( $cost, DeliveryService::decimals() ),
					'data_type'         => 'price',
					'wrapper_class'     => 'form-row form-row-full',
					'custom_attributes' => array( 'dir' => 'ltr' ),
				)
			);
		}
		echo '</div>';
	}

	/**
	 * Save variation fields.
	 *
	 * @param \WC_Product_Variation $variation Variation.
	 * @param int                   $i         Index in the submitted arrays.
	 * @return void
	 */
	public static function save_variation( $variation, $i ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verified the save-variations nonce before this hook.
		if ( current_user_can( Capabilities::MANAGE_INVENTORY ) && isset( $_POST['ds_var_availability'][ $i ] ) ) {
			$state = Availability::normalize( sanitize_key( wp_unslash( $_POST['ds_var_availability'][ $i ] ) ) );
			$lead  = isset( $_POST['ds_var_lead'][ $i ] ) ? sanitize_text_field( wp_unslash( $_POST['ds_var_lead'][ $i ] ) ) : '';
			AvailabilityService::apply( $variation, $state, $lead );
		}
		if ( current_user_can( Capabilities::VIEW_COSTS ) && isset( $_POST['ds_var_cost'][ $i ] ) ) {
			$cost = self::parse_cost( sanitize_text_field( wp_unslash( $_POST['ds_var_cost'][ $i ] ) ) );
			if ( $cost['ok'] ) {
				Costs::set( $variation, $cost['value'], 'manual', false );
			}
		}
		// phpcs:enable
	}
}
