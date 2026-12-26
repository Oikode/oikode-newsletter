<?php
/**
 * View: Verlauf — Kampagnen (ohne Entwürfe) + Empfängerliste pro Kampagne.
 */

namespace Oikode\Newsletter\Admin;

use Oikode\Newsletter\Storage\CampaignRepository;

defined( 'ABSPATH' ) || exit;

$base        = admin_url( 'admin.php?page=' . Menu::SLUG_HISTORY );
$campaign_id = absint( $_GET['campaign'] ?? 0 );
$detail      = $campaign_id ? CampaignRepository::get( $campaign_id ) : null;

/* ── DETAILANSICHT ──────────────────────────────────────────────────────── */
if ( $campaign_id ) :
	if ( ! $detail ) :
		?>
		<?php $ok_page_title = __( 'History', 'oikode-newsletter' ); ?>
		<div class="ok-card"><p><?php esc_html_e( 'Campaign not found.', 'oikode-newsletter' ); ?> <a href="<?php echo esc_url( $base ); ?>">&larr; <?php esc_html_e( 'Back', 'oikode-newsletter' ); ?></a></p></div>
		<?php
		return;
	endif;

	$stats         = CampaignRepository::mail_stats( $campaign_id );
	$status_filter = sanitize_key( $_GET['status'] ?? '' );
	$search        = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) );
	$paged         = max( 1, absint( $_GET['paged'] ?? 1 ) );
	$per_page      = 100;
	$log_args      = [ 'status' => $status_filter, 'search' => $search, 'limit' => $per_page, 'offset' => ( $paged - 1 ) * $per_page ];
	$total         = CampaignRepository::log_count( $campaign_id, $log_args );
	$rows          = CampaignRepository::log( $campaign_id, $log_args );
	$pages         = max( 1, (int) ceil( $total / $per_page ) );

	$base_args = [ 'page' => Menu::SLUG_HISTORY, 'campaign' => $campaign_id ];
	if ( '' !== $search ) {
		$base_args['s'] = $search;
	}
	$filter_url = static function ( string $status = '' ) use ( $base_args ) {
		$args = $base_args;
		if ( '' !== $status ) {
			$args['status'] = $status;
		}
		return esc_url( admin_url( 'admin.php?' . http_build_query( $args ) ) );
	};

	$pending_n  = (int) $stats['queued'] + (int) $stats['processing'];
	$total_rows = $pending_n + (int) $stats['sent'] + (int) $stats['failed']
				+ (int) ( $stats['uncertain'] ?? 0 ) + (int) $stats['skipped'] + (int) $stats['bounced'];
	$chips = [
		''          => [ __( 'All', 'oikode-newsletter' ), $total_rows ],
		'sent'      => [ __( 'Sent', 'oikode-newsletter' ), (int) $stats['sent'] ],
		'pending'   => [ __( 'Queued', 'oikode-newsletter' ), $pending_n ],
		'failed'    => [ __( 'Failed', 'oikode-newsletter' ), (int) $stats['failed'] ],
		'uncertain' => [ __( 'Check delivery', 'oikode-newsletter' ), (int) ( $stats['uncertain'] ?? 0 ) ],
		'skipped'   => [ __( 'Skipped', 'oikode-newsletter' ), (int) $stats['skipped'] ],
		'bounced'   => [ __( 'Bounced', 'oikode-newsletter' ), (int) $stats['bounced'] ],
		'opened'    => [ __( 'Opened', 'oikode-newsletter' ), (int) $stats['opened'] ],
		'clicked'   => [ __( 'Clicked', 'oikode-newsletter' ), (int) $stats['clicked'] ],
	];
	$csv_url = wp_nonce_url(
		admin_url( 'admin-post.php?action=oknl_export_campaign_log&campaign_id=' . $campaign_id
			. '&status=' . rawurlencode( $status_filter ) . '&s=' . rawurlencode( $search ) ),
		'oknl_export_campaign_log_' . $campaign_id
	);
	?>
<?php
$ok_page_title = esc_html( $detail->subject ?: __( '(no subject)', 'oikode-newsletter' ) )
	. ' <span class="ok-badge ok-badge-' . esc_attr( Menu::campaign_badge_class( $detail->status ) ) . '">' . esc_html( Menu::campaign_status_label( $detail->status ) ) . '</span>';
$ok_page_desc  = '<a href="' . esc_url( $base ) . '">&larr; ' . esc_html__( 'Back to history', 'oikode-newsletter' ) . '</a>';
?>

