<?php
/**
 * Sektion: Daten.
 */

namespace Oikode\Newsletter\Admin;

use Oikode\Newsletter\Settings;

defined( 'ABSPATH' ) || exit;

$s = Settings::get();
?>
<div class="ok-card">
	<h3><?php esc_html_e( 'Data', 'oikode-newsletter' ); ?></h3>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'oknl_save_settings' ); ?>
		<input type="hidden" name="action" value="oknl_save_settings">
		<input type="hidden" name="oknl_section" value="daten">
		<table class="ok-form-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'Uninstall', 'oikode-newsletter' ); ?></th>
				<td>
					<label><input type="checkbox" name="oknl[delete_data]" value="1" <?php checked( $s['delete_data'] ); ?>>
					<?php esc_html_e( 'Delete all plugin data (tables, options) on uninstall', 'oikode-newsletter' ); ?></label>
					<p class="description"><?php esc_html_e( 'Default: keep subscribers, groups, campaigns and logs.', 'oikode-newsletter' ); ?></p>
				</td>
			</tr>
		</table>
		<p><button type="submit" class="ok-btn ok-btn-primary"><?php esc_html_e( 'Save', 'oikode-newsletter' ); ?></button></p>
	</form>
</div>
