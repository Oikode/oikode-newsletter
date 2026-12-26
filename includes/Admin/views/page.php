<?php
/**
 * Admin-Wrapper: .ok-wrap + .ok-header + View-Include.
 * Erwartet: $ok_view
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap ok-wrap ok-settings">

	<div class="ok-header">
		<h1>
			<span class="ok-wordmark">oikode<span class="ok-wordmark-dot" aria-hidden="true">.</span></span>
			<span class="ok-product-name"><?php esc_html_e( 'Newsletter', 'oikode-newsletter' ); ?></span>
		</h1>
		<span class="ok-version"><?php echo esc_html( 'v' . OKNL_VERSION ); ?></span>
		<p class="ok-subtitle">
			<?php esc_html_e( 'Newsletter management: subscribers, groups, templates, campaigns.', 'oikode-newsletter' ); ?>
		</p>
	</div>

	<?php require __DIR__ . '/' . $ok_view . '.php'; ?>

</div>
