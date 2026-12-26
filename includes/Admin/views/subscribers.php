<?php
/**
 * View: Abonnenten — Liste mit Suche/Filtern + Anlegen/Bearbeiten.
 */

namespace Oikode\Newsletter\Admin;

use Oikode\Newsletter\Domain\Subscriber;
use Oikode\Newsletter\Storage\SubscriberRepository;
use Oikode\Newsletter\Storage\GroupRepository;

defined( 'ABSPATH' ) || exit;

$edit_id = absint( $_GET['edit'] ?? 0 );
$edit    = $edit_id ? SubscriberRepository::get( $edit_id ) : null;
$groups  = GroupRepository::list();
$base    = admin_url( 'admin.php?page=' . Menu::SLUG_SUBS );

$render_form = static function ( ?object $sub ) use ( $groups, $base ) {
	$sub_groups = $sub ? SubscriberRepository::group_ids( (int) $sub->id ) : [];
	?>
<div class="ok-card" id="oknl-subscriber-form">
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'oknl_save_subscriber' ); ?>
		<input type="hidden" name="action" value="oknl_save_subscriber">
		<input type="hidden" name="id" value="<?php echo (int) ( $sub->id ?? 0 ); ?>">
		<table class="ok-form-table">
			<tr>
				<th scope="row"><label for="oknl-sub-email"><?php esc_html_e( 'Email', 'oikode-newsletter' ); ?> *</label></th>
				<td><input type="email" id="oknl-sub-email" name="email" class="ok-form-input" required value="<?php echo esc_attr( $sub->email ?? '' ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="oknl-sub-fn"><?php esc_html_e( 'First name', 'oikode-newsletter' ); ?></label></th>
				<td><input type="text" id="oknl-sub-fn" name="first_name" class="ok-form-input" value="<?php echo esc_attr( $sub->first_name ?? '' ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="oknl-sub-ln"><?php esc_html_e( 'Last name', 'oikode-newsletter' ); ?></label></th>
				<td><input type="text" id="oknl-sub-ln" name="last_name" class="ok-form-input" value="<?php echo esc_attr( $sub->last_name ?? '' ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="oknl-sub-status"><?php esc_html_e( 'Status', 'oikode-newsletter' ); ?></label></th>
				<td>
					<select id="oknl-sub-status" name="status" class="ok-form-select">
						<?php foreach ( [ 'pending', 'active', 'unsubscribed', 'bounced' ] as $st ) : ?>
							<option value="<?php echo esc_attr( $st ); ?>" <?php selected( $sub->status ?? 'active', $st ); ?>><?php echo esc_html( Subscriber::status_label( $st ) ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( '"active" = confirmed double opt-in.', 'oikode-newsletter' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Groups', 'oikode-newsletter' ); ?></th>
				<td>
					<?php if ( ! $groups ) : ?>
						<em><?php esc_html_e( 'No groups yet.', 'oikode-newsletter' ); ?></em>
					<?php endif; ?>
					<?php foreach ( $groups as $g ) : ?>
						<label style="display:block;margin:2px 0;"><input type="checkbox" name="group_ids[]" value="<?php echo (int) $g->id; ?>" <?php checked( in_array( (int) $g->id, $sub_groups, true ) ); ?>> <?php echo esc_html( $g->name ); ?></label>
					<?php endforeach; ?>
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
};

if ( $edit ) :
	?>
<?php
$ok_page_title = __( 'Edit subscriber', 'oikode-newsletter' );
$ok_page_desc  = '<a href="' . esc_url( $base ) . '">&larr; ' . esc_html__( 'Back to list', 'oikode-newsletter' ) . '</a>';
?>
	<?php
	$render_form( $edit );
	return;
endif;

$args = [
	'status'   => sanitize_key( $_GET['status'] ?? '' ) ?: null,
	'group_id' => absint( $_GET['group_id'] ?? 0 ) ?: null,
	'search'   => sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) ) ?: null,
	'limit'    => 100,
];
$subs  = SubscriberRepository::list( $args );
$total = SubscriberRepository::count( $args );
?>
<?php
$ok_page_title = __( 'Subscribers', 'oikode-newsletter' );
$ok_page_desc  = sprintf( /* translators: %d: count */ __( '%d entries', 'oikode-newsletter' ), $total );
?>

