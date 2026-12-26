<?php
/**
 * Uninstall: Daten nur löschen, wenn in den Einstellungen aktiviert.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$oknl_settings = get_option( 'oknl_settings', [] );
if ( empty( $oknl_settings['delete_data'] ) ) {
	return;
}

global $wpdb;

foreach ( [ 'oknl_subscribers', 'oknl_groups', 'oknl_subscriber_groups', 'oknl_templates', 'oknl_campaigns', 'oknl_mail_log', 'oknl_mail_clicks' ] as $oknl_t ) {
	$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . $oknl_t );
}

delete_option( 'oknl_settings' );
delete_option( 'oknl_version' );
delete_option( 'oknl_db_version' );
delete_option( 'oknl_subscribe_page' );
delete_option( 'oknl_unsubscribe_page' );
delete_option( 'oknl_default_pages_created' );
delete_option( 'oknl_cron_interval' );
delete_option( 'oknl_cron_batch_size' );

wp_clear_scheduled_hook( 'oknl_mail_queue_cron' );
wp_clear_scheduled_hook( 'oknl_bounce_check_cron' );
