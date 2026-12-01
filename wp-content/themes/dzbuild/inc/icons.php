<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/** Petites icônes SVG (trait) pour les services. */
function dz_icons() {
	return [
		'building' => '<path d="M4 21V5l8-3 8 3v16M9 21v-4h6v4M8 8h2M14 8h2M8 12h2M14 12h2"/>',
		'wall'     => '<path d="M3 5h18v4H3zM3 9h18v5H3zM3 14h18v5H3zM9 5v4M15 9v5M9 14v5"/>',
		'home'     => '<path d="M3 11l9-8 9 8M5 10v11h14V10M10 21v-6h4v6"/>',
		'tools'    => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5L3 17.6 6.4 21l6.3-6.3a4 4 0 0 0 5-5.4l-2.6 2.6-2.3-.7-.7-2.3z"/>',
		'road'     => '<path d="M8 3L4 21M16 3l4 18M12 4v3M12 11v3M12 18v3"/>',
		'plan'     => '<path d="M4 4h16v16H4zM4 10h8M12 4v16M12 14h8"/>',
		'crane'    => '<path d="M3 21h8M7 21V6M3 6h18M7 6l-4 4M17 6v6M15 12h4v4h-4z"/>',
		'paint'    => '<path d="M4 4h12v5H4zM16 6h4v6h-8v3M12 15v6"/>',
	];
}
function dz_icon_names() { return array_keys( dz_icons() ); }
function dz_icon( $name, $size = 28 ) {
	$i = dz_icons();
	$p = $i[ $name ] ?? $i['building'];
	return '<svg class="icon" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}
function dz_arrow() {
	return '<span class="arrow" aria-hidden="true"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17L17 7M8 7h9v9"/></svg></span>';
}
