=== Déco Store Child ===
Contributors: decostore
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.5.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Arabic / RTL child theme of Hello Elementor for the Déco Store WooCommerce store. Works with Elementor Free; Elementor Pro is not required or used.

== Description ==

Global design system (Everglade, Whirlpool, Aqua Cove, Cornfield, Sisal Beige and white), header, navigation,
mobile drawer, footer, homepage, category and content layouts, and visual
styling for WooCommerce: product cards, archives, single product and gallery,
cart, checkout (classic and block) and My Account.

* Parent theme: Hello Elementor (required).
* WooCommerce: supported (optional for the theme itself).
* Elementor: Free version only, optional. No Elementor Pro widgets, Theme
  Builder, WooCommerce Builder, Popup Builder or forms are used. Header,
  footer and all store templates are native theme / WooCommerce templates, so
  the store keeps working if Elementor is deactivated.
* Business logic (pricing, offers, order forms, delivery, inventory) is not in
  the theme; it belongs to the separate Déco Store Core plugin.

== Installation ==

1. Make sure the parent theme is installed: Appearance > Themes > Add New,
   search "Hello Elementor", Install (no need to activate it).
2. Appearance > Themes > Add New > Upload Theme, choose deco-store-child.zip,
   Install, Activate.
3. Settings > General > Site Language: Arabic.
4. Appearance > Menus: assign "القائمة الرئيسية" and "قائمة التذييل".
5. Appearance > Customize > Déco Store: contact data and homepage texts.
6. Contact page: Page Attributes > Template "Déco Store — اتصل بنا".
7. Categories page: Template "Déco Store — الأقسام".

== Copyright ==

Déco Store Child, (C) 2026 Déco Store. GPLv2 or later.

Bundled fonts, licensed under the SIL Open Font License 1.1:
* IBM Plex Sans Arabic, (C) 2019 IBM Corp. (assets/fonts/LICENSE-IBM-Plex-Sans-Arabic.txt)
* Noto Kufi Arabic, (C) 2019-2022 Google LLC. (assets/fonts/LICENSE-Noto-Kufi-Arabic.txt)

== Changelog ==

= 0.5.1 =
* Clean-up, no visible change: the filters passed to the Déco Store plugin live in inc/plugin-bridge.php; README describes the current palette.

= 0.5.0 =
* Cream backgrounds replaced by white and a light neutral (#F5F7F7), as the owner asked.
* Dark footer (deep Catamaran, white text, gold icons) with an optional footer logo in Customizer > Déco Store > التذييل (e.g. the gold logo); without it the main logo shows in white.
* WhatsApp number and the support item are passed to the plugin's product page.
* WooCommerce star ratings: readable hidden text, stars in Sunny Ochre.

= 0.4.0 =
* New palette from the owner's colour board (Catamaran, Orange Zest, Sunny Ochre, Island Teal, Milky Jade, Coconut Cream).
* Homepage slider: up to 3 slides (headline, coloured second line, text, button, image) in Customizer > Déco Store > سلايد الصفحة الرئيسية. Auto-advances every 6 s, pauses on hover/focus/hidden tab, pause button, dots, swipe, keyboard arrows; no motion under reduced-motion; works without JavaScript. A slide needs a headline and an image.
* Trust strip as a white card under the slider; icons follow the item's words (payment, delivery, support).

= 0.3.4 =
* Footer: the legal pages (privacy, terms, returns, delivery, contact) published with the Déco Store plugin are linked in the footer bottom bar, whether or not a footer menu is set. Pages already in the footer menu are not repeated.

= 0.3.3 =
* Dark-mode browser-tab icon: Customizer > Site Identity > "site icon in dark mode". The theme builds one SVG icon holding both versions that switches with the visitor's dark mode (Chrome, Edge, Firefox; Safari keeps the normal icon).

= 0.3.2 =
* Blank index.php in every folder (no folder listing on servers that list folders).

= 0.3.1 =
* The "site is not RTL" admin notice checks the site language, so a staff member using the admin in French no longer sees it.

= 0.3.0 =
* New brand palette: Everglade #014749, Whirlpool #395C7A, Aqua Cove #53978A,
  Cornfield #C88928, Sisal Beige #C0976B, white. Replaces Moss/Mustard/Eggshell.
* Elementor kit palette upgraded (only where still at defaults or the previous theme palette).

= 0.2.0 =
* Elementor Free only: removed all Elementor Pro Theme Builder calls; own index.php.
* Elementor Free page templates (Full Width, Canvas) get a <main> landmark.
* Elementor kit receives the brand colours and fonts once, only if still at factory defaults.
* Product gallery, out-of-stock badge, cash-on-delivery note, responsive shop tables,
  My Account layouts, classic checkout two-column layout.
* Brand palette (superseded in 0.3.0): Moss, Mustard, Eggshell, white.
* Contact page template replaces the [ds_contact_cards] / [ds_trust_bar] shortcodes
  (shortcodes are plugin territory). Block editor styles added.

= 0.1.0 =
* First version.
