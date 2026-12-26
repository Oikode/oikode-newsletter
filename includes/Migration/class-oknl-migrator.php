<?php
/**
 * Migrator: Daten aus dem alten Plugin "av-newsletter" (Tabellen av_*)
 * in die oknl_*-Tabellen übernehmen. Idempotent via ID-Mapping-Option.
 */

namespace Oikode\Newsletter\Migration;

defined( 'ABSPATH' ) || exit;

final class Migrator {

	const MAP_OPT = 'oknl_mig_av_map';

	/** Entitäten in Abhängigkeitsreihenfolge. */
	const ENTITIES = [
		'groups'            => 'Groups',
		'subscribers'       => 'Subscribers',
		'subscriber_groups' => 'Group assignments',
		'templates'         => 'Templates',
		'campaigns'         => 'Campaigns',
		'mail_log'          => 'Mail log',
		'mail_clicks'       => 'Click tracking',
	];

	private static function p(): string {
		global $wpdb;
		return $wpdb->prefix;
	}

	private static function table_exists( string $name ): bool {
		global $wpdb;
		return $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $name ) ) === $name;
	}

	public static function source_available(): bool {
		return self::table_exists( self::p() . 'av_subscribers' )
			|| self::table_exists( self::p() . 'av_groups' )
			|| self::table_exists( self::p() . 'av_mail_templates' );
	}

	private static function map(): array {
		$m = get_option( self::MAP_OPT, [] );
		return is_array( $m ) ? $m : [];
	}

	private static array $runtime_map = [];

	private static function map_get( string $entity, int $old_id ): ?int {
		if ( isset( self::$runtime_map[ $entity ][ $old_id ] ) ) {
			return (int) self::$runtime_map[ $entity ][ $old_id ];
		}
		$m = self::map();
		return isset( $m[ $entity ][ $old_id ] ) ? (int) $m[ $entity ][ $old_id ] : null;
	}

	private static function map_put( string $entity, int $old_id, int $new_id ): void {
		self::$runtime_map[ $entity ][ $old_id ] = $new_id;
	}

	private static function map_merged(): array {
		$map = self::map();
		foreach ( self::$runtime_map as $e => $pairs ) {
			$map[ $e ] = ( $map[ $e ] ?? [] ) + $pairs;
		}
		return $map;
	}

	/** Scan: Quellmengen vs. bereits gemappte Ziele. */
	public static function report(): array {
		global $wpdb;
		$p   = self::p();
		$map = self::map_merged();
		$src = [
			'groups'            => 'av_groups',
			'subscribers'       => 'av_subscribers',
			'subscriber_groups' => 'av_subscriber_groups',
			'templates'         => 'av_mail_templates',
			'campaigns'         => 'av_campaigns',
			'mail_log'          => 'av_mail_log',
			'mail_clicks'       => 'av_mail_clicks',
		];
		$out = [];
		foreach ( self::ENTITIES as $key => $label ) {
			$table = $p . $src[ $key ];
			$cnt   = self::table_exists( $table ) ? (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ) : 0;
			$done  = count( $map[ $key ] ?? [] );
			$out[] = [
				'key'       => $key,
				'label'     => $label,
				'source'    => $src[ $key ],
				'available' => self::table_exists( $table ),
				'total'     => $cnt,
				'migrated'  => $done,
				'pending'   => max( 0, $cnt - $done ),
			];
		}
		return $out;
	}

	/** Vollständige Migration; gibt Bericht je Entität zurück. */
	public static function run(): array {
		global $wpdb;
		@set_time_limit( 0 );
		$r = [];
		if ( self::table_exists( self::p() . 'av_groups' ) ) {
			$r['groups'] = self::migrate_groups();
			self::persist();
		}
		if ( self::table_exists( self::p() . 'av_subscribers' ) ) {
			$r['subscribers'] = self::migrate_subscribers();
			self::persist();
		}
		if ( self::table_exists( self::p() . 'av_subscriber_groups' ) ) {
			$r['subscriber_groups'] = self::migrate_links();
			self::persist();
		}
		if ( self::table_exists( self::p() . 'av_mail_templates' ) ) {
			$r['templates'] = self::migrate_templates();
			self::persist();
		}
		if ( self::table_exists( self::p() . 'av_campaigns' ) ) {
			$r['campaigns'] = self::migrate_campaigns();
			self::persist();
		}
		if ( self::table_exists( self::p() . 'av_mail_log' ) ) {
			$r['mail_log'] = self::migrate_mail_log();
			self::persist();
		}
		if ( self::table_exists( self::p() . 'av_mail_clicks' ) ) {
			$r['mail_clicks'] = self::migrate_clicks();
			self::persist();
		}
		return $r;
	}

	private static function persist(): void {
		update_option( self::MAP_OPT, self::map_merged(), false );
		self::$runtime_map = [];
	}

	private static function insert( string $table, array $row ): ?int {
		global $wpdb;
		return false !== $wpdb->insert( $table, $row ) ? (int) $wpdb->insert_id : null;
	}

	/* ---------------- Entitäten ---------------- */

	private static function migrate_groups(): array {
		global $wpdb;
		$src = self::p() . 'av_groups';
		$dst = self::p() . 'oknl_groups';
		$res = [ 'migrated' => 0, 'linked' => 0, 'skipped' => 0 ];
		foreach ( $wpdb->get_results( "SELECT * FROM {$src} ORDER BY id", ARRAY_A ) as $g ) {
			$old = (int) $g['id'];
			if ( self::map_get( 'groups', $old ) ) { $res['skipped']++; continue; }
			$existing = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$dst} WHERE name = %s LIMIT 1", $g['name'] ) );
			if ( $existing ) {
				self::map_put( 'groups', $old, $existing );
				$res['linked']++;
				continue;
			}
			$new = self::insert( $dst, [
				'name'          => (string) $g['name'],
				'description'   => $g['description'],
				'visibility'    => (string) ( $g['visibility'] ?? 'public' ),
				'forms_enabled' => (int) ( $g['forms_enabled'] ?? 0 ),
				'created_at'    => $g['created_at'] ?: current_time( 'mysql' ),
			] );
			if ( $new ) { self::map_put( 'groups', $old, $new ); $res['migrated']++; }
		}
		return $res;
	}

	private static function migrate_subscribers(): array {
		global $wpdb;
		$src = self::p() . 'av_subscribers';
		$dst = self::p() . 'oknl_subscribers';
		$res = [ 'migrated' => 0, 'linked' => 0, 'skipped' => 0 ];
		foreach ( $wpdb->get_results( "SELECT * FROM {$src} ORDER BY id", ARRAY_A ) as $s ) {
			$old = (int) $s['id'];
			if ( self::map_get( 'subscribers', $old ) ) { $res['skipped']++; continue; }
			$existing = (int) $wpdb->get_var( $wpdb->prepare(
				"SELECT id FROM {$dst} WHERE email = %s AND first_name = %s AND last_name = %s LIMIT 1",
				$s['email'], $s['first_name'], $s['last_name']
			) );
			if ( $existing ) {
				self::map_put( 'subscribers', $old, $existing );
				$res['linked']++;
				continue;
			}
			$status = in_array( $s['status'], [ 'pending', 'confirmed', 'unsubscribed', 'bounced' ], true )
				? $s['status'] : 'pending';
			$new = self::insert( $dst, [
				'email'        => (string) $s['email'],
				'first_name'   => (string) $s['first_name'],
				'last_name'    => (string) $s['last_name'],
				'status'       => $status,
				'token'        => (string) ( $s['token'] ?? '' ),
				'source'       => 'av-import',
				'created_at'   => $s['created_at'] ?: current_time( 'mysql' ),
				'confirmed_at' => 'confirmed' === $status ? ( $s['created_at'] ?: current_time( 'mysql' ) ) : null,
			] );
			if ( $new ) { self::map_put( 'subscribers', $old, $new ); $res['migrated']++; }
		}
		return $res;
	}

	private static function migrate_links(): array {
		global $wpdb;
		$src = self::p() . 'av_subscriber_groups';
		$dst = self::p() . 'oknl_subscriber_groups';
		$res = [ 'migrated' => 0, 'linked' => 0, 'skipped' => 0 ];
		$i   = 0;
		foreach ( $wpdb->get_results( "SELECT * FROM {$src}", ARRAY_A ) as $l ) {
			$i++;
			$old_sub = (int) $l['subscriber_id'];
			$old_grp = (int) $l['group_id'];
			if ( self::map_get( 'subscriber_groups', $i ) ) { $res['skipped']++; continue; }
			$sub = self::map_get( 'subscribers', $old_sub );
			$grp = self::map_get( 'groups', $old_grp );
			if ( ! $sub || ! $grp ) { continue; } // Endpunkt fehlt → nicht mapbar
			$pair = $sub . ':' . $grp;
			$exists = (int) $wpdb->get_var( $wpdb->prepare(
				"SELECT COUNT(*) FROM {$dst} WHERE subscriber_id = %d AND group_id = %d", $sub, $grp
			) );
			if ( $exists ) { $res['linked']++; } else {
				$wpdb->insert( $dst, [ 'subscriber_id' => $sub, 'group_id' => $grp ] );
				$res['migrated']++;
			}
			self::map_put( 'subscriber_groups', $i, 1 );
		}
		return $res;
	}

	private static function migrate_templates(): array {
		global $wpdb;
		$src = self::p() . 'av_mail_templates';
		$dst = self::p() . 'oknl_templates';
		$res = [ 'migrated' => 0, 'linked' => 0, 'skipped' => 0 ];
		foreach ( $wpdb->get_results( "SELECT * FROM {$src} ORDER BY id", ARRAY_A ) as $t ) {
			$old = (int) $t['id'];
			if ( self::map_get( 'templates', $old ) ) { $res['skipped']++; continue; }
			$new = self::insert( $dst, [
				'name'           => (string) $t['name'],
				'subject'        => (string) $t['subject'],
				'body_json'      => $t['body_json'],
				'body_html'      => $t['body_html'],
				'trigger_type'   => (string) ( $t['trigger_type'] ?? 'manual' ),
				'recipient'      => (string) ( $t['recipient'] ?? 'subscriber' ),
				'recipient_meta' => $t['recipient_meta'],
				'status'         => (string) ( $t['status'] ?? 'active' ),
				'created_at'     => $t['created_at'] ?: current_time( 'mysql' ),
			] );
			if ( $new ) { self::map_put( 'templates', $old, $new ); $res['migrated']++; }
		}
		return $res;
	}

	private static function remap_ids( $list, string $entity ) {
		if ( ! is_array( $list ) ) { return $list; }
		$out = [];
		foreach ( $list as $id ) {
			$m = self::map_get( $entity, (int) $id );
			if ( $m ) { $out[] = $m; }
		}
		return $out;
	}

	private static function migrate_campaigns(): array {
		global $wpdb;
		$src = self::p() . 'av_campaigns';
		$dst = self::p() . 'oknl_campaigns';
		$res = [ 'migrated' => 0, 'linked' => 0, 'skipped' => 0 ];
		foreach ( $wpdb->get_results( "SELECT * FROM {$src} ORDER BY id", ARRAY_A ) as $c ) {
			$old = (int) $c['id'];
			if ( self::map_get( 'campaigns', $old ) ) { $res['skipped']++; continue; }
			$status = (string) $c['status'];
			if ( in_array( $status, [ 'queued', 'sending' ], true )
				|| ( 'scheduled' === $status && $c['scheduled_at'] && strtotime( (string) $c['scheduled_at'] ) < time() ) ) {
				$status = 'cancelled';
			}
			$group_ids = $c['group_ids'];
			if ( $group_ids ) {
				$dec = json_decode( (string) $group_ids, true );
				if ( is_array( $dec ) ) {
					$group_ids = wp_json_encode( self::remap_ids( $dec, 'groups' ) );
				}
			}
			$new = self::insert( $dst, [
				'template_id'     => self::map_get( 'templates', (int) $c['template_id'] ) ?: 0,
				'group_id'        => $c['group_id'] ? self::map_get( 'groups', (int) $c['group_id'] ) : null,
				'group_ids'       => $group_ids,
				'subject'         => (string) $c['subject'],
				'sender_name'     => (string) $c['sender_name'],
				'sender_email'    => (string) $c['sender_email'],
				'content_html'    => $c['content_html'],
				'content_json'    => $c['content_json'],
				'scheduled_at'    => $c['scheduled_at'],
				'attachments'     => $c['attachments'],
				'sent_at'         => $c['sent_at'],
				'status'          => $status,
				'recipient_count' => (int) $c['recipient_count'],
				'created_at'      => $c['created_at'] ?: current_time( 'mysql' ),
			] );
			if ( $new ) { self::map_put( 'campaigns', $old, $new ); $res['migrated']++; }
		}
		return $res;
	}

	private static function migrate_mail_log(): array {
		global $wpdb;
		$src = self::p() . 'av_mail_log';
		$dst = self::p() . 'oknl_mail_log';
		$res = [ 'migrated' => 0, 'linked' => 0, 'skipped' => 0 ];
		foreach ( $wpdb->get_results( "SELECT * FROM {$src} ORDER BY id", ARRAY_A ) as $l ) {
			$old = (int) $l['id'];
			if ( self::map_get( 'mail_log', $old ) ) { $res['skipped']++; continue; }
			$status = in_array( $l['status'], [ 'queued', 'sending' ], true ) ? 'cancelled' : (string) $l['status'];
			$new = self::insert( $dst, [
				'campaign_id'     => $l['campaign_id'] ? self::map_get( 'campaigns', (int) $l['campaign_id'] ) : null,
				'template_id'     => $l['template_id'] ? self::map_get( 'templates', (int) $l['template_id'] ) : null,
				'submission_id'   => $l['submission_id'],
				'recipient_email' => (string) $l['recipient_email'],
				'subject'         => (string) $l['subject'],
				'sender_name'     => (string) $l['sender_name'],
				'sender_email'    => (string) $l['sender_email'],
				'status'          => $status,
				'error_message'   => $l['error_message'],
				'created_at'      => $l['created_at'] ?: current_time( 'mysql' ),
				'sent_at'         => $l['sent_at'],
				'opened_at'       => $l['opened_at'],
				'open_count'      => (int) $l['open_count'],
				'clicked_at'      => $l['clicked_at'],
				'click_count'     => (int) $l['click_count'],
				'bounced_at'      => $l['bounced_at'],
			] );
			if ( $new ) { self::map_put( 'mail_log', $old, $new ); $res['migrated']++; }
		}
		return $res;
	}

	private static function migrate_clicks(): array {
		global $wpdb;
		$src = self::p() . 'av_mail_clicks';
		$dst = self::p() . 'oknl_mail_clicks';
		$res = [ 'migrated' => 0, 'linked' => 0, 'skipped' => 0 ];
		foreach ( $wpdb->get_results( "SELECT * FROM {$src} ORDER BY id", ARRAY_A ) as $c ) {
			$old = (int) $c['id'];
			if ( self::map_get( 'mail_clicks', $old ) ) { $res['skipped']++; continue; }
			$log = self::map_get( 'mail_log', (int) $c['log_id'] );
			if ( ! $log ) { continue; }
			$new = self::insert( $dst, [
				'log_id'     => $log,
				'url'        => (string) $c['url'],
				'clicked_at' => $c['clicked_at'] ?: current_time( 'mysql' ),
			] );
			if ( $new ) { self::map_put( 'mail_clicks', $old, $new ); $res['migrated']++; }
		}
		return $res;
	}
}
