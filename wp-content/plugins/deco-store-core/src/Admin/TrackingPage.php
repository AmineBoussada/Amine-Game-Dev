<?php
/**
 * Tracking settings screen: Facebook Pixel, TikTok Pixel, server events, consent.
 *
 * @package DecoStore
 */

namespace DecoStore\Admin;

use DecoStore\Core\Capabilities;
use DecoStore\Tracking\Config;

defined( 'ABSPATH' ) || exit;

/**
 * Admin screen.
 */
class TrackingPage {

	const SLUG = 'deco-store-tracking';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_post_ds_tracking_save', array( __CLASS__, 'handle_save' ) );
	}

	/**
	 * Menu entry.
	 *
	 * @param string $parent_slug Parent menu slug.
	 * @return void
	 */
	public static function register_menu( $parent_slug ) {
		add_submenu_page( $parent_slug, __( 'التتبع والإعلانات', 'deco-store-core' ), __( 'التتبع والإعلانات', 'deco-store-core' ), Capabilities::MANAGE_SETTINGS, self::SLUG, array( __CLASS__, 'render' ) );
	}

	/**
	 * Save.
	 *
	 * @return void
	 */
	public static function handle_save() {
		if ( ! current_user_can( Capabilities::MANAGE_SETTINGS ) ) {
			wp_die( esc_html__( 'ليست لديك صلاحية.', 'deco-store-core' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'ds_tracking_save' );
		$input  = isset( $_POST['ds_tracking'] ) && is_array( $_POST['ds_tracking'] ) ? wp_unslash( $_POST['ds_tracking'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated by Config::sanitize().
		$result = Config::sanitize( $input, Config::all() );
		Config::save( $result['config'] );
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => self::SLUG,
					'ds_done' => $result['errors'] ? 'errors' : 'saved',
					'ds_bad'  => implode( ',', $result['errors'] ),
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Field labels.
	 *
	 * @return array<string,string>
	 */
	private static function labels() {
		return array(
			'fb_pixel_id'    => __( 'معرّف بكسل فيسبوك (Pixel ID)', 'deco-store-core' ),
			'fb_token'       => __( 'رمز الوصول لفيسبوك (Conversions API)', 'deco-store-core' ),
			'fb_test_code'   => __( 'رمز اختبار الأحداث لفيسبوك', 'deco-store-core' ),
			'fb_api_version' => __( 'إصدار واجهة فيسبوك', 'deco-store-core' ),
			'tt_pixel_id'    => __( 'معرّف بكسل تيك توك (Pixel Code)', 'deco-store-core' ),
			'tt_token'       => __( 'رمز الوصول لتيك توك (Events API)', 'deco-store-core' ),
			'tt_test_code'   => __( 'رمز اختبار الأحداث لتيك توك', 'deco-store-core' ),
		);
	}

	/**
	 * One text row.
	 *
	 * @param string $key    Field key.
	 * @param array  $c      Config.
	 * @param string $hint   Help text.
	 * @param bool   $secret Secret (never printed back).
	 * @return void
	 */
	private static function row( $key, array $c, $hint, $secret = false ) {
		$labels = self::labels();
		$id     = 'ds-trk-' . $key;
		?>
		<tr>
			<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $labels[ $key ] ); ?></label></th>
			<td>
				<input type="<?php echo $secret ? 'password' : 'text'; ?>" id="<?php echo esc_attr( $id ); ?>" name="ds_tracking[<?php echo esc_attr( $key ); ?>]" class="regular-text" dir="ltr" autocomplete="off" value="<?php echo $secret ? '' : esc_attr( (string) $c[ $key ] ); ?>" placeholder="<?php echo $secret && '' !== $c[ $key ] ? esc_attr__( '•••••• محفوظ. اتركه فارغاً للإبقاء عليه', 'deco-store-core' ) : ''; ?>">
				<?php if ( $secret && '' !== $c[ $key ] ) : ?>
					<label><input type="checkbox" name="ds_tracking[<?php echo esc_attr( $key ); ?>_clear]" value="1"> <?php esc_html_e( 'حذف الرمز المحفوظ', 'deco-store-core' ); ?></label>
				<?php endif; ?>
				<p class="description"><?php echo esc_html( $hint ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Render.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( Capabilities::MANAGE_SETTINGS ) ) {
			wp_die( esc_html__( 'ليست لديك صلاحية عرض هذه الصفحة.', 'deco-store-core' ), '', array( 'response' => 403 ) );
		}
		$c      = Config::all();
		$done   = isset( $_GET['ds_done'] ) ? sanitize_key( wp_unslash( $_GET['ds_done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice.
		$bad    = isset( $_GET['ds_bad'] ) ? array_filter( explode( ',', sanitize_text_field( wp_unslash( $_GET['ds_bad'] ) ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$labels = self::labels();
		?>
		<div class="wrap ds-admin">
			<h1><?php esc_html_e( 'Déco Store — التتبع والإعلانات', 'deco-store-core' ); ?></h1>
			<?php if ( 'saved' === $done ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'تم الحفظ.', 'deco-store-core' ); ?></p></div>
			<?php elseif ( 'errors' === $done ) : ?>
				<div class="notice notice-error"><p>
					<?php
					echo esc_html(
						__( 'قيمة غير صالحة (لم تُحفظ): ', 'deco-store-core' ) . implode(
							'، ',
							array_map(
								static function ( $key ) use ( $labels ) {
									return isset( $labels[ $key ] ) ? $labels[ $key ] : $key;
								},
								$bad
							)
						)
					);
					?>
				</p></div>
			<?php endif; ?>
			<p><?php esc_html_e( 'التتبع متوقف حتى تفعّله. المعرّفات والرموز تأتي من حسابك في فيسبوك وتيك توك، ولا نملك أياً منها. تُحفظ الرموز في الموقع ولا تُعرض مرة أخرى.', 'deco-store-core' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="ds_tracking_save">
				<?php wp_nonce_field( 'ds_tracking_save' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'التتبع', 'deco-store-core' ); ?></th>
						<td><label><input type="checkbox" name="ds_tracking[enabled]" value="1" <?php checked( ! empty( $c['enabled'] ) ); ?>> <?php esc_html_e( 'تفعيل البكسل والأحداث', 'deco-store-core' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'موافقة الزائر', 'deco-store-core' ); ?></th>
						<td>
							<label><input type="radio" name="ds_tracking[consent]" value="banner" <?php checked( 'banner', $c['consent'] ); ?>> <?php esc_html_e( 'شريط موافقة: لا يُحمَّل أي بكسل ولا تُرسل أي أحداث إلا بعد الموافقة (مستحسن)', 'deco-store-core' ); ?></label><br>
							<label><input type="radio" name="ds_tracking[consent]" value="always" <?php checked( 'always', $c['consent'] ); ?>> <?php esc_html_e( 'بدون شريط: يعمل دائماً. تأكد أن هذا يناسب القانون في بلدك', 'deco-store-core' ); ?></label>
						</td>
					</tr>
					<?php
					self::row( 'fb_pixel_id', $c, __( 'أرقام فقط. تجده في مدير الأحداث (Events Manager) في فيسبوك.', 'deco-store-core' ) );
					self::row( 'fb_token', $c, __( 'يُنشأ في مدير الأحداث ← الإعدادات ← Conversions API. بدونه يعمل البكسل في المتصفح فقط.', 'deco-store-core' ), true );
					self::row( 'fb_test_code', $c, __( 'للتجربة فقط (يبدأ عادةً بـ TEST). اتركه فارغاً في الإنتاج وإلا لن تُحسب الأحداث في الإعلانات.', 'deco-store-core' ) );
					self::row( 'fb_api_version', $c, __( 'مثال v22.0. تحقق من الإصدار الحالي في موقع مطوري فيسبوك إن توقفت الأحداث.', 'deco-store-core' ) );
					self::row( 'tt_pixel_id', $c, __( 'يوجد في مدير أحداث تيك توك (TikTok Events Manager).', 'deco-store-core' ) );
					self::row( 'tt_token', $c, __( 'رمز الوصول لواجهة الأحداث. بدونه يعمل البكسل في المتصفح فقط.', 'deco-store-core' ), true );
					self::row( 'tt_test_code', $c, __( 'للتجربة فقط. اتركه فارغاً في الإنتاج.', 'deco-store-core' ) );
					?>
				</table>
				<p class="description"><?php esc_html_e( 'الأحداث: مشاهدة المنتج، بدء الطلب، إتمام الطلب. حدث إتمام الطلب يُرسل من المتصفح ومن الخادم بنفس المعرّف حتى لا يُحسب مرتين. الاسم والهاتف يُرسلان مشفّرين، ولا يُرسل عنوان التوصيل.', 'deco-store-core' ); ?></p>
				<?php submit_button( __( 'حفظ التغييرات', 'deco-store-core' ) ); ?>
			</form>
		</div>
		<?php
	}
}
