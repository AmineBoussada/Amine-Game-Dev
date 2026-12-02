<?php
/**
 * E-mails : envoi par SMTP (Dz Build → E-mails) pour que les devis et messages arrivent vraiment.
 * Le mot de passe peut aussi être défini dans wp-config.php : define( 'DZB_SMTP_PASSWORD', '...' );
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function dzb_smtp_opts() {
	$o = get_option( 'dzb_smtp', [] );
	return wp_parse_args( is_array( $o ) ? $o : [], [
		'enabled' => 0, 'host' => '', 'port' => 587, 'secure' => 'tls', 'auth' => 1,
		'user' => '', 'pass' => '', 'from_email' => '', 'from_name' => 'Dz Build',
	] );
}

/* L'expéditeur doit être fixé avant que WordPress ne valide l'adresse par défaut (wordpress@domaine). */
add_filter( 'wp_mail_from', function ( $from ) {
	$o = dzb_smtp_opts();
	return is_email( $o['from_email'] ) ? $o['from_email'] : $from;
} );
add_filter( 'wp_mail_from_name', function ( $name ) {
	$o = dzb_smtp_opts();
	return is_email( $o['from_email'] ) && $o['from_name'] !== '' ? $o['from_name'] : $name;
} );

add_action( 'phpmailer_init', function ( $mail ) {
	$o = dzb_smtp_opts();
	if ( empty( $o['enabled'] ) || $o['host'] === '' ) return;
	$mail->isSMTP();
	$mail->Host = $o['host'];
	$mail->Port = (int) $o['port'];
	$mail->SMTPSecure = in_array( $o['secure'], [ 'ssl', 'tls' ], true ) ? $o['secure'] : '';
	$mail->SMTPAutoTLS = $o['secure'] !== 'none';
	$mail->SMTPAuth = ! empty( $o['auth'] );
	if ( $mail->SMTPAuth ) {
		$mail->Username = $o['user'];
		$mail->Password = defined( 'DZB_SMTP_PASSWORD' ) ? DZB_SMTP_PASSWORD : $o['pass'];
	}
	if ( is_email( $o['from_email'] ) ) $mail->setFrom( $o['from_email'], $o['from_name'] ?: 'Dz Build', false );
} );

add_action( 'admin_menu', function () {
	add_submenu_page( 'dzb-texts', 'E-mails (SMTP)', 'E-mails (SMTP)', 'manage_options', 'dzb-smtp', 'dzb_smtp_page' );
}, 20 );

