<?php
/**
 * View: Newsletter — Kampagnen-Liste + Editor-Seite (Settings mit Sub-Nav + Builder).
 */

namespace Oikode\Newsletter\Admin;

use Oikode\Newsletter\Settings;
use Oikode\Newsletter\Storage\CampaignRepository;
use Oikode\Newsletter\Storage\GroupRepository;
use Oikode\Newsletter\Storage\MailLogRepository;
use Oikode\Newsletter\Storage\SubscriberRepository;
use Oikode\Newsletter\Storage\TemplateRepository;

defined( 'ABSPATH' ) || exit;

$base        = admin_url( 'admin.php?page=' . Menu::SLUG_SEND );
$edit_id     = absint( $_GET['edit'] ?? 0 );
$is_new      = ! empty( $_GET['new'] );
$templates   = TemplateRepository::list();
$groups      = GroupRepository::list();
$total_active = SubscriberRepository::count( [ 'status' => 'active' ] );

/* ── EDITOR ─────────────────────────────────────────────────────────────── */
if ( $edit_id || $is_new ) :
	$draft = $edit_id ? CampaignRepository::get( $edit_id ) : null;
	if ( $edit_id && ! $draft ) {
		echo '<div class="ok-notice ok-notice-error">' . esc_html__( 'Campaign not found.', 'oikode-newsletter' ) . '</div>';
		return;
	}
	$tpl_id    = $draft ? (int) $draft->template_id : absint( $_GET['tpl'] ?? 0 );
	$group_sel = $draft ? CampaignRepository::group_ids( $draft ) : null;
	$subject   = $draft->subject ?? '';
	$from_name = $draft->sender_name ?? ( Settings::get( 'mail_from_name' ) ?: get_bloginfo( 'name' ) );
	$from_mail = $draft->sender_email ?? ( Settings::get( 'mail_from_email' ) ?: get_option( 'admin_email' ) );
	$content   = $draft->content_html ?? '';
	$sched     = $draft->scheduled_at ?? '';
	$attach    = array_values( array_filter( array_map( 'absint', (array) json_decode( $draft->attachments ?? '[]', true ) ) ) );
	?>
