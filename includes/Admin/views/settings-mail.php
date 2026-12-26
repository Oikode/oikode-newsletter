<?php
/**
 * Sektion: Mail & SMTP.
 */

namespace Oikode\Newsletter\Admin;

use Oikode\Newsletter\Settings;

defined( 'ABSPATH' ) || exit;

$s    = Settings::get();
$test = get_transient( 'oknl_test_result' );
?>
<?php if ( isset( $_GET['tested'] ) && is_array( $test ) ) : ?>
	<?php delete_transient( 'oknl_test_result' ); ?>
	<div class="ok-notice ok-notice-<?php echo $test['ok'] ? 'success' : 'error'; ?>">
		<p><strong><?php esc_html_e( 'Test mail:', 'oikode-newsletter' ); ?></strong>
			<?php echo $test['ok'] ? esc_html( sprintf( /* translators: %s: recipient */ __( 'sent to %s', 'oikode-newsletter' ), $test['to'] ) ) : esc_html__( 'failed', 'oikode-newsletter' ); ?>
		</p>
	</div>
<?php endif; ?>

<div class="ok-card">
	<h3><?php esc_html_e( 'Mail delivery', 'oikode-newsletter' ); ?></h3>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'oknl_save_settings' ); ?>
		<input type="hidden" name="action" value="oknl_save_settings">
		<input type="hidden" name="oknl_section" value="mail">
		<table class="ok-form-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'Transport', 'oikode-newsletter' ); ?></th>
				<td>
					<label><input type="radio" name="oknl[mail_transport]" value="wordpress" <?php checked( $s['mail_transport'], 'wordpress' ); ?>> wp_mail</label><br>
					<label><input type="radio" name="oknl[mail_transport]" value="smtp" <?php checked( $s['mail_transport'], 'smtp' ); ?>> SMTP</label>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="oknl-mfrom"><?php esc_html_e( 'From address', 'oikode-newsletter' ); ?></label></th>
				<td>
					<input type="email" id="oknl-mfrom" name="oknl[mail_from_email]" class="regular-text" value="<?php echo esc_attr( $s['mail_from_email'] ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
					<input type="text" name="oknl[mail_from_name]" class="regular-text" value="<?php echo esc_attr( $s['mail_from_name'] ); ?>" placeholder="<?php esc_attr_e( 'From name', 'oikode-newsletter' ); ?>">
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="oknl-mreply"><?php esc_html_e( 'Reply-To', 'oikode-newsletter' ); ?></label></th>
				<td><input type="email" id="oknl-mreply" name="oknl[mail_reply_to]" class="regular-text" value="<?php echo esc_attr( $s['mail_reply_to'] ); ?>"></td>
			</tr>
		</table>

		<h4><?php esc_html_e( 'SMTP', 'oikode-newsletter' ); ?></h4>
		<table class="ok-form-table">
			<tr>
				<th scope="row"><label for="oknl-shost"><?php esc_html_e( 'Host', 'oikode-newsletter' ); ?></label></th>
				<td>
					<input type="text" id="oknl-shost" name="oknl[smtp_host]" class="regular-text" value="<?php echo esc_attr( $s['smtp_host'] ); ?>">
					<input type="number" name="oknl[smtp_port]" class="small-text" value="<?php echo esc_attr( $s['smtp_port'] ); ?>">
					<select name="oknl[smtp_secure]">
						<?php foreach ( [ 'tls' => 'TLS', 'ssl' => 'SSL', 'none' => __( 'None', 'oikode-newsletter' ) ] as $v => $l ) : ?>
							<option value="<?php echo esc_attr( $v ); ?>" <?php selected( $s['smtp_secure'], $v ); ?>><?php echo esc_html( $l ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="oknl-suser"><?php esc_html_e( 'Username', 'oikode-newsletter' ); ?></label></th>
				<td><input type="text" id="oknl-suser" name="oknl[smtp_user]" class="regular-text" value="<?php echo esc_attr( $s['smtp_user'] ); ?>" autocomplete="off"></td>
			</tr>
			<tr>
				<th scope="row"><label for="oknl-spass"><?php esc_html_e( 'Password', 'oikode-newsletter' ); ?></label></th>
				<td><input type="password" id="oknl-spass" name="oknl[smtp_pass]" class="regular-text" value="<?php echo esc_attr( $s['smtp_pass'] ); ?>" autocomplete="new-password"></td>
			</tr>
		</table>
		<p>
			<button type="submit" class="ok-btn ok-btn-primary"><?php esc_html_e( 'Save', 'oikode-newsletter' ); ?></button>
			<button type="submit" formaction="<?php echo esc_url( admin_url( 'admin-post.php?action=oknl_test_mail' ) ); ?>" formnovalidate class="ok-btn ok-btn-secondary"><?php esc_html_e( 'Send test mail', 'oikode-newsletter' ); ?></button>
		</p>
	</form>
</div>
