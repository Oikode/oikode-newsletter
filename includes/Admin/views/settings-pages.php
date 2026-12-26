<?php
/**
 * Sektion: Anmelde-/Abmeldeseiten.
 */

namespace Oikode\Newsletter\Admin;

defined( 'ABSPATH' ) || exit;

$sub_page   = (int) get_option( 'oknl_subscribe_page', 0 );
$unsub_page = (int) get_option( 'oknl_unsubscribe_page', 0 );
?>
<div class="ok-card">
	<h3><?php esc_html_e( 'Pages', 'oikode-newsletter' ); ?></h3>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'oknl_save_settings' ); ?>
		<input type="hidden" name="action" value="oknl_save_pages">
		<table class="ok-form-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'Signup page', 'oikode-newsletter' ); ?></th>
				<td>
					<?php wp_dropdown_pages( [ 'name' => 'oknl_subscribe_page', 'selected' => $sub_page, 'show_option_none' => __( '— choose —', 'oikode-newsletter' ) ] ); ?>
					<p class="description"><?php esc_html_e( 'Should contain the [oknl_subscribe] shortcode (auto-created on activation).', 'oikode-newsletter' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Unsubscribe page', 'oikode-newsletter' ); ?></th>
				<td>
					<?php wp_dropdown_pages( [ 'name' => 'oknl_unsubscribe_page', 'selected' => $unsub_page, 'show_option_none' => __( '— choose —', 'oikode-newsletter' ) ] ); ?>
					<p class="description"><?php esc_html_e( 'Should contain the [oknl_unsubscribe] shortcode.', 'oikode-newsletter' ); ?></p>
				</td>
			</tr>
		</table>
		<p><button type="submit" class="ok-btn ok-btn-primary"><?php esc_html_e( 'Save', 'oikode-newsletter' ); ?></button></p>
	</form>
</div>