<div class="ok-card">
	<p>
		<strong><?php esc_html_e( 'Recipients:', 'oikode-newsletter' ); ?></strong>
		<?php echo '' !== ( $gl = CampaignRepository::group_label( $detail ) ) ? esc_html( $gl ) : '<em>' . esc_html__( 'All', 'oikode-newsletter' ) . '</em>'; ?>
		&nbsp;·&nbsp;
		<strong><?php esc_html_e( 'Sender:', 'oikode-newsletter' ); ?></strong>
		<?php echo esc_html( trim( $detail->sender_name . ' <' . $detail->sender_email . '>' ) ?: '—' ); ?>
		&nbsp;·&nbsp;
		<strong><?php esc_html_e( 'Date:', 'oikode-newsletter' ); ?></strong>
		<?php echo esc_html( ( 'scheduled' === $detail->status && $detail->scheduled_at ) ? $detail->scheduled_at : $detail->created_at ); ?>
	</p>
</div>

<div class="ok-chip-row" style="margin-bottom:16px">
	<?php foreach ( $chips as $key => $chip ) : ?>
		<a class="ok-chip<?php echo $status_filter === $key ? ' is-active' : ''; ?>" href="<?php echo $filter_url( $key ); ?>">
			<?php echo esc_html( $chip[0] ); ?> <span class="ok-chip-count"><?php echo (int) $chip[1]; ?></span>
		</a>
	<?php endforeach; ?>
</div>

<div class="ok-card ok-card-wide">
	<form method="get" class="ok-filters">
		<input type="hidden" name="page" value="<?php echo esc_attr( Menu::SLUG_HISTORY ); ?>">
		<input type="hidden" name="campaign" value="<?php echo (int) $campaign_id; ?>">
		<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search email/name…', 'oikode-newsletter' ); ?>">
		<select name="status">
			<option value=""><?php esc_html_e( 'All statuses', 'oikode-newsletter' ); ?></option>
			<?php foreach ( $chips as $key => $chip ) : if ( '' === $key ) { continue; } ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $status_filter, $key ); ?>><?php echo esc_html( $chip[0] ); ?></option>
			<?php endforeach; ?>
		</select>
		<button class="ok-btn ok-btn-secondary" type="submit"><?php esc_html_e( 'Filter', 'oikode-newsletter' ); ?></button>
		<a class="ok-btn ok-btn-secondary" href="<?php echo esc_url( $csv_url ); ?>"><?php esc_html_e( 'Export CSV', 'oikode-newsletter' ); ?></a>
	</form>

	<?php if ( ! $rows ) : ?>
		<p class="ok-empty"><?php esc_html_e( 'No recipients for this selection.', 'oikode-newsletter' ); ?></p>
	<?php else : ?>
	<table class="ok-table">
		<thead><tr>
			<th>#</th>
			<th><?php esc_html_e( 'Email', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Name', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Status', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Sent', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Opened', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Clicked', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Note', 'oikode-newsletter' ); ?></th>
		</tr></thead>
		<tbody>
		<?php foreach ( $rows as $i => $r ) :
			$log_status = 'bounced' === $r->status || ! empty( $r->bounced_at ) ? 'bounced' : $r->status;
			$name       = trim( ( $r->first_name ?? '' ) . ' ' . ( $r->last_name ?? '' ) );
			$hint       = (string) $r->error_message;
			$hint_short = mb_strlen( $hint ) > 120 ? mb_substr( $hint, 0, 120 ) . '…' : $hint;
			?>
			<tr>
				<td><?php echo (int) ( $log_args['offset'] + $i + 1 ); ?></td>
				<td><?php echo esc_html( $r->recipient_email ); ?></td>
				<td><?php echo esc_html( '' !== $name ? $name : '—' ); ?></td>
				<td><span class="ok-badge ok-badge-<?php echo esc_attr( Menu::mail_badge_class( $log_status ) ); ?>"><?php echo esc_html( Menu::mail_status_label( $log_status ) ); ?></span></td>
				<td><?php echo $r->sent_at ? esc_html( $r->sent_at ) : '—'; ?></td>
				<td><?php echo ! empty( $r->opened_at ) ? (int) $r->open_count . '× — ' . esc_html( $r->opened_at ) : '—'; ?></td>
				<td><?php echo ! empty( $r->clicked_at ) ? (int) $r->click_count . '× — ' . esc_html( $r->clicked_at ) : '—'; ?></td>
				<td><span title="<?php echo esc_attr( $hint ); ?>"><?php echo esc_html( '' !== $hint_short ? $hint_short : '—' ); ?></span></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<p class="description"><?php printf( esc_html__( '%1$d–%2$d of %3$d', 'oikode-newsletter' ), $log_args['offset'] + 1, $log_args['offset'] + count( $rows ), $total ); ?></p>
		<?php if ( $pages > 1 ) : ?>
		<nav class="ok-pagination"><?php
			echo paginate_links( [
				'base'      => add_query_arg( 'paged', '%#%' ),
				'format'    => '',
				'current'   => $paged,
				'total'     => $pages,
				'prev_text' => '&laquo;',
				'next_text' => '&raquo;',
			] );
		?></nav>
		<?php endif; ?>
	<?php endif; ?>
