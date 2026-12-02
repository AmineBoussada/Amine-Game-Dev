<?php if ( ! defined( 'ABSPATH' ) ) exit; $ar = dz_is_ar(); ?>
<!doctype html>
<html lang="<?php echo $ar ? 'ar' : 'fr'; ?>" dir="<?php echo $ar ? 'rtl' : 'ltr'; ?>" class="no-js <?php echo $ar ? 'is-ar' : 'is-fr'; ?>">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#111111">
<meta name="color-scheme" content="light dark">
<script>
/* Avant tout rendu : classe js + thème choisi (évite le flash clair/sombre). */
(function(d){d.className=d.className.replace('no-js','js');try{var t=localStorage.getItem('dzb-theme');if(t==='dark'||t==='light')d.setAttribute('data-theme',t);}catch(e){}})(document.documentElement);
</script>
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main"><?php echo $ar ? 'تخطَّ إلى المحتوى' : 'Aller au contenu'; ?></a>

<header class="site-header" id="top">
	<div class="nav-wrap">
		<a class="brand" href="<?php echo esc_url( dz_home() ); ?>" aria-label="Dz Build">
			<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/logo-mark-light.png' ); ?>" alt="" width="38" height="42">
			<span class="brand-name">Dz <b>Build</b></span>
		</a>

		<nav class="nav-pill" id="nav" aria-label="<?php esc_attr_e( 'Menu principal', 'dzbuild' ); ?>">
			<?php
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu( [ 'theme_location' => 'primary', 'container' => false, 'items_wrap' => '%3$s', 'depth' => 1, 'walker' => new class extends Walker_Nav_Menu {
					function start_el( &$o, $item, $depth = 0, $args = null, $id = 0 ) { $on = $item->current || $item->current_item_ancestor; $o .= '<a href="' . esc_url( $item->url ) . '"' . ( $on ? ' class="is-current" aria-current="page"' : '' ) . '>' . esc_html( $item->title ) . '</a>'; }
				} ] );
			} else { ?>
				<?php
				$nav = [ [ dz_page_url( 'services' ), 'nav_services', is_page_template( 'template-services.php' ) ], [ dz_projects_url(), 'nav_projects', is_post_type_archive( 'project' ) || is_singular( 'project' ) || is_tax( 'project_cat' ) ], [ dz_page_url( 'about' ), 'nav_about', is_page_template( 'template-about.php' ) ], [ dz_page_url( 'contact' ), 'nav_contact', is_page_template( 'template-contact.php' ) ] ];
				foreach ( $nav as [ $url, $label, $on ] ) printf( '<a href="%s"%s>%s</a>', esc_url( $url ), $on ? ' class="is-current" aria-current="page"' : '', esc_html( dz_t( $label ) ) );
				?>
			<?php } ?>
			<a class="nav-lang nav-lang--mobile" href="<?php echo esc_url( dz_lang_switch_url() ); ?>" hreflang="<?php echo $ar ? 'fr' : 'ar'; ?>"><?php dz_e( 'lang_switch' ); ?></a>
		</nav>

		<div class="nav-actions">
			<button type="button" class="theme-toggle" data-label-dark="<?php echo esc_attr( dz_t( 'theme_dark' ) ); ?>" data-label-light="<?php echo esc_attr( dz_t( 'theme_light' ) ); ?>" aria-label="<?php echo esc_attr( dz_t( 'theme_dark' ) ); ?>" title="<?php echo esc_attr( dz_t( 'theme_dark' ) ); ?>">
				<svg class="i-moon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
				<svg class="i-sun" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4.5"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
			</button>
			<a class="nav-lang" href="<?php echo esc_url( dz_lang_switch_url() ); ?>" hreflang="<?php echo $ar ? 'fr' : 'ar'; ?>"><?php dz_e( 'lang_switch' ); ?></a>
			<a class="btn btn--yellow btn--sm" href="<?php echo esc_url( dz_anchor( 'devis' ) ); ?>"><?php dz_e( 'cta_quote' ); echo dz_arrow(); ?></a>
			<button class="burger" aria-expanded="false" aria-controls="nav" aria-label="<?php echo esc_attr( dz_t( 'menu' ) ); ?>"><span></span><span></span></button>
		</div>
	</div>
</header>
<main id="main">
