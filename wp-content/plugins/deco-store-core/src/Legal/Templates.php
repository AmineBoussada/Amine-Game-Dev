<?php
/**
 * Legal page templates (pure functions, unit-tested).
 *
 * Every business fact comes from the owner's settings. A page whose required
 * fields are empty is reported as incomplete and is never published.
 * The texts are templates, not legal advice.
 *
 * @package DecoStore
 */

namespace DecoStore\Legal;

defined( 'ABSPATH' ) || exit;

/**
 * Page list, required fields and page bodies.
 */
class Templates {

	/**
	 * Business fields: key => short label (the settings screen shows these).
	 *
	 * @return array<string,string>
	 */
	public static function fields() {
		return array(
			'business_name'      => __( 'اسم النشاط التجاري', 'deco-store-core' ),
			'business_address'   => __( 'عنوان النشاط', 'deco-store-core' ),
			'business_phone'     => __( 'رقم الهاتف', 'deco-store-core' ),
			'business_email'     => __( 'البريد الإلكتروني', 'deco-store-core' ),
			'business_hours'     => __( 'ساعات العمل', 'deco-store-core' ),
			'return_policy'      => __( 'سياسة الاسترجاع', 'deco-store-core' ),
			'return_days'        => __( 'مدة الاسترجاع بالأيام', 'deco-store-core' ),
			'return_shipping'    => __( 'من يتحمل شحن الإرجاع', 'deco-store-core' ),
			'return_conditions'  => __( 'شروط الاسترجاع', 'deco-store-core' ),
			'delivery_time_text' => __( 'مدة التوصيل', 'deco-store-core' ),
		);
	}

	/**
	 * Pages: slug => title.
	 *
	 * @return array<string,string>
	 */
	public static function pages() {
		return array(
			'privacy'  => __( 'سياسة الخصوصية', 'deco-store-core' ),
			'terms'    => __( 'شروط البيع', 'deco-store-core' ),
			'returns'  => __( 'سياسة الاسترجاع والتبديل', 'deco-store-core' ),
			'delivery' => __( 'سياسة التوصيل', 'deco-store-core' ),
			'contact'  => __( 'اتصل بنا', 'deco-store-core' ),
		);
	}

	/**
	 * Fields a page needs before it may be published.
	 *
	 * @param string $slug Page slug.
	 * @param array  $biz  Business values.
	 * @return string[] Required keys.
	 */
	public static function required( $slug, array $biz ) {
		switch ( $slug ) {
			case 'privacy':
				return array( 'business_name', 'business_address', 'business_email' );
			case 'terms':
				return array( 'business_name', 'business_address', 'business_phone' );
			case 'returns':
				$need = array( 'business_name', 'return_policy' );
				if ( isset( $biz['return_policy'] ) && 'accepted' === $biz['return_policy'] ) {
					$need = array_merge( $need, array( 'return_days', 'return_shipping', 'return_conditions' ) );
				}
				return $need;
			case 'delivery':
				return array( 'business_name', 'delivery_time_text' );
			case 'contact':
				return array( 'business_name', 'business_phone', 'business_address' );
		}
		return array();
	}

	/**
	 * Required fields that are still empty.
	 *
	 * @param string $slug Page slug.
	 * @param array  $biz  Business values.
	 * @return string[] Missing keys.
	 */
	public static function missing( $slug, array $biz ) {
		$missing = array();
		foreach ( self::required( $slug, $biz ) as $key ) {
			$value = isset( $biz[ $key ] ) ? $biz[ $key ] : '';
			if ( '' === trim( (string) $value ) || 0 === $value ) {
				$missing[] = $key;
			}
		}
		return $missing;
	}

	/**
	 * Escape.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	private static function e( $value ) {
		return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Line with a value, or ''.
	 *
	 * @param string $label Label.
	 * @param mixed  $value Value.
	 * @return string
	 */
	private static function item( $label, $value ) {
		return '' === trim( (string) $value ) ? '' : '<li><strong>' . self::e( $label ) . ':</strong> ' . self::e( $value ) . '</li>';
	}

