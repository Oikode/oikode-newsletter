<?php
/**
 * Admin: Top-Level „Oikode Newsletter" + Unterseiten
 * (Übersicht, Abonnenten, Gruppen, Vorlagen, Newsletter, Verlauf, Einstellungen).
 */

namespace Oikode\Newsletter\Admin;

defined( 'ABSPATH' ) || exit;

final class Menu {

	const SLUG            = 'oikode-newsletter';
	const SLUG_SUBS       = 'oikode-newsletter-subscribers';
	const SLUG_GROUPS     = 'oikode-newsletter-groups';
	const SLUG_TEMPLATES  = 'oikode-newsletter-templates';
	const SLUG_SEND       = 'oikode-newsletter-send';
	const SLUG_HISTORY    = 'oikode-newsletter-history';
	const SLUG_SETTINGS   = 'oikode-newsletter-settings';

	const PAGES = [
		self::SLUG           => 'dashboard',
		self::SLUG_SUBS      => 'subscribers',
		self::SLUG_GROUPS    => 'groups',
		self::SLUG_TEMPLATES => 'templates',
		self::SLUG_SEND      => 'send',
		self::SLUG_HISTORY   => 'history',
		self::SLUG_SETTINGS  => 'settings',
	];

	public static function register(): void {
		add_action( 'admin_menu', [ self::class, 'menu' ] );
		add_action( 'admin_enqueue_scripts', [ self::class, 'assets' ] );
		add_action( 'admin_post_oknl_save_settings', [ self::class, 'save_settings' ] );
		add_action( 'admin_post_oknl_save_pages', [ self::class, 'save_pages' ] );
		add_action( 'admin_post_oknl_test_mail', [ self::class, 'test_mail' ] );
		add_action( 'admin_post_oknl_delete_subscriber', [ self::class, 'delete_subscriber' ] );
		add_action( 'admin_post_oknl_save_group', [ self::class, 'save_group' ] );
		add_action( 'admin_post_oknl_delete_group', [ self::class, 'delete_group' ] );
		add_action( 'admin_post_oknl_save_campaign', [ self::class, 'save_campaign' ] );
	}

	public static function menu(): void {
		add_menu_page(
			__( 'Oikode Newsletter', 'oikode-newsletter' ), 'Oikode Newsletter',
			'manage_options', self::SLUG, [ self::class, 'render' ],
			'dashicons-email-alt', 58
		);
		add_submenu_page( self::SLUG, __( 'Overview', 'oikode-newsletter' ), __( 'Overview', 'oikode-newsletter' ), 'manage_options', self::SLUG, [ self::class, 'render' ] );
		add_submenu_page( self::SLUG, __( 'Subscribers', 'oikode-newsletter' ), __( 'Subscribers', 'oikode-newsletter' ), 'manage_options', self::SLUG_SUBS, [ self::class, 'render' ] );
		add_submenu_page( self::SLUG, __( 'Groups', 'oikode-newsletter' ), __( 'Groups', 'oikode-newsletter' ), 'manage_options', self::SLUG_GROUPS, [ self::class, 'render' ] );
		add_submenu_page( self::SLUG, __( 'Templates', 'oikode-newsletter' ), __( 'Templates', 'oikode-newsletter' ), 'manage_options', self::SLUG_TEMPLATES, [ self::class, 'render' ] );
		add_submenu_page( self::SLUG, __( 'Newsletter', 'oikode-newsletter' ), __( 'Newsletter', 'oikode-newsletter' ), 'manage_options', self::SLUG_SEND, [ self::class, 'render' ] );
		add_submenu_page( self::SLUG, __( 'History', 'oikode-newsletter' ), __( 'History', 'oikode-newsletter' ), 'manage_options', self::SLUG_HISTORY, [ self::class, 'render' ] );
		add_submenu_page( self::SLUG, __( 'Settings', 'oikode-newsletter' ), __( 'Settings', 'oikode-newsletter' ), 'manage_options', self::SLUG_SETTINGS, [ self::class, 'render' ] );
	}

