<?php if ( ! defined( 'ABSPATH' ) ) exit;
$status = isset( $_GET['contact'] ) ? sanitize_key( $_GET['contact'] ) : '';
$back = get_permalink() ?: dz_home();
?>
<form class="quote-form contact-form" id="formulaire" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<?php if ( $status === 'ok' ) : ?><div class="alert alert--ok" role="status"><?php dz_e( 'c_ok' ); ?></div><?php endif; ?>
	<?php if ( $status === 'err' ) : ?><div class="alert alert--err" role="alert"><?php dz_e( 'c_err' ); ?></div><?php endif; ?>
	<input type="hidden" name="action" value="dzb_contact">
	<input type="hidden" name="lang" value="<?php echo esc_attr( dz_lang() ); ?>">
	<input type="hidden" name="_back" value="<?php echo esc_url( $back ); ?>">
	<?php wp_nonce_field( 'dzb_contact' ); ?>
	<input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
	<div class="row">
		<label><span><?php dz_e( 'c_name' ); ?></span><input type="text" name="name" required autocomplete="name"></label>
		<label><span><?php dz_e( 'c_email' ); ?></span><input type="email" name="email" required autocomplete="email" dir="ltr"></label>
	</div>
	<div class="row">
		<label><span><?php dz_e( 'c_phone' ); ?></span><input type="tel" name="phone" autocomplete="tel" dir="ltr" inputmode="tel"></label>
		<label><span><?php dz_e( 'c_subject' ); ?></span><input type="text" name="subject"></label>
	</div>
	<label><span><?php dz_e( 'c_msg' ); ?></span><textarea name="message" rows="5" required minlength="5"></textarea></label>
	<button type="submit" class="btn btn--yellow"><?php dz_e( 'c_send' ); echo dz_arrow(); ?></button>
</form>
