<?php
/**
 * Öffentliche API für Formular-Plugins (oikode-forms):
 * Doi-Anmeldung / Abmeldung aus Formularen heraus.
 */

namespace Oikode\Newsletter\Domain;

use Oikode\Newsletter\Mail\Mailer;
use Oikode\Newsletter\Settings;
use Oikode\Newsletter\Storage\GroupRepository;
use Oikode\Newsletter\Storage\SubscriberRepository;
use Throwable;
use WP_Error;

defined( 'ABSPATH' ) || exit;

final class FormsApi {

	const VERSION = 1;

	public static function available(): bool {
		return true;
	}

	/** Für Formulare freigegebene Gruppen (forms_enabled = 1). */
	public static function groups(): array {
		return array_values( array_map( static function ( $g ) {
			return [
				'id'            => (int) $g->id,
				'name'          => (string) $g->name,
				'forms_enabled' => true,
				'visibility'    => (string) ( $g->visibility ?? 'public' ),
			];
		}, array_filter( (array) GroupRepository::list(), [ self::class, 'group_allowed' ] ) ) );
	}

	public static function group_allowed( $group ): bool {
		return $group && 1 === (int) ( $group->forms_enabled ?? 0 );
	}

	/**
	 * Anmelde-Anfrage aus einem Formular: sendet eine Doi-Mail und
	 * legt den ausstehenden Vorgang als Option ab (bestätigt via confirm()).
	 *
	 * @param array $request email, first_name?, last_name?, group_id, consent,
	 *                       consent_text, form_id, entry_id, field_id
	 * @return true|WP_Error
	 */
	public static function request_subscription( array $request ) {
		$email    = sanitize_email( $request['email'] ?? '' );
		$group_id = absint( $request['group_id'] ?? 0 );
		$group    = $group_id ? GroupRepository::get( $group_id ) : null;
		if ( true !== ( $request['consent'] ?? false ) || ! is_email( $email ) || ! $group
			|| ! self::group_allowed( $group )
			|| empty( $request['form_id'] ) || empty( $request['entry_id'] ) || empty( $request['field_id'] )
			|| empty( $request['consent_text'] ) ) {
			return new WP_Error( 'oknl_invalid_subscription', __( 'Invalid newsletter request.', 'oikode-newsletter' ) );
		}

		$subscriber_id = Subscriber::upsert( [
			'email'      => $email,
			'first_name' => sanitize_text_field( $request['first_name'] ?? '' ),
			'last_name'  => sanitize_text_field( $request['last_name'] ?? '' ),
		] );
		$subscriber = $subscriber_id ? SubscriberRepository::get( $subscriber_id ) : null;
		if ( ! $subscriber || 'bounced' === $subscriber->status ) {
			return new WP_Error( 'oknl_subscription_failed', __( 'The newsletter request could not be processed.', 'oikode-newsletter' ) );
		}
		$request_id = hash( 'sha256', absint( $request['form_id'] ) . '|' . absint( $request['entry_id'] ) . '|' . sanitize_key( $request['field_id'] ) );
		$key        = hash( 'sha256', strtolower( $email ) . '|' . $group_id );
		$option     = 'oknl_forms_optin_' . $key;
		$existing   = get_option( $option, [] );
		if ( ( $existing['request_id'] ?? '' ) === $request_id && 'confirmed' === ( $existing['state'] ?? '' ) ) {
			return true;
		}
		if ( 'active' === $subscriber->status && in_array( $group_id, SubscriberRepository::group_ids( $subscriber_id ), true ) ) {
			return true;
		}
		$subscriber_token_hash = hash( 'sha256', $subscriber->token );
		if ( 'pending' === ( $existing['state'] ?? '' ) && ( $existing['expires_at'] ?? 0 ) > time()
			&& hash_equals( $existing['subscriber_token_hash'], $subscriber_token_hash )
			&& ( ( $existing['mail_state'] ?? '' ) !== 'failed' || ( $existing['requested_at'] ?? 0 ) > time() - 300 ) ) {
			return 'sent' === ( $existing['mail_state'] ?? '' ) ? true
				: new WP_Error( 'oknl_confirmation_pending', __( 'The newsletter confirmation could not be sent yet.', 'oikode-newsletter' ) );
		}
		if ( $existing ) {
			delete_option( $option );
		}
		$token   = bin2hex( random_bytes( 32 ) );
		$pending = [
			'state'                 => 'pending',
			'mail_state'            => 'sending',
			'subscriber_id'         => $subscriber_id,
			'subscriber_token_hash' => $subscriber_token_hash,
			'group_id'              => $group_id,
			'request_id'            => $request_id,
			'token_hash'            => hash( 'sha256', $token ),
			'requested_at'          => time(),
			'expires_at'            => time() + 48 * HOUR_IN_SECONDS,
			'consent_at'            => current_time( 'mysql' ),
			'consent_text'          => sanitize_textarea_field( $request['consent_text'] ),
			'consent_version'       => hash( 'sha256', sanitize_textarea_field( $request['consent_text'] ) ),
			'source'                => 'oikode-forms',
			'form_id'               => absint( $request['form_id'] ),
			'entry_id'              => absint( $request['entry_id'] ),
			'field_id'              => sanitize_key( $request['field_id'] ),
		];
		if ( ! add_option( $option, $pending, '', false ) ) {
			return new WP_Error( 'oknl_subscription_busy', __( 'The newsletter request is already being processed.', 'oikode-newsletter' ) );
		}
		$url  = add_query_arg( [ 'oknl_action' => 'confirm_forms', 'oknl_request' => $key, 'oknl_token' => $token ], home_url( '/' ) );
		$body = '<p>' . esc_html__( 'Please confirm your newsletter subscription via the following link. The link is valid for 48 hours.', 'oikode-newsletter' ) . '</p>'
			. '<p><a href="' . esc_url( $url ) . '">' . esc_html__( 'Confirm newsletter subscription', 'oikode-newsletter' ) . '</a></p>'
			. '<p>' . esc_html__( 'If you did not request this subscription, please ignore this message.', 'oikode-newsletter' ) . '</p>';
		try {
			$sent = Mailer::send_mail( $email, __( 'Please confirm your newsletter subscription', 'oikode-newsletter' ), $body, [ 'Content-Type: text/html; charset=UTF-8' ] );
		} catch ( Throwable $error ) {
			$sent = false;
		}
		$pending['mail_state'] = $sent ? 'sent' : 'failed';
		update_option( $option, $pending, false );
		return $sent ? true : new WP_Error( 'oknl_confirmation_failed', __( 'The newsletter confirmation could not be sent.', 'oikode-newsletter' ) );
	}

