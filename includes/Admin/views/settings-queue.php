<?php
/**
 * Sektion: Versand-Queue.
 */

namespace Oikode\Newsletter\Admin;

use Oikode\Newsletter\Settings;

defined( 'ABSPATH' ) || exit;

$s = Settings::get();
?>
<div class="ok-card">
	<h3><?php esc_html_e( 'Send queue', 'oikode-newsletter' ); ?></h3>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'oknl_save_settings' ); ?>
		<input type="hidden" name="action" value="oknl_save_settings">
		<input type="hidden" name="oknl_section" value="queue">
		<table class="ok-form-table">
			<tr>
				<th scope="row"><label for="oknl-cron"><?php esc_html_e( 'Queue interval (minutes)', 'oikode-newsletter' ); ?></label></th>
				<td>
					<input type="number" id="oknl-cron" name="oknl[cron_interval]" class="small-text" min="1" max="60" value="<?php echo esc_attr( $s['cron_interval'] ); ?>">
					<p class="description"><?php esc_html_e( 'How often WP-Cron processes the mail queue.', 'oikode-newsletter' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="oknl-batch"><?php esc_html_e( 'Batch size', 'oikode-newsletter' ); ?></label></th>
				<td>
					<input type="number" id="oknl-batch" name="oknl[cron_batch_size]" class="small-text" min="1" max="500" value="<?php echo esc_attr( $s['cron_batch_size'] ); ?>">
					<p class="description"><?php esc_html_e( 'Mails per run. Lower values are gentler on shared hosting.', 'oikode-newsletter' ); ?></p>
				</td>
			</tr>
		</table>
		<p><button type="submit" class="ok-btn ok-btn-primary"><?php esc_html_e( 'Save', 'oikode-newsletter' ); ?></button></p>
	</form>
</div>
