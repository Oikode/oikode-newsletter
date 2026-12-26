<?php
/**
 * View: Verlauf — Kampagnen + Mail-Log.
 */

namespace Oikode\Newsletter\Admin;

use Oikode\Newsletter\Storage\CampaignRepository;
use Oikode\Newsletter\Storage\MailLogRepository;

defined( 'ABSPATH' ) || exit;

$campaigns = CampaignRepository::list( 20 );
$log       = MailLogRepository::list( [ 'limit' => 30 ] );
?>
<div class="ok-section-header">
	<h2><?php esc_html_e( 'History', 'oikode-newsletter' ); ?></h2>
	<p class="ok-section-description"><?php esc_html_e( 'Campaigns and delivery log.', 'oikode-newsletter' ); ?></p>
</div>

<div class="ok-card">
	<h3><?php esc_html_e( 'Campaigns', 'oikode-newsletter' ); ?></h3>
	<?php if ( ! $campaigns ) : ?>
		<p class="ok-empty"><?php esc_html_e( 'No campaigns yet.', 'oikode-newsletter' ); ?></p>
	<?php else : ?>
	<table class="wp-list-table widefat striped">
		<thead><tr><th><?php esc_html_e( 'Subject', 'oikode-newsletter' ); ?></th><th><?php esc_html_e( 'Groups', 'oikode-newsletter' ); ?></th><th><?php esc_html_e( 'Status', 'oikode-newsletter' ); ?></th><th><?php esc_html_e( 'Stats', 'oikode-newsletter' ); ?></th><th><?php esc_html_e( 'Sent', 'oikode-newsletter' ); ?></th></tr></thead>
		<tbody>
		<?php foreach ( $campaigns as $c ) : $st = CampaignRepository::mail_stats( (int) $c->id ); ?>
			<tr>
				<td><strong><?php echo esc_html( $c->subject ); ?></strong></td>
				<td><?php echo esc_html( CampaignRepository::group_label( $c ) ?: __( 'All', 'oikode-newsletter' ) ); ?></td>
				<td><span class="ok-badge ok-badge-<?php echo 'sent' === $c->status ? 'success' : 'secondary'; ?>"><?php echo esc_html( $c->status ); ?></span></td>
				<td><?php echo esc_html( sprintf( '%d sent · %d opened · %d clicked', $st['sent'], $st['opened'], $st['clicked'] ) ); ?></td>
				<td><?php echo esc_html( $c->sent_at ?: '—' ); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php endif; ?>
</div>

<div class="ok-card">
	<h3><?php esc_html_e( 'Mail log', 'oikode-newsletter' ); ?></h3>
	<?php if ( ! $log ) : ?>
		<p class="ok-empty"><?php esc_html_e( 'No mails logged yet.', 'oikode-newsletter' ); ?></p>
	<?php else : ?>
	<table class="wp-list-table widefat striped">
		<thead><tr><th><?php esc_html_e( 'Recipient', 'oikode-newsletter' ); ?></th><th><?php esc_html_e( 'Subject', 'oikode-newsletter' ); ?></th><th><?php esc_html_e( 'Status', 'oikode-newsletter' ); ?></th><th><?php esc_html_e( 'Sent', 'oikode-newsletter' ); ?></th><th><?php esc_html_e( 'Opened', 'oikode-newsletter' ); ?></th></tr></thead>
		<tbody>
		<?php foreach ( $log as $l ) : ?>
			<tr>
				<td><?php echo esc_html( $l->recipient_email ); ?></td>
				<td><?php echo esc_html( $l->subject ); ?></td>
				<td><span class="ok-badge ok-badge-<?php echo 'sent' === $l->status ? 'success' : ( 'queued' === $l->status ? 'info' : 'secondary' ); ?>"><?php echo esc_html( $l->status ); ?></span></td>
				<td><?php echo esc_html( $l->sent_at ?: '—' ); ?></td>
				<td><?php echo esc_html( $l->opened_at ? $l->opened_at . ' (' . (int) $l->open_count . '×)' : '—' ); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php endif; ?>
</div>
