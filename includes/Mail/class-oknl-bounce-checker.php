<?php
/**
 * Bounce-Postfach-Auswertung per IMAP (Socket-Client, keine PHP-IMAP-
 * Extension nötig). Holt ungelesene Mails, erkennt Unzustellbarkeits-
 * meldungen (DSN / MAILER-DAEMON) und meldet sie an Mailer::record_bounce().
 */

namespace Oikode\Newsletter\Mail;

use Oikode\Newsletter\Settings;
use RuntimeException;
use Throwable;

defined( 'ABSPATH' ) || exit;

final class BounceChecker {

	/**
	 * Cron-/manueller Einstieg: Postfach prüfen wenn konfiguriert.
	 *
	 * @return array [ 'checked' => int, 'bounces' => int, 'error' => string ]
	 */
	public static function run(): array {
		$result = [ 'checked' => 0, 'bounces' => 0, 'error' => '' ];
		if ( '1' !== (string) Settings::get( 'bounce_enabled' ) ) {
			$result['error'] = 'disabled';
			return $result;
		}
		$host = trim( (string) Settings::get( 'bounce_host' ) );
		$user = trim( (string) Settings::get( 'bounce_user' ) );
		if ( '' === $host || '' === $user ) {
			$result['error'] = 'not_configured';
			return $result;
		}
		try {
			$mails = self::fetch_bounces();
		} catch ( Throwable $e ) {
			$result['error'] = $e->getMessage();
			update_option( 'oknl_bounce_last_check', [
				'time'    => current_time( 'mysql' ),
				'checked' => 0,
				'bounces' => 0,
				'error'   => $e->getMessage(),
			], false );
			return $result;
		}

		foreach ( $mails as $mail ) {
			$result['checked']++;
			if ( Mailer::record_bounce( $mail['email'], $mail['reason'] ) ) {
				$result['bounces']++;
			}
		}
		update_option( 'oknl_bounce_last_check', [
			'time'    => current_time( 'mysql' ),
			'checked' => $result['checked'],
			'bounces' => $result['bounces'],
			'error'   => '',
		], false );
		return $result;
	}

	/**
	 * Ungelesene Bounce-Mails abrufen und als [email, reason] zurückgeben.
	 *
	 * @return array Liste von [ 'email' => string, 'reason' => string ]
	 */
	private static function fetch_bounces(): array {
		$port       = (int) Settings::get( 'bounce_port' ) ?: 993;
		$encryption = (string) Settings::get( 'bounce_secure' ); // ssl | tls | none
		$host       = trim( (string) Settings::get( 'bounce_host' ) );
		$user       = trim( (string) Settings::get( 'bounce_user' ) );
		$pass       = (string) Settings::get( 'bounce_pass' );
		$folder     = trim( (string) Settings::get( 'bounce_mailbox' ) ) ?: 'INBOX';
		$delete     = '1' === (string) Settings::get( 'bounce_delete' );

		$transport = 'ssl' === $encryption ? 'ssl' : 'tcp';
		$fp        = @fsockopen( $transport . '://' . $host, $port, $errno, $errstr, 15 );
		if ( ! $fp ) {
			throw new RuntimeException( "IMAP connection failed: {$errstr} ({$errno})" );
		}
		stream_set_timeout( $fp, 15 );

		try {
			self::imap_greeting( $fp );
			if ( 'tls' === $encryption ) {
				self::imap_command( $fp, 'STARTTLS' );
				if ( ! stream_socket_enable_crypto( $fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT ) ) {
					throw new RuntimeException( 'STARTTLS negotiation failed.' );
				}
			}
			self::imap_command( $fp, sprintf( 'LOGIN "%s" "%s"',
				addslashes( $user ), addslashes( $pass ) ) );
			self::imap_command( $fp, 'SELECT "' . addslashes( $folder ) . '"' );

			$search = self::imap_command( $fp, 'SEARCH UNSEEN' );
			$ids    = [];
			foreach ( $search as $line ) {
				if ( preg_match( '/^\*\s+SEARCH\s+(.*)$/i', $line, $m ) ) {
					$ids = array_filter( array_map( 'intval', preg_split( '/\s+/', trim( $m[1] ) ) ) );
				}
			}

			$bounces = [];
			foreach ( $ids as $uid ) {
				$lines = self::imap_command( $fp, "FETCH {$uid} (BODY.PEEK[])", true );
				$raw   = implode( "\n", $lines );
				$found = self::parse_bounce( $raw );
				if ( $found ) {
					$bounces[] = $found;
				}
				if ( $delete ) {
					self::imap_command( $fp, "STORE {$uid} +FLAGS (\\Deleted)" );
				} else {
					self::imap_command( $fp, "STORE {$uid} +FLAGS (\\Seen)" );
				}
			}
			if ( $delete && $ids ) {
				self::imap_command( $fp, 'EXPUNGE' );
			}
			self::imap_command( $fp, 'LOGOUT' );
			fclose( $fp );
			return $bounces;
		} catch ( Throwable $e ) {
			fclose( $fp );
			throw $e;
		}
	}

