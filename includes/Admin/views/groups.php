<?php
/**
 * View: Gruppen — Liste + Anlage-Formular.
 */

namespace Oikode\Newsletter\Admin;

use Oikode\Newsletter\Storage\GroupRepository;

defined( 'ABSPATH' ) || exit;

$groups = GroupRepository::list();
$base   = admin_url( 'admin.php?page=' . Menu::SLUG_GROUPS );
?>
<?php
$ok_page_title = __( 'Groups', 'oikode-newsletter' );
$ok_page_desc  = __( 'Distribution lists for campaigns and signup forms.', 'oikode-newsletter' );
?>

<div class="oknl-modal" id="oknl-modal-new-group" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'New group', 'oikode-newsletter' ); ?>">
	<div class="oknl-modal-card">
		<div class="oknl-modal-head">
			<h3><?php esc_html_e( 'New group', 'oikode-newsletter' ); ?></h3>
			<button type="button" class="oknl-modal-x" data-oknl-close aria-label="<?php esc_attr_e( 'Close', 'oikode-newsletter' ); ?>">✕</button>
		</div>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'oknl_save_group' ); ?>
		<input type="hidden" name="action" value="oknl_save_group">
		<table class="ok-form-table">
			<tr>
				<th scope="row"><label for="oknl-gname"><?php esc_html_e( 'Name', 'oikode-newsletter' ); ?></label></th>
				<td><input type="text" id="oknl-gname" name="name" class="regular-text" required></td>
			</tr>
			<tr>
				<th scope="row"><label for="oknl-gdesc"><?php esc_html_e( 'Description', 'oikode-newsletter' ); ?></label></th>
				<td><textarea id="oknl-gdesc" name="description" class="large-text" rows="2"></textarea></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Visibility', 'oikode-newsletter' ); ?></th>
				<td>
					<label><input type="radio" name="visibility" value="public" checked> <?php esc_html_e( 'public (self-subscribable)', 'oikode-newsletter' ); ?></label><br>
					<label><input type="radio" name="visibility" value="private"> <?php esc_html_e( 'private (admin only)', 'oikode-newsletter' ); ?></label>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Forms', 'oikode-newsletter' ); ?></th>
				<td><label><input type="checkbox" name="forms_enabled" value="1"> <?php esc_html_e( 'Available for form signups (oikode-forms)', 'oikode-newsletter' ); ?></label></td>
			</tr>
		</table>
		<p><button type="submit" class="ok-btn ok-btn-primary"><?php esc_html_e( 'Create group', 'oikode-newsletter' ); ?></button></p>
	</form>
	</div>
</div>

<div class="ok-card ok-card-wide">
	<div class="oknl-card-toolbar">
		<button type="button" class="ok-btn ok-btn-primary" data-oknl-modal="oknl-modal-new-group"><?php esc_html_e( 'New group', 'oikode-newsletter' ); ?></button>
	</div>
	<h3><?php esc_html_e( 'All groups', 'oikode-newsletter' ); ?></h3>
	<?php if ( isset( $_GET['bulked'] ) ) : ?>
		<div class="ok-notice ok-notice-success"><p><?php echo esc_html( sprintf( /* translators: %d: number of items */ __( '%d entries processed.', 'oikode-newsletter' ), absint( $_GET['bulked'] ) ) ); ?></p></div>
	<?php endif; ?>

	<?php if ( ! $groups ) : ?>
		<p class="ok-empty"><?php esc_html_e( 'No groups yet.', 'oikode-newsletter' ); ?></p>
	<?php else : ?>
	<form id="oknl-bulk-groups" class="ok-bulk-bar" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'oknl_bulk_groups' ); ?>
		<input type="hidden" name="action" value="oknl_bulk_groups">
		<select name="do">
			<option value=""><?php esc_html_e( 'Bulk actions', 'oikode-newsletter' ); ?></option>
			<option value="delete"><?php esc_html_e( 'Delete', 'oikode-newsletter' ); ?></option>
		</select>
		<button class="ok-btn ok-btn-secondary" type="submit"><?php esc_html_e( 'Apply', 'oikode-newsletter' ); ?></button>
	</form>
	<table class="ok-table">
		<thead><tr><th class="ok-bulk-check"><input type="checkbox" onclick="var c=this.checked;this.closest('table').querySelectorAll('.ok-bulk-id').forEach(function(x){x.checked=c;});"></th><th><?php esc_html_e( 'Name', 'oikode-newsletter' ); ?></th><th><?php esc_html_e( 'Visibility', 'oikode-newsletter' ); ?></th><th><?php esc_html_e( 'Forms', 'oikode-newsletter' ); ?></th><th><?php esc_html_e( 'Subscribers', 'oikode-newsletter' ); ?></th><th></th></tr></thead>
		<tbody>
		<?php foreach ( $groups as $g ) : ?>
			<tr>
				<td class="ok-bulk-check"><input type="checkbox" class="ok-bulk-id" name="ids[]" value="<?php echo (int) $g->id; ?>" form="oknl-bulk-groups"></td>
				<td><strong><?php echo esc_html( $g->name ); ?></strong><br><span class="ok-card-meta"><?php echo esc_html( (string) $g->description ); ?></span></td>
				<td><span class="ok-badge ok-badge-<?php echo 'public' === $g->visibility ? 'info' : 'secondary'; ?>"><?php echo esc_html( $g->visibility ); ?></span></td>
				<td><?php echo $g->forms_enabled ? '✓' : '—'; ?></td>
				<td><?php echo (int) $g->subscriber_count; ?></td>
				<td class="ok-actions">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Really delete? Assignments are removed too.', 'oikode-newsletter' ) ); ?>');">
						<?php wp_nonce_field( 'oknl_delete_group' ); ?>
						<input type="hidden" name="action" value="oknl_delete_group">
						<input type="hidden" name="id" value="<?php echo (int) $g->id; ?>">
						<button class="ok-btn ok-btn-small ok-btn-danger" type="submit"><?php esc_html_e( 'Delete', 'oikode-newsletter' ); ?></button>
					</form>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php endif; ?>
</div>