function dzb_smtp_page() {
	if ( ! current_user_can( 'manage_options' ) ) return;
	$o = dzb_smtp_opts();
	if ( isset( $_POST['dzb_smtp_nonce'] ) && wp_verify_nonce( $_POST['dzb_smtp_nonce'], 'dzb_smtp' ) ) {
		$in = wp_unslash( $_POST );
		$o = [
			'enabled'    => empty( $in['enabled'] ) ? 0 : 1,
			'host'       => sanitize_text_field( $in['host'] ?? '' ),
			'port'       => max( 1, min( 65535, (int) ( $in['port'] ?? 587 ) ) ),
			'secure'     => in_array( $in['secure'] ?? '', [ 'none', 'ssl', 'tls' ], true ) ? $in['secure'] : 'tls',
			'auth'       => empty( $in['auth'] ) ? 0 : 1,
			'user'       => sanitize_text_field( $in['user'] ?? '' ),
			// Champ vide = on garde le mot de passe déjà enregistré.
			'pass'       => ( $in['pass'] ?? '' ) !== '' ? $in['pass'] : $o['pass'],
			'from_email' => sanitize_email( $in['from_email'] ?? '' ),
			'from_name'  => sanitize_text_field( $in['from_name'] ?? '' ),
		];
		update_option( 'dzb_smtp', $o, false );
		echo '<div class="notice notice-success is-dismissible"><p>Réglages enregistrés.</p></div>';
	}
	if ( isset( $_POST['dzb_test_nonce'] ) && wp_verify_nonce( $_POST['dzb_test_nonce'], 'dzb_smtp_test' ) ) {
		$to = sanitize_email( wp_unslash( $_POST['test_to'] ?? '' ) );
		$err = '';
		$catch = function ( $e ) use ( &$err ) { $err = $e->get_error_message(); };
		add_action( 'wp_mail_failed', $catch );
		$ok = is_email( $to ) && wp_mail( $to, '[Dz Build] E-mail de test', "Cet e-mail confirme que le site Dz Build peut envoyer des e-mails.\n\nLes demandes de devis et les messages du formulaire de contact arriveront à l'adresse réglée dans « Entreprise et chiffres »." );
		remove_action( 'wp_mail_failed', $catch );
		if ( $ok ) echo '<div class="notice notice-success"><p>' . esc_html( sprintf( 'E-mail de test envoyé à %s. Vérifiez la boîte de réception (et les spams).', $to ) ) . '</p></div>';
		else echo '<div class="notice notice-error"><p>' . esc_html( 'Échec de l\'envoi : ' . ( $err ?: 'adresse invalide ou serveur injoignable.' ) ) . '</p></div>';
	}
	$has_const = defined( 'DZB_SMTP_PASSWORD' );
	?>
	<div class="wrap">
		<h1>E-mails (SMTP)</h1>
		<p style="max-width:780px">Beaucoup d'hébergeurs bloquent ou classent en spam les e-mails envoyés directement par WordPress. Renseignez ici le serveur SMTP de votre messagerie (Gmail, Outlook, l'hébergeur…) pour que les <strong>demandes de devis</strong> et les <strong>messages de contact</strong> arrivent bien.
		Adresse de réception actuelle : <strong><?php echo esc_html( dz_opt( 'email', get_option( 'admin_email' ) ) ); ?></strong> (<a href="<?php echo esc_url( admin_url( 'customize.php?autofocus[section]=dzb_company' ) ); ?>">modifier</a>).</p>
		<form method="post">
			<?php wp_nonce_field( 'dzb_smtp', 'dzb_smtp_nonce' ); ?>
			<table class="form-table" role="presentation"><tbody>
				<tr><th scope="row">Activer le SMTP</th><td><label><input type="checkbox" name="enabled" value="1" <?php checked( $o['enabled'] ); ?>> Envoyer les e-mails du site par ce serveur</label></td></tr>
				<tr><th scope="row"><label for="host">Serveur SMTP</label></th><td><input id="host" name="host" class="regular-text" value="<?php echo esc_attr( $o['host'] ); ?>" placeholder="smtp.gmail.com" dir="ltr"></td></tr>
				<tr><th scope="row"><label for="port">Port</label></th><td><input id="port" name="port" type="number" class="small-text" value="<?php echo (int) $o['port']; ?>"> <span class="description">587 (TLS) ou 465 (SSL) en général</span></td></tr>
				<tr><th scope="row"><label for="secure">Chiffrement</label></th><td><select id="secure" name="secure"><?php foreach ( [ 'tls' => 'TLS', 'ssl' => 'SSL', 'none' => 'Aucun' ] as $k => $v ) printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $o['secure'], $k, false ), esc_html( $v ) ); ?></select></td></tr>
				<tr><th scope="row">Authentification</th><td><label><input type="checkbox" name="auth" value="1" <?php checked( $o['auth'] ); ?>> Le serveur demande un identifiant et un mot de passe</label></td></tr>
				<tr><th scope="row"><label for="user">Identifiant</label></th><td><input id="user" name="user" class="regular-text" value="<?php echo esc_attr( $o['user'] ); ?>" autocomplete="off" dir="ltr"></td></tr>
				<tr><th scope="row"><label for="pass">Mot de passe</label></th><td>
					<?php if ( $has_const ) : ?><em>Défini dans wp-config.php (DZB_SMTP_PASSWORD).</em>
					<?php else : ?><input id="pass" name="pass" type="password" class="regular-text" value="" autocomplete="new-password" placeholder="<?php echo $o['pass'] ? '•••••••• (enregistré, laissez vide pour le garder)' : ''; ?>">
					<p class="description">Pour Gmail, utilisez un « mot de passe d'application ». Plus sûr : définissez <code>DZB_SMTP_PASSWORD</code> dans wp-config.php.</p><?php endif; ?>
				</td></tr>
				<tr><th scope="row"><label for="from_email">Adresse d'expédition</label></th><td><input id="from_email" name="from_email" type="email" class="regular-text" value="<?php echo esc_attr( $o['from_email'] ); ?>" placeholder="contact@votre-domaine.dz" dir="ltr"></td></tr>
				<tr><th scope="row"><label for="from_name">Nom d'expédition</label></th><td><input id="from_name" name="from_name" class="regular-text" value="<?php echo esc_attr( $o['from_name'] ); ?>"></td></tr>
			</tbody></table>
			<?php submit_button( 'Enregistrer' ); ?>
		</form>
		<hr>
		<h2>Envoyer un e-mail de test</h2>
		<form method="post">
			<?php wp_nonce_field( 'dzb_smtp_test', 'dzb_test_nonce' ); ?>
			<input type="email" name="test_to" class="regular-text" value="<?php echo esc_attr( dz_opt( 'email', get_option( 'admin_email' ) ) ); ?>" dir="ltr" aria-label="Adresse du test">
			<?php submit_button( 'Envoyer le test', 'secondary', 'send_test', false ); ?>
		</form>
	</div>
	<?php
}
