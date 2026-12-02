<?php if ( ! defined( 'ABSPATH' ) ) exit;
$status = isset( $_GET['devis'] ) ? sanitize_key( $_GET['devis'] ) : '';
$types = [ 't_house', 't_building', 't_reno', 't_pro', 't_other' ];
?>
<form class="quote-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<?php if ( $status === 'ok' ) : ?><div class="alert alert--ok" role="status"><?php dz_e( 'f_ok' ); ?></div><?php endif; ?>
	<?php if ( $status === 'err' ) : ?><div class="alert alert--err" role="alert"><?php dz_e( 'f_err' ); ?></div><?php endif; ?>
	<input type="hidden" name="action" value="dzb_quote">
	<input type="hidden" name="lang" value="<?php echo esc_attr( dz_lang() ); ?>">
	<input type="hidden" name="_back" value="<?php echo esc_url( dz_home() ); ?>">
	<?php wp_nonce_field( 'dzb_quote' ); ?>
	<input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
	<div class="row">
		<label><span><?php dz_e( 'f_name' ); ?></span><input type="text" name="name" required autocomplete="name"></label>
		<label><span><?php dz_e( 'f_phone' ); ?></span><input type="tel" name="phone" required autocomplete="tel" dir="ltr" inputmode="tel"></label>
	</div>
	<div class="row">
		<label><span><?php dz_e( 'f_email' ); ?></span><input type="email" name="email" autocomplete="email" dir="ltr"></label>
		<label><span><?php dz_e( 'f_type' ); ?></span>
			<select name="type"><?php foreach ( $types as $t ) : ?><option value="<?php echo esc_attr( dz_t( $t ) ); ?>"><?php dz_e( $t ); ?></option><?php endforeach; ?></select>
		</label>
	</div>
	<label><span><?php dz_e( 'f_msg' ); ?></span><textarea name="message" rows="4"></textarea></label>
	<button type="submit" class="btn btn--yellow"><?php dz_e( 'f_send' ); echo dz_arrow(); ?></button>
</form>