	/**
	 * Abmelde-Anfrage aus einem Formular: sendet enumerations-sicher eine
	 * E-Mail mit personenbezogenen Abmeldelinks an alle Einträge der Adresse.
	 *
	 * @return true|WP_Error
	 */
	public static function request_unsubscription( array $request ) {
		$email = sanitize_email( $request['email'] ?? '' );
		if ( true !== ( $request['consent'] ?? false ) || ! is_email( $email )
			|| empty( $request['form_id'] ) || empty( $request['entry_id'] ) || empty( $request['field_id'] )
			|| empty( $request['consent_text'] ) ) {
			return new WP_Error( 'oknl_invalid_unsubscription', __( 'Invalid newsletter request.', 'oikode-newsletter' ) );
		}

		$subscribers = array_filter( (array) SubscriberRepository::find_all_by_email( $email ), static function ( $s ) {
			return ! in_array( $s->status, [ 'unsubscribed', 'bounced' ], true );
		} );
		if ( ! $subscribers ) {
			return true; // neutral – keine Information über die Adresse preisgeben
		}

		$page_id = (int) get_option( 'oknl_unsubscribe_page', 0 );
		$base    = $page_id ? get_permalink( $page_id ) : home_url( '/' );
		$links   = '';
		foreach ( $subscribers as $sub ) {
			$url    = add_query_arg( [ 'oknl_action' => 'unsubscribe', 'oknl_token' => $sub->token ], $base );
			$name   = trim( ( $sub->first_name ?? '' ) . ' ' . ( $sub->last_name ?? '' ) );
			$label  = '' !== $name ? $name : $email;
			$links .= '<p>' . esc_html( $label ) . ': <a href="' . esc_url( $url ) . '">'
				. esc_html__( 'Unsubscribe from newsletter', 'oikode-newsletter' ) . '</a></p>';
		}
		$body = '<p>' . esc_html__( 'You requested to unsubscribe from the newsletter. Click the following link to complete the unsubscribe.', 'oikode-newsletter' ) . '</p>'
			. $links
			. '<p>' . esc_html__( 'If you did not request this, please ignore this message.', 'oikode-newsletter' ) . '</p>';

		try {
			$sent = Mailer::send_mail( $email, __( 'Confirm newsletter unsubscribe', 'oikode-newsletter' ), $body, [ 'Content-Type: text/html; charset=UTF-8' ] );
		} catch ( Throwable $error ) {
			$sent = false;
		}
		return $sent ? true : new WP_Error( 'oknl_unsubscribe_mail_failed', __( 'The unsubscribe email could not be sent.', 'oikode-newsletter' ) );
	}

	/** Doi-Bestätigung aus Formular-Link (?oknl_action=confirm_forms). */
	public static function confirm( string $key, string $token ): bool {
		if ( ! preg_match( '/^[a-f0-9]{64}$/', $key ) || ! preg_match( '/^[a-f0-9]{64}$/', $token ) ) {
			return false;
		}
		$option  = 'oknl_forms_optin_' . $key;
		$pending = get_option( $option, [] );
		if ( 'pending' !== ( $pending['state'] ?? '' ) || ( $pending['expires_at'] ?? 0 ) < time()
			|| ! hash_equals( $pending['token_hash'] ?? '', hash( 'sha256', $token ) ) ) {
			return false;
		}
		$subscriber = SubscriberRepository::get( (int) $pending['subscriber_id'] );
		if ( ! $subscriber || 'bounced' === $subscriber->status || ! self::group_allowed( GroupRepository::get( (int) $pending['group_id'] ) )
			|| ! hash_equals( $pending['subscriber_token_hash'], hash( 'sha256', $subscriber->token ) ) ) {
			return false;
		}
		SubscriberRepository::save( [ 'id' => (int) $subscriber->id, 'status' => 'active' ] );
		if ( ! SubscriberRepository::add_to_group( (int) $subscriber->id, (int) $pending['group_id'] ) ) {
			return false;
		}
		$pending['state']        = 'confirmed';
		$pending['confirmed_at'] = current_time( 'mysql' );
		unset( $pending['token_hash'] );
		update_option( $option, $pending, false );
		return true;
	}
}
