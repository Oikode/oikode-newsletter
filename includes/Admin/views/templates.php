<?php
/**
 * View: Mail-Vorlagen — Liste (Editor folgt mit dem visuellen Builder).
 */

namespace Oikode\Newsletter\Admin;

use Oikode\Newsletter\Storage\TemplateRepository;

defined( 'ABSPATH' ) || exit;

$templates = TemplateRepository::list();
?>
<div class="ok-section-header">
	<h2><?php esc_html_e( 'Templates', 'oikode-newsletter' ); ?></h2>
	<p class="ok-section-description"><?php esc_html_e( 'Reusable mail templates. The visual builder arrives with the editor phase.', 'oikode-newsletter' ); ?></p>
</div>

<div class="ok-card">
	<?php if ( ! $templates ) : ?>
		<p class="ok-empty"><?php esc_html_e( 'No templates yet.', 'oikode-newsletter' ); ?></p>
	<?php else : ?>
	<table class="wp-list-table widefat striped">
		<thead><tr><th><?php esc_html_e( 'Name', 'oikode-newsletter' ); ?></th><th><?php esc_html_e( 'Subject', 'oikode-newsletter' ); ?></th><th><?php esc_html_e( 'Trigger', 'oikode-newsletter' ); ?></th><th><?php esc_html_e( 'Status', 'oikode-newsletter' ); ?></th><th><?php esc_html_e( 'Created', 'oikode-newsletter' ); ?></th></tr></thead>
		<tbody>
		<?php foreach ( $templates as $t ) : ?>
			<tr>
				<td><strong><?php echo esc_html( $t->name ); ?></strong></td>
				<td><?php echo esc_html( $t->subject ); ?></td>
				<td><?php echo esc_html( $t->trigger_type ); ?></td>
				<td><span class="ok-badge ok-badge-<?php echo 'active' === $t->status ? 'success' : 'secondary'; ?>"><?php echo esc_html( $t->status ); ?></span></td>
				<td><?php echo esc_html( $t->created_at ); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php endif; ?>
</div>
