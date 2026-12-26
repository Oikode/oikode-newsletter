<?php
/**
 * DB-Zugriff: Verteiler-Gruppen.
 */

namespace Oikode\Newsletter\Storage;

defined( 'ABSPATH' ) || exit;

final class GroupRepository {

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'oknl_groups';
	}

	/** $public_only = nur selbst anmeldbare Gruppen. */
	public static function list( bool $public_only = false ): array {
		global $wpdb;
		$where = $public_only ? "WHERE g.visibility = 'public'" : '';
		return $wpdb->get_results(
			"SELECT g.*,
					COUNT(CASE WHEN s.status = 'active' THEN 1 END) AS subscriber_count
			 FROM " . self::table() . " g
			 LEFT JOIN {$wpdb->prefix}oknl_subscriber_groups sg ON sg.group_id = g.id
			 LEFT JOIN {$wpdb->prefix}oknl_subscribers s ON s.id = sg.subscriber_id
			 {$where}
			 GROUP BY g.id
			 ORDER BY g.name ASC"
		);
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
		return 1 === $inserted ? (int) $wpdb->insert_id : 0;
	}

	public static function delete( int $id ): void {
		global $wpdb;
		$wpdb->delete( self::table(), [ 'id' => $id ], [ '%d' ] );
		$wpdb->delete( $wpdb->prefix . 'oknl_subscriber_groups', [ 'group_id' => $id ], [ '%d' ] );
	}

	public static function count_subscribers( int $group_id ): int {
		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}oknl_subscriber_groups WHERE group_id = %d", $group_id )
		);
	}
}
