<?php
/**
 * Administration Dz Build : menu « Dz Build », page « Textes du site », widget du tableau de bord.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** Sections de la page Textes : [ titre, motif de clé ]. Le premier motif qui correspond gagne. */
function dzb_text_groups() {
	return [
		'about_page'    => [ 'Page À propos', '/^(about_hero_|story_|timeline_|m\d|values_|v\d_|gallery_|years_badge$)/' ],
		'services_page' => [ 'Page Services', '/^(services_hero_|service_quote$)/' ],
		'contact_page'  => [ 'Page Contact', '/^(contact_|info_|form_title$|c_|map_)/' ],
		'nav'           => [ 'Menu, boutons et liens', '/^(nav_|cta_quote$|cta_projects$|cta_discover$|menu$|lang_switch$|theme_|home$|about_more$|services_all$)/' ],
		'hero'          => [ 'Accueil : bannière', '/^(hero_|badge_)/' ],
		'stats'         => [ 'Chiffres clés', '/^stat_/' ],
		'services'      => [ 'Accueil : services', '/^services_/' ],
		'projects'      => [ 'Chantiers', '/^(projects_|archive_|filter_|location$|year$|surface$|category$|back_projects$|similar$)/' ],
		'about'         => [ 'Accueil : pourquoi nous', '/^(about_|pillar)/' ],
		'process'       => [ 'Notre méthode', '/^(process_|step)/' ],
		'testi'         => [ 'Témoignages', '/^testi_/' ],
		'quote'         => [ 'Demande de devis', '/^(quote_|f_|t_)/' ],
		'cta'           => [ 'Bandeau « Un projet en tête ? »', '/^cta_/' ],
		'footer'        => [ 'Pied de page', '/^(footer_|rights$)/' ],
		'seo'           => [ 'Référencement (Google, partage)', '/^seo_/' ],
		'other'         => [ 'Divers', '/.*/' ],
	];
}

function dzb_text_group_of( $key ) {
	foreach ( dzb_text_groups() as $g => [ , $re ] ) if ( preg_match( $re, $key ) ) return $g;
	return 'other';
}

add_action( 'admin_menu', function () {
	add_menu_page( 'Dz Build', 'Dz Build', 'edit_theme_options', 'dzb-texts', 'dzb_texts_page', 'dashicons-building', 3 );
	add_submenu_page( 'dzb-texts', 'Textes du site', 'Textes du site', 'edit_theme_options', 'dzb-texts', 'dzb_texts_page' );
	add_submenu_page( 'dzb-texts', 'Entreprise et chiffres', 'Entreprise et chiffres', 'edit_theme_options', 'customize.php?autofocus[section]=dzb_company' );
	add_submenu_page( 'dzb-texts', 'Contenu de démonstration', 'Contenu démo', 'manage_options', 'tools.php?page=dzb-demo' );
} );