	/** Server-Grußzeile lesen. */
	private static function imap_greeting( $fp ): void {
		$line = fgets( $fp );
		if ( false === $line || false === stripos( $line, 'OK' ) ) {
			throw new RuntimeException( 'No IMAP server on the other end.' );
		}
	}

	/**
	 * IMAP-Befehl senden und Antwortzeilen bis zum Tag-Ergebnis lesen.
	 * Literal-Abschnitte ({n} Bytes) werden roh mitgelesen.
	 *
	 * @return string[] Antwortzeilen (inkl. Literal-Inhalte)
	 */
	private static function imap_command( $fp, string $command, bool $raw = false ): array {
		static $seq = 0;
		$tag = 'A' . str_pad( (string) ++$seq, 4, '0', STR_PAD_LEFT );
		fwrite( $fp, $tag . ' ' . $command . "\r\n" );

		$lines  = [];
		$buffer = '';
		while ( ! feof( $fp ) ) {
			$line = fgets( $fp );
			if ( false === $line ) {
				$meta = stream_get_meta_data( $fp );
				if ( ! empty( $meta['timed_out'] ) ) {
					throw new RuntimeException( 'IMAP timeout at: ' . $command );
				}
				break;
			}
			$buffer .= $line;
			if ( preg_match( '/\{(\d+)\}\r?\n$/', $line, $m ) ) {
				$literal = '';
				$need    = (int) $m[1];
				while ( $need > 0 && ! feof( $fp ) ) {
					$chunk    = fread( $fp, $need );
					$literal .= $chunk;
					$need    -= strlen( $chunk );
				}
				$buffer .= $literal;
				continue;
			}
			if ( 0 === strpos( $line, $tag . ' ' ) ) {
				if ( ! preg_match( '/^' . preg_quote( $tag, '/' ) . '\s+OK/i', $line ) ) {
					throw new RuntimeException( 'IMAP error at "' . $command . '": ' . trim( $line ) );
				}
				break;
			}
		}
		return $raw ? [ $buffer ] : array_merge( $lines, explode( "\n", $buffer ) );
	}

	/**
	 * Rohe Mail auf Unzustellbarkeits-Merkmale prüfen und die
	 * fehlgeschlagene Empfängeradresse extrahieren.
	 *
	 * @return array|null [ 'email' => string, 'reason' => string ]
	 */
	public static function parse_bounce( string $raw ): ?array {
		$is_dsn = false !== stripos( $raw, 'multipart/report' )
			|| false !== stripos( $raw, 'message/delivery-status' )
			|| preg_match( '/^From:.*(mailer-daemon|postmaster|mail delivery)/mi', $raw )
			|| preg_match( '/^Subject:.*(delivery (status|failure)|undeliverable|unzustell|failure notice|returned mail)/mi', $raw );

		$email = null;
		if ( preg_match( '/Final-Recipient:\s*rfc822;\s*([^\s;]+)/i', $raw, $m ) ) {
			$email = $m[1];
		} elseif ( preg_match( '/X-Failed-Recipients:\s*([^\s;,]+)/i', $raw, $m ) ) {
			$email = $m[1];
		} elseif ( preg_match( '/Original-Recipient:\s*rfc822;\s*([^\s;]+)/i', $raw, $m ) ) {
			$email = $m[1];
		} elseif ( $is_dsn && preg_match( '/Diagnostic-Code:.*?([a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,})/is', $raw, $m ) ) {
			$email = $m[1];
		}
		if ( ! $email ) {
			return null;
		}
		$email = sanitize_email( trim( $email, " \t<>" ) );
		if ( ! is_email( $email ) ) {
			return null;
		}

		$reason = '';
		if ( preg_match( '/^Subject:\s*(.+)$/mi', $raw, $m ) ) {
			$reason = trim( $m[1] );
		}
		if ( preg_match( '/Diagnostic-Code:\s*(.+)$/mi', $raw, $m ) ) {
			$reason = trim( $m[1] );
		}
		return [ 'email' => $email, 'reason' => $reason ];
	}
}
