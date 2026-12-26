<?php
/**
 * Sektion: Bounce-Prüfung (IMAP-Postfach).
 */

namespace Oikode\Newsletter\Admin;

use Oikode\Newsletter\Settings;

defined( 'ABSPATH' ) || exit;

$s = Settings::get();
?>
<div class="ok-card">
	<h3><?php esc_html_e( 'Bounce check', 'oikode-newsletter' ); ?></h3>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'oknl_save_settings' ); ?>
		<input type="hidden" name="action" value="oknl_save_settings">
		<input type="hidden" name="oknl_section" value="bounce">
		<table class="ok-form-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'Enabled', 'oikode-newsletter' ); ?></th>
				<td><label><input type="checkbox" name="oknl[bounce_enabled]" value="1" <?php checked( $s['bounce_enabled'] ); ?>> <?php esc_html_e( 'Check bounce mailbox hourly', 'oikode-newsletter' ); ?></label></td>
			</tr>
			<tr>
				<th scope="row"><label for="oknl-bhost"><?php esc_html_e( 'IMAP host', 'oikode-newsletter' ); ?></label></th>
				<td>
					<input type="text" id="oknl-bhost" name="oknl[bounce_host]" class="regular-text" value="<?php echo esc_attr( $s['bounce_host'] ); ?>" placeholder="imap.example.org">
					<input type="number" name="oknl[bounce_port]" class="small-text" value="<?php echo esc_attr( $s['bounce_port'] ); ?>">
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="oknl-buser"><?php esc_html_e( 'Username', 'oikode-newsletter' ); ?></label></th>
				<td><input type="text" id="oknl-buser" name="oknl[bounce_user]" class="regular-text" value="<?php echo esc_attr( $s['bounce_user'] ); ?>" autocomplete="off"></td>
			</tr>
			<tr>
				<th scope="row"><label for="oknl-bpass"><?php esc_html_e( 'Password', 'oikode-newsletter' ); ?></label></th>
				<td><input type="password" id="oknl-bpass" name="oknl[bounce_pass]" class="regular-text" value="<?php echo esc_attr( $s['bounce_pass'] ); ?>" autocomplete="new-password"></td>
			</tr>
			<tr>
				<th scope="row"><label for="oknl-bbox"><?php esc_html_e( 'Mailbox', 'oikode-newsletter' ); ?></label></th>
				<td><input type="text" id="oknl-bbox" name="oknl[bounce_mailbox]" class="regular-text" value="<?php echo esc_attr( $s['bounce_mailbox'] ); ?>" placeholder="INBOX"></td>
			</tr>
		</table>
		<p class="description"><?php esc_html_e( 'Requires the PHP IMAP extension. Bounced addresses are marked and excluded from future sends.', 'oikode-newsletter' ); ?></p>
		<p><button type="submit" class="ok-btn ok-btn-primary"><?php esc_html_e( 'Save', 'oikode-newsletter' ); ?></button></p>
	</form>
</div>
