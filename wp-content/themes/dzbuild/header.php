<?php if ( ! defined( 'ABSPATH' ) ) exit; $ar = dz_is_ar(); ?>
<!doctype html>
<html lang="<?php echo $ar ? 'ar' : 'fr'; ?>" dir="<?php echo $ar ? 'rtl' : 'ltr'; ?>" class="no-js <?php echo $ar ? 'is-ar' : 'is-fr'; ?>">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#111111">
<script>document.documentElement.className = document.documentElement.className.replace('no-js','js');</script>
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main"><?php echo $ar ? 'تخطَّ إلى المحتوى' : 'Aller au contenu'; ?></a>

<header class="site-header" id="top">
	<div class="nav-wrap">
		<a class="brand" href="<?php echo esc_url( dz_home() ); ?>" aria-label="Dz Build">
			<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/logo-mark.png' ); ?>" alt="" width="38" height="42">
			<span class="brand-name">Dz <b>Build</b></span>
		</a>

		<nav class="nav-pill" id="nav" aria-label="<?php esc_attr_e( 'Menu principal', 'dzbuild' ); ?>">
			<?php
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu( [ 'theme_location' => 'primary', 'container' => false, 'items_wrap' => '%3$s', 'depth' => 1, 'walker' => new class extends Walker_Nav_Menu {
					function start_el( &$o, $item, $depth = 0, $args = null, $id = 0 ) { $o .= '<a href="' . esc_url( $item->url ) . '">' . esc_html( $item->title ) . '</a>'; }
				} ] );
			} else { ?>
				<a href="<?php echo esc_url( dz_anchor( 'services' ) ); ?>"><?php dz_e( 'nav_services' ); ?></a>
				<a href="<?php echo esc_url( dz_anchor( 'projets' ) ); ?>"><?php dz_e( 'nav_projects' ); ?></a>
				<a href="<?php echo esc_url( dz_anchor( 'apropos' ) ); ?>"><?php dz_e( 'nav_about' ); ?></a>
				<a href="<?php echo esc_url( dz_anchor( 'devis' ) ); ?>"><?php dz_e( 'nav_contact' ); ?></a>
			<?php } ?>
			<a class="nav-lang nav-lang--mobile" href="<?php echo esc_url( dz_lang_switch_url() ); ?>" hreflang="<?php echo $ar ? 'fr' : 'ar'; ?>"><?php dz_e( 'lang_switch' ); ?></a>
		</nav>

		<div class="nav-actions">
			<a class="nav-lang" href="<?php echo esc_url( dz_lang_switch_url() ); ?>" hreflang="<?php echo $ar ? 'fr' : 'ar'; ?>"><?php dz_e( 'lang_switch' ); ?></a>
			<a class="btn btn--yellow btn--sm" href="<?php echo esc_url( dz_anchor( 'devis' ) ); ?>"><?php dz_e( 'cta_quote' ); echo dz_arrow(); ?></a>
			<button class="burger" aria-expanded="false" aria-controls="nav" aria-label="<?php echo esc_attr( dz_t( 'menu' ) ); ?>"><span></span><span></span></button>
		</div>
	</div>
</header>
<main id="main">
