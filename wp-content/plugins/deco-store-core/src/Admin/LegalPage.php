<?php
/**
 * Legal pages screen: what is missing, create the drafts, publish.
 *
 * @package DecoStore
 */

namespace DecoStore\Admin;

use DecoStore\Core\Capabilities;
use DecoStore\Legal\Pages;
use DecoStore\Legal\Templates;

defined( 'ABSPATH' ) || exit;

/**
 * Admin screen.
 */
class LegalPage {

	const SLUG = 'deco-store-legal';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_post_ds_legal_sync', array( __CLASS__, 'handle_sync' ) );
		add_action( 'admin_post_ds_legal_publish', array( __CLASS__, 'handle_publish' ) );
	}

	/**
	 * Menu entry.
	 *
	 * @param string $parent_slug Parent menu slug.
	 * @return void
	 */
	public static function register_menu( $parent_slug ) {
		add_submenu_page( $parent_slug, __( 'الصفحات القانونية', 'deco-store-core' ), __( 'الصفحات القانونية', 'deco-store-core' ), Capabilities::MANAGE_SETTINGS, self::SLUG, array( __CLASS__, 'render' ) );
	}

	/**
	 * Check capability and nonce, then go back to the screen with a result.
	 *
	 * @param string $action Action name.
	 * @return void
	 */
	private static function begin( $action ) {
		if ( ! current_user_can( Capabilities::MANAGE_SETTINGS ) ) {
			wp_die( esc_html__( 'ليست لديك صلاحية.', 'deco-store-core' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
	}

	/**
	 * Create or refresh drafts.
	 *
	 * @return void
	 */
	public static function handle_sync() {
		self::begin( 'ds_legal_sync' );
		Pages::sync();
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => self::SLUG,
					'ds_done' => 'sync',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Publish the complete pages.
	 *
	 * @return void
	 */
	public static function handle_publish() {
		self::begin( 'ds_legal_publish' );
		Pages::publish();
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => self::SLUG,
					'ds_done' => 'publish',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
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
		$biz    = Pages::business();
		$fields = Templates::fields();
		$done   = isset( $_GET['ds_done'] ) ? sanitize_key( wp_unslash( $_GET['ds_done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice.
		$link   = add_query_arg(
			array(
				'page' => Menu::SLUG_SETTINGS,
				'tab'  => 'business',
			),
			admin_url( 'admin.php' )
		);
		?>
		<div class="wrap ds-admin">
			<h1><?php esc_html_e( 'Déco Store — الصفحات القانونية', 'deco-store-core' ); ?></h1>
			<?php if ( 'sync' === $done ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'تم إنشاء الصفحات كمسودات أو تحديثها. الصفحات التي عدّلتَ نصها بنفسك لم تُمسّ.', 'deco-store-core' ); ?></p></div>
			<?php elseif ( 'publish' === $done ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'نُشرت الصفحات المكتملة. الصفحات الناقصة بقيت مسودات.', 'deco-store-core' ); ?></p></div>
			<?php endif; ?>
			<p><?php esc_html_e( 'هذه نصوص جاهزة تُملأ من بيانات نشاطك، ولا تحتوي أي معلومة من عندنا. اقرأها قبل النشر وتأكد أنها تناسب نشاطك وقوانين بلدك. ليست استشارة قانونية.', 'deco-store-core' ); ?></p>
			<p><a class="button" href="<?php echo esc_url( $link ); ?>"><?php esc_html_e( 'تعديل بيانات النشاط', 'deco-store-core' ); ?></a></p>
			<div class="ds-table-wrap">
			<table class="widefat striped">
				<thead><tr><th><?php esc_html_e( 'الصفحة', 'deco-store-core' ); ?></th><th><?php esc_html_e( 'الحالة', 'deco-store-core' ); ?></th><th><?php esc_html_e( 'ما ينقص', 'deco-store-core' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( Templates::pages() as $slug => $title ) : ?>
					<?php
					$page    = Pages::find( $slug );
					$missing = Templates::missing( $slug, $biz );
					$state   = __( 'لم تُنشأ بعد', 'deco-store-core' );
					if ( $page ) {
						$state = 'publish' === $page->post_status ? __( 'منشورة', 'deco-store-core' ) : __( 'مسودة', 'deco-store-core' );
					}
					?>
					<tr>
						<td>
						<?php
						if ( $page ) {
							echo '<a href="' . esc_url( (string) get_edit_post_link( $page->ID ) ) . '">' . esc_html( $title ) . '</a>';
						} else {
							echo esc_html( $title );
						}
						?>
						</td>
						<td><?php echo esc_html( $state ); ?></td>
						<td>
						<?php
						echo $missing ? esc_html(
							implode(
								'، ',
								array_map(
									static function ( $key ) use ( $fields ) {
										return $fields[ $key ];
									},
									$missing
								)
							)
						) : '—';
						?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>
			<p>
				<?php
				foreach ( array(
					'ds_legal_sync'    => __( 'إنشاء الصفحات (مسودات) أو تحديث نصوصها', 'deco-store-core' ),
					'ds_legal_publish' => __( 'نشر الصفحات المكتملة', 'deco-store-core' ),
				) as $action => $label ) :
					?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-inline-end:8px">
						<input type="hidden" name="action" value="<?php echo esc_attr( $action ); ?>">
						<?php wp_nonce_field( $action ); ?>
						<button type="submit" class="button <?php echo 'ds_legal_publish' === $action ? 'button-primary' : ''; ?>"><?php echo esc_html( $label ); ?></button>
					</form>
				<?php endforeach; ?>
			</p>
			<p class="description"><?php esc_html_e( 'أين يجدها الزائر: في أسفل كل صفحة من الموقع (شريط التذييل)، وتحت زر الطلب في نموذج الطلب يظهر سطر «بإرسال الطلب فأنت توافق على شروط البيع وسياسة الخصوصية» بشرط نشر هاتين الصفحتين.', 'deco-store-core' ); ?></p>
			<p class="description"><?php esc_html_e( 'عند النشر تُسجَّل صفحة الخصوصية كصفحة سياسة الخصوصية في ووردبريس، وتُضاف الروابط إلى قائمة التذييل إن لم تكن لها قائمة بعد.', 'deco-store-core' ); ?></p>
		</div>
		<?php
	}
}
