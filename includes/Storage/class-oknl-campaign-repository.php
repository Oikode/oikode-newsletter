<?php
/**
 * DB-Zugriff: Kampagnen inkl. Empfängerlisten, Statistiken, Scheduling.
 */

namespace Oikode\Newsletter\Storage;

defined( 'ABSPATH' ) || exit;

final class CampaignRepository {

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'oknl_campaigns';
	}

	public static function get( int $id ): ?object {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ) );
	}

	public static function save( array $data ): int {
		global $wpdb;
		if ( ! empty( $data['id'] ) ) {
			$id = (int) $data['id'];
			unset( $data['id'] );
			$updated = $wpdb->update( self::table(), $data, [ 'id' => $id ], null, [ '%d' ] );
			return false === $updated ? 0 : $id;
		}
		$inserted = $wpdb->insert( self::table(), $data );
		return 1 === $inserted && (int) $wpdb->insert_id > 0 ? (int) $wpdb->insert_id : 0;
	}

	public static function delete( int $id ): void {
		global $wpdb;
		$wpdb->delete( self::table(), [ 'id' => $id ], [ '%d' ] );
	}

	private static function select(): string {
		global $wpdb;
		return "SELECT c.*, t.name AS template_name, g.name AS group_name
			FROM " . self::table() . " c
			LEFT JOIN {$wpdb->prefix}oknl_templates t ON t.id = c.template_id
			LEFT JOIN {$wpdb->prefix}oknl_groups g ON g.id = c.group_id";
	}

	public static function list( int $limit = 20 ): array {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare( self::select() . ' ORDER BY c.created_at DESC LIMIT %d', $limit )
		);
	}

	/** @param string|array $status */
	public static function list_by_status( $status, int $limit = 50 ): array {
		global $wpdb;
		$statuses = (array) $status;
		$ph       = implode( ', ', array_fill( 0, count( $statuses ), '%s' ) );
		return $wpdb->get_results(
			$wpdb->prepare(
				self::select() . " WHERE c.status IN ( {$ph} ) ORDER BY c.created_at DESC LIMIT %d",
				...[ ...$statuses, $limit ]
			)
		);
	}

	public static function count_by_status( string $status ): int {
		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::table() . ' WHERE status = %s', $status )
		);
	}

	public static function scheduled_due(): array {
		global $wpdb;
		return $wpdb->get_results(
			"SELECT * FROM " . self::table() . "
			 WHERE status = 'scheduled' AND scheduled_at IS NOT NULL AND scheduled_at <= NOW()"
		);
	}

	public static function duplicate( int $id ): ?int {
		global $wpdb;
		$orig = self::get( $id );
		if ( ! $orig ) {
			return null;
		}
		$wpdb->insert( self::table(), [
			'template_id'  => $orig->template_id,
			'group_id'     => $orig->group_id,
			'group_ids'    => $orig->group_ids ?? null,
			'subject'      => $orig->subject ? $orig->subject . ' ' . __( '(copy)', 'oikode-newsletter' ) : __( '(copy)', 'oikode-newsletter' ),
			'sender_name'  => $orig->sender_name,
			'sender_email' => $orig->sender_email,
			'content_html' => $orig->content_html,
			'content_json' => $orig->content_json,
			'attachments'  => $orig->attachments ?? null,
			'status'       => 'draft',
			'created_at'   => current_time( 'mysql' ),
		] );
		return (int) $wpdb->insert_id;
	}

	// ── Empfänger-Gruppen ────────────────────────────────────────────────────

	/**
	 * Empfängergruppen als ID-Liste. NULL = alle aktiven Abonnenten.
	 * Leeres Array = explizit nichts gewählt. Legacy: Fallback auf group_id.
	 */
	public static function group_ids( object $campaign ): ?array {
		$raw = $campaign->group_ids ?? null;
		if ( null !== $raw && '' !== $raw && 'all' !== $raw ) {
			$decoded = json_decode( $raw, true );
			if ( is_array( $decoded ) ) {
				$ids = [];
				foreach ( $decoded as $id ) {
					$id = (int) $id;
					if ( $id > 0 && ! in_array( $id, $ids, true ) ) {
						$ids[] = $id;
					}
				}
				return $ids;
			}
		}
		if ( 'all' === $raw ) {
			return null;
		}
		return ! empty( $campaign->group_id ) ? [ (int) $campaign->group_id ] : null;
	}

	/** Gruppennamen, ', '-getrennt. '' = alle Abonnenten. */
	public static function group_label( object $campaign ): string {
		$ids = self::group_ids( $campaign );
		if ( null === $ids ) {
			return '';
		}
		$names = [];
		foreach ( $ids as $gid ) {
			$group = GroupRepository::get( $gid );
			if ( $group ) {
				$names[] = $group->name;
			}
		}
		return implode( ', ', $names );
	}

	// ── Statistiken & Empfängerliste ─────────────────────────────────────────

	public static function mail_stats( int $campaign_id ): array {
		global $wpdb;
		$rows  = $wpdb->get_results(
			$wpdb->prepare( "SELECT status, COUNT(*) AS cnt FROM {$wpdb->prefix}oknl_mail_log WHERE campaign_id = %d GROUP BY status", $campaign_id )
		);
		$stats = [ 'sent' => 0, 'failed' => 0, 'queued' => 0, 'skipped' => 0, 'processing' => 0, 'bounced' => 0, 'uncertain' => 0, 'opened' => 0, 'clicked' => 0 ];
		foreach ( (array) $rows as $r ) {
			if ( isset( $stats[ $r->status ] ) ) {
				$stats[ $r->status ] = (int) $r->cnt;
			}
		}
		$stats['opened']  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}oknl_mail_log WHERE campaign_id = %d AND opened_at IS NOT NULL", $campaign_id ) );
		$stats['clicked'] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}oknl_mail_log WHERE campaign_id = %d AND clicked_at IS NOT NULL", $campaign_id ) );
		return $stats;
	}

	/** WHERE-Bausteine der Empfängerliste. Filter: ''|Status|'pending'|'opened'|'clicked'|'bounced'. */
	private static function log_where( int $campaign_id, array $args ): array {
		global $wpdb;
		$where  = 'l.campaign_id = %d';
		$params = [ $campaign_id ];

		$status = (string) ( $args['status'] ?? '' );
		if ( 'opened' === $status ) {
			$where .= ' AND l.opened_at IS NOT NULL';
		} elseif ( 'clicked' === $status ) {
			$where .= ' AND l.clicked_at IS NOT NULL';
		} elseif ( 'bounced' === $status ) {
			$where .= " AND (l.status = 'bounced' OR l.bounced_at IS NOT NULL)";
		} elseif ( 'pending' === $status ) {
			$where .= " AND l.status IN ('queued','processing')";
		} elseif ( '' !== $status ) {
			$where   .= ' AND l.status = %s';
			$params[] = $status;
		}

		if ( ! empty( $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where   .= ' AND (l.recipient_email LIKE %s OR s.first_name LIKE %s OR s.last_name LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}
		return [ $where, $params ];
	}

	/** Abonnenten-Join: pro E-Mail nur der älteste Datensatz. */
	private static function log_join(): string {
		global $wpdb;
		return " LEFT JOIN {$wpdb->prefix}oknl_subscribers s ON s.id = (
			SELECT MIN(sub.id) FROM {$wpdb->prefix}oknl_subscribers sub WHERE sub.email = l.recipient_email
		)";
	}

	public static function log( int $campaign_id, array $args = [] ): array {
		global $wpdb;
		[ $where, $params ] = self::log_where( $campaign_id, $args );
		$params[] = (int) ( $args['limit']  ?? 100 );
		$params[] = (int) ( $args['offset'] ?? 0 );
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT l.*, s.first_name, s.last_name
				 FROM {$wpdb->prefix}oknl_mail_log l" . self::log_join() . "
				 WHERE {$where} ORDER BY l.recipient_email ASC LIMIT %d OFFSET %d",
				...$params
			)
		);
	}

	public static function log_count( int $campaign_id, array $args = [] ): int {
		global $wpdb;
		[ $where, $params ] = self::log_where( $campaign_id, $args );
		return (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}oknl_mail_log l" . self::log_join() . " WHERE {$where}", ...$params )
		);
	}

	// ── Status-Übergänge (atomare Claims) ────────────────────────────────────

	public static function claim_scheduled( int $id ): bool {
		global $wpdb;
		return 1 === $wpdb->update( self::table(), [
			'status'  => 'preparing',
			'sent_at' => null,
		], [ 'id' => $id, 'status' => 'scheduled' ], [ '%s', '%s' ], [ '%d', '%s' ] );
	}

	public static function update_status( int $id, string $status, ?string $sent_at = null, ?string $expected_status = null ): void {
		global $wpdb;
		$where    = [ 'id' => $id ];
		$formats  = [ '%d' ];
		if ( null !== $expected_status ) {
			$where['status'] = $expected_status;
			$formats[]       = '%s';
		}
		$wpdb->update( self::table(), [ 'status' => $status, 'sent_at' => $sent_at ], $where, null, $formats );
	}
}
