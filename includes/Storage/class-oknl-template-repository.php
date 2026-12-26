<?php
/**
 * DB-Zugriff: Mail-Vorlagen.
 */

namespace Oikode\Newsletter\Storage;

defined( 'ABSPATH' ) || exit;

final class TemplateRepository {

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'oknl_templates';
	}

	public static function list(): array {
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . self::table() . ' ORDER BY created_at DESC' );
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
			$wpdb->update( self::table(), $data, [ 'id' => $id ], null, [ '%d' ] );
			return $id;
		}
		$wpdb->insert( self::table(), $data );
		return (int) $wpdb->insert_id;
	}

	public static function delete( int $id ): void {
		global $wpdb;
		$wpdb->delete( self::table(), [ 'id' => $id ], [ '%d' ] );
	}
}
