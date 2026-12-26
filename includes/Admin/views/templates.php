<?php
/**
 * View: Mail-Vorlagen — Liste + Anlegen/Bearbeiten.
 */

namespace Oikode\Newsletter\Admin;

use Oikode\Newsletter\Storage\TemplateRepository;

defined( 'ABSPATH' ) || exit;

$edit_id = absint( $_GET['edit'] ?? 0 );
$is_new  = ! empty( $_GET['new'] );
$edit    = $edit_id ? TemplateRepository::get( $edit_id ) : null;
$base    = admin_url( 'admin.php?page=' . Menu::SLUG_TEMPLATES );

if ( $edit || $is_new ) :
	?>
<div class="ok-section-header">
	<h2><?php echo $edit ? esc_html__( 'Edit template', 'oikode-newsletter' ) : esc_html__( 'New template', 'oikode-newsletter' ); ?></h2>
	<p class="ok-section-description"><a href="<?php echo esc_url( $base ); ?>">&larr; <?php esc_html_e( 'Back to list', 'oikode-newsletter' ); ?></a></p>
</div>

<div class="ok-card">
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'oknl_save_template' ); ?>
		<input type="hidden" name="action" value="oknl_save_template">
		<input type="hidden" name="id" value="<?php echo (int) ( $edit->id ?? 0 ); ?>">
		<table class="ok-form-table">
			<tr>
				<th scope="row"><label for="oknl-tpl-name"><?php esc_html_e( 'Name', 'oikode-newsletter' ); ?> *</label></th>
				<td><input type="text" id="oknl-tpl-name" name="name" class="ok-form-input" required value="<?php echo esc_attr( $edit->name ?? '' ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="oknl-tpl-subject"><?php esc_html_e( 'Default subject', 'oikode-newsletter' ); ?></label></th>
				<td><input type="text" id="oknl-tpl-subject" name="subject" class="ok-form-input" value="<?php echo esc_attr( $edit->subject ?? '' ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="oknl-tpl-trigger"><?php esc_html_e( 'Trigger', 'oikode-newsletter' ); ?></label></th>
				<td>
					<select id="oknl-tpl-trigger" name="trigger_type" class="ok-form-select">
						<option value="manual" <?php selected( $edit->trigger_type ?? 'manual', 'manual' ); ?>><?php esc_html_e( 'Manual (newsletter)', 'oikode-newsletter' ); ?></option>
						<option value="on_submit" <?php selected( $edit->trigger_type ?? '', 'on_submit' ); ?>><?php esc_html_e( 'On form submission', 'oikode-newsletter' ); ?></option>
					</select>
					<p class="description"><?php esc_html_e( 'Manual templates are selectable when creating a newsletter.', 'oikode-newsletter' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="oknl-tpl-recipient"><?php esc_html_e( 'Recipient', 'oikode-newsletter' ); ?></label></th>
				<td>
					<select id="oknl-tpl-recipient" name="recipient" class="ok-form-select">
						<?php foreach ( [ 'subscriber' => __( 'Subscriber', 'oikode-newsletter' ), 'group' => __( 'Group', 'oikode-newsletter' ), 'admin' => __( 'Site admin', 'oikode-newsletter' ), 'custom' => __( 'Custom address', 'oikode-newsletter' ) ] as $k => $l ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $edit->recipient ?? 'subscriber', $k ); ?>><?php echo esc_html( $l ); ?></option>
						<?php endforeach; ?>
					</select>
					<input type="email" name="recipient_meta" class="ok-form-input" style="margin-top:6px" placeholder="<?php esc_attr_e( 'Custom address (only for „Custom")', 'oikode-newsletter' ); ?>" value="<?php echo esc_attr( $edit->recipient_meta ?? '' ); ?>">
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="oknl-tpl-status"><?php esc_html_e( 'Status', 'oikode-newsletter' ); ?></label></th>
				<td>
					<select id="oknl-tpl-status" name="status" class="ok-form-select">
						<option value="active" <?php selected( $edit->status ?? 'active', 'active' ); ?>><?php esc_html_e( 'Active', 'oikode-newsletter' ); ?></option>
						<option value="inactive" <?php selected( $edit->status ?? '', 'inactive' ); ?>><?php esc_html_e( 'Inactive', 'oikode-newsletter' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="oknl-tpl-body"><?php esc_html_e( 'Body (HTML)', 'oikode-newsletter' ); ?></label></th>
				<td>
					<textarea id="oknl-tpl-body" name="body_html" class="ok-form-input" rows="14" style="max-width:720px;font-family:monospace"><?php echo esc_textarea( $edit->body_html ?? '' ); ?></textarea>
					<p class="description">
						<?php esc_html_e( 'Optional. {{mail_content}} marks where the newsletter content is inserted. Placeholders: {{first_name}}, {{last_name}}, {{email}}, {{site_name}}, {{unsubscribe_link}}, {{confirm_link}}.', 'oikode-newsletter' ); ?>
						<?php esc_html_e( 'A visual builder will be added in a later phase.', 'oikode-newsletter' ); ?>
					</p>
				</td>
			</tr>
		</table>
		<p>
			<button type="submit" class="ok-btn ok-btn-primary"><?php esc_html_e( 'Save', 'oikode-newsletter' ); ?></button>
			<a class="ok-btn ok-btn-secondary" href="<?php echo esc_url( $base ); ?>"><?php esc_html_e( 'Cancel', 'oikode-newsletter' ); ?></a>
		</p>
	</form>
</div>
	<?php
	return;
endif;

$templates = TemplateRepository::list();
?>
<div class="ok-section-header">
	<h2><?php esc_html_e( 'Templates', 'oikode-newsletter' ); ?></h2>
	<p class="ok-section-description"><?php esc_html_e( 'Reusable mail templates with default subject and layout.', 'oikode-newsletter' ); ?></p>
	<a class="ok-btn ok-btn-primary" href="<?php echo esc_url( $base . '&new=1' ); ?>"><?php esc_html_e( 'New template', 'oikode-newsletter' ); ?></a>
</div>

<div class="ok-card ok-card-wide">
	<?php if ( ! $templates ) : ?>
		<p class="ok-empty"><?php esc_html_e( 'No templates yet.', 'oikode-newsletter' ); ?></p>
	<?php else : ?>
	<table class="ok-table">
		<thead><tr>
			<th><?php esc_html_e( 'Name', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Default subject', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Trigger', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Status', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Created', 'oikode-newsletter' ); ?></th>
			<th></th>
		</tr></thead>
		<tbody>
		<?php foreach ( $templates as $t ) : ?>
			<tr>
				<td><a href="<?php echo esc_url( $base . '&edit=' . (int) $t->id ); ?>"><strong><?php echo esc_html( $t->name ); ?></strong></a></td>
				<td><?php echo esc_html( $t->subject ?: '—' ); ?></td>
				<td><?php echo esc_html( $t->trigger_type ); ?></td>
				<td><span class="ok-badge ok-badge-<?php echo 'active' === $t->status ? 'success' : 'secondary'; ?>"><?php echo esc_html( $t->status ); ?></span></td>
				<td><?php echo esc_html( $t->created_at ); ?></td>
				<td class="ok-actions">
					<a class="ok-btn ok-btn-small ok-btn-secondary" href="<?php echo esc_url( $base . '&edit=' . (int) $t->id ); ?>"><?php esc_html_e( 'Edit', 'oikode-newsletter' ); ?></a>
					<a class="ok-btn ok-btn-small ok-btn-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_SEND . '&new=1&tpl=' . (int) $t->id ) ); ?>"><?php esc_html_e( 'Create newsletter', 'oikode-newsletter' ); ?></a>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline" onsubmit="return confirm('<?php echo esc_js( __( 'Really delete?', 'oikode-newsletter' ) ); ?>');">
						<?php wp_nonce_field( 'oknl_delete_template' ); ?>
						<input type="hidden" name="action" value="oknl_delete_template">
						<input type="hidden" name="id" value="<?php echo (int) $t->id; ?>">
						<button class="ok-btn ok-btn-small ok-btn-danger" type="submit"><?php esc_html_e( 'Delete', 'oikode-newsletter' ); ?></button>
					</form>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php endif; ?>
</div>