</div>
	<?php
	return;
endif;

/* ── LISTENANSICHT ──────────────────────────────────────────────────────── */
$campaigns = CampaignRepository::list_by_status(
	[ 'sent', 'sent_partial', 'failed', 'skipped', 'sending', 'scheduled', 'preparing', 'needs_review', 'uncertain' ], 100
);
?>
<?php
$ok_page_title = __( 'History', 'oikode-newsletter' );
$ok_page_desc  = __( 'Scheduled, running and completed newsletters with delivery status. Drafts live in the Newsletter list.', 'oikode-newsletter' );
?>

<div class="ok-card ok-card-wide">
	<?php if ( ! $campaigns ) : ?>
		<p class="ok-empty"><?php esc_html_e( 'No newsletters in the history yet.', 'oikode-newsletter' ); ?></p>
	<?php else : ?>
	<form id="oknl-bulk-hist" class="ok-bulk-bar" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'oknl_bulk_campaigns' ); ?>
		<input type="hidden" name="action" value="oknl_bulk_campaigns">
		<input type="hidden" name="context" value="history">
		<select name="do">
			<option value=""><?php esc_html_e( 'Bulk actions', 'oikode-newsletter' ); ?></option>
			<option value="delete"><?php esc_html_e( 'Delete', 'oikode-newsletter' ); ?></option>
		</select>
		<button class="ok-btn ok-btn-secondary" type="submit"><?php esc_html_e( 'Apply', 'oikode-newsletter' ); ?></button>
	</form>
	<table class="ok-table">
		<thead><tr>
			<th class="ok-bulk-check"><input type="checkbox" onclick="var c=this.checked;this.closest('table').querySelectorAll('.ok-bulk-id').forEach(function(x){x.checked=c;});"></th>
			<th><?php esc_html_e( 'Subject', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Template', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Recipients', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Count', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Opened', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Status', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Date', 'oikode-newsletter' ); ?></th>
		</tr></thead>
		<tbody>
		<?php foreach ( $campaigns as $c ) :
			$detail_url = $base . '&campaign=' . (int) $c->id;
			$stats      = CampaignRepository::mail_stats( (int) $c->id );
			$date       = 'scheduled' === $c->status && $c->scheduled_at ? $c->scheduled_at : $c->created_at;
			$bulkable = in_array( $c->status, [ 'sent', 'sent_partial', 'failed', 'skipped', 'cancelled', 'uncertain', 'needs_review' ], true );
			?>
			<tr>
				<td class="ok-bulk-check">
					<?php if ( $bulkable ) : ?>
						<input type="checkbox" class="ok-bulk-id" name="ids[]" value="<?php echo (int) $c->id; ?>" form="oknl-bulk-hist">
					<?php endif; ?>
				</td>
				<td><a href="<?php echo esc_url( $detail_url ); ?>"><strong><?php echo esc_html( $c->subject ?: '—' ); ?></strong></a></td>
				<td><?php echo esc_html( $c->template_name ?: '—' ); ?></td>
				<td><?php echo '' !== ( $gl = CampaignRepository::group_label( $c ) ) ? esc_html( $gl ) : '<em>' . esc_html__( 'All', 'oikode-newsletter' ) . '</em>'; ?></td>
				<td><a href="<?php echo esc_url( $detail_url ); ?>"><?php echo (int) $c->recipient_count; ?></a></td>
				<td>
					<?php if ( $stats['opened'] > 0 ) : ?><span class="ok-badge ok-badge-success"><?php echo (int) $stats['opened']; ?></span><?php else : ?>—<?php endif; ?>
					<?php if ( $stats['clicked'] > 0 ) : ?> <span class="ok-badge ok-badge-info"><?php printf( esc_html__( '%d clicks', 'oikode-newsletter' ), (int) $stats['clicked'] ); ?></span><?php endif; ?>
					<?php if ( $stats['bounced'] > 0 ) : ?> <span class="ok-badge ok-badge-error"><?php printf( esc_html__( '%d bounces', 'oikode-newsletter' ), (int) $stats['bounced'] ); ?></span><?php endif; ?>
				</td>
				<td><span class="ok-badge ok-badge-<?php echo esc_attr( Menu::campaign_badge_class( $c->status ) ); ?>"><?php echo esc_html( Menu::campaign_status_label( $c->status ) ); ?></span></td>
				<td><?php echo esc_html( $date ); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php endif; ?>
</div>