<div class="ok-card ok-card-wide">
	<div class="oknl-card-toolbar">
		<button type="button" class="ok-btn ok-btn-primary" data-oknl-modal="oknl-modal-new-sub"><?php esc_html_e( 'New subscriber', 'oikode-newsletter' ); ?></button>
	</div>
	<form method="get" class="ok-filters">
		<input type="hidden" name="page" value="<?php echo esc_attr( Menu::SLUG_SUBS ); ?>">
		<select name="status">
			<option value=""><?php esc_html_e( 'All statuses', 'oikode-newsletter' ); ?></option>
			<?php foreach ( [ 'active', 'pending', 'unsubscribed', 'bounced' ] as $st ) : ?>
				<option value="<?php echo esc_attr( $st ); ?>" <?php selected( $args['status'], $st ); ?>><?php echo esc_html( Subscriber::status_label( $st ) ); ?></option>
			<?php endforeach; ?>
		</select>
		<select name="group_id">
			<option value="0"><?php esc_html_e( 'All groups', 'oikode-newsletter' ); ?></option>
			<?php foreach ( $groups as $g ) : ?>
				<option value="<?php echo (int) $g->id; ?>" <?php selected( $args['group_id'], $g->id ); ?>><?php echo esc_html( $g->name ); ?></option>
			<?php endforeach; ?>
		</select>
		<input type="search" name="s" value="<?php echo esc_attr( $args['search'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Search email/name…', 'oikode-newsletter' ); ?>">
		<button class="ok-btn ok-btn-secondary" type="submit"><?php esc_html_e( 'Filter', 'oikode-newsletter' ); ?></button>
	</form>

	<?php if ( isset( $_GET['bulked'] ) ) : ?>
		<div class="ok-notice ok-notice-success"><p><?php echo esc_html( sprintf( /* translators: %d: number of items */ __( '%d entries processed.', 'oikode-newsletter' ), absint( $_GET['bulked'] ) ) ); ?></p></div>
	<?php endif; ?>

	<?php if ( ! $subs ) : ?>
		<p class="ok-empty"><?php esc_html_e( 'No subscribers found.', 'oikode-newsletter' ); ?></p>
	<?php else : ?>
	<form id="oknl-bulk-subs" class="ok-bulk-bar" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'oknl_bulk_subscribers' ); ?>
		<input type="hidden" name="action" value="oknl_bulk_subscribers">
		<select name="do">
			<option value=""><?php esc_html_e( 'Bulk actions', 'oikode-newsletter' ); ?></option>
			<option value="activate"><?php esc_html_e( 'Activate', 'oikode-newsletter' ); ?></option>
			<option value="deactivate"><?php esc_html_e( 'Deactivate', 'oikode-newsletter' ); ?></option>
			<option value="group_add"><?php esc_html_e( 'Add to group', 'oikode-newsletter' ); ?></option>
			<option value="group_remove"><?php esc_html_e( 'Remove from group', 'oikode-newsletter' ); ?></option>
			<option value="delete"><?php esc_html_e( 'Delete', 'oikode-newsletter' ); ?></option>
		</select>
		<select name="group_id">
			<option value="0"><?php esc_html_e( '— Group —', 'oikode-newsletter' ); ?></option>
			<?php foreach ( $groups as $g ) : ?>
				<option value="<?php echo (int) $g->id; ?>"><?php echo esc_html( $g->name ); ?></option>
			<?php endforeach; ?>
		</select>
		<button class="ok-btn ok-btn-secondary" type="submit"><?php esc_html_e( 'Apply', 'oikode-newsletter' ); ?></button>
	</form>
	<table class="ok-table">
		<thead><tr>
			<th class="ok-bulk-check"><input type="checkbox" onclick="var c=this.checked;this.closest('table').querySelectorAll('.ok-bulk-id').forEach(function(x){x.checked=c;});"></th>
			<th><?php esc_html_e( 'Email', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Name', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Status', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Groups', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Since', 'oikode-newsletter' ); ?></th>
			<th></th>
		</tr></thead>
		<tbody>
		<?php foreach ( $subs as $sub ) :
			$gids   = SubscriberRepository::group_ids( (int) $sub->id );
			$gnames = [];
			foreach ( $gids as $gid ) { $g = GroupRepository::get( $gid ); if ( $g ) { $gnames[] = $g->name; } }
			?>
			<tr>
				<td class="ok-bulk-check"><input type="checkbox" class="ok-bulk-id" name="ids[]" value="<?php echo (int) $sub->id; ?>" form="oknl-bulk-subs"></td>
				<td><a href="<?php echo esc_url( $base . '&edit=' . (int) $sub->id ); ?>"><strong><?php echo esc_html( $sub->email ); ?></strong></a></td>
				<td><?php echo esc_html( trim( $sub->first_name . ' ' . $sub->last_name ) ?: '—' ); ?></td>
				<td><span class="ok-badge ok-badge-<?php echo 'active' === $sub->status ? 'success' : ( 'pending' === $sub->status ? 'warning' : 'secondary' ); ?>"><?php echo esc_html( Subscriber::status_label( $sub->status ) ); ?></span></td>
				<td><?php echo esc_html( implode( ', ', $gnames ) ?: '—' ); ?></td>
				<td><?php echo esc_html( $sub->created_at ); ?></td>
				<td class="ok-actions">
					<a class="ok-btn ok-btn-small ok-btn-secondary" href="<?php echo esc_url( $base . '&edit=' . (int) $sub->id ); ?>"><?php esc_html_e( 'Edit', 'oikode-newsletter' ); ?></a>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline" onsubmit="return confirm('<?php echo esc_js( __( 'Really delete?', 'oikode-newsletter' ) ); ?>');">
						<?php wp_nonce_field( 'oknl_delete_subscriber' ); ?>
						<input type="hidden" name="action" value="oknl_delete_subscriber">
						<input type="hidden" name="id" value="<?php echo (int) $sub->id; ?>">
						<button class="ok-btn ok-btn-small ok-btn-danger" type="submit"><?php esc_html_e( 'Delete', 'oikode-newsletter' ); ?></button>
					</form>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php endif; ?>
</div>

<div class="oknl-modal" id="oknl-modal-new-sub" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'New subscriber', 'oikode-newsletter' ); ?>">
	<div class="oknl-modal-card">
		<div class="oknl-modal-head">
			<h3><?php esc_html_e( 'New subscriber', 'oikode-newsletter' ); ?></h3>
			<button type="button" class="oknl-modal-x" data-oknl-close aria-label="<?php esc_attr_e( 'Close', 'oikode-newsletter' ); ?>">✕</button>
		</div>
		<?php $render_form( null ); ?>
	</div>
</div>
