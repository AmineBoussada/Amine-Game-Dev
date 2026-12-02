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
	// --- Phase 2 : pages À propos, Services, Contact, filtres ---
	$s['fr'] += [
		'nav_home' => 'Accueil', 'about_more' => 'En savoir plus', 'services_all' => 'Tous nos services',
		'about_hero_kicker' => 'Qui sommes-nous', 'about_hero_title' => 'Bâtir l\'Algérie de demain, un chantier à la fois',
		'about_hero_sub' => 'Une équipe d\'ingénieurs, de chefs de chantier et d\'artisans au service de vos projets, partout dans le pays.',
		'story_kicker' => 'Notre histoire', 'story_title' => 'Une entreprise familiale devenue un acteur du bâtiment',
		'story_p1' => 'Dz Build est née d\'une conviction simple : un bâtiment bien construit se transmet sur plusieurs générations. Nous avons commencé avec des villas et des petits immeubles à Alger.',
		'story_p2' => 'Aujourd\'hui, nous réalisons des résidences, des locaux professionnels et des réhabilitations dans plusieurs wilayas, avec la même exigence sur chaque détail.',
		'years_badge' => 'ans d\'expérience',
		'timeline_kicker' => 'Repères', 'timeline_title' => 'Les étapes qui nous ont construits',
		'm1_y' => '2010', 'm1' => 'Création de l\'entreprise à Alger, premières villas clés en main.',
		'm2_y' => '2014', 'm2' => 'Premier immeuble R+5 livré et obtention de nouvelles qualifications.',
		'm3_y' => '2018', 'm3' => 'Ouverture d\'une agence à Oran pour couvrir l\'Ouest du pays.',
		'm4_y' => '2021', 'm4' => 'Centième chantier livré et création d\'un bureau d\'études interne.',
		'm5_y' => '2025', 'm5' => 'Plus de 240 chantiers et des équipes présentes dans 18 wilayas.',
		'values_kicker' => 'Nos valeurs', 'values_title' => 'Ce qui guide chaque chantier',
		'v1_t' => 'Qualité', 'v1_d' => 'Des matériaux contrôlés et des finitions vérifiées à chaque étape.',
		'v2_t' => 'Sécurité', 'v2_d' => 'Des équipes formées et des chantiers balisés, sans compromis.',
		'v3_t' => 'Transparence', 'v3_d' => 'Un devis clair et un suivi d\'avancement partagé avec vous.',
		'v4_t' => 'Proximité', 'v4_d' => 'Un interlocuteur unique, joignable du premier rendez-vous à la livraison.',
		'gallery_kicker' => 'En images', 'gallery_title' => 'Nos chantiers en images',
		'cta_title' => 'Un projet en tête ?', 'cta_text' => 'Parlez-nous de votre terrain, de vos plans ou de votre idée. Nous revenons vers vous sous 48 h.', 'cta_contact' => 'Nous contacter',
		'services_hero_kicker' => 'Nos services', 'services_hero_title' => 'Du terrassement à la remise des clés',
		'services_hero_sub' => 'Six métiers complémentaires pour mener votre projet de A à Z, avec une seule équipe responsable.',
		'service_quote' => 'Devis pour ce service',
		'contact_kicker' => 'Contact', 'contact_title' => 'Parlons de votre projet', 'contact_sub' => 'Une question, un rendez-vous, une visite de chantier ? Écrivez-nous, nous répondons rapidement.',
		'info_phone' => 'Téléphone', 'info_email' => 'E-mail', 'info_address' => 'Adresse', 'info_hours' => 'Horaires', 'info_whatsapp' => 'WhatsApp',
		'form_title' => 'Envoyez-nous un message',
		'c_name' => 'Nom complet', 'c_email' => 'E-mail', 'c_phone' => 'Téléphone (facultatif)', 'c_subject' => 'Sujet', 'c_msg' => 'Votre message', 'c_send' => 'Envoyer le message',
		'c_ok' => 'Merci, votre message a bien été envoyé. Nous vous répondons par e-mail très vite.',
		'c_err' => 'Veuillez indiquer votre nom, une adresse e-mail valide et votre message.',
		'contact_quote_hint' => 'Besoin d\'un chiffrage détaillé ?', 'contact_quote_link' => 'Utilisez le formulaire de devis',
		'map_title' => 'Nous trouver', 'map_open' => 'Ouvrir dans Google Maps',
		'filter_all' => 'Tous', 'filter_label' => 'Filtrer les chantiers', 'projects_count' => 'chantiers',
		'footer_links' => 'Liens',
		'seo_desc' => 'Dz Build, entreprise de construction en Algérie : gros œuvre, villas clés en main, immeubles, rénovation et finitions. Devis gratuit sous 48 h.',
	];
	$s['ar'] += [
		'nav_home' => 'الرئيسية', 'about_more' => 'اعرف المزيد', 'services_all' => 'كل خدماتنا',
		'about_hero_kicker' => 'من نحن', 'about_hero_title' => 'نبني جزائر الغد، ورشة بعد ورشة',
		'about_hero_sub' => 'فريق من المهندسين ورؤساء الورشات والحرفيين في خدمة مشاريعك، في كامل أنحاء الوطن.',
		'story_kicker' => 'قصتنا', 'story_title' => 'مؤسسة عائلية أصبحت فاعلاً في قطاع البناء',
		'story_p1' => 'وُلدت Dz Build من قناعة بسيطة: البناء المتقن يُورَّث عبر الأجيال. بدأنا بفيلات وعمارات صغيرة في الجزائر العاصمة.',
		'story_p2' => 'اليوم ننجز إقامات ومحلات مهنية وعمليات إعادة تأهيل في عدة ولايات، بنفس الصرامة في كل التفاصيل.',
		'years_badge' => 'سنة من الخبرة',
		'timeline_kicker' => 'محطات', 'timeline_title' => 'المراحل التي صنعتنا',
		'm1_y' => '2010', 'm1' => 'تأسيس المؤسسة في الجزائر العاصمة، وأولى الفيلات الجاهزة.',
		'm2_y' => '2014', 'm2' => 'تسليم أول عمارة من 6 طوابق والحصول على تأهيلات جديدة.',
		'm3_y' => '2018', 'm3' => 'افتتاح وكالة في وهران لتغطية غرب البلاد.',
		'm4_y' => '2021', 'm4' => 'تسليم المشروع رقم 100 وإنشاء مكتب دراسات داخلي.',
		'm5_y' => '2025', 'm5' => 'أكثر من 240 مشروعاً وفرق حاضرة في 18 ولاية.',
		'values_kicker' => 'قيمنا', 'values_title' => 'ما يوجّه كل ورشة',
		'v1_t' => 'الجودة', 'v1_d' => 'مواد مراقبة وتشطيبات مُتحقَّق منها في كل مرحلة.',
		'v2_t' => 'السلامة', 'v2_d' => 'فرق مُكوَّنة وورشات مؤمَّنة، دون أي تنازل.',
		'v3_t' => 'الشفافية', 'v3_d' => 'عرض سعر واضح ومتابعة للتقدّم نتقاسمها معك.',
		'v4_t' => 'القرب', 'v4_d' => 'محاور واحد متاح من أول لقاء إلى التسليم.',
		'gallery_kicker' => 'بالصور', 'gallery_title' => 'ورشاتنا بالصور',
		'cta_title' => 'عندك مشروع؟', 'cta_text' => 'حدّثنا عن أرضك أو مخططاتك أو فكرتك، ونعود إليك خلال 48 ساعة.', 'cta_contact' => 'اتصل بنا',
		'services_hero_kicker' => 'خدماتنا', 'services_hero_title' => 'من الحفر إلى تسليم المفاتيح',
		'services_hero_sub' => 'ستة تخصصات متكاملة لإنجاز مشروعك من البداية إلى النهاية، مع فريق واحد مسؤول.',
		'service_quote' => 'عرض سعر لهذه الخدمة',
		'contact_kicker' => 'اتصل بنا', 'contact_title' => 'لنتحدث عن مشروعك', 'contact_sub' => 'سؤال، موعد، زيارة ورشة؟ راسلنا وسنرد عليك بسرعة.',
		'info_phone' => 'الهاتف', 'info_email' => 'البريد الإلكتروني', 'info_address' => 'العنوان', 'info_hours' => 'أوقات العمل', 'info_whatsapp' => 'واتساب',
		'form_title' => 'أرسل لنا رسالة',
		'c_name' => 'الاسم الكامل', 'c_email' => 'البريد الإلكتروني', 'c_phone' => 'الهاتف (اختياري)', 'c_subject' => 'الموضوع', 'c_msg' => 'رسالتك', 'c_send' => 'إرسال الرسالة',
		'c_ok' => 'شكراً، تم إرسال رسالتك. سنرد عليك عبر البريد الإلكتروني قريباً.',
		'c_err' => 'يرجى إدخال الاسم وبريد إلكتروني صحيح ورسالتك.',
		'contact_quote_hint' => 'تحتاج تسعيراً مفصّلاً؟', 'contact_quote_link' => 'استعمل فورم عرض السعر',
		'map_title' => 'موقعنا', 'map_open' => 'فتح في خرائط Google',
		'filter_all' => 'الكل', 'filter_label' => 'تصفية المشاريع', 'projects_count' => 'مشروع',
		'footer_links' => 'روابط',
		'seo_desc' => 'Dz Build، مؤسسة بناء في الجزائر: أشغال كبرى، فيلات جاهزة، عمارات، ترميم وتشطيبات. عرض سعر مجاني خلال 48 ساعة.',
	];
	return $s;
}

