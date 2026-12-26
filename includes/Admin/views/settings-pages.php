<?php
/**
 * Sektion: Anmelde-/Abmeldeseiten.
 */

namespace Oikode\Newsletter\Admin;

use Oikode\Newsletter\Settings;

defined( 'ABSPATH' ) || exit;

$sub_page   = (int) get_option( 'oknl_subscribe_page', 0 );
$unsub_page = (int) get_option( 'oknl_unsubscribe_page', 0 );
$okf_forms  = function_exists( 'wp_count_posts' ) && post_type_exists( 'okf_form' )
	? get_posts( [ 'post_type' => 'okf_form', 'numberposts' => 50, 'post_status' => 'publish' ] )
	: [];
$sub_form   = (int) get_option( 'oknl_subscribe_form', 0 );
$unsub_form = (int) get_option( 'oknl_unsubscribe_form', 0 );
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
			<tr>
				<th scope="row"><?php esc_html_e( 'Double opt-in', 'oikode-newsletter' ); ?></th>
				<td>
					<label><input type="checkbox" name="oknl[doi_enabled]" value="1" <?php checked( (string) Settings::get( 'doi_enabled' ), '1' ); ?>>
					<?php esc_html_e( 'Require email confirmation before activating a subscription', 'oikode-newsletter' ); ?></label>
				</td>
			</tr>
			<?php if ( $okf_forms ) : ?>
			<tr>
				<th scope="row"><?php esc_html_e( 'Signup form (oikode-forms)', 'oikode-newsletter' ); ?></th>
				<td>
					<select name="oknl_subscribe_form">
						<option value="0"><?php esc_html_e( '— built-in form —', 'oikode-newsletter' ); ?></option>
						<?php foreach ( $okf_forms as $f ) : ?>
							<option value="<?php echo (int) $f->ID; ?>" <?php selected( $sub_form, $f->ID ); ?>><?php echo esc_html( $f->post_title ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Replaces the built-in signup form with an oikode-forms form (needs a „Newsletter" field).', 'oikode-newsletter' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Unsubscribe form (oikode-forms)', 'oikode-newsletter' ); ?></th>
				<td>
					<select name="oknl_unsubscribe_form">
						<option value="0"><?php esc_html_e( '— built-in form —', 'oikode-newsletter' ); ?></option>
						<?php foreach ( $okf_forms as $f ) : ?>
							<option value="<?php echo (int) $f->ID; ?>" <?php selected( $unsub_form, $f->ID ); ?>><?php echo esc_html( $f->post_title ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<?php endif; ?>
		</table>
		<p><button type="submit" class="ok-btn ok-btn-primary"><?php esc_html_e( 'Save', 'oikode-newsletter' ); ?></button></p>
	</form>
</div>
