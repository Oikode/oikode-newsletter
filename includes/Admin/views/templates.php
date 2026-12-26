<?php
/**
 * View: Mail-Vorlagen — Liste + Editor-Seite (Settings mit Sub-Nav + Builder).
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
<?php
$ok_page_title = $edit ? __( 'Edit template', 'oikode-newsletter' ) : __( 'New template', 'oikode-newsletter' );
$ok_page_desc  = '<a href="' . esc_url( $base ) . '">&larr; ' . esc_html__( 'Back to list', 'oikode-newsletter' ) . '</a>';
?>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<?php wp_nonce_field( 'oknl_save_template' ); ?>
	<input type="hidden" name="action" value="oknl_save_template">
	<input type="hidden" name="id" value="<?php echo (int) ( $edit->id ?? 0 ); ?>">

	<div class="ok-card ok-card-wide" data-oknl-tabscope>
		<div class="oknl-ed-topbar">
			<label for="oknl-tpl-name"><?php esc_html_e( 'Template name', 'oikode-newsletter' ); ?> *</label>
			<input type="text" id="oknl-tpl-name" name="name" class="ok-form-input" required value="<?php echo esc_attr( $edit->name ?? '' ); ?>">
			<div class="oknl-ed-topbar-actions">
				<button type="submit" class="ok-btn ok-btn-primary"><?php esc_html_e( 'Save', 'oikode-newsletter' ); ?></button>
				<a class="ok-btn ok-btn-secondary" href="<?php echo esc_url( $base ); ?>"><?php esc_html_e( 'Cancel', 'oikode-newsletter' ); ?></a>
			</div>
		</div>
		<div class="oknl-ed-tabs">
			<button type="button" class="oknl-ed-tab is-active" data-oknl-tab="content"><?php esc_html_e( 'Body', 'oikode-newsletter' ); ?></button>
			<button type="button" class="oknl-ed-tab" data-oknl-tab="settings"><?php esc_html_e( 'Settings', 'oikode-newsletter' ); ?></button>
		</div>

		<div class="oknl-ed-tabpanel" data-oknl-panel="content">
			<input type="hidden" id="oknl-tpl-body-json" name="body_json" value="<?php echo esc_attr( $edit->body_json ?? '' ); ?>">
			<div data-oknl-editor data-json-field="oknl-tpl-body-json" class="oknl-ed-mount"></div>
			<details class="oknl-html-source">
				<summary><?php esc_html_e( 'HTML source (used only when the builder is empty)', 'oikode-newsletter' ); ?></summary>
				<textarea id="oknl-tpl-body" name="body_html" class="ok-form-input" rows="10" style="max-width:720px;font-family:monospace"><?php echo esc_textarea( empty( $edit->body_json ) ? ( $edit->body_html ?? '' ) : '' ); ?></textarea>
			</details>
			<p class="description">
				<?php esc_html_e( 'Placeholders: {{first_name}}, {{last_name}}, {{email}}, {{site_name}}, {{unsubscribe_link}}, {{confirm_link}}.', 'oikode-newsletter' ); ?>
			</p>
		</div>

		<div class="oknl-ed-tabpanel" data-oknl-panel="settings" hidden>
			<div class="ok-settings-layout oknl-ed-sublayout">
				<nav class="ok-settings-nav" aria-label="<?php esc_attr_e( 'Template sections', 'oikode-newsletter' ); ?>">
					<a class="ok-nav-sub is-active" href="#" data-oknl-tab="general"><?php esc_html_e( 'General', 'oikode-newsletter' ); ?></a>
					<a class="ok-nav-sub" href="#" data-oknl-tab="trigger"><?php esc_html_e( 'Trigger & recipient', 'oikode-newsletter' ); ?></a>
				</nav>
				<div class="ok-settings-content">
					<div class="oknl-ed-panel" data-oknl-panel="general">
						<table class="ok-form-table">
							<tr>
								<th scope="row"><label for="oknl-tpl-subject"><?php esc_html_e( 'Default subject', 'oikode-newsletter' ); ?></label></th>
								<td>
									<input type="text" id="oknl-tpl-subject" name="subject" class="ok-form-input" value="<?php echo esc_attr( $edit->subject ?? '' ); ?>">
									<p class="description"><?php esc_html_e( 'Placeholders: {{first_name}}, {{last_name}}, {{email}}, {{site_name}}, {{unsubscribe_link}}.', 'oikode-newsletter' ); ?></p>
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
						</table>
					</div>
					<div class="oknl-ed-panel" data-oknl-panel="trigger" hidden>
						<table class="ok-form-table">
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
						</table>
					</div>
				</div>
			</div>
		</div>
	</div>
</form>
	<?php
	return;
endif;

$templates = TemplateRepository::list();
?>
<?php
$ok_page_title = __( 'Templates', 'oikode-newsletter' );
$ok_page_desc  = __( 'Reusable mail templates with default subject and layout.', 'oikode-newsletter' );
?>

<div class="ok-card ok-card-wide">
	<div class="oknl-card-toolbar">
		<a class="ok-btn ok-btn-primary" href="<?php echo esc_url( $base . '&new=1' ); ?>"><?php esc_html_e( 'New template', 'oikode-newsletter' ); ?></a>
	</div>
	<?php if ( isset( $_GET['bulked'] ) ) : ?>
		<div class="ok-notice ok-notice-success"><p><?php echo esc_html( sprintf( /* translators: %d: number of items */ __( '%d entries processed.', 'oikode-newsletter' ), absint( $_GET['bulked'] ) ) ); ?></p></div>
	<?php endif; ?>

	<?php if ( ! $templates ) : ?>
		<p class="ok-empty"><?php esc_html_e( 'No templates yet.', 'oikode-newsletter' ); ?></p>
	<?php else : ?>
	<form id="oknl-bulk-tpls" class="ok-bulk-bar" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'oknl_bulk_templates' ); ?>
		<input type="hidden" name="action" value="oknl_bulk_templates">
		<select name="do">
			<option value=""><?php esc_html_e( 'Bulk actions', 'oikode-newsletter' ); ?></option>
			<option value="delete"><?php esc_html_e( 'Delete', 'oikode-newsletter' ); ?></option>
		</select>
		<button class="ok-btn ok-btn-secondary" type="submit"><?php esc_html_e( 'Apply', 'oikode-newsletter' ); ?></button>
	</form>
	<table class="ok-table">
		<thead><tr>
			<th class="ok-bulk-check"><input type="checkbox" onclick="var c=this.checked;this.closest('table').querySelectorAll('.ok-bulk-id').forEach(function(x){x.checked=c;});"></th>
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
				<td class="ok-bulk-check"><input type="checkbox" class="ok-bulk-id" name="ids[]" value="<?php echo (int) $t->id; ?>" form="oknl-bulk-tpls"></td>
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