/** Textes modifiés dans Dz Build → Textes du site (option dzb_texts : [ 'fr' => [clé => texte], 'ar' => [...] ]). */
function dz_text_overrides() {
	static $o = null;
	if ( $o === null ) { $o = get_option( 'dzb_texts', [] ); if ( ! is_array( $o ) ) $o = []; }
	return $o;
}

function dz_t( $key ) {
	$l = dz_lang();
	$o = dz_text_overrides();
	if ( isset( $o[ $l ][ $key ] ) && $o[ $l ][ $key ] !== '' ) return $o[ $l ][ $key ];
	$s = dz_strings();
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

/** URL d'une page du thème (about|services|contact) dans la langue courante, sinon ancre de l'accueil. */
function dz_page_url( $key ) {
	static $cache = [];
	$lang = dz_lang();
	if ( isset( $cache[ $key . $lang ] ) ) return $cache[ $key . $lang ];
	$args = [ 'post_type' => 'page', 'numberposts' => 1, 'post_status' => 'publish', 'meta_key' => '_wp_page_template', 'meta_value' => 'template-' . $key . '.php' ];
	if ( function_exists( 'pll_current_language' ) ) $args['lang'] = $lang;
	$p = get_posts( $args );
	$fallback = [ 'about' => 'apropos', 'services' => 'services', 'contact' => 'devis' ];
	return $cache[ $key . $lang ] = $p ? get_permalink( $p[0] ) : dz_anchor( $fallback[ $key ] ?? '' );
}
function dz_projects_url() {
	$u = get_post_type_archive_link( 'project' );
	return $u ?: dz_anchor( 'projets' );
}
/** Image de démonstration du thème (assets/demo). */
function dz_demo_img( $file ) { return get_template_directory_uri() . '/assets/demo/' . $file; }
/** ID de la médiathèque d'une image de démo importée (0 sinon). */
function dz_demo_media_id( $file ) { $c = get_option( 'dzb_demo_media', [] ); return ! empty( $c[ $file ] ) && get_post( $c[ $file ] ) ? (int) $c[ $file ] : 0; }
