<?php
/**
 * "Déco Store — صفحة الهبوط" box on the WooCommerce product screen.
 *
 * Everything is saved as a draft first (with the product, or with the
 * box's own buttons). "Publish" copies the draft to the live page; the
 * page that was live is kept for one-step rollback. The configuration is
 * validated by LandingConfig on the server: when it is not valid nothing is
 * saved or published, the reasons are listed and the typed values are kept.
 *
 * @package DecoStore
 */

namespace DecoStore\Admin;

use DecoStore\Core\Capabilities;
use DecoStore\Delivery\DeliverySettings;
use DecoStore\Forms\FormRepository;
use DecoStore\Landing\LandingConfig;
use DecoStore\Landing\Repository;
use DecoStore\Landing\Router;
use DecoStore\Landing\SectionTypes;
use DecoStore\Landing\TemplateRegistry;
use DecoStore\Orders\Checkout;
use DecoStore\Orders\Motifs;

defined( 'ABSPATH' ) || exit;

/**
 * Product landing box.
 */
class ProductLandingBox {

	const NONCE    = 'ds_lp_save';
	const MAX_JSON = 262144;

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'add_meta_boxes_product', array( __CLASS__, 'add_box' ) );
		add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save' ), 20 );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Per-user transient key.
	 *
	 * @param string $what Name.
	 * @return string
	 */
	private static function key( $what ) {
		return 'ds_lp_' . $what . '_' . get_current_user_id();
	}

	/**
	 * Add the box (only for people who may edit landing pages).
	 *
	 * @return void
	 */
	public static function add_box() {
		if ( current_user_can( Capabilities::MANAGE_LANDING ) ) {
			add_meta_box( 'ds-landing-box', 'Déco Store — ' . __( 'صفحة الهبوط', 'deco-store-core' ), array( __CLASS__, 'render' ), 'product', 'normal', 'high' );
		}
	}

	/**
	 * Assets on the product screen.
	 *
	 * @return void
	 */
	public static function enqueue() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'product' !== $screen->id || ! current_user_can( Capabilities::MANAGE_LANDING ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'ds-core-admin', DS_CORE_URL . 'assets/admin.css', array(), DS_CORE_VERSION );
		wp_enqueue_script( 'ds-core-landing-admin', DS_CORE_URL . 'assets/landing-admin.js', array(), DS_CORE_VERSION, array( 'in_footer' => true ) );
	}

	/**
	 * Arabic text of a config error.
	 *
	 * @param array $error code + section.
	 * @return string
	 */
	public static function error_text( array $error ) {
		$map  = array(
			'bad_template'      => __( 'القالب غير معروف.', 'deco-store-core' ),
			'too_many_sections' => __( 'عدد الأقسام أكبر من المسموح (30).', 'deco-store-core' ),
			'unknown_section'   => __( 'قسم غير معروف.', 'deco-store-core' ),
			'duplicate_section' => __( 'هذا القسم لا يتكرر في الصفحة.', 'deco-store-core' ),
			'alt_required'      => __( 'كل صورة تحتاج وصفاً نصياً (يقرؤه قارئ الشاشة ويظهر إن لم تُحمَّل الصورة).', 'deco-store-core' ),
			'bad_video'         => __( 'رابط الفيديو غير مقبول: يوتيوب أو فيميو فقط (https).', 'deco-store-core' ),
			'too_many_items'    => __( 'عدد العناصر في القسم أكبر من المسموح (12).', 'deco-store-core' ),
			'bad_json'          => __( 'تعذّرت قراءة بيانات الأقسام.', 'deco-store-core' ),
		);
		$text = isset( $map[ $error['code'] ] ) ? $map[ $error['code'] ] : $error['code'];
		return '' !== $error['section'] ? $text . ' (' . $error['section'] . ')' : $text;
	}

	/**
	 * Save (runs with the product save).
	 *
	 * @param int $post_id Product id.
	 * @return void
	 */
	public static function save( $post_id ) {
		if ( ! isset( $_POST['ds_lp_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ds_lp_nonce'] ) ), self::NONCE . $post_id ) ) {
			return;
		}
		if ( ! current_user_can( Capabilities::MANAGE_LANDING ) || ! current_user_can( 'edit_product', $post_id ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown -- WooCommerce meta capability.
			return;
		}
		$product = wc_get_product( $post_id );
		if ( ! $product ) {
			return;
		}
		$action = isset( $_POST['ds_lp_action'] ) ? sanitize_key( wp_unslash( $_POST['ds_lp_action'] ) ) : 'draft';
		if ( 'rollback' === $action ) {
			self::notice( Repository::rollback( $product ) ? 'success' : 'error', Repository::can_rollback( $product ) ? __( 'تم استرجاع النسخة السابقة من صفحة الهبوط.', 'deco-store-core' ) : __( 'لا توجد نسخة سابقة.', 'deco-store-core' ) );
			return;
		}
		$json     = isset( $_POST['ds_lp_sections'] ) ? (string) wp_unslash( $_POST['ds_lp_sections'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Decoded and fully validated by LandingConfig.
		$raw      = isset( $_POST['ds_lp'] ) && is_array( $_POST['ds_lp'] ) ? wp_unslash( $_POST['ds_lp'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated by LandingConfig.
		$sections = strlen( $json ) <= self::MAX_JSON ? json_decode( $json, true ) : null;
		$current  = Repository::draft( $product )['config'];
		$template = isset( $raw['template'] ) ? (string) $raw['template'] : $current['template'];
		$input    = array(
			'template' => $current['template'],
			'sections' => is_array( $sections ) ? $sections : $current['sections'],
			'form'     => array( 'form_id' => isset( $raw['form_id'] ) ? $raw['form_id'] : 0 ),
			'cta'      => array(
				'label' => isset( $raw['cta_label'] ) ? $raw['cta_label'] : '',
			),
			'offers'   => array( 'preselect' => isset( $raw['preselect'] ) ? $raw['preselect'] : 0 ),
			'seo'      => array(
				'title'       => isset( $raw['seo_title'] ) ? $raw['seo_title'] : '',
				'description' => isset( $raw['seo_description'] ) ? $raw['seo_description'] : '',
			),
		);
		$result   = LandingConfig::normalize( $input );
		if ( ! is_array( $sections ) && '' !== $json ) {
			$result['errors'][] = array(
				'code'    => 'bad_json',
				'section' => '',
			);
		}
		$flag = isset( $raw['enabled'] ) && in_array( $raw['enabled'], array( 'yes', 'no' ), true ) ? $raw['enabled'] : '';
		if ( $result['errors'] ) {
			set_transient(
				self::key( 'typed' ),
				array(
					'id'       => $post_id,
					'sections' => is_array( $sections ) ? $sections : null,
					'raw'      => $raw,
				),
				15 * MINUTE_IN_SECONDS
			);
			$lines = array_unique( array_map( array( __CLASS__, 'error_text' ), $result['errors'] ) );
			self::notice( 'error', __( 'لم تُحفظ صفحة الهبوط. صحّح ما يلي:', 'deco-store-core' ) . ' ' . implode( ' · ', array_slice( $lines, 0, 6 ) ) );
			return;
		}
		delete_transient( self::key( 'typed' ) );
		$config = $template !== $result['config']['template'] ? LandingConfig::switch_template( $result['config'], $template ) : $result['config'];
		Repository::save_draft( $product, $flag, $config );
		if ( 'publish' === $action ) {
			Repository::publish( $product );
			self::notice( 'success', __( 'تم نشر صفحة الهبوط.', 'deco-store-core' ) );
		} else {
			self::notice( 'success', __( 'تم حفظ مسودة صفحة الهبوط. لم تُنشر بعد: اضغط «نشر» لتظهر للعملاء.', 'deco-store-core' ) );
		}
	}

	/**
	 * One sentence: are the motif lines shown to customers, and if not, what is missing.
	 *
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	private static function motif_status( $product ) {
		$fix = Checkout::unavailable_fix( Checkout::unavailable_detail( $product ) );
		if ( '' !== $fix ) {
			return __( 'الطلب متوقف لهذا المنتج:', 'deco-store-core' ) . ' ' . $fix;
		}
		$s = Motifs::status( $product );
		switch ( $s['code'] ) {
			case 'on':
				/* translators: %d: number of motifs. */
				return sprintf( __( 'مفعّلة: يختار الزبون من %d موتيف، لكل موتيف كميته.', 'deco-store-core' ), $s['count'] );
			case 'not_simple':
				return __( 'غير متاحة: الموتيفات تعمل مع «منتج عادي» (Simple) فقط.', 'deco-store-core' );
			case 'unpublished':
				/* translators: %d: number of motifs. */
				return sprintf( __( 'غير ظاهرة بعد: في المسودة %d موتيف لم تُنشر. اضغط «نشر».', 'deco-store-core' ), $s['count'] );
			case 'disabled':
				return __( 'غير ظاهرة: صفحة الهبوط غير مفعّلة لهذا المنتج.', 'deco-store-core' );
			case 'form_qty':
				return __( 'غير ظاهرة: نموذج الطلب المختار فيه حقل «الكمية» خاص به. اختر نموذجاً بدونه.', 'deco-store-core' );
		}
		return __( 'غير مفعّلة: أضف موتيفين على الأقل (صورة ورقم) في قسم «نموذج الطلب» ← «الموتيفات»، ثم اضغط «نشر».', 'deco-store-core' );
	}

	/**
	 * Queue a notice.
	 *
	 * @param string $type success | error.
	 * @param string $text Text.
	 * @return void
	 */
	private static function notice( $type, $text ) {
		set_transient( self::key( 'notice' ), array( $type, $text ), 5 * MINUTE_IN_SECONDS );
	}

	/**
	 * Show the queued notice on the product screen.
	 *
	 * @return void
	 */
	public static function notices() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'product' !== $screen->id ) {
			return;
		}
		$notice = get_transient( self::key( 'notice' ) );
		if ( is_array( $notice ) ) {
			delete_transient( self::key( 'notice' ) );
			echo '<div class="notice notice-' . esc_attr( $notice[0] ) . ' is-dismissible ds-lp-notice"><p>' . esc_html( $notice[1] ) . '</p></div>';
		}
	}

	/**
	 * Thumbnail URLs of the images used in a config (for the editor).
	 *
	 * @param array $sections Sections.
	 * @return array<int,string>
	 */
	private static function image_urls( array $sections ) {
		$urls = array();
		array_walk_recursive(
			$sections,
			static function ( $value, $key ) use ( &$urls ) {
				if ( 'id' === $key && is_int( $value ) && $value > 0 ) {
					$url = wp_get_attachment_image_url( $value, 'thumbnail' );
					if ( $url ) {
						$urls[ $value ] = $url;
					}
				}
			}
		);
		return $urls;
	}

	/**
	 * Render the box.
	 *
	 * @param \WP_Post $post Product post.
	 * @return void
	 */
	public static function render( $post ) {
		$product = wc_get_product( $post->ID );
		if ( ! $product ) {
			return;
		}
		$draft  = Repository::draft( $product );
		$config = $draft['config'];
		$typed  = get_transient( self::key( 'typed' ) );
		$raw    = array();
		if ( is_array( $typed ) && (int) $typed['id'] === (int) $post->ID ) {
			if ( is_array( $typed['sections'] ) ) {
				$config['sections'] = $typed['sections']; // Show what was typed, errors included.
			}
			$raw = (array) $typed['raw'];
		}
		$val       = static function ( $key, $fallback ) use ( $raw ) {
			return isset( $raw[ $key ] ) && is_string( $raw[ $key ] ) ? $raw[ $key ] : $fallback;
		};
		$flag      = $val( 'enabled', Repository::flag( $product ) );
		$enabled   = Repository::enabled( $product );
		$published = Repository::published( $product );
		$cards     = Checkout::selectable_offers( $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : $product );
		$types     = array();
		$used      = array_column( $config['sections'], 'type' );
		foreach ( SectionTypes::all() as $id => $def ) {
			if ( 'cta_band' === $id && ! in_array( 'cta_band', $used, true ) ) {
				continue; // Retired: one order button per page. Only shown to edit or delete an existing band.
			}
			$types[ $id ] = array(
				'label'    => SectionTypes::labels()[ $id ],
				'multiple' => $def['multiple'],
				'fields'   => $def['fields'],
			);
		}
		$data = array(
			'sections' => $config['sections'],
			'types'    => $types,
			'images'   => self::image_urls( $config['sections'] ),
			'i18n'     => array(
				'up'         => __( 'تحريك للأعلى', 'deco-store-core' ),
				'down'       => __( 'تحريك للأسفل', 'deco-store-core' ),
				'edit'       => __( 'تعديل', 'deco-store-core' ),
				'close'      => __( 'إغلاق', 'deco-store-core' ),
				'remove'     => __( 'حذف', 'deco-store-core' ),
				'shown'      => __( 'ظاهر', 'deco-store-core' ),
				'empty'      => __( 'فارغ — لن يظهر حتى تضيف محتوى', 'deco-store-core' ),
				'fromWc'     => __( 'من ووكومرس', 'deco-store-core' ),
				'locked'     => __( 'لا يمكن إخفاؤه: الصفحة يجب أن تبقى قابلة للطلب', 'deco-store-core' ),
				'addItem'    => __( 'إضافة عنصر', 'deco-store-core' ),
				'chooseImg'  => __( 'اختيار صورة', 'deco-store-core' ),
				'removeImg'  => __( 'إزالة الصورة', 'deco-store-core' ),
				'alt'        => __( 'وصف الصورة (إلزامي)', 'deco-store-core' ),
				'item'       => __( 'عنصر', 'deco-store-core' ),
				'moved'      => __( 'تم النقل', 'deco-store-core' ),
				'added'      => __( 'تمت الإضافة', 'deco-store-core' ),
				'removed'    => __( 'تم الحذف', 'deco-store-core' ),
				'mediaTitle' => __( 'اختر صورة', 'deco-store-core' ),
				'mediaBtn'   => __( 'استخدام هذه الصورة', 'deco-store-core' ),
				'fields'     => array(
					'headline'       => __( 'العنوان (اتركه فارغاً لاسم المنتج)', 'deco-store-core' ),
					'subheadline'    => __( 'نص قصير تحت العنوان', 'deco-store-core' ),
					'image'          => __( 'الصورة (فارغ = صورة المنتج)', 'deco-store-core' ),
					'show_price'     => __( 'إظهار السعر', 'deco-store-core' ),
					'title'          => __( 'العنوان', 'deco-store-core' ),
					'items'          => __( 'العناصر', 'deco-store-core' ),
					'caption'        => __( 'النص', 'deco-store-core' ),
					'text'           => __( 'النص', 'deco-store-core' ),
					'use_attributes' => __( 'إظهار خصائص المنتج من ووكومرس (الأبعاد، المواد…)', 'deco-store-core' ),
					'rows'           => __( 'سطور إضافية', 'deco-store-core' ),
					'label'          => __( 'العنوان', 'deco-store-core' ),
					'value'          => __( 'القيمة', 'deco-store-core' ),
					'before'         => __( 'صورة «قبل»', 'deco-store-core' ),
					'after'          => __( 'صورة «بعد»', 'deco-store-core' ),
					'q'              => __( 'السؤال', 'deco-store-core' ),
					'a'              => __( 'الجواب', 'deco-store-core' ),
					'link_to_form'   => __( 'الضغط على الصورة ينقل إلى نموذج الطلب', 'deco-store-core' ),
					'url'            => __( 'رابط يوتيوب أو فيميو', 'deco-store-core' ),
					'motifs'         => __( 'الموتيفات (للطلب بعدة موتيفات): أضف كل موتيف بصورته ورقمه. يتفعّل عند وجود موتيفين أو أكثر.', 'deco-store-core' ),
					'ref'            => __( 'رقم الموتيف (مثلاً 0176)', 'deco-store-core' ),
					'motif_grid'     => __( 'عرض الموتيفات كصور بدل القائمة المنسدلة', 'deco-store-core' ),
				),
			),
		);
		wp_nonce_field( self::NONCE . $post->ID, 'ds_lp_nonce' );
		?>
		<div class="ds-lp-box">
			<input type="hidden" name="ds_lp_sections" id="ds-lp-sections" value="">
			<script type="application/json" id="ds-lp-data"><?php echo wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>

			<div class="ds-lp-box__status">
				<p>
					<strong><?php esc_html_e( 'الحالة:', 'deco-store-core' ); ?></strong>
					<?php
					if ( ! $enabled ) {
						esc_html_e( 'صفحة المنتج العادية من ووكومرس (صفحة الهبوط غير مفعّلة).', 'deco-store-core' );
					} elseif ( ! $published['stored'] ) {
						esc_html_e( 'صفحة هبوط تلقائية من بيانات ووكومرس (لم تُنشر أي تعديلات بعد).', 'deco-store-core' );
					} else {
						esc_html_e( 'صفحة الهبوط منشورة.', 'deco-store-core' );
					}
					if ( Repository::has_unpublished( $product ) ) {
						echo ' <span class="ds-badge ds-badge--warn">' . esc_html__( 'توجد تعديلات غير منشورة', 'deco-store-core' ) . '</span>';
					}
					?>
				</p>
				<ul class="ds-lp-box__check">
					<?php
					$checks = array(
						array( '' !== $product->get_price() || $product->is_type( 'variable' ), __( 'السعر محدد في ووكومرس', 'deco-store-core' ) ),
						array( (bool) $product->get_image_id(), __( 'صورة المنتج الرئيسية', 'deco-store-core' ) ),
						array( (bool) FormRepository::default_id(), __( 'نموذج الطلب', 'deco-store-core' ) ),
						array( (bool) DeliverySettings::enabled_methods(), __( 'طريقة توصيل مفعّلة', 'deco-store-core' ) ),
						array( Checkout::sellable( $product ), __( 'المنتج متوفر للطلب', 'deco-store-core' ) ),
					);
					foreach ( $checks as $c ) {
						echo '<li class="' . ( $c[0] ? 'is-ok' : 'is-warn' ) . '">' . ( $c[0] ? '✓ ' : '! ' ) . esc_html( $c[1] ) . '</li>';
					}
					?>
				</ul>
			</div>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="ds-lp-enabled"><?php esc_html_e( 'صفحة الهبوط', 'deco-store-core' ); ?></label></th>
					<td>
						<select id="ds-lp-enabled" name="ds_lp[enabled]">
							<option value="" <?php selected( $flag, '' ); ?>><?php esc_html_e( 'حسب إعداد المتجر', 'deco-store-core' ); ?></option>
							<option value="yes" <?php selected( $flag, 'yes' ); ?>><?php esc_html_e( 'مفعّلة لهذا المنتج', 'deco-store-core' ); ?></option>
							<option value="no" <?php selected( $flag, 'no' ); ?>><?php esc_html_e( 'معطّلة (صفحة ووكومرس العادية)', 'deco-store-core' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'القالب', 'deco-store-core' ); ?></th>
					<td>
						<fieldset class="ds-lp-templates">
							<legend class="screen-reader-text"><?php esc_html_e( 'القالب', 'deco-store-core' ); ?></legend>
							<?php foreach ( TemplateRegistry::labels() as $id => $label ) : ?>
								<label class="ds-lp-template">
									<input type="radio" name="ds_lp[template]" value="<?php echo esc_attr( $id ); ?>" <?php checked( $val( 'template', $config['template'] ), $id ); ?>>
									<strong><?php echo esc_html( $label[0] ); ?></strong>
									<span><?php echo esc_html( $label[1] ); ?></span>
								</label>
							<?php endforeach; ?>
						</fieldset>
						<p class="description"><?php esc_html_e( 'تغيير القالب يعيد ترتيب الأقسام عند الحفظ ولا يحذف أي محتوى.', 'deco-store-core' ); ?></p>
					</td>
				</tr>
			</table>

			<h3><?php esc_html_e( 'الأقسام', 'deco-store-core' ); ?></h3>
			<p class="description"><?php esc_html_e( 'رتّب الأقسام بالأسهم، وأخفِ ما لا تحتاجه. الأقسام الفارغة لا تظهر للعملاء. لا نضيف أي نص تسويقي من عندنا: اكتب محتواك أو اتركه فارغاً.', 'deco-store-core' ); ?></p>
			<div id="ds-lp-editor" class="ds-lp-editor"></div>
			<p class="ds-lp-add">
				<label for="ds-lp-add-type"><?php esc_html_e( 'إضافة قسم:', 'deco-store-core' ); ?></label>
				<select id="ds-lp-add-type"></select>
				<button type="button" class="button" id="ds-lp-add"><?php esc_html_e( 'إضافة', 'deco-store-core' ); ?></button>
			</p>
			<p class="screen-reader-text" id="ds-lp-status" role="status" aria-live="polite"></p>

			<h3><?php esc_html_e( 'الطلب والعروض', 'deco-store-core' ); ?></h3>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="ds-lp-form"><?php esc_html_e( 'نموذج الطلب', 'deco-store-core' ); ?></label></th>
					<td>
						<select id="ds-lp-form" name="ds_lp[form_id]">
							<option value="0"><?php esc_html_e( 'النموذج الافتراضي', 'deco-store-core' ); ?></option>
							<?php foreach ( FormRepository::all() as $f ) : ?>
								<option value="<?php echo esc_attr( (string) $f['id'] ); ?>" <?php selected( (int) $val( 'form_id', (string) $config['form']['form_id'] ), $f['id'] ); ?>><?php echo esc_html( $f['name'] ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'مكان النموذج = مكان قسم «نموذج الطلب» في القائمة أعلاه. الأسعار تُحسب دائماً في الخادم.', 'deco-store-core' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'الموتيفات', 'deco-store-core' ); ?></th>
					<td><p class="ds-lp-motif-status"><?php echo esc_html( self::motif_status( $product ) ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="ds-lp-cta"><?php esc_html_e( 'نص زر الطلب', 'deco-store-core' ); ?></label></th>
					<td><input type="text" id="ds-lp-cta" name="ds_lp[cta_label]" maxlength="40" class="regular-text" placeholder="<?php esc_attr_e( 'اطلب الآن', 'deco-store-core' ); ?>" value="<?php echo esc_attr( $val( 'cta_label', $config['cta']['label'] ) ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="ds-lp-preselect"><?php esc_html_e( 'العرض المختار مسبقاً', 'deco-store-core' ); ?></label></th>
					<td>
						<select id="ds-lp-preselect" name="ds_lp[preselect]">
							<option value="0"><?php esc_html_e( 'لا شيء', 'deco-store-core' ); ?></option>
							<?php foreach ( $cards as $o ) : ?>
								<option value="<?php echo esc_attr( (string) $o['id'] ); ?>" <?php selected( (int) $val( 'preselect', (string) $config['offers']['preselect'] ), $o['id'] ); ?>><?php echo esc_html( $o['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
						<?php if ( ! $cards ) : ?>
							<p class="description"><?php esc_html_e( 'لا توجد عروض «يختارها العميل» تشمل هذا المنتج. أنشئها من Déco Store ← العروض.', 'deco-store-core' ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
			</table>

			<h3><?php esc_html_e( 'محركات البحث', 'deco-store-core' ); ?></h3>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="ds-lp-seo-title"><?php esc_html_e( 'عنوان الصفحة', 'deco-store-core' ); ?></label></th>
					<td><input type="text" id="ds-lp-seo-title" name="ds_lp[seo_title]" maxlength="70" class="regular-text" value="<?php echo esc_attr( $val( 'seo_title', $config['seo']['title'] ) ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="ds-lp-seo-desc"><?php esc_html_e( 'الوصف', 'deco-store-core' ); ?></label></th>
					<td><input type="text" id="ds-lp-seo-desc" name="ds_lp[seo_description]" maxlength="170" class="large-text" value="<?php echo esc_attr( $val( 'seo_description', $config['seo']['description'] ) ); ?>">
					<p class="description"><?php esc_html_e( 'لا يُستخدمان إذا كانت إضافة Yoast أو Rank Math مفعّلة (هي التي تتحكم).', 'deco-store-core' ); ?></p></td>
				</tr>
			</table>

			<p class="ds-lp-box__actions">
				<button type="submit" class="button" name="ds_lp_action" value="draft"><?php esc_html_e( 'حفظ كمسودة', 'deco-store-core' ); ?></button>
				<a class="button" target="_blank" rel="noopener" href="<?php echo esc_url( Router::preview_url( $post->ID ) ); ?>"><?php esc_html_e( 'معاينة المسودة', 'deco-store-core' ); ?></a>
				<button type="submit" class="button button-primary" name="ds_lp_action" value="publish"><?php esc_html_e( 'نشر صفحة الهبوط', 'deco-store-core' ); ?></button>
				<?php if ( Repository::can_rollback( $product ) ) : ?>
					<button type="submit" class="button-link" name="ds_lp_action" value="rollback"><?php esc_html_e( 'استرجاع النسخة المنشورة السابقة', 'deco-store-core' ); ?></button>
				<?php endif; ?>
			</p>
			<p class="description"><?php esc_html_e( 'المعاينة تعرض آخر مسودة محفوظة: احفظ أولاً. زر «تحديث» المنتج يحفظ المسودة أيضاً ولا ينشرها.', 'deco-store-core' ); ?></p>
		</div>
		<?php
	}
}
