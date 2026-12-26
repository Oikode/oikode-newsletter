<?php
/**
 * Abonnenten-Fachlogik: Upsert, Double-Opt-In, Abmeldung.
 */

namespace Oikode\Newsletter\Domain;

use Oikode\Newsletter\Storage\SubscriberRepository;

defined( 'ABSPATH' ) || exit;

final class Subscriber {

	/**
	 * Anlegen oder updaten; Identität = E-Mail + Vor-/Nachname.
	 * Aufrufe ohne Namen greifen auf den bestehenden Eintrag der Adresse zurück.
	 */
	public static function upsert( array $data ): int {
		$email      = sanitize_email( $data['email'] ?? '' );
		$first_name = sanitize_text_field( $data['first_name'] ?? '' );
		$last_name  = sanitize_text_field( $data['last_name'] ?? '' );

		$existing = SubscriberRepository::find_by_identity( $email, $first_name, $last_name );
		if ( ! $existing && '' === $first_name && '' === $last_name ) {
			$existing = SubscriberRepository::find_by_email( $email );
		}

		if ( $existing ) {
			$update = [];
			if ( '' !== $first_name && '' === $existing->first_name ) {
				$update['first_name'] = $first_name;
			}
			if ( '' !== $last_name && '' === $existing->last_name ) {
				$update['last_name'] = $last_name;
			}
			if ( $update ) {
				$update['id'] = $existing->id;
				SubscriberRepository::save( $update );
			}
			return (int) $existing->id;
		}

		return SubscriberRepository::save( [
			'email'      => $email,
			'first_name' => $first_name,
			'last_name'  => $last_name,
			'status'     => 'pending',
			'token'      => bin2hex( random_bytes( 32 ) ),
			'source'     => sanitize_key( $data['source'] ?? 'manual' ),
			'created_at' => current_time( 'mysql' ),
		] );
	}

	/** Double-Opt-In bestätigen. */
	public static function confirm_by_token( string $token ): bool {
		$sub = SubscriberRepository::find_by_token( $token );
		if ( ! $sub || 'pending' !== $sub->status ) {
			return false;
		}
		return (bool) SubscriberRepository::save( [
			'id'           => (int) $sub->id,
			'status'       => 'active',
			'confirmed_at' => current_time( 'mysql' ),
		] );
	}

	/** Abmeldung per Token (Token rotiert, damit alte Links ungültig werden). */
	public static function unsubscribe_by_token( string $token ): bool {
		$sub = SubscriberRepository::find_by_token( $token );
		if ( ! $sub ) {
			return false;
		}
		return (bool) SubscriberRepository::save( [
			'id'     => (int) $sub->id,
			'status' => 'unsubscribed',
			'token'  => bin2hex( random_bytes( 32 ) ),
		] );
	}

	public static function status_label( string $status ): string {
		$map = [
			'active'       => __( 'Active', 'oikode-newsletter' ),
			'pending'      => __( 'Pending', 'oikode-newsletter' ),
			'unsubscribed' => __( 'Unsubscribed', 'oikode-newsletter' ),
			'bounced'      => __( 'Bounced', 'oikode-newsletter' ),
		];
		return $map[ $status ] ?? esc_html( $status );
	}
}
