<?php
/**
 * View: Newsletter senden — Kampagnen-Anlage (Versand folgt in Phase B).
 */

namespace Oikode\Newsletter\Admin;

use Oikode\Newsletter\Storage\TemplateRepository;
use Oikode\Newsletter\Storage\GroupRepository;

defined( 'ABSPATH' ) || exit;

$templates = TemplateRepository::list();
$groups    = GroupRepository::list();
?>
<div class="ok-section-header">
	<h2><?php esc_html_e( 'Newsletter', 'oikode-newsletter' ); ?></h2>
	<p class="ok-section-description"><?php esc_html_e( 'Create and schedule campaigns. Sending requires the mail queue (next build phase).', 'oikode-newsletter' ); ?></p>
</div>

<div class="ok-card">
	<h3><?php esc_html_e( 'New campaign', 'oikode-newsletter' ); ?></h3>
	<?php if ( ! $templates ) : ?>
		<p class="ok-empty"><?php esc_html_e( 'Create a mail template first.', 'oikode-newsletter' ); ?></p>
	<?php else : ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'oknl_save_campaign' ); ?>
		<input type="hidden" name="action" value="oknl_save_campaign">
		<table class="ok-form-table">
			<tr>
				<th scope="row"><label for="oknl-tpl"><?php esc_html_e( 'Template', 'oikode-newsletter' ); ?></label></th>
				<td>
					<select id="oknl-tpl" name="template_id">
						<?php foreach ( $templates as $t ) : ?>
							<option value="<?php echo (int) $t->id; ?>"><?php echo esc_html( $t->name ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Groups', 'oikode-newsletter' ); ?></th>
				<td>
					<label><input type="checkbox" name="groups_all" value="1" checked> <?php esc_html_e( 'All active subscribers', 'oikode-newsletter' ); ?></label><br>
					<?php foreach ( $groups as $g ) : ?>
						<label><input type="checkbox" name="group_ids[]" value="<?php echo (int) $g->id; ?>"> <?php echo esc_html( $g->name ); ?> (<?php echo (int) $g->subscriber_count; ?>)</label><br>
					<?php endforeach; ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="oknl-sched"><?php esc_html_e( 'Schedule', 'oikode-newsletter' ); ?></label></th>
				<td><input type="datetime-local" id="oknl-sched" name="scheduled_at">
					<p class="description"><?php esc_html_e( 'Empty = queue immediately.', 'oikode-newsletter' ); ?></p></td>
			</tr>
		</table>
		<p><button type="submit" class="ok-btn ok-btn-primary"><?php esc_html_e( 'Queue campaign', 'oikode-newsletter' ); ?></button></p>
	</form>
	<?php endif; ?>
</div>
