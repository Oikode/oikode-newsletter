<?php
/**
 * View: Übersicht (Dashboard-Kacheln).
 */

namespace Oikode\Newsletter\Admin;

use Oikode\Newsletter\Settings;
use Oikode\Newsletter\Storage\SubscriberRepository;
use Oikode\Newsletter\Storage\GroupRepository;
use Oikode\Newsletter\Storage\CampaignRepository;
use Oikode\Newsletter\Storage\MailLogRepository;

defined( 'ABSPATH' ) || exit;

$subs_active  = SubscriberRepository::count( [ 'status' => 'active' ] );
$subs_pending = SubscriberRepository::count( [ 'status' => 'pending' ] );
$groups       = GroupRepository::list();
$mails_queued = MailLogRepository::count( [ 'status' => 'queued' ] );
$campaigns    = CampaignRepository::list( 5 );
?>
<div class="ok-section-header">
	<h2><?php esc_html_e( 'Overview', 'oikode-newsletter' ); ?></h2>
	<p class="ok-section-description"><?php esc_html_e( 'Subscribers, groups and mail delivery at a glance.', 'oikode-newsletter' ); ?></p>
</div>

<div class="ok-grid">

	<div class="ok-card">
		<h3><?php esc_html_e( 'Subscribers', 'oikode-newsletter' ); ?></h3>
		<p class="ok-big-number"><?php echo (int) $subs_active; ?> <span class="ok-muted ok-big-sub">/ <?php echo (int) $subs_pending; ?> <?php esc_html_e( 'pending', 'oikode-newsletter' ); ?></span></p>
		<p class="ok-muted"><?php esc_html_e( 'active subscribers', 'oikode-newsletter' ); ?></p>
		<p>
			<a class="ok-button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_SUBS ) ); ?>"><?php esc_html_e( 'Manage', 'oikode-newsletter' ); ?></a>
			<a class="ok-button ok-button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_SUBS . '&new=1' ) ); ?>"><?php esc_html_e( 'New subscriber', 'oikode-newsletter' ); ?></a>
		</p>
	</div>

	<div class="ok-card">
		<h3><?php esc_html_e( 'Groups', 'oikode-newsletter' ); ?></h3>
		<p class="ok-big-number"><?php echo (int) count( $groups ); ?></p>
		<p class="ok-muted"><?php esc_html_e( 'recipient groups', 'oikode-newsletter' ); ?></p>
		<p><a class="ok-button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_GROUPS ) ); ?>"><?php esc_html_e( 'Manage groups', 'oikode-newsletter' ); ?></a></p>
	</div>

	<div class="ok-card">
		<h3><?php esc_html_e( 'Mail', 'oikode-newsletter' ); ?></h3>
		<p class="ok-big-number"><?php echo (int) $mails_queued; ?></p>
		<p class="ok-muted">
			<?php
			printf(
				/* translators: %s: transport name */
				esc_html__( 'queued mails — transport: %s', 'oikode-newsletter' ),
				'smtp' === Settings::get( 'mail_transport' ) ? 'SMTP' : 'wp_mail'
			);
			?>
		</p>
		<p>
			<a class="ok-button ok-button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_SEND ) ); ?>"><?php esc_html_e( 'Create newsletter', 'oikode-newsletter' ); ?></a>
			<a class="ok-button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_SETTINGS . '&section=mail' ) ); ?>"><?php esc_html_e( 'Mail settings', 'oikode-newsletter' ); ?></a>
		</p>
	</div>

	<div class="ok-card ok-card-wide">
		<h3><?php esc_html_e( 'Recent campaigns', 'oikode-newsletter' ); ?></h3>
		<?php if ( ! $campaigns ) : ?>
			<p class="ok-muted"><?php esc_html_e( 'No campaigns yet.', 'oikode-newsletter' ); ?></p>
		<?php else : ?>
			<table class="ok-table">
				<thead><tr>
					<th>#</th>
					<th><?php esc_html_e( 'Subject', 'oikode-newsletter' ); ?></th>
					<th><?php esc_html_e( 'Template', 'oikode-newsletter' ); ?></th>
					<th><?php esc_html_e( 'Status', 'oikode-newsletter' ); ?></th>
					<th><?php esc_html_e( 'Created', 'oikode-newsletter' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $campaigns as $c ) : ?>
					<tr>
						<td>#<?php echo (int) $c->id; ?></td>
						<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_HISTORY . '&campaign=' . (int) $c->id ) ); ?>"><?php echo esc_html( $c->subject ); ?></a></td>
						<td><?php echo esc_html( $c->template_name ?: '—' ); ?></td>
						<td><span class="ok-badge ok-badge-<?php echo 'sent' === $c->status ? 'sent' : 'secondary'; ?>"><?php echo esc_html( $c->status ); ?></span></td>
						<td><?php echo esc_html( $c->created_at ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>

</div>