function dzb_texts_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) return;
	$strings = dz_strings();
	$saved = get_option( 'dzb_texts', [] );
	if ( ! is_array( $saved ) ) $saved = [];

	if ( isset( $_POST['dzb_texts_nonce'] ) && wp_verify_nonce( $_POST['dzb_texts_nonce'], 'dzb_texts' ) ) {
		$in = isset( $_POST['t'] ) && is_array( $_POST['t'] ) ? wp_unslash( $_POST['t'] ) : [];
		$new = [ 'fr' => [], 'ar' => [] ];
		foreach ( [ 'fr', 'ar' ] as $l ) {
			foreach ( $strings['fr'] as $key => $unused ) {
				if ( ! isset( $in[ $l ][ $key ] ) ) continue;
				$v = trim( sanitize_textarea_field( $in[ $l ][ $key ] ) );
				// On ne garde que ce qui diffère du texte par défaut.
				if ( $v !== '' && $v !== ( $strings[ $l ][ $key ] ?? '' ) ) $new[ $l ][ $key ] = $v;
			}
		}
		update_option( 'dzb_texts', $new, true );
		$saved = $new;
		$n = count( $new['fr'] ) + count( $new['ar'] );
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( 'Textes enregistrés. %d texte(s) personnalisé(s).', $n ) ) . '</p></div>';
	}

	$groups = dzb_text_groups();
	$by_group = [];
	foreach ( array_keys( $strings['fr'] ) as $key ) $by_group[ dzb_text_group_of( $key ) ][] = $key;
	$custom_count = count( $saved['fr'] ?? [] ) + count( $saved['ar'] ?? [] );
	?>
	<div class="wrap dzb-texts">
		<h1>Textes du site</h1>
		<p class="dzb-intro">Modifiez ici tous les textes fixes du site, en français et en arabe. <strong>Laissez un champ tel quel pour garder le texte par défaut</strong>, ou videz-le pour y revenir.
		Les slides, services, chantiers et témoignages se modifient dans leurs propres menus ; le téléphone, l'e-mail et les chiffres dans <a href="<?php echo esc_url( admin_url( 'customize.php?autofocus[section]=dzb_company' ) ); ?>">Entreprise et chiffres</a>.</p>
		<p><input type="search" id="dzb-search" class="regular-text" placeholder="Rechercher un texte (français ou arabe)…" aria-label="Rechercher un texte"> <span class="description"><?php echo (int) $custom_count; ?> texte(s) personnalisé(s)</span></p>
		<form method="post">
			<?php wp_nonce_field( 'dzb_texts', 'dzb_texts_nonce' ); ?>
			<?php foreach ( $groups as $g => [ $label ] ) : if ( empty( $by_group[ $g ] ) ) continue; ?>
			<details class="dzb-group" open>
				<summary><?php echo esc_html( $label ); ?> <span class="count"><?php echo count( $by_group[ $g ] ); ?></span></summary>
				<table class="widefat striped dzb-table">
					<thead><tr><th class="k">Clé</th><th>Français</th><th>العربية</th></tr></thead>
					<tbody>
					<?php foreach ( $by_group[ $g ] as $key ) : ?>
						<tr data-search="<?php echo esc_attr( mb_strtolower( $key . ' ' . $strings['fr'][ $key ] . ' ' . ( $strings['ar'][ $key ] ?? '' ) . ' ' . ( $saved['fr'][ $key ] ?? '' ) . ' ' . ( $saved['ar'][ $key ] ?? '' ) ) ); ?>">
							<td class="k"><code><?php echo esc_html( $key ); ?></code></td>
							<?php foreach ( [ 'fr', 'ar' ] as $l ) :
								$def = $strings[ $l ][ $key ] ?? '';
								$val = $saved[ $l ][ $key ] ?? $def;
								$changed = isset( $saved[ $l ][ $key ] );
								$long = mb_strlen( $def ) > 70; ?>
								<td class="<?php echo $changed ? 'is-changed' : ''; ?>">
									<?php if ( $long ) : ?>
										<textarea name="t[<?php echo $l; ?>][<?php echo esc_attr( $key ); ?>]" rows="3" class="large-text"<?php echo $l === 'ar' ? ' dir="rtl" lang="ar"' : ''; ?>><?php echo esc_textarea( $val ); ?></textarea>
									<?php else : ?>
										<input type="text" name="t[<?php echo $l; ?>][<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $val ); ?>" class="large-text"<?php echo $l === 'ar' ? ' dir="rtl" lang="ar"' : ''; ?>>
									<?php endif; ?>
									<?php if ( $changed ) : ?><small class="def">Par défaut : <?php echo esc_html( $def ); ?></small><?php endif; ?>
								</td>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</details>
			<?php endforeach; ?>
			<div class="dzb-save"><?php submit_button( 'Enregistrer les textes', 'primary', 'submit', false ); ?></div>
		</form>
	</div>
	<style>
		.dzb-intro{max-width:900px;font-size:14px}
		.dzb-group{margin:14px 0;background:#fff;border:1px solid #dcdcde;border-radius:6px}
		.dzb-group>summary{cursor:pointer;padding:12px 16px;font-weight:600;font-size:15px}
		.dzb-group>summary .count{display:inline-block;margin-inline-start:6px;padding:0 8px;border-radius:10px;background:#FFC300;color:#111;font-size:12px}
		.dzb-table{border:0;border-top:1px solid #dcdcde;table-layout:fixed}
		.dzb-table th.k,.dzb-table td.k{width:170px}
		.dzb-table td.k code{font-size:11px;word-break:break-all}
		.dzb-table td.is-changed{background:#fff8dc}
		.dzb-table .def{display:block;color:#646970;margin-top:4px}
		.dzb-table textarea[dir=rtl],.dzb-table input[dir=rtl]{font-family:Tahoma,Arial,sans-serif;font-size:14px}
		.dzb-save{position:sticky;bottom:0;padding:12px 0;background:#f0f0f1;border-top:1px solid #dcdcde;z-index:5}
		.dzb-table tr.is-hidden{display:none}
		@media (max-width:782px){.dzb-table th.k,.dzb-table td.k{width:90px}}
	</style>
	<script>
	(function(){
		var q=document.getElementById('dzb-search'); if(!q) return;
		q.addEventListener('input',function(){
			var v=q.value.trim().toLowerCase();
			document.querySelectorAll('.dzb-table tbody tr').forEach(function(tr){ tr.classList.toggle('is-hidden', v!=='' && tr.getAttribute('data-search').indexOf(v)<0); });
			document.querySelectorAll('.dzb-group').forEach(function(d){ var any=d.querySelectorAll('tbody tr:not(.is-hidden)').length; d.style.display=any?'':'none'; if(v) d.open=true; });
		});
	})();
	</script>
	<?php
}

/* ---- Widget du tableau de bord : dernières demandes ---- */
add_action( 'wp_dashboard_setup', function () {
	wp_add_dashboard_widget( 'dzb_activity', 'Dz Build — demandes reçues', 'dzb_dashboard_widget' );
} );

function dzb_dashboard_widget() {
	$since = gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS );
	$count = function ( $type ) use ( $since ) {
		return count( get_posts( [ 'post_type' => $type, 'numberposts' => -1, 'fields' => 'ids', 'date_query' => [ [ 'after' => $since, 'column' => 'post_date_gmt' ] ] ] ) );
	};
	$q = $count( 'quote_request' ); $m = $count( 'contact_message' );
	echo '<div style="display:flex;gap:12px;margin-bottom:12px">';
	printf( '<a href="%s" style="flex:1;padding:12px;border-radius:6px;background:#FFC300;color:#111;text-decoration:none"><strong style="font-size:24px;display:block">%d</strong>Devis (30 jours)</a>', esc_url( admin_url( 'edit.php?post_type=quote_request' ) ), $q );
	printf( '<a href="%s" style="flex:1;padding:12px;border-radius:6px;background:#111;color:#fff;text-decoration:none"><strong style="font-size:24px;display:block">%d</strong>Messages (30 jours)</a>', esc_url( admin_url( 'edit.php?post_type=contact_message' ) ), $m );
	echo '</div>';
	$latest = get_posts( [ 'post_type' => [ 'quote_request', 'contact_message' ], 'numberposts' => 6 ] );
	if ( ! $latest ) { echo '<p>Aucune demande pour le moment.</p>'; return; }
	echo '<ul>';
	foreach ( $latest as $p ) {
		$kind = $p->post_type === 'quote_request' ? 'Devis' : 'Message';
		$who = $p->post_type === 'quote_request' ? get_post_meta( $p->ID, 'dzb_phone', true ) : get_post_meta( $p->ID, 'dzb_email', true );
		printf( '<li><a href="%s"><strong>%s</strong></a> — %s · %s <span style="color:#646970">(%s)</span></li>', esc_url( get_edit_post_link( $p->ID ) ), esc_html( $p->post_title ), esc_html( $kind ), esc_html( $who ), esc_html( human_time_diff( get_post_time( 'U', true, $p ) ) ) );
	}
	echo '</ul>';
	printf( '<p><a href="%s">Modifier les textes du site →</a></p>', esc_url( admin_url( 'admin.php?page=dzb-texts' ) ) );
}
