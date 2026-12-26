<?php
/**
 * DB-Zugriff: Mail-Log inkl. Open-/Click-Tracking, Bounces, Queue-Claims.
 */

namespace Oikode\Newsletter\Storage;

defined( 'ABSPATH' ) || exit;

final class MailLogRepository {

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'oknl_mail_log';
	}

	public static function log( array $data ): int {
		global $wpdb;
		$wpdb->insert( self::table(), $data );
		return (int) $wpdb->insert_id;
	}

	public static function list( array $args = [] ): array {
		global $wpdb;
		$args  = wp_parse_args( $args, [ 'limit' => 50, 'offset' => 0, 'status' => null ] );
		$where = '';
		if ( ! empty( $args['status'] ) ) {
			$where = $wpdb->prepare( ' WHERE status = %s', $args['status'] );
		}
		return $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM ' . self::table() . $where . ' ORDER BY created_at DESC LIMIT %d OFFSET %d',
				(int) $args['limit'], (int) $args['offset']
			)
		);
	}

	/** Aggregierte Versand-Stats pro Kampagne (für die Übersicht). */
	public static function campaign_stats( array $campaign_ids ): array {
		global $wpdb;
		$ids = array_values( array_filter( array_map( 'absint', $campaign_ids ) ) );
		if ( ! $ids ) {
			return [];
		}
		$in   = implode( ',', $ids );
		$rows = $wpdb->get_results(
			'SELECT campaign_id,
				COUNT(*) AS total,
				SUM(CASE WHEN sent_at IS NOT NULL THEN 1 ELSE 0 END) AS sent,
				SUM(CASE WHEN opened_at IS NOT NULL THEN 1 ELSE 0 END) AS opened,
				SUM(CASE WHEN clicked_at IS NOT NULL THEN 1 ELSE 0 END) AS clicked,
				SUM(CASE WHEN bounced_at IS NOT NULL OR status = "bounced" THEN 1 ELSE 0 END) AS bounced,
				SUM(CASE WHEN status = "failed" THEN 1 ELSE 0 END) AS failed,
				SUM(CASE WHEN status IN ("queued", "processing") THEN 1 ELSE 0 END) AS pending
			FROM ' . self::table() . " WHERE campaign_id IN ($in) GROUP BY campaign_id"
		);
		$out = [];
		foreach ( $rows ?: [] as $r ) {
			$out[ (int) $r->campaign_id ] = [
				'total'   => (int) $r->total,
				'sent'    => (int) $r->sent,
				'opened'  => (int) $r->opened,
				'clicked' => (int) $r->clicked,
				'bounced' => (int) $r->bounced,
				'failed'  => (int) $r->failed,
				'pending' => (int) $r->pending,
			];
		}
		return $out;
	}

	public static function count( array $args = [] ): int {
		global $wpdb;
		$where = '';
		if ( ! empty( $args['status'] ) ) {
			$where = $wpdb->prepare( ' WHERE status = %s', $args['status'] );
		}
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::table() . $where );
	}

	public static function get( int $id ): ?object {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ) );
	}

	/** Erste Öffnung setzt opened_at, jede weitere erhöht open_count. */
	public static function record_open( int $id ): void {
		global $wpdb;
		$item = self::get( $id );
		if ( ! $item ) {
			return;
		}
		$wpdb->update( self::table(), [
			'opened_at'  => $item->opened_at ?: current_time( 'mysql' ),
			'open_count' => (int) $item->open_count + 1,
		], [ 'id' => $id ], null, [ '%d' ] );
	}

	/** Link-Klick: Detailzeile + Zähler/Zeitpunkt am Log-Eintrag. */
	public static function record_click( int $id, string $url ): void {
		global $wpdb;
		$item = self::get( $id );
		if ( ! $item ) {
			return;
		}
		$now = current_time( 'mysql' );
		$wpdb->insert( $wpdb->prefix . 'oknl_mail_clicks', [
			'log_id'     => $id,
			'url'        => substr( $url, 0, 2000 ),
			'clicked_at' => $now,
		] );
		$wpdb->update( self::table(), [
			'clicked_at'  => $item->clicked_at ?: $now,
			'click_count' => (int) $item->click_count + 1,
		], [ 'id' => $id ], null, [ '%d' ] );
	}

	/** Bounce: letzten Log-Eintrag + zugehörige Abonnenten auf 'bounced'. */
	public static function record_bounce( string $email, string $reason = '' ): bool {
		global $wpdb;
		$item = $wpdb->get_row(
			$wpdb->prepare( 'SELECT id FROM ' . self::table() . ' WHERE recipient_email = %s ORDER BY created_at DESC LIMIT 1', $email )
		);
		$updated = false;
		if ( $item ) {
			$updated = false !== $wpdb->update( self::table(), [
				'status'        => 'bounced',
				'bounced_at'    => current_time( 'mysql' ),
				'error_message' => '' !== $reason ? 'Bounce: ' . $reason : __( 'Bounce notification received.', 'oikode-newsletter' ),
			], [ 'id' => (int) $item->id ], null, [ '%d' ] );
		}
		$subs = $wpdb->get_results(
			$wpdb->prepare( "SELECT id, status FROM {$wpdb->prefix}oknl_subscribers WHERE email = %s", $email )
		);
		foreach ( (array) $subs as $sub ) {
			if ( 'bounced' !== $sub->status ) {
				SubscriberRepository::save( [ 'id' => (int) $sub->id, 'status' => 'bounced' ] );
				$updated = true;
			}
		}
		return $updated;
	}

	/** Queue-Claim: nur 'queued' → 'processing' (atomar gegen Doppelversand). */
	public static function claim( int $id ): bool {
		global $wpdb;
		return 1 === $wpdb->update( self::table(), [
			'status'        => 'processing',
			'error_message' => __( 'Processing. Check delivery status before resending after an abort.', 'oikode-newsletter' ),
			'sent_at'       => null,
		], [ 'id' => $id, 'status' => 'queued' ], [ '%s', '%s', '%s' ], [ '%d', '%s' ] );
	}

	public static function update_status( int $id, string $status, string $error = '' ): void {
		global $wpdb;
		$wpdb->update( self::table(), [
			'status'        => $status,
			'error_message' => $error,
			'sent_at'       => 'sent' === $status ? current_time( 'mysql' ) : null,
		], [ 'id' => $id ], null, [ '%d' ] );
	}
}
