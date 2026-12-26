<?php
/** View: Addons + weitere Oikode-Plugins (Kartenansicht, vereinheitlicht). */

namespace Oikode\Newsletter\Admin;

defined( 'ABSPATH' ) || exit;

$oknl_ad = Addons::instance();

/**
 * Familien-Plugin als Karte: Titel + Status-Badge, Beschreibung,
 * Integrationen und Aktionen (Installieren/Aktivieren/…).
 */
$oknl_card = function ( string $key, array $a ) use ( $oknl_ad ) {
	$status = $oknl_ad->status( $key );
	$name   = $oknl_ad->display_name( $key );
	$ver    = $oknl_ad->installed_version( $key );
	$ints   = Addons::family_integrations( $key );
	$badge  = [
		'active'   => [ 'ok-badge-active', __( 'Active', 'oikode-newsletter' ) ],
		'inactive' => [ 'ok-badge-inactive', __( 'Installed, inactive', 'oikode-newsletter' ) ],
		'missing'  => [ 'ok-badge-missing', __( 'Not installed', 'oikode-newsletter' ) ],
	][ $status ] ?? [ 'ok-badge-missing', $status ];
	?>
	<div class="ok-addon-card<?php echo 'active' === $status ? '' : ' is-off'; ?>">
		<div class="ok-addon-head">
			<strong><?php echo esc_html( $name ); ?></strong>
			<?php if ( '' !== $ver ) : ?><span class="ok-muted">v<?php echo esc_html( $ver ); ?></span><?php endif; ?>
			<span class="ok-addon-badge <?php echo esc_attr( $badge[0] ); ?>"><?php echo esc_html( $badge[1] ); ?></span>
		</div>
		<p class="ok-addon-desc"><?php echo esc_html( $a['desc'] ?? Addons::family_description( $key ) ); ?></p>
		<?php if ( $ints ) : ?>
			<div class="ok-addon-int">
				<span class="ok-addon-int-label"><?php esc_html_e( 'Integrations', 'oikode-newsletter' ); ?></span>
				<ul>
					<?php foreach ( $ints as $i ) : ?><li><?php echo esc_html( $i ); ?></li><?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
		<div class="ok-addon-actions">
			<?php if ( 'missing' === $status && ! empty( $a['zip'] ) ) : ?>
				<a class="ok-button" href="<?php echo esc_url( $oknl_ad->action_url( $key, 'install' ) ); ?>"><?php esc_html_e( 'Install &amp; activate', 'oikode-newsletter' ); ?></a>
			<?php elseif ( 'inactive' === $status ) : ?>
				<a class="ok-button" href="<?php echo esc_url( $oknl_ad->action_url( $key, 'activate' ) ); ?>"><?php esc_html_e( 'Activate', 'oikode-newsletter' ); ?></a>
				<a class="ok-button ok-button-danger" href="<?php echo esc_url( $oknl_ad->action_url( $key, 'delete' ) ); ?>" onclick="return confirm('<?php echo esc_js( sprintf( __( 'Really delete %s?', 'oikode-newsletter' ), $name ) ); ?>');"><?php esc_html_e( 'Delete', 'oikode-newsletter' ); ?></a>
			<?php else : ?>
				<a class="ok-button ok-button-secondary" href="<?php echo esc_url( $oknl_ad->action_url( $key, 'deactivate' ) ); ?>"><?php esc_html_e( 'Deactivate', 'oikode-newsletter' ); ?></a>
			<?php endif; ?>
			<a class="ok-muted" href="<?php echo esc_url( 'https://github.com/Oikode/' . ( $a['name'] ?? $key ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'GitHub', 'oikode-newsletter' ); ?></a>
		</div>
	</div>
	<?php
};
?>

<?php
$ok_page_title = __( 'Oikode Plugins', 'oikode-newsletter' );
$ok_page_desc  = __( 'Other Oikode plugins – installable directly from GitHub releases. Integrations activate automatically once a plugin is installed and active.', 'oikode-newsletter' );
?>

<?php if ( isset( $_GET['oknl_addon_err'] ) ) : ?>
	<div class="ok-notice ok-notice-error"><p><?php esc_html_e( 'Installation failed – please upload the release ZIP manually via Plugins → Add New → “Upload Plugin”.', 'oikode-newsletter' ); ?></p></div>
<?php endif; ?>

<div class="ok-addon-grid">
	<?php foreach ( Addons::FAMILY as $oknl_key => $oknl_a ) :
		if ( ! empty( $oknl_a['self'] ) ) { continue; }
		if ( isset( $oknl_a['listed'] ) && ! $oknl_a['listed'] && 'missing' === $oknl_ad->status( $oknl_key ) ) { continue; }
		$oknl_card( $oknl_key, $oknl_a );
	endforeach; ?>
</div>
