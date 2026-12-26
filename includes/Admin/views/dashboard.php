<?php
/**
 * View: Übersicht — Zähler-Karten + letzte Kampagnen.
 */

namespace Oikode\Newsletter\Admin;

use Oikode\Newsletter\Storage\SubscriberRepository;
use Oikode\Newsletter\Storage\GroupRepository;
use Oikode\Newsletter\Storage\CampaignRepository;

defined( 'ABSPATH' ) || exit;

$subs_active  = SubscriberRepository::count( [ 'status' => 'active' ] );
$subs_pending = SubscriberRepository::count( [ 'status' => 'pending' ] );
$groups       = GroupRepository::list();
$campaigns    = CampaignRepository::list( 5 );
$queued       = CampaignRepository::count_by_status( 'queued' );
?>
<div class="ok-section-header">
	<h2><?php esc_html_e( 'Overview', 'oikode-newsletter' ); ?></h2>
	<p class="ok-section-description"><?php esc_html_e( 'Subscribers, groups and recent campaigns at a glance.', 'oikode-newsletter' ); ?></p>
</div>

<div class="ok-cards">
	<div class="ok-card">
		<div class="ok-card-meta"><?php esc_html_e( 'Active subscribers', 'oikode-newsletter' ); ?></div>
		<div class="ok-card-value"><?php echo (int) $subs_active; ?></div>
		<div class="ok-card-footer"><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_SUBS ) ); ?>"><?php esc_html_e( 'Manage', 'oikode-newsletter' ); ?> →</a></div>
	</div>
	<div class="ok-card">
		<div class="ok-card-meta"><?php esc_html_e( 'Pending (double opt-in)', 'oikode-newsletter' ); ?></div>
		<div class="ok-card-value"><?php echo (int) $subs_pending; ?></div>
		<div class="ok-card-footer"><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_SUBS . '&status=pending' ) ); ?>"><?php esc_html_e( 'Show', 'oikode-newsletter' ); ?> →</a></div>
	</div>
	<div class="ok-card">
		<div class="ok-card-meta"><?php esc_html_e( 'Groups', 'oikode-newsletter' ); ?></div>
		<div class="ok-card-value"><?php echo count( $groups ); ?></div>
		<div class="ok-card-footer"><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_GROUPS ) ); ?>"><?php esc_html_e( 'Manage', 'oikode-newsletter' ); ?> →</a></div>
	</div>
	<div class="ok-card">
		<div class="ok-card-meta"><?php esc_html_e( 'Queued campaigns', 'oikode-newsletter' ); ?></div>
		<div class="ok-card-value"><?php echo (int) $queued; ?></div>
		<div class="ok-card-footer"><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_HISTORY ) ); ?>"><?php esc_html_e( 'History', 'oikode-newsletter' ); ?> →</a></div>
	</div>
</div>

<div class="ok-card">
	<h3><?php esc_html_e( 'Recent campaigns', 'oikode-newsletter' ); ?></h3>
	<?php if ( ! $campaigns ) : ?>
		<p class="ok-empty"><?php esc_html_e( 'No campaigns yet.', 'oikode-newsletter' ); ?></p>
	<?php else : ?>
		<table class="wp-list-table widefat striped">
			<thead><tr><th><?php esc_html_e( 'Subject', 'oikode-newsletter' ); ?></th><th><?php esc_html_e( 'Template', 'oikode-newsletter' ); ?></th><th><?php esc_html_e( 'Status', 'oikode-newsletter' ); ?></th><th><?php esc_html_e( 'Recipients', 'oikode-newsletter' ); ?></th><th><?php esc_html_e( 'Created', 'oikode-newsletter' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $campaigns as $c ) : ?>
				<tr>
					<td><?php echo esc_html( $c->subject ); ?></td>
					<td><?php echo esc_html( $c->template_name ?: '—' ); ?></td>
					<td><span class="ok-badge ok-badge-<?php echo 'sent' === $c->status ? 'success' : 'secondary'; ?>"><?php echo esc_html( $c->status ); ?></span></td>
					<td><?php echo (int) $c->recipient_count; ?></td>
					<td><?php echo esc_html( $c->created_at ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>
