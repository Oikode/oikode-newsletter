<?php
/**
 * View: Abonnenten — Liste mit Suche, Status-/Gruppen-Filter, Löschen.
 */

namespace Oikode\Newsletter\Admin;

use Oikode\Newsletter\Domain\Subscriber;
use Oikode\Newsletter\Storage\SubscriberRepository;
use Oikode\Newsletter\Storage\GroupRepository;

defined( 'ABSPATH' ) || exit;

$args = [
	'status'   => sanitize_key( $_GET['status'] ?? '' ) ?: null,
	'group_id' => absint( $_GET['group_id'] ?? 0 ) ?: null,
	'search'   => sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) ) ?: null,
	'limit'    => 100,
];
$subs   = SubscriberRepository::list( $args );
$total  = SubscriberRepository::count( $args );
$groups = GroupRepository::list();
$base   = admin_url( 'admin.php?page=' . Menu::SLUG_SUBS );
?>
<div class="ok-section-header">
	<h2><?php esc_html_e( 'Subscribers', 'oikode-newsletter' ); ?></h2>
	<p class="ok-section-description"><?php echo esc_html( sprintf( /* translators: %d: count */ __( '%d entries', 'oikode-newsletter' ), $total ) ); ?></p>
</div>

<div class="ok-card">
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

	<?php if ( ! $subs ) : ?>
		<p class="ok-empty"><?php esc_html_e( 'No subscribers found.', 'oikode-newsletter' ); ?></p>
	<?php else : ?>
	<table class="wp-list-table widefat striped">
		<thead><tr>
			<th><?php esc_html_e( 'Email', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Name', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Status', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Groups', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Since', 'oikode-newsletter' ); ?></th>
			<th></th>
		</tr></thead>
		<tbody>
		<?php foreach ( $subs as $sub ) :
			$gids  = SubscriberRepository::group_ids( (int) $sub->id );
			$gnames = [];
			foreach ( $gids as $gid ) { $g = GroupRepository::get( $gid ); if ( $g ) { $gnames[] = $g->name; } }
			?>
			<tr>
				<td><?php echo esc_html( $sub->email ); ?></td>
				<td><?php echo esc_html( trim( $sub->first_name . ' ' . $sub->last_name ) ?: '—' ); ?></td>
				<td><span class="ok-badge ok-badge-<?php echo 'active' === $sub->status ? 'success' : ( 'pending' === $sub->status ? 'warning' : 'secondary' ); ?>"><?php echo esc_html( Subscriber::status_label( $sub->status ) ); ?></span></td>
				<td><?php echo esc_html( implode( ', ', $gnames ) ?: '—' ); ?></td>
				<td><?php echo esc_html( $sub->created_at ); ?></td>
				<td>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Really delete?', 'oikode-newsletter' ) ); ?>');">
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