<?php
$ok_page_title = $draft ? __( 'Edit campaign', 'oikode-newsletter' ) : __( 'New newsletter', 'oikode-newsletter' );
$ok_page_desc  = '<a href="' . esc_url( $base ) . '">&larr; ' . esc_html__( 'Back to list', 'oikode-newsletter' ) . '</a>';
?>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<?php wp_nonce_field( 'oknl_save_campaign' ); ?>
	<input type="hidden" name="action" value="oknl_save_campaign">
	<input type="hidden" name="id" value="<?php echo (int) ( $draft->id ?? 0 ); ?>">

	<div class="ok-card ok-card-wide" data-oknl-tabscope>
		<div class="oknl-ed-topbar">
			<label for="oknl-c-subject"><?php esc_html_e( 'Subject', 'oikode-newsletter' ); ?> *</label>
			<input type="text" id="oknl-c-subject" name="subject" class="ok-form-input" required value="<?php echo esc_attr( $subject ); ?>" title="<?php echo esc_attr__( 'Placeholders: {{first_name}}, {{last_name}}, {{email}}, {{site_name}}, {{unsubscribe_link}}.', 'oikode-newsletter' ); ?>">
			<div class="oknl-ed-topbar-actions">
				<button type="submit" name="mode" value="draft" class="ok-btn ok-btn-secondary"><?php esc_html_e( 'Save draft', 'oikode-newsletter' ); ?></button>
				<button type="submit" name="mode" value="schedule" class="ok-btn ok-btn-secondary"><?php esc_html_e( 'Schedule', 'oikode-newsletter' ); ?></button>
				<button type="submit" name="mode" value="send" class="ok-btn ok-btn-primary" onclick="return confirm('<?php echo esc_js( __( 'Queue this newsletter for all selected recipients now?', 'oikode-newsletter' ) ); ?>');"><?php esc_html_e( 'Send now', 'oikode-newsletter' ); ?></button>
			</div>
		</div>
		<div class="oknl-ed-tabs">
			<button type="button" class="oknl-ed-tab is-active" data-oknl-tab="content"><?php esc_html_e( 'Content', 'oikode-newsletter' ); ?></button>
			<button type="button" class="oknl-ed-tab" data-oknl-tab="settings"><?php esc_html_e( 'Settings', 'oikode-newsletter' ); ?></button>
		</div>

		<div class="oknl-ed-tabpanel" data-oknl-panel="content">
			<input type="hidden" id="oknl-c-content-json" name="content_json" value="<?php echo esc_attr( $draft->content_json ?? '' ); ?>">
			<div data-oknl-editor data-json-field="oknl-c-content-json" class="oknl-ed-mount"></div>
			<details class="oknl-html-source">
				<summary><?php esc_html_e( 'HTML source (used only when the builder is empty)', 'oikode-newsletter' ); ?></summary>
				<textarea id="oknl-c-content" name="content_html" class="ok-form-input" rows="10" style="max-width:720px;font-family:monospace"><?php echo esc_textarea( empty( $draft->content_json ?? '' ) ? $content : '' ); ?></textarea>
			</details>
			<p class="description"><?php esc_html_e( 'Placeholders: {{first_name}}, {{last_name}}, {{email}}, {{site_name}}, {{unsubscribe_link}}.', 'oikode-newsletter' ); ?></p>
		</div>

		<div class="oknl-ed-tabpanel" data-oknl-panel="settings" hidden>
			<div class="ok-settings-layout oknl-ed-sublayout">
				<nav class="ok-settings-nav" aria-label="<?php esc_attr_e( 'Campaign sections', 'oikode-newsletter' ); ?>">
					<a class="ok-nav-sub is-active" href="#" data-oknl-tab="general"><?php esc_html_e( 'General', 'oikode-newsletter' ); ?></a>
					<a class="ok-nav-sub" href="#" data-oknl-tab="recipients"><?php esc_html_e( 'Recipients', 'oikode-newsletter' ); ?></a>
					<a class="ok-nav-sub" href="#" data-oknl-tab="sender"><?php esc_html_e( 'Sender & schedule', 'oikode-newsletter' ); ?></a>
				</nav>
				<div class="ok-settings-content">
					<div class="oknl-ed-panel" data-oknl-panel="general">
						<table class="ok-form-table">
							<tr>
								<th scope="row"><label for="oknl-c-tpl"><?php esc_html_e( 'Template', 'oikode-newsletter' ); ?></label></th>
								<td>
									<select id="oknl-c-tpl" name="template_id" class="ok-form-select">
										<option value="0"><?php esc_html_e( 'No template (own design)', 'oikode-newsletter' ); ?></option>
										<?php foreach ( $templates as $t ) : ?>
											<option value="<?php echo (int) $t->id; ?>" <?php selected( $tpl_id, $t->id ); ?>><?php echo esc_html( $t->name ); ?></option>
										<?php endforeach; ?>
									</select>
									<p class="description"><?php esc_html_e( 'Optional. A template provides the layout; your content is placed at {{mail_content}}.', 'oikode-newsletter' ); ?></p>
								</td>
							</tr>
						</table>
					</div>
					<div class="oknl-ed-panel" data-oknl-panel="recipients" hidden>
						<table class="ok-form-table">
							<tr>
								<th scope="row"><?php esc_html_e( 'Recipients', 'oikode-newsletter' ); ?></th>
								<td>
									<label style="display:block;margin:2px 0;">
										<input type="checkbox" name="groups_all" value="1" <?php checked( null === $group_sel || [] === $group_sel ); ?>>
										<strong><?php printf( esc_html__( 'All (%d active)', 'oikode-newsletter' ), $total_active ); ?></strong>
									</label>
									<?php foreach ( $groups as $g ) : ?>
										<label style="display:block;margin:2px 0;">
											<input type="checkbox" name="group_ids[]" value="<?php echo (int) $g->id; ?>" <?php checked( is_array( $group_sel ) && in_array( (int) $g->id, $group_sel, true ) ); ?>>
											<?php echo esc_html( $g->name ); ?> (<?php echo (int) $g->subscriber_count; ?>)
										</label>
									<?php endforeach; ?>
									<p class="description"><?php esc_html_e( 'Without a selection, the newsletter goes to all active subscribers. Subscribers in multiple groups receive it only once.', 'oikode-newsletter' ); ?></p>
								</td>
							</tr>
						</table>
					</div>
					<div class="oknl-ed-panel" data-oknl-panel="sender" hidden>
						<table class="ok-form-table">
							<tr>
								<th scope="row"><?php esc_html_e( 'Sender', 'oikode-newsletter' ); ?></th>
								<td>
									<input type="text" name="sender_name" class="ok-form-input" style="max-width:220px" placeholder="<?php esc_attr_e( 'Name', 'oikode-newsletter' ); ?>" value="<?php echo esc_attr( $from_name ); ?>">
									<input type="email" name="sender_email" class="ok-form-input" style="max-width:220px" placeholder="<?php esc_attr_e( 'Email', 'oikode-newsletter' ); ?>" value="<?php echo esc_attr( $from_mail ); ?>">
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="oknl-c-sched"><?php esc_html_e( 'Schedule', 'oikode-newsletter' ); ?></label></th>
								<td>
									<input type="datetime-local" id="oknl-c-sched" name="scheduled_at" value="<?php echo esc_attr( $sched ? str_replace( ' ', 'T', substr( $sched, 0, 16 ) ) : '' ); ?>">
									<p class="description"><?php esc_html_e( 'Only used for „Schedule". „Send now" queues immediately.', 'oikode-newsletter' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Attachments', 'oikode-newsletter' ); ?></th>
								<td>
									<input type="hidden" name="attachments" id="oknl-c-attach" value="<?php echo esc_attr( wp_json_encode( $attach ) ); ?>">
									<div id="oknl-c-attach-list"></div>
									<button type="button" class="ok-btn secondary" id="oknl-c-attach-add" style="margin-top:6px"><?php esc_html_e( 'Add attachment…', 'oikode-newsletter' ); ?></button>
									<p class="description"><?php esc_html_e( 'Files from the media library, attached to every mail of this campaign.', 'oikode-newsletter' ); ?></p>
								</td>
							</tr>
						</table>
					</div>
				</div>
			</div>
		</div>
	</div>
</form>

<div class="ok-card">
	<h3><?php esc_html_e( 'Test mail', 'oikode-newsletter' ); ?></h3>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ok-filters">
		<?php wp_nonce_field( 'oknl_campaign_test' ); ?>
		<input type="hidden" name="action" value="oknl_campaign_test">
		<input type="hidden" name="template_id" value="<?php echo (int) $tpl_id; ?>">
		<input type="email" name="test_email" class="ok-form-input" style="max-width:280px" placeholder="<?php esc_attr_e( 'test@example.org', 'oikode-newsletter' ); ?>" required>
		<button class="ok-btn ok-btn-secondary" type="submit"><?php esc_html_e( 'Send test mail', 'oikode-newsletter' ); ?></button>
	</form>
	<p class="description"><?php esc_html_e( 'Sends the saved campaign content (or template) to a single address.', 'oikode-newsletter' ); ?></p>
</div>
	<?php
	return;
endif;

/* ── LISTE ──────────────────────────────────────────────────────────────── */
$campaigns = CampaignRepository::list( 100 );
$stats     = MailLogRepository::campaign_stats( wp_list_pluck( $campaigns, 'id' ) );
?>
<?php
$ok_page_title = __( 'Newsletter', 'oikode-newsletter' );
$ok_page_desc  = __( 'Newsletter issues with content, recipients and delivery status. Reusable designs live under Templates.', 'oikode-newsletter' );
?>

<div class="ok-card ok-card-wide">
	<div class="oknl-card-toolbar">
		<a class="ok-btn ok-btn-primary" href="<?php echo esc_url( $base . '&new=1' ); ?>"><?php esc_html_e( 'New newsletter', 'oikode-newsletter' ); ?></a>
	</div>
	<?php if ( ! $campaigns ) : ?>
		<p class="ok-empty"><?php esc_html_e( 'No newsletters yet.', 'oikode-newsletter' ); ?></p>
	<?php else : ?>
	<form id="oknl-bulk-camps" class="ok-bulk-bar" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'oknl_bulk_campaigns' ); ?>
		<input type="hidden" name="action" value="oknl_bulk_campaigns">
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
			<th><?php esc_html_e( 'Stats', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Status', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Date', 'oikode-newsletter' ); ?></th>
			<th></th>
		</tr></thead>
		<tbody>
		<?php foreach ( $campaigns as $c ) :
			$label = CampaignRepository::group_label( $c );
			$date  = 'scheduled' === $c->status && $c->scheduled_at ? $c->scheduled_at : $c->created_at;
			?>
			<tr>
				<td class="ok-bulk-check">
					<?php if ( 'draft' === $c->status ) : ?>
						<input type="checkbox" class="ok-bulk-id" name="ids[]" value="<?php echo (int) $c->id; ?>" form="oknl-bulk-camps">
					<?php endif; ?>
				</td>
				<td>
					<?php if ( 'draft' === $c->status ) : ?>
						<a href="<?php echo esc_url( $base . '&edit=' . (int) $c->id ); ?>"><strong><?php echo esc_html( $c->subject ?: __( '(no subject)', 'oikode-newsletter' ) ); ?></strong></a>
					<?php else : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_HISTORY . '&campaign=' . (int) $c->id ) ); ?>"><strong><?php echo esc_html( $c->subject ?: '—' ); ?></strong></a>
					<?php endif; ?>
				</td>
				<td><?php echo esc_html( $c->template_name ?: '—' ); ?></td>
				<td><?php echo '' !== $label ? esc_html( $label ) : '<em>' . esc_html__( 'All', 'oikode-newsletter' ) . '</em>'; ?><?php echo $c->recipient_count ? ' (' . (int) $c->recipient_count . ')' : ''; ?></td>
				<td class="oknl-camp-stats">
					<?php
					$st = $stats[ (int) $c->id ] ?? null;
					if ( ! $st || ! $st['sent'] ) :
						echo '—';
					else :
						$rate = $st['sent'] ? round( 100 * $st['opened'] / $st['sent'] ) : 0;
						?>
						<div><strong><?php echo (int) $st['opened']; ?>/<?php echo (int) $st['sent']; ?></strong>
							<?php esc_html_e( 'Opened', 'oikode-newsletter' ); ?> (<?php echo (int) $rate; ?>%)</div>
						<div class="oknl-camp-stats-sub"><?php
							$bits = [];
							if ( $st['clicked'] ) { $bits[] = sprintf( __( '%d clicks', 'oikode-newsletter' ), $st['clicked'] ); }
							if ( $st['bounced'] ) { $bits[] = sprintf( __( '%d bounces', 'oikode-newsletter' ), $st['bounced'] ); }
							if ( $st['failed'] ) { $bits[] = sprintf( __( '%d failed', 'oikode-newsletter' ), $st['failed'] ); }
							if ( $st['pending'] ) { $bits[] = sprintf( __( '%d pending', 'oikode-newsletter' ), $st['pending'] ); }
							echo esc_html( implode( ' · ', $bits ) ?: sprintf( __( '%d sent', 'oikode-newsletter' ), $st['sent'] ) );
						?></div>
					<?php endif; ?>
				</td>
				<td><span class="ok-badge ok-badge-<?php echo esc_attr( Menu::campaign_badge_class( $c->status ) ); ?>"><?php echo esc_html( Menu::campaign_status_label( $c->status ) ); ?></span></td>
				<td><?php echo esc_html( $date ); ?></td>
				<td class="ok-actions">
					<?php if ( 'draft' === $c->status ) : ?>
						<a class="ok-btn ok-btn-small ok-btn-secondary" href="<?php echo esc_url( $base . '&edit=' . (int) $c->id ); ?>"><?php esc_html_e( 'Edit', 'oikode-newsletter' ); ?></a>
					<?php endif; ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
						<?php wp_nonce_field( 'oknl_duplicate_campaign' ); ?>
						<input type="hidden" name="action" value="oknl_duplicate_campaign">
						<input type="hidden" name="id" value="<?php echo (int) $c->id; ?>">
						<button class="ok-btn ok-btn-small ok-btn-secondary" type="submit" title="<?php esc_attr_e( 'Copy as new draft', 'oikode-newsletter' ); ?>"><?php esc_html_e( 'Duplicate', 'oikode-newsletter' ); ?></button>
					</form>
					<?php if ( 'draft' === $c->status ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline" onsubmit="return confirm('<?php echo esc_js( __( 'Really delete?', 'oikode-newsletter' ) ); ?>');">
							<?php wp_nonce_field( 'oknl_delete_campaign' ); ?>
							<input type="hidden" name="action" value="oknl_delete_campaign">
							<input type="hidden" name="id" value="<?php echo (int) $c->id; ?>">
							<button class="ok-btn ok-btn-small ok-btn-danger" type="submit"><?php esc_html_e( 'Delete', 'oikode-newsletter' ); ?></button>
						</form>
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php endif; ?>
</div>
