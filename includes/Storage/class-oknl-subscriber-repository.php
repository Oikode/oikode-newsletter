<?php
/**
 * DB-Zugriff: Abonnenten + Gruppen-Zuordnung.
 */

namespace Oikode\Newsletter\Storage;

defined( 'ABSPATH' ) || exit;

final class SubscriberRepository {

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'oknl_subscribers';
	}

	public static function list( array $args = [] ): array {
		global $wpdb;
		$args = wp_parse_args( $args, [
			'limit' => 100, 'offset' => 0, 'status' => null,
			'group_id' => null, 'group_ids' => null, 'search' => null,
		] );

		[ $join, $where, $params ] = self::filters( $args );

		$params[] = (int) $args['limit'];
		$params[] = (int) $args['offset'];

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT s.* FROM " . self::table() . " s{$join} WHERE 1=1{$where} ORDER BY s.created_at DESC LIMIT %d OFFSET %d",
				...$params
			)
		);
	}

	public static function count( array $args = [] ): int {
		global $wpdb;
		[ $join, $where, $params ] = self::filters( $args );
		return (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM " . self::table() . " s{$join} WHERE 1=1{$where}", ...$params )
		);
	}

	/** Gemeinsame Join/Where-Bausteine für list()/count(). */
	private static function filters( array $args ): array {
		global $wpdb;
		$where  = '';
		$params = [];
		$join   = '';
		$sg     = $wpdb->prefix . 'oknl_subscriber_groups';

		if ( ! empty( $args['group_ids'] ) && is_array( $args['group_ids'] ) ) {
			$ph   = implode( ',', array_fill( 0, count( $args['group_ids'] ), '%d' ) );
			$join = " INNER JOIN (SELECT DISTINCT subscriber_id FROM {$sg} WHERE group_id IN ($ph)) sg ON sg.subscriber_id = s.id";
			foreach ( $args['group_ids'] as $gid ) {
				$params[] = (int) $gid;
			}
		} elseif ( ! empty( $args['group_id'] ) ) {
			$join     = " INNER JOIN {$sg} sg ON sg.subscriber_id = s.id AND sg.group_id = %d";
			$params[] = (int) $args['group_id'];
		}

		if ( ! empty( $args['status'] ) ) {
			$where   .= ' AND s.status = %s';
			$params[] = $args['status'];
		}
		if ( ! empty( $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where   .= ' AND (s.email LIKE %s OR s.first_name LIKE %s OR s.last_name LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}
		return [ $join, $where, $params ];
	}

	public static function get( int $id ): ?object {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ) );
	}

	public static function find_by_email( string $email ): ?object {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE email = %s', sanitize_email( $email ) ) );
	}

	/** Alle Einträge einer Adresse (z. B. Eheleute mit geteilter E-Mail). */
	public static function find_all_by_email( string $email ): array {
		global $wpdb;
		return (array) $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE email = %s', sanitize_email( $email ) )
		);
	}

	/** Identität = E-Mail + Vor-/Nachname (geteilte Adressen bleiben eigene Personen). */
	public static function find_by_identity( string $email, string $first_name = '', string $last_name = '' ): ?object {
		global $wpdb;
		return $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . self::table() . ' WHERE email = %s AND first_name = %s AND last_name = %s',
				sanitize_email( $email ), sanitize_text_field( $first_name ), sanitize_text_field( $last_name )
			)
		);
	}

	public static function find_by_token( string $token ): ?object {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE token = %s', $token ) );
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
		return 1 === $inserted ? (int) $wpdb->insert_id : 0;
	}

	public static function delete( int $id ): void {
		global $wpdb;
		$wpdb->delete( self::table(), [ 'id' => $id ], [ '%d' ] );
		$wpdb->delete( $wpdb->prefix . 'oknl_subscriber_groups', [ 'subscriber_id' => $id ], [ '%d' ] );
	}

	// ── Gruppen-Zuordnung ───────────────────────────────────────────────────

	public static function group_ids( int $subscriber_id ): array {
		global $wpdb;
		return array_map( 'intval', $wpdb->get_col(
			$wpdb->prepare( "SELECT group_id FROM {$wpdb->prefix}oknl_subscriber_groups WHERE subscriber_id = %d", $subscriber_id )
		) );
	}

	public static function set_groups( int $subscriber_id, array $group_ids ): void {
		global $wpdb;
		$table = $wpdb->prefix . 'oknl_subscriber_groups';
		$wpdb->delete( $table, [ 'subscriber_id' => $subscriber_id ], [ '%d' ] );
		foreach ( $group_ids as $gid ) {
			$wpdb->replace( $table, [ 'subscriber_id' => $subscriber_id, 'group_id' => (int) $gid ] );
		}
	}

	public static function add_to_group( int $subscriber_id, int $group_id ): bool {
		global $wpdb;
		return false !== $wpdb->replace(
			$wpdb->prefix . 'oknl_subscriber_groups',
			[ 'subscriber_id' => $subscriber_id, 'group_id' => $group_id ],
			[ '%d', '%d' ]
		);
	}

	public static function remove_from_group( int $subscriber_id, int $group_id ): void {
		global $wpdb;
		$wpdb->delete(
			$wpdb->prefix . 'oknl_subscriber_groups',
			[ 'subscriber_id' => $subscriber_id, 'group_id' => $group_id ],
			[ '%d', '%d' ]
		);
	}
}
