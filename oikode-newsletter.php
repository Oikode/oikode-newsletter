<?php
/**
 * Plugin Name:       Oikode Newsletter
 * Plugin URI:        https://github.com/Oikode/oikode-newsletter
 * Update URI:        https://github.com/Oikode/oikode-newsletter
 * Description:       Newsletter-Verwaltung: Abonnenten mit Double-Opt-in, Gruppen, Mail-Vorlagen, Kampagnen mit Versand-Queue, Open-/Click-Tracking und Bounce-Handling.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            Kai Naumann / Oikode
 * License:           GPL v3 or later
 * Text Domain:       oikode-newsletter
 * Domain Path:       /languages
 *
 * Hinweis: Der Code dieses Plugins wurde mit Hilfe von Künstlicher
 * Intelligenz (KI) erstellt und wird vor dem Produktiveinsatz geprüft.
 */

defined( 'ABSPATH' ) || exit;

define( 'OKNL_VERSION', '1.0.0' );
define( 'OKNL_DB_VERSION', '1' );
define( 'OKNL_FILE', __FILE__ );
define( 'OKNL_DIR', plugin_dir_path( __FILE__ ) );
define( 'OKNL_URL', plugin_dir_url( __FILE__ ) );
define( 'OKNL_BASENAME', plugin_basename( __FILE__ ) );

spl_autoload_register( static function ( $class ) {
	$prefix = 'Oikode\\Newsletter\\';
	if ( 0 !== strpos( $class, $prefix ) ) {
		return;
	}
	$rel  = str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) );
	$file = OKNL_DIR . 'includes/' . $rel . '.php';
	// Konvention: class-oknl-<name>.php in Namespace-Verzeichnissen
	if ( ! file_exists( $file ) ) {
		$parts = explode( '/', $rel );
		$base  = strtolower( preg_replace( '/(?<!^)[A-Z]/', '-$0', array_pop( $parts ) ) );
		$file  = OKNL_DIR . 'includes/' . implode( '/', $parts ) . ( $parts ? '/' : '' ) . 'class-oknl-' . $base . '.php';
	}
	if ( file_exists( $file ) ) {
		require_once $file;
	}
} );

require_once OKNL_DIR . 'includes/Lifecycle/class-oknl-activator.php';
require_once OKNL_DIR . 'includes/class-oknl-plugin.php';

register_activation_hook( __FILE__, [ 'Oikode\\Newsletter\\Lifecycle\\Activator', 'run' ] );
register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'oknl_mail_queue_cron' );
	wp_clear_scheduled_hook( 'oknl_bounce_check_cron' );
} );

add_action( 'plugins_loaded', function () {
	load_plugin_textdomain( 'oikode-newsletter', false, dirname( OKNL_BASENAME ) . '/languages' );
	Oikode\Newsletter\Plugin::instance()->boot();
} );
