<?php
/**
 * Admin-Wrapper: .ok-wrap + .ok-header + View-Include.
 * Erwartet: $ok_view
 * Views setzen $ok_page_title / $ok_page_desc statt eines eigenen .ok-section-header.
 */

defined( 'ABSPATH' ) || exit;

$ok_page_title = '';
$ok_page_desc  = '';

ob_start();
require __DIR__ . '/' . $ok_view . '.php';
$ok_body = ob_get_clean();
?>
<div class="wrap ok-wrap ok-settings">

	<div class="ok-header">
		<h1>
			<span class="ok-wordmark">oikode<span class="ok-wordmark-dot" aria-hidden="true">.</span></span>
			<span class="ok-product-name"><?php esc_html_e( 'Newsletter', 'oikode-newsletter' ); ?><?php if ( '' !== $ok_page_title ) : ?> <span class="ok-title-sep" aria-hidden="true">›</span> <?php echo wp_kses_post( $ok_page_title ); ?><?php endif; ?></span>
		</h1>
		<span class="ok-version"><?php echo esc_html( 'v' . OKNL_VERSION ); ?></span>
		<p class="ok-subtitle">
			<?php echo '' !== $ok_page_desc ? wp_kses_post( $ok_page_desc ) : esc_html__( 'Newsletter management: subscribers, groups, templates, campaigns.', 'oikode-newsletter' ); ?>
		</p>
	</div>

	<?php echo $ok_body; // phpcs:ignore WordPress.Security.EscapeOutput ?>

</div>