	public static function assets(): void {
		$page = sanitize_key( $_GET['page'] ?? '' );
		if ( ! isset( self::PAGES[ $page ] ) ) {
			return;
		}
		$css = OKNL_DIR . 'assets/css/oknl-admin.css';
		wp_enqueue_style( 'oknl-admin', OKNL_URL . 'assets/css/oknl-admin.css', [], (string) filemtime( $css ) );
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No permission.', 'oikode-newsletter' ) );
		}
		$page    = sanitize_key( $_GET['page'] ?? '' );
		$ok_view = self::PAGES[ $page ] ?? 'dashboard';
		require OKNL_DIR . 'includes/Admin/views/page.php';
	}

	private static function back( string $slug, string $extra = '' ): void {
		wp_safe_redirect( admin_url( 'admin.php?page=' . $slug . $extra ) );
		exit;
	}

	public static function save_settings(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'oknl_save_settings' ) ) {
			wp_die( 'Forbidden' );
		}
		$old_interval = (int) \Oikode\Newsletter\Settings::get( 'cron_interval' );
		\Oikode\Newsletter\Settings::save( wp_unslash( $_POST['oknl'] ?? [] ) );
		if ( (int) \Oikode\Newsletter\Settings::get( 'cron_interval' ) !== $old_interval ) {
			\Oikode\Newsletter\Plugin::reschedule_queue_cron();
		}
		$section = sanitize_key( $_POST['oknl_section'] ?? '' );
		self::back( self::SLUG_SETTINGS, '&saved=1' . ( $section ? '&section=' . $section : '' ) );
	}

	public static function save_pages(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'oknl_save_settings' ) ) {
			wp_die( 'Forbidden' );
		}
		update_option( 'oknl_subscribe_page', absint( $_POST['oknl_subscribe_page'] ?? 0 ) );
		update_option( 'oknl_unsubscribe_page', absint( $_POST['oknl_unsubscribe_page'] ?? 0 ) );
		self::back( self::SLUG_SETTINGS, '&saved=1&section=pages' );
	}

	public static function test_mail(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'oknl_save_settings' ) ) {
			wp_die( 'Forbidden' );
		}
		$to  = get_option( 'admin_email' );
		$ok  = wp_mail( $to, 'oikode-newsletter test', '<p>Test mail from oikode-newsletter.</p>', [ 'Content-Type: text/html; charset=UTF-8' ] );
		set_transient( 'oknl_test_result', [ 'ok' => $ok, 'to' => $to ], MINUTE_IN_SECONDS * 5 );
		self::back( self::SLUG_SETTINGS, '&section=mail&tested=1' );
	}

	public static function delete_subscriber(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'oknl_delete_subscriber' ) ) {
			wp_die( 'Forbidden' );
		}
		\Oikode\Newsletter\Storage\SubscriberRepository::delete( absint( $_POST['id'] ?? 0 ) );
		self::back( self::SLUG_SUBS );
	}

	public static function save_group(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'oknl_save_group' ) ) {
			wp_die( 'Forbidden' );
		}
		\Oikode\Newsletter\Storage\GroupRepository::save( [
			'name'          => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
			'description'   => sanitize_textarea_field( wp_unslash( $_POST['description'] ?? '' ) ),
			'visibility'    => in_array( $_POST['visibility'] ?? 'public', [ 'public', 'private' ], true ) ? $_POST['visibility'] : 'public',
			'forms_enabled' => ! empty( $_POST['forms_enabled'] ) ? 1 : 0,
			'created_at'    => current_time( 'mysql' ),
		] );
		self::back( self::SLUG_GROUPS );
	}

	public static function delete_group(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'oknl_delete_group' ) ) {
			wp_die( 'Forbidden' );
		}
		\Oikode\Newsletter\Storage\GroupRepository::delete( absint( $_POST['id'] ?? 0 ) );
		self::back( self::SLUG_GROUPS );
	}

	public static function save_campaign(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'oknl_save_campaign' ) ) {
			wp_die( 'Forbidden' );
		}
		$all   = ! empty( $_POST['groups_all'] );
		$gids  = array_map( 'absint', (array) ( $_POST['group_ids'] ?? [] ) );
		$sched = sanitize_text_field( wp_unslash( $_POST['scheduled_at'] ?? '' ) );
		\Oikode\Newsletter\Storage\CampaignRepository::save( [
			'template_id'  => absint( $_POST['template_id'] ?? 0 ),
			'group_ids'    => $all ? 'all' : wp_json_encode( array_values( array_filter( $gids ) ) ),
			'subject'      => '',
			'scheduled_at' => '' !== $sched ? str_replace( 'T', ' ', $sched ) . ':00' : null,
			'status'       => '' !== $sched ? 'scheduled' : 'queued',
			'created_at'   => current_time( 'mysql' ),
		] );
		self::back( self::SLUG_HISTORY );
	}
}
