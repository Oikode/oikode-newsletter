<?php
/**
 * Aktivierung: Tabellen anlegen (dbDelta), Standard-Seiten, Version merken.
 */

namespace Oikode\Newsletter\Lifecycle;

defined( 'ABSPATH' ) || exit;

final class Activator {

	public static function run(): void {
		self::tables();
		self::ensure_default_pages();
		update_option( 'oknl_version', OKNL_VERSION );
		update_option( 'oknl_db_version', OKNL_DB_VERSION );
		flush_rewrite_rules();
	}

	public static function tables(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$cc = $wpdb->get_charset_collate();

		dbDelta( 'CREATE TABLE ' . $wpdb->prefix . "oknl_subscribers (
			id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			email       VARCHAR(191)    NOT NULL,
			first_name  VARCHAR(100)    NOT NULL DEFAULT '',
			last_name   VARCHAR(100)    NOT NULL DEFAULT '',
			status      VARCHAR(30)     NOT NULL DEFAULT 'pending',
			token       VARCHAR(64)     NOT NULL DEFAULT '',
			source      VARCHAR(30)     NOT NULL DEFAULT 'manual',
			created_at  DATETIME        NOT NULL,
			confirmed_at DATETIME       DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY email_name (email,first_name,last_name),
			KEY status (status),
			KEY email (email)
		) {$cc};" );

		dbDelta( 'CREATE TABLE ' . $wpdb->prefix . "oknl_groups (
			id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			name          VARCHAR(191)    NOT NULL,
			description   TEXT            NULL,
			visibility    VARCHAR(20)     NOT NULL DEFAULT 'public',
			forms_enabled TINYINT(1)      NOT NULL DEFAULT 0,
			created_at    DATETIME        NOT NULL,
			PRIMARY KEY (id)
		) {$cc};" );

		dbDelta( 'CREATE TABLE ' . $wpdb->prefix . "oknl_subscriber_groups (
			subscriber_id BIGINT UNSIGNED NOT NULL,
			group_id      BIGINT UNSIGNED NOT NULL,
			PRIMARY KEY (subscriber_id, group_id),
			KEY group_id (group_id)
		) {$cc};" );

		dbDelta( 'CREATE TABLE ' . $wpdb->prefix . "oknl_templates (
			id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			name           VARCHAR(191)    NOT NULL DEFAULT '',
			subject        VARCHAR(191)    NOT NULL DEFAULT '',
			body_json      LONGTEXT        NULL,
			body_html      LONGTEXT        NULL,
			trigger_type   VARCHAR(30)     NOT NULL DEFAULT 'manual',
			recipient      VARCHAR(30)     NOT NULL DEFAULT 'subscriber',
			recipient_meta VARCHAR(191)    DEFAULT NULL,
			status         VARCHAR(20)     NOT NULL DEFAULT 'active',
			created_at     DATETIME        NOT NULL,
			PRIMARY KEY (id)
		) {$cc};" );

		dbDelta( 'CREATE TABLE ' . $wpdb->prefix . "oknl_campaigns (
			id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			template_id     BIGINT UNSIGNED NOT NULL,
			group_id        BIGINT UNSIGNED DEFAULT NULL,
			group_ids       TEXT            DEFAULT NULL,
			subject         VARCHAR(191)    NOT NULL DEFAULT '',
			sender_name     VARCHAR(191)    NOT NULL DEFAULT '',
			sender_email    VARCHAR(191)    NOT NULL DEFAULT '',
			content_html    LONGTEXT        DEFAULT NULL,
			content_json    LONGTEXT        DEFAULT NULL,
			scheduled_at    DATETIME        DEFAULT NULL,
			attachments     TEXT            DEFAULT NULL,
			sent_at         DATETIME        DEFAULT NULL,
			status          VARCHAR(20)     NOT NULL DEFAULT 'queued',
			recipient_count INT UNSIGNED    NOT NULL DEFAULT 0,
			created_at      DATETIME        NOT NULL,
			PRIMARY KEY (id),
			KEY status (status),
			KEY scheduled_at (scheduled_at)
		) {$cc};" );

		dbDelta( 'CREATE TABLE ' . $wpdb->prefix . "oknl_mail_log (
			id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			campaign_id     BIGINT UNSIGNED DEFAULT NULL,
			template_id     BIGINT UNSIGNED DEFAULT NULL,
			submission_id   BIGINT UNSIGNED DEFAULT NULL,
			recipient_email VARCHAR(191)    NOT NULL,
			subject         VARCHAR(191)    NOT NULL DEFAULT '',
			sender_name     VARCHAR(191)    NOT NULL DEFAULT '',
			sender_email    VARCHAR(191)    NOT NULL DEFAULT '',
			status          VARCHAR(20)     NOT NULL DEFAULT 'queued',
			error_message   TEXT,
			created_at      DATETIME        NOT NULL,
			sent_at         DATETIME        DEFAULT NULL,
			opened_at       DATETIME        DEFAULT NULL,
			open_count      INT UNSIGNED    NOT NULL DEFAULT 0,
			clicked_at      DATETIME        DEFAULT NULL,
			click_count     INT UNSIGNED    NOT NULL DEFAULT 0,
			bounced_at      DATETIME        DEFAULT NULL,
			PRIMARY KEY (id),
			KEY status (status),
			KEY campaign_id (campaign_id),
			KEY template_id (template_id)
		) {$cc};" );

		dbDelta( 'CREATE TABLE ' . $wpdb->prefix . "oknl_mail_clicks (
			id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			log_id     BIGINT UNSIGNED NOT NULL,
			url        TEXT            NOT NULL,
			clicked_at DATETIME        NOT NULL,
			PRIMARY KEY (id),
			KEY log_id (log_id)
		) {$cc};" );
	}

	/**
	 * Standard-Anmelde- und Abmeldeseite anlegen (einmalig; bereits
	 * gesetzte Seiten werden nie überschrieben).
	 */
	public static function ensure_default_pages( bool $force = false ): array {
		if ( ! $force && get_option( 'oknl_default_pages_created' ) ) {
			return [];
		}
		update_option( 'oknl_default_pages_created', '1' );

		$result   = [];
		$defaults = [
			'oknl_subscribe_page'   => [
				'title'   => __( 'Newsletter signup', 'oikode-newsletter' ),
				'content' => '<!-- wp:shortcode -->[oknl_subscribe]<!-- /wp:shortcode -->',
			],
			'oknl_unsubscribe_page' => [
				'title'   => __( 'Unsubscribe newsletter', 'oikode-newsletter' ),
				'content' => '<!-- wp:shortcode -->[oknl_unsubscribe]<!-- /wp:shortcode -->',
			],
		];

		foreach ( $defaults as $option => $page ) {
			if ( (int) get_option( $option, 0 ) ) {
				$result[ $option ] = [ 'existing' => (int) get_option( $option ) ];
				continue;
			}
			$page_id = wp_insert_post( [
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $page['title'],
				'post_content' => $page['content'],
			], true );
			if ( ! is_wp_error( $page_id ) && $page_id ) {
				update_option( $option, (int) $page_id );
				$result[ $option ] = [ 'created' => (int) $page_id ];
			}
		}
		return $result;
	}
}
