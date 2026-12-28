<?php
/**
 * Bootstrap: registriert alle Komponenten.
 */

namespace Oikode\Newsletter;

use Oikode\Newsletter\Admin\Menu;
use Oikode\Newsletter\Domain\FormsApi;
use Oikode\Newsletter\Domain\Subscriber;
use Oikode\Newsletter\Frontend\Frontend;
use Oikode\Newsletter\Integrations\Block;
use Oikode\Newsletter\Mail\BounceChecker;
use Oikode\Newsletter\Mail\Mailer;
use Oikode\Newsletter\Storage\MailLogRepository;
use Oikode\Newsletter\Support\Updater;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	private static ?Plugin $instance = null;

	public static function instance(): Plugin {
		return self::$instance ?? ( self::$instance = new self() );
	}

	public function boot(): void {
		load_plugin_textdomain( 'oikode-newsletter', false, dirname( OKNL_BASENAME ) . '/languages' );

		add_action( 'init', [ $this, 'handle_token_actions' ] );
		Frontend::register();
		Block::register();

		// Cron: Mail-Queue (Intervall aus Einstellungen) + Bounce-Postfach (stündlich)
		add_filter( 'cron_schedules', [ $this, 'add_cron_schedule' ] );
		add_action( 'oknl_mail_queue_cron', [ Mailer::class, 'process_queue' ] );
		add_action( 'oknl_mail_queue_cron', [ Mailer::class, 'fire_scheduled_campaigns' ] );
		add_action( 'oknl_bounce_check_cron', [ BounceChecker::class, 'run' ] );

		if ( ! wp_next_scheduled( 'oknl_bounce_check_cron' ) ) {
			wp_schedule_event( time(), 'hourly', 'oknl_bounce_check_cron' );
		}
		if ( ! wp_next_scheduled( 'oknl_mail_queue_cron' ) ) {
			wp_schedule_event( time(), 'oknl_queue_interval', 'oknl_mail_queue_cron' );
		}

		if ( is_admin() ) {
			Menu::register();
			Updater::instance()->run();
		}
	}

	public function add_cron_schedule( array $schedules ): array {
		$minutes = max( 1, min( 60, (int) Settings::get( 'cron_interval' ) ) );
		$schedules['oknl_queue_interval'] = [
			'interval' => $minutes * MINUTE_IN_SECONDS,
			/* translators: %d: minutes */
			'display'  => sprintf( __( 'Newsletter queue (every %d minutes)', 'oikode-newsletter' ), $minutes ),
		];
		return $schedules;
	}

	/** Queue-Cron mit dem aktuell eingestellten Intervall neu einplanen. */
	public static function reschedule_queue_cron(): void {
		wp_clear_scheduled_hook( 'oknl_mail_queue_cron' );
		$minutes = max( 1, min( 60, (int) Settings::get( 'cron_interval' ) ) );
		wp_schedule_event( time() + $minutes * MINUTE_IN_SECONDS, 'oknl_queue_interval', 'oknl_mail_queue_cron' );
	}

	/**
	 * Token-/Tracking-Aktionen: oknl_action=open|click|confirm|unsubscribe.
	 */
	public function handle_token_actions(): void {
		$action = sanitize_key( $_GET['oknl_action'] ?? '' );
		$token  = sanitize_text_field( $_GET['oknl_token'] ?? '' );

		if ( 'open' === $action ) {
			$this->serve_tracking_pixel();
			return;
		}

		if ( 'click' === $action ) {
			$this->handle_click_redirect();
			return;
		}

		if ( ! $action || ! $token ) {
			return;
		}

		if ( 'confirm_forms' === $action ) {
			$key     = sanitize_text_field( $_GET['oknl_request'] ?? '' );
			$ok      = FormsApi::confirm( $key, $token );
			$message = $ok
				? __( 'Your newsletter subscription has been confirmed.', 'oikode-newsletter' )
				: __( 'This confirmation link is invalid, expired or has already been used.', 'oikode-newsletter' );
			wp_die( '<p>' . esc_html( $message ) . '</p><p><a href="' . esc_url( home_url( '/' ) ) . '">'
				. esc_html__( 'Back to the website', 'oikode-newsletter' ) . '</a></p>',
				esc_html__( 'Newsletter subscription', 'oikode-newsletter' ), [ 'response' => $ok ? 200 : 400 ] );
			return;
		}

		if ( 'confirm' === $action ) {
			$ok = Subscriber::confirm_by_token( $token );
			if ( $ok ) {
				Frontend::apply_pending_groups( $token );
			}
			$page_id = (int) get_option( 'oknl_subscribe_page', 0 );
			$base    = $page_id ? get_permalink( $page_id ) : '';
			wp_safe_redirect( add_query_arg( 'oknl_confirmed', $ok ? '1' : '0', $base ?: home_url( '/' ) ) );
			exit;
		}

		if ( 'unsubscribe' === $action ) {
			$ok      = Subscriber::unsubscribe_by_token( $token );
			$page_id = (int) get_option( 'oknl_unsubscribe_page', 0 );
			$base    = $page_id ? get_permalink( $page_id ) : '';
			wp_safe_redirect( add_query_arg( 'oknl_unsubscribed', $ok ? '1' : '0', $base ?: home_url( '/' ) ) );
			exit;
		}
	}

	/** Klick-Redirect: Signatur prüfen, Klick vermerken, zum Ziel weiterleiten. */
	private function handle_click_redirect(): void {
		$log_id = (int) ( $_GET['oknl_log'] ?? 0 );
		$sig    = sanitize_text_field( $_GET['oknl_sig'] ?? '' );
		$url    = esc_url_raw( wp_unslash( $_GET['oknl_url'] ?? '' ) );
		$item   = $log_id ? MailLogRepository::get( $log_id ) : null;

		$valid = $item && '' !== $url
			&& Mailer::verify_click_signature( $log_id, $item->recipient_email, $url, $sig );
		if ( ! $valid ) {
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}
		MailLogRepository::record_click( $log_id, $url );
		// Signatur-validierte URL — wp_safe_redirect würde externe Ziele verwerfen.
		wp_redirect( $url );
		exit;
	}

	/** Tracking-Pixel: Signatur prüfen, Öffnung vermerken, 1x1-GIF senden. */
	private function serve_tracking_pixel(): void {
		$log_id = (int) ( $_GET['oknl_log'] ?? 0 );
		$sig    = sanitize_text_field( $_GET['oknl_sig'] ?? '' );
		$item   = $log_id ? MailLogRepository::get( $log_id ) : null;

		$valid = $item && Mailer::verify_open_signature( $log_id, $item->recipient_email, $sig );
		if ( $valid ) {
			MailLogRepository::record_open( $log_id );
		}

		// 1x1 transparentes GIF (43 Byte)
		$gif = "GIF89a\x01\x00\x01\x00\x80\x00\x00\x00\x00\x00\x00\x00\x00!\xf9\x04\x01\x00\x00\x00\x00,\x00\x00\x00\x00\x01\x00\x01\x00\x00\x02\x02D\x01\x00;";
		if ( ! defined( 'OKNL_TESTING' ) ) {
			status_header( $valid ? 200 : 403 );
			header( 'Content-Type: image/gif' );
			header( 'Content-Length: ' . strlen( $gif ) );
			header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
			header( 'Pragma: no-cache' );
		}
		echo $gif;
		exit;
	}
}
