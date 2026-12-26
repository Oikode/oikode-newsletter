<?php
/**
 * Zentrale Einstellungen (Option oknl_settings).
 */

namespace Oikode\Newsletter;

defined( 'ABSPATH' ) || exit;

final class Settings {

	const OPTION = 'oknl_settings';

	const DEFAULTS = [
		// Mail
		'mail_transport'   => 'wordpress',   // wordpress|smtp
		'mail_from_name'   => '',
		'mail_from_email'  => '',
		'mail_reply_to'    => '',
		'smtp_host'        => '',
		'smtp_port'        => 587,
		'smtp_user'        => '',
		'smtp_pass'        => '',
		'smtp_secure'      => 'tls',          // tls|ssl|none
		// Versand-Queue
		'cron_interval'    => 5,              // Minuten
		'cron_batch_size'  => 20,
		// Anmeldung
		'doi_enabled'      => 1,
		// Tracking
		'tracking_enabled' => 1,
		// Bounce
		'bounce_enabled'   => 0,
		'bounce_host'      => '',
		'bounce_port'      => 993,
		'bounce_user'      => '',
		'bounce_pass'      => '',
		'bounce_mailbox'   => 'INBOX',
		'bounce_secure'    => 'ssl',          // ssl|tls|none
		'bounce_delete'    => 1,
		// Deinstallation
		'delete_data'      => 0,
	];

	public static function get( string $key = null ) {
		$opts = wp_parse_args( get_option( self::OPTION, [] ), self::DEFAULTS );
		if ( null === $key ) {
			return $opts;
		}
		return $opts[ $key ] ?? ( self::DEFAULTS[ $key ] ?? null );
	}

	public static function save( array $in ): void {
		$in  = array_merge( self::get(), $in );
		$out = [
			'mail_transport'  => in_array( $in['mail_transport'], [ 'wordpress', 'smtp' ], true ) ? $in['mail_transport'] : 'wordpress',
			'mail_from_name'  => sanitize_text_field( $in['mail_from_name'] ?? '' ),
			'mail_from_email' => sanitize_email( $in['mail_from_email'] ?? '' ),
			'mail_reply_to'   => sanitize_email( $in['mail_reply_to'] ?? '' ),
			'smtp_host'       => sanitize_text_field( $in['smtp_host'] ?? '' ),
			'smtp_port'       => absint( $in['smtp_port'] ?? 587 ),
			'smtp_user'       => sanitize_text_field( $in['smtp_user'] ?? '' ),
			'smtp_pass'       => (string) ( $in['smtp_pass'] ?? '' ),
			'smtp_secure'     => in_array( $in['smtp_secure'], [ 'tls', 'ssl', 'none' ], true ) ? $in['smtp_secure'] : 'tls',
			'cron_interval'   => max( 1, min( 60, absint( $in['cron_interval'] ?? 5 ) ) ),
			'cron_batch_size' => max( 1, min( 500, absint( $in['cron_batch_size'] ?? 20 ) ) ),
			'doi_enabled'     => ! empty( $in['doi_enabled'] ) ? 1 : 0,
			'tracking_enabled' => ! empty( $in['tracking_enabled'] ) ? 1 : 0,
			'bounce_enabled'  => ! empty( $in['bounce_enabled'] ) ? 1 : 0,
			'bounce_host'     => sanitize_text_field( $in['bounce_host'] ?? '' ),
			'bounce_port'     => absint( $in['bounce_port'] ?? 993 ),
			'bounce_user'     => sanitize_text_field( $in['bounce_user'] ?? '' ),
			'bounce_pass'     => (string) ( $in['bounce_pass'] ?? '' ),
			'bounce_mailbox'  => sanitize_text_field( $in['bounce_mailbox'] ?? 'INBOX' ) ?: 'INBOX',
			'bounce_secure'   => in_array( $in['bounce_secure'], [ 'ssl', 'tls', 'none' ], true ) ? $in['bounce_secure'] : 'ssl',
			'bounce_delete'   => ! empty( $in['bounce_delete'] ) ? 1 : 0,
			'delete_data'     => ! empty( $in['delete_data'] ) ? 1 : 0,
		];
		update_option( self::OPTION, $out );
	}
}
