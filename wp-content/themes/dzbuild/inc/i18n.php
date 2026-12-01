<?php
/**
 * Langue courante + chaînes statiques FR / AR.
 * Polylang gère les contenus (projets, services…), ce fichier gère les textes fixes du thème.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function dz_lang() {
	if ( function_exists( 'pll_current_language' ) ) {
		$l = pll_current_language();
		if ( $l ) return $l === 'ar' ? 'ar' : 'fr';
	}
	// Sans Polylang : ?lang=ar pour tester.
	if ( isset( $_GET['lang'] ) && $_GET['lang'] === 'ar' ) return 'ar';
	return str_starts_with( determine_locale(), 'ar' ) ? 'ar' : 'fr';
}
function dz_is_ar() { return dz_lang() === 'ar'; }

function dz_strings() {
	static $s = null;
	if ( $s ) return $s;
	$s = [
		'fr' => [
			'nav_services' => 'Services', 'nav_projects' => 'Chantiers', 'nav_about' => 'À propos', 'nav_contact' => 'Contact',
			'cta_quote' => 'Demander un devis', 'cta_projects' => 'Nos chantiers', 'cta_discover' => 'Découvrir',
			'hero_tag' => 'Gros œuvre, finitions et rénovation',
			'hero_default_title' => 'On construit ce qui dure.', 'hero_default_sub' => 'Maisons, immeubles et locaux professionnels, de la fondation au toit, partout en Algérie.',
			'badge_guarantee' => 'Garantie décennale',
			'services_kicker' => 'Nos métiers', 'services_title' => 'Un savoir-faire complet, du terrassement aux finitions',
			'projects_kicker' => 'Réalisations', 'projects_title' => 'Des chantiers livrés, des clients satisfaits', 'projects_all' => 'Tous les chantiers',
			'about_kicker' => 'Pourquoi Dz Build', 'about_title' => 'Une entreprise algérienne, des standards de chantier exigeants',
			'about_text' => 'Depuis plus de quinze ans, Dz Build accompagne particuliers, promoteurs et institutions dans la construction et la rénovation. Nos équipes travaillent avec des matériaux certifiés, des délais tenus et un suivi de chantier transparent.',
			'pillar1_t' => 'Délais respectés', 'pillar1_d' => 'Un planning clair, des points d\'avancement réguliers.',
			'pillar2_t' => 'Matériaux certifiés', 'pillar2_d' => 'Ciment, acier et finitions sélectionnés et contrôlés.',
			'pillar3_t' => 'Équipes qualifiées', 'pillar3_d' => 'Ingénieurs, chefs de chantier et artisans expérimentés.',
			'pillar4_t' => 'Garantie décennale', 'pillar4_d' => 'Votre ouvrage est couvert, sans mauvaise surprise.',
			'stat_years' => 'Années d\'expérience', 'stat_projects' => 'Chantiers livrés', 'stat_team' => 'Collaborateurs', 'stat_wilayas' => 'Wilayas couvertes',
			'process_kicker' => 'Notre méthode', 'process_title' => 'De l\'idée à la remise des clés',
			'step1' => 'Étude & devis', 'step1_d' => 'Visite du terrain, étude technique et devis détaillé.',
			'step2' => 'Planification', 'step2_d' => 'Planning, permis et choix des matériaux validés ensemble.',
			'step3' => 'Réalisation', 'step3_d' => 'Chantier encadré, contrôles qualité à chaque étape.',
			'step4' => 'Livraison', 'step4_d' => 'Réception, remise des clés et garantie décennale.',
			'testi_kicker' => 'Témoignages', 'testi_title' => 'Ils nous ont fait confiance',
			'quote_kicker' => 'Parlons de votre projet', 'quote_title' => 'Recevez votre devis gratuit sous 48 h',
			'quote_text' => 'Décrivez votre projet, un responsable vous rappelle rapidement.',
			'f_name' => 'Nom complet', 'f_phone' => 'Téléphone', 'f_email' => 'E-mail', 'f_type' => 'Type de projet', 'f_msg' => 'Décrivez votre projet', 'f_send' => 'Envoyer la demande',
			'f_ok' => 'Merci ! Votre demande a bien été envoyée, nous vous rappelons très vite.', 'f_err' => 'Veuillez renseigner votre nom et votre téléphone.',
			't_house' => 'Construction de maison', 't_building' => 'Immeuble / promotion', 't_reno' => 'Rénovation / extension', 't_pro' => 'Local professionnel', 't_other' => 'Autre',
			'footer_about' => 'Entreprise de construction : gros œuvre, finitions et rénovation.', 'footer_contact' => 'Contact', 'footer_hours' => 'Horaires', 'footer_follow' => 'Suivez-nous',
			'rights' => 'Tous droits réservés.',
			'location' => 'Lieu', 'year' => 'Année', 'surface' => 'Surface', 'category' => 'Type', 'back_projects' => 'Retour aux chantiers', 'similar' => 'Autres chantiers',
			'archive_title' => 'Nos chantiers', 'archive_sub' => 'Un aperçu de nos réalisations récentes.', 'not_found' => 'Page introuvable', 'not_found_t' => 'Cette page n\'existe pas ou a été déplacée.', 'home' => 'Accueil',
			'menu' => 'Menu', 'lang_switch' => 'العربية',
			'theme_dark' => 'Activer le mode sombre', 'theme_light' => 'Activer le mode clair',
		],
		'ar' => [
			'nav_services' => 'خدماتنا', 'nav_projects' => 'مشاريعنا', 'nav_about' => 'من نحن', 'nav_contact' => 'اتصل بنا',
			'cta_quote' => 'اطلب عرض سعر', 'cta_projects' => 'مشاريعنا', 'cta_discover' => 'اكتشف',
			'hero_tag' => 'أشغال كبرى، تشطيبات وترميم',
			'hero_default_title' => 'نبني ما يدوم.', 'hero_default_sub' => 'منازل وعمارات ومحلات مهنية، من الأساسات إلى السقف، في كامل أنحاء الجزائر.',
			'badge_guarantee' => 'ضمان عشري',
			'services_kicker' => 'مجالات عملنا', 'services_title' => 'خبرة متكاملة، من الحفر إلى التشطيب',
			'projects_kicker' => 'إنجازاتنا', 'projects_title' => 'مشاريع مسلَّمة وزبائن راضون', 'projects_all' => 'كل المشاريع',
			'about_kicker' => 'لماذا Dz Build', 'about_title' => 'مؤسسة جزائرية بمعايير ورشات صارمة',
			'about_text' => 'منذ أكثر من خمس عشرة سنة ترافق Dz Build الخواص والمرقّين والمؤسسات في البناء والترميم. فرقنا تعمل بمواد معتمدة، وآجال محترمة، ومتابعة شفافة للورشة.',
			'pillar1_t' => 'احترام الآجال', 'pillar1_d' => 'مخطط واضح ونقاط تقدّم منتظمة.',
			'pillar2_t' => 'مواد معتمدة', 'pillar2_d' => 'إسمنت وحديد وتشطيبات مختارة ومراقبة.',
			'pillar3_t' => 'فرق مؤهلة', 'pillar3_d' => 'مهندسون ورؤساء ورشات وحرفيون ذوو خبرة.',
			'pillar4_t' => 'ضمان عشري', 'pillar4_d' => 'مشروعك مغطّى دون أي مفاجآت.',
			'stat_years' => 'سنة من الخبرة', 'stat_projects' => 'مشروع مُنجز', 'stat_team' => 'عامل وإطار', 'stat_wilayas' => 'ولاية مغطاة',
			'process_kicker' => 'طريقة عملنا', 'process_title' => 'من الفكرة إلى تسليم المفاتيح',
			'step1' => 'الدراسة والتسعير', 'step1_d' => 'معاينة الأرض، دراسة تقنية وعرض سعر مفصّل.',
			'step2' => 'التخطيط', 'step2_d' => 'المخطط الزمني والرخص واختيار المواد معاً.',
			'step3' => 'الإنجاز', 'step3_d' => 'ورشة مؤطَّرة ومراقبة جودة في كل مرحلة.',
			'step4' => 'التسليم', 'step4_d' => 'الاستلام وتسليم المفاتيح والضمان العشري.',
			'testi_kicker' => 'آراء الزبائن', 'testi_title' => 'وثقوا بنا',
			'quote_kicker' => 'لنتحدث عن مشروعك', 'quote_title' => 'احصل على عرض سعر مجاني خلال 48 ساعة',
			'quote_text' => 'صِف مشروعك وسيتصل بك أحد المسؤولين في أقرب وقت.',
			'f_name' => 'الاسم الكامل', 'f_phone' => 'رقم الهاتف', 'f_email' => 'البريد الإلكتروني', 'f_type' => 'نوع المشروع', 'f_msg' => 'صِف مشروعك', 'f_send' => 'إرسال الطلب',
			'f_ok' => 'شكراً! تم إرسال طلبك وسنتصل بك قريباً.', 'f_err' => 'يرجى إدخال الاسم ورقم الهاتف.',
			't_house' => 'بناء منزل', 't_building' => 'عمارة / ترقية عقارية', 't_reno' => 'ترميم / توسعة', 't_pro' => 'محل مهني', 't_other' => 'آخر',
			'footer_about' => 'مؤسسة بناء: أشغال كبرى وتشطيبات وترميم.', 'footer_contact' => 'اتصل بنا', 'footer_hours' => 'أوقات العمل', 'footer_follow' => 'تابعنا',
			'rights' => 'جميع الحقوق محفوظة.',
			'location' => 'الموقع', 'year' => 'السنة', 'surface' => 'المساحة', 'category' => 'النوع', 'back_projects' => 'العودة إلى المشاريع', 'similar' => 'مشاريع أخرى',
			'archive_title' => 'مشاريعنا', 'archive_sub' => 'نظرة على أحدث إنجازاتنا.', 'not_found' => 'الصفحة غير موجودة', 'not_found_t' => 'هذه الصفحة غير موجودة أو تم نقلها.', 'home' => 'الرئيسية',
			'menu' => 'القائمة', 'lang_switch' => 'Français',
			'theme_dark' => 'تفعيل الوضع الليلي', 'theme_light' => 'تفعيل الوضع النهاري',
		],
	];
	return $s;
}

function dz_t( $key ) {
	$s = dz_strings();
	$l = dz_lang();
	return $s[ $l ][ $key ] ?? ( $s['fr'][ $key ] ?? $key );
}
function dz_e( $key ) { echo esc_html( dz_t( $key ) ); }

/** Lien de changement de langue (Polylang si dispo, sinon ?lang=). */
function dz_lang_switch_url() {
	if ( function_exists( 'pll_the_languages' ) ) {
		$langs = pll_the_languages( [ 'raw' => 1, 'hide_if_empty' => 0 ] );
		if ( is_array( $langs ) ) {
			$target = dz_is_ar() ? 'fr' : 'ar';
			foreach ( $langs as $l ) if ( $l['slug'] === $target ) return $l['url'];
		}
	}
	return add_query_arg( 'lang', dz_is_ar() ? 'fr' : 'ar', home_url( '/' ) );
}
/** URL de l'accueil dans la langue courante. */
function dz_home() {
	return function_exists( 'pll_home_url' ) ? pll_home_url() : home_url( '/' );
}
function dz_anchor( $id ) { return trailingslashit( dz_home() ) . '#' . $id; }
