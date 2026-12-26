<?php
/**
 * View: Migration — Assistent für av-newsletter (av_*-Tabellen).
 */

namespace Oikode\Newsletter\Admin;

use Oikode\Newsletter\Migration\Migrator;

defined( 'ABSPATH' ) || exit;

$report = Migrator::report();
$last   = get_transient( 'oknl_mig_report' );
if ( $last ) { delete_transient( 'oknl_mig_report' ); }
$any = false;
foreach ( $report as $r ) { if ( $r['available'] ) { $any = true; break; } }
?>
<div class="ok-section-header">
	<h2><?php esc_html_e( 'Migration', 'oikode-newsletter' ); ?></h2>
	<p class="ok-section-description"><?php esc_html_e( 'Import data from the old av-newsletter plugin (av_* tables). The import is idempotent — running it again only picks up rows that are not migrated yet.', 'oikode-newsletter' ); ?></p>
</div>

<?php if ( $last ) : ?>
	<div class="ok-card">
		<h3><?php esc_html_e( 'Last migration result', 'oikode-newsletter' ); ?></h3>
		<table class="ok-table">
			<thead><tr><th><?php esc_html_e( 'Entity', 'oikode-newsletter' ); ?></th><th><?php esc_html_e( 'Migrated', 'oikode-newsletter' ); ?></th><th><?php esc_html_e( 'Linked existing', 'oikode-newsletter' ); ?></th><th><?php esc_html_e( 'Skipped', 'oikode-newsletter' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $last as $key => $r ) : ?>
				<tr>
					<td><?php echo esc_html( $key ); ?></td>
					<td><?php echo (int) ( $r['migrated'] ?? 0 ); ?></td>
					<td><?php echo (int) ( $r['linked'] ?? 0 ); ?></td>
					<td><?php echo (int) ( $r['skipped'] ?? 0 ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
<?php endif; ?>

<div class="ok-card ok-card-wide">
	<h3><?php esc_html_e( 'Source: av-newsletter', 'oikode-newsletter' ); ?></h3>
	<?php if ( ! $any ) : ?>
		<p class="ok-empty"><?php esc_html_e( 'No av_* tables found in this database — nothing to migrate.', 'oikode-newsletter' ); ?></p>
	<?php else : ?>
	<table class="ok-table">
		<thead><tr>
			<th><?php esc_html_e( 'Entity', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Source table', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Rows', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Migrated', 'oikode-newsletter' ); ?></th>
			<th><?php esc_html_e( 'Pending', 'oikode-newsletter' ); ?></th>
		</tr></thead>
		<tbody>
		<?php foreach ( $report as $r ) : ?>
			<tr>
				<td><strong><?php echo esc_html( $r['label'] ); ?></strong></td>
				<td><code><?php echo esc_html( $r['source'] ); ?></code></td>
				<td><?php echo $r['available'] ? (int) $r['total'] : '—'; ?></td>
				<td><?php echo (int) $r['migrated']; ?></td>
				<td><?php echo $r['available'] ? (int) $r['pending'] : '—'; ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<p class="ok-section-description">
		<?php esc_html_e( 'Notes: subscribers keep status + token and are flagged source=av-import; duplicates (same email+name) are linked, not duplicated. Campaigns that were queued/sending are imported as cancelled. Templates keep their block JSON — the editor migrates legacy blocks on open.', 'oikode-newsletter' ); ?>
	</p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'oknl_run_migration' ); ?>
		<input type="hidden" name="action" value="oknl_run_migration">
		<button class="ok-btn ok-btn-primary" type="submit"><?php esc_html_e( 'Run migration', 'oikode-newsletter' ); ?></button>
	</form>
	<?php endif; ?>
</div>
