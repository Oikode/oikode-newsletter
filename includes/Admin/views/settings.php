<?php
/**
 * View: Einstellungen — Side-Nav mit Sektionen (?section=), Oikode-Muster.
 */

namespace Oikode\Newsletter\Admin;

defined( 'ABSPATH' ) || exit;

$ok_groups = [
	'versand'   => __( 'Delivery', 'oikode-newsletter' ),
	'anmeldung' => __( 'Signup', 'oikode-newsletter' ),
	'system'    => __( 'System', 'oikode-newsletter' ),
];

$ok_sections = [
	'mail'    => [ 'label' => __( 'Mail & SMTP', 'oikode-newsletter' ),    'group' => 'versand' ],
	'queue'   => [ 'label' => __( 'Send queue', 'oikode-newsletter' ),     'group' => 'versand' ],
	'bounce'  => [ 'label' => __( 'Bounce check', 'oikode-newsletter' ),   'group' => 'versand' ],
	'pages'   => [ 'label' => __( 'Pages', 'oikode-newsletter' ),          'group' => 'anmeldung' ],
	'daten'   => [ 'label' => __( 'Data', 'oikode-newsletter' ),           'group' => 'system' ],
];

$ok_section = sanitize_key( $_GET['section'] ?? 'mail' );
if ( ! isset( $ok_sections[ $ok_section ] ) ) {
	$ok_section = 'mail';
}

$ok_sec_url = static function ( string $sec ) {
	return add_query_arg( [ 'page' => Menu::SLUG_SETTINGS, 'section' => $sec ], admin_url( 'admin.php' ) );
};

$ok_render_link = static function ( string $key ) use ( $ok_sections, $ok_section, $ok_sec_url ) {
	$active = $ok_section === $key;
	printf(
		'<a class="ok-nav-sub%s"%s href="%s">%s</a>',
		$active ? ' is-active' : '', $active ? ' aria-current="location"' : '',
		esc_url( $ok_sec_url( $key ) ), esc_html( $ok_sections[ $key ]['label'] )
	);
};
?>
<div class="ok-section-header">
	<h2><?php esc_html_e( 'Settings', 'oikode-newsletter' ); ?></h2>
	<p class="ok-section-description"><?php esc_html_e( 'Mail delivery, queue, bounce handling, pages and data.', 'oikode-newsletter' ); ?></p>
</div>

<?php if ( isset( $_GET['saved'] ) ) : ?>
	<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Settings saved.', 'oikode-newsletter' ); ?></p></div>
<?php endif; ?>

<div class="ok-settings-layout">
	<nav class="ok-settings-nav" aria-label="<?php esc_attr_e( 'Settings sections', 'oikode-newsletter' ); ?>">
		<?php foreach ( $ok_groups as $gkey => $glabel ) : ?>
			<div class="ok-nav-group"><?php echo esc_html( $glabel ); ?></div>
			<?php foreach ( $ok_sections as $key => $sec ) : ?>
				<?php if ( $gkey === $sec['group'] ) { $ok_render_link( $key ); } ?>
			<?php endforeach; ?>
		<?php endforeach; ?>
	</nav>

	<div class="ok-settings-content">
		<?php require __DIR__ . '/settings-' . $ok_section . '.php'; ?>
	</div>
</div>