	/**
	 * Page body (HTML). Only the owner's values are inserted, escaped.
	 *
	 * @param string $slug Page slug.
	 * @param array  $biz  Business values.
	 * @return string
	 */
	public static function render( $slug, array $biz ) {
		$biz = array_merge( array_fill_keys( array_keys( self::fields() ), '' ), $biz );
		$n   = self::e( $biz['business_name'] );
		$out = '';
		switch ( $slug ) {
			case 'privacy':
				/* translators: %s: business name. */
				$out .= '<p>' . sprintf( self::e( __( 'توضح هذه السياسة كيف يتعامل %s مع بياناتك عندما تطلب منتجاً من هذا الموقع.', 'deco-store-core' ) ), '<strong>' . $n . '</strong>' ) . '</p>';
				$out .= '<h2>' . self::e( __( 'من نحن', 'deco-store-core' ) ) . '</h2><ul>' . self::item( __( 'الاسم', 'deco-store-core' ), $biz['business_name'] ) . self::item( __( 'العنوان', 'deco-store-core' ), $biz['business_address'] ) . self::item( __( 'البريد الإلكتروني', 'deco-store-core' ), $biz['business_email'] ) . self::item( __( 'الهاتف', 'deco-store-core' ), $biz['business_phone'] ) . '</ul>';
				$out .= '<h2>' . self::e( __( 'البيانات التي نجمعها', 'deco-store-core' ) ) . '</h2><p>' . self::e( __( 'عند تعبئة نموذج الطلب نحفظ المعلومات التي تكتبها: الاسم ورقم الهاتف والولاية والبلدية والعنوان والملاحظات وأي إجابات أخرى في النموذج. نحفظ كذلك المنتج والكمية وسعر الطلب.', 'deco-store-core' ) ) . '</p>';
				$out .= '<p>' . self::e( __( 'لمنع الطلبات المتكررة والمسيئة نحفظ بصمة مشفّرة غير قابلة للقراءة من عنوان الاتصال بالإنترنت، ولا نحفظ العنوان نفسه.', 'deco-store-core' ) ) . '</p>';
				$out .= '<h2>' . self::e( __( 'كيف نستعمل بياناتك', 'deco-store-core' ) ) . '</h2><p>' . self::e( __( 'نستعمل بياناتك لتسجيل طلبك وتجهيزه وتوصيله والتواصل معك بشأنه. نشارك المعلومات اللازمة للتوصيل فقط مع شركة التوصيل.', 'deco-store-core' ) ) . '</p>';
				$out .= '<h2>' . self::e( __( 'حقوقك', 'deco-store-core' ) ) . '</h2><p>' . self::e( __( 'يمكنك أن تطلب نسخة من بياناتك أو تصحيحها أو حذفها بمراسلتنا على البريد الإلكتروني أعلاه. قد نحتفظ بسجل الطلب إذا كان ذلك لازماً للمحاسبة.', 'deco-store-core' ) ) . '</p>';
				/**
				 * Extra privacy paragraphs (HTML), e.g. advertising pixels when they are enabled.
				 *
				 * @param string $html Extra HTML.
				 */
				$out .= (string) apply_filters( 'ds_core_legal_privacy_extra', '' );
				break;
			case 'terms':
				$out .= '<h2>' . self::e( __( 'البائع', 'deco-store-core' ) ) . '</h2><ul>' . self::item( __( 'الاسم', 'deco-store-core' ), $biz['business_name'] ) . self::item( __( 'العنوان', 'deco-store-core' ), $biz['business_address'] ) . self::item( __( 'الهاتف', 'deco-store-core' ), $biz['business_phone'] ) . self::item( __( 'البريد الإلكتروني', 'deco-store-core' ), $biz['business_email'] ) . '</ul>';
				$out .= '<h2>' . self::e( __( 'الطلب والدفع', 'deco-store-core' ) ) . '</h2><p>' . self::e( __( 'تُعرض أسعار المنتجات بالدينار الجزائري. يظهر سعر التوصيل في نموذج الطلب قبل التأكيد. الدفع عند الاستلام فقط: لا يُطلب منك أي مبلغ قبل استلام الطلب.', 'deco-store-core' ) ) . '</p>';
				$out .= '<p>' . self::e( __( 'بإرسال نموذج الطلب تؤكد أن المعلومات التي كتبتها صحيحة وأنك ترغب في شراء المنتج بالسعر المعروض.', 'deco-store-core' ) ) . '</p>';
				break;
			case 'returns':
				if ( 'accepted' === $biz['return_policy'] ) {
					/* translators: %s: number of days. */
					$out .= '<p>' . sprintf( self::e( __( 'يمكنك طلب استرجاع أو تبديل المنتج خلال %s يوماً من استلامه.', 'deco-store-core' ) ), self::e( (string) (int) $biz['return_days'] ) ) . '</p>';
					$out .= '<h2>' . self::e( __( 'الشروط', 'deco-store-core' ) ) . '</h2><p>' . nl2br( self::e( $biz['return_conditions'] ) ) . '</p>';
					$out .= '<h2>' . self::e( __( 'تكلفة شحن الإرجاع', 'deco-store-core' ) ) . '</h2><p>' . self::e( 'store' === $biz['return_shipping'] ? __( 'يتحمل البائع تكلفة شحن الإرجاع.', 'deco-store-core' ) : __( 'يتحمل المشتري تكلفة شحن الإرجاع.', 'deco-store-core' ) ) . '</p>';
					$out .= '<h2>' . self::e( __( 'كيف تطلب الاسترجاع', 'deco-store-core' ) ) . '</h2><ul>' . self::item( __( 'الهاتف', 'deco-store-core' ), $biz['business_phone'] ) . self::item( __( 'البريد الإلكتروني', 'deco-store-core' ), $biz['business_email'] ) . '</ul>';
				} else {
					/* translators: %s: business name. */
					$out .= '<p>' . sprintf( self::e( __( 'لا يقبل %s استرجاع المنتجات أو تبديلها بعد الاستلام. افحص طلبك عند الاستلام.', 'deco-store-core' ) ), '<strong>' . $n . '</strong>' ) . '</p>';
				}
				break;
			case 'delivery':
				$out .= '<h2>' . self::e( __( 'سعر التوصيل', 'deco-store-core' ) ) . '</h2><p>' . self::e( __( 'يختلف سعر التوصيل حسب الولاية وطريقة التوصيل، ويظهر في نموذج الطلب قبل أن تؤكد.', 'deco-store-core' ) ) . '</p>';
				$out .= '<h2>' . self::e( __( 'مدة التوصيل', 'deco-store-core' ) ) . '</h2><p>' . nl2br( self::e( $biz['delivery_time_text'] ) ) . '</p>';
				$out .= '<h2>' . self::e( __( 'الدفع', 'deco-store-core' ) ) . '</h2><p>' . self::e( __( 'الدفع عند الاستلام: تدفع ثمن الطلب وتكلفة التوصيل عند استلامه.', 'deco-store-core' ) ) . '</p>';
				break;
			case 'contact':
				/* translators: %s: business name. */
				$out .= '<p>' . sprintf( self::e( __( 'يسعد %s أن يجيب عن أسئلتك.', 'deco-store-core' ) ), '<strong>' . $n . '</strong>' ) . '</p><ul>' . self::item( __( 'الهاتف', 'deco-store-core' ), $biz['business_phone'] ) . self::item( __( 'البريد الإلكتروني', 'deco-store-core' ), $biz['business_email'] ) . self::item( __( 'العنوان', 'deco-store-core' ), $biz['business_address'] ) . self::item( __( 'ساعات العمل', 'deco-store-core' ), $biz['business_hours'] ) . '</ul>';
				break;
		}
		return $out;
	}
}
