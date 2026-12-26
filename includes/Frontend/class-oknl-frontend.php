<?php
/**
 * Frontend: [oknl_subscribe] + [oknl_unsubscribe] (Double-Opt-in-Flow).
 */

namespace Oikode\Newsletter\Frontend;

use Oikode\Newsletter\Domain\Subscriber;
use Oikode\Newsletter\Mail\Mailer;
use Oikode\Newsletter\Settings;
use Oikode\Newsletter\Storage\GroupRepository;
use Oikode\Newsletter\Storage\SubscriberRepository;
use Throwable;

defined( 'ABSPATH' ) || exit;

final class Frontend {

	private static bool $styles_printed = false;

	public static function register(): void {
		add_shortcode( 'oknl_subscribe', [ self::class, 'subscribe_shortcode' ] );
		add_shortcode( 'oknl_unsubscribe', [ self::class, 'unsubscribe_shortcode' ] );
	}

	/**
	 * Auf den Plugin-Container begrenztes CSS für An-/Abmeldeformulare.
	 */
	private static function styles(): string {
		if ( self::$styles_printed ) {
			return '';
		}
		self::$styles_printed = true;
		return '<style>
.oknl-subscribe,.oknl-unsubscribe{--oknl-primary:#3b82f6;--oknl-border:#d1d5db;--oknl-radius:8px;font-size:16px;line-height:1.5}
.oknl-subscribe-title,.oknl-unsubscribe-title{margin:0 0 12px;font-size:1.5em}
.oknl-subscribe .oknl-field,.oknl-unsubscribe .oknl-field{margin:0 0 14px}
.oknl-subscribe label:not(.oknl-check),.oknl-unsubscribe label:not(.oknl-check){display:block;margin:0 0 4px;font-weight:600}
.oknl-subscribe input[type=email],.oknl-subscribe input[type=text],.oknl-unsubscribe input[type=email]{
  width:100%;max-width:480px;box-sizing:border-box;padding:10px 12px;border:1px solid var(--oknl-border);
  border-radius:var(--oknl-radius);font-size:1rem;background:#fff}
.oknl-subscribe input:focus,.oknl-unsubscribe input:focus{outline:2px solid var(--oknl-primary);outline-offset:1px;border-color:var(--oknl-primary)}
.oknl-subscribe .oknl-check{display:flex;align-items:flex-start;gap:8px;font-weight:400;cursor:pointer}
.oknl-subscribe .oknl-check input[type=checkbox]{margin-top:4px;transform:scale(1.15)}
.oknl-subscribe button,.oknl-unsubscribe button{
  display:inline-block;padding:11px 22px;border:0;border-radius:var(--oknl-radius);cursor:pointer;
  background:var(--oknl-primary);color:#fff;font-size:1rem;font-weight:600;line-height:1.2}
.oknl-subscribe button:hover,.oknl-unsubscribe button:hover{filter:brightness(.9)}
.oknl-subscribe button:focus-visible,.oknl-unsubscribe button:focus-visible{outline:3px solid #93c5fd;outline-offset:2px}
.oknl-subscribe fieldset{border:1px solid var(--oknl-border);border-radius:var(--oknl-radius);padding:10px 14px;max-width:480px}
.oknl-subscribe fieldset .oknl-check{display:inline-flex;margin:4px 18px 4px 0}
.oknl-message{padding:10px 14px;border-radius:var(--oknl-radius);max-width:520px}
.oknl-message-success{background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46}
.oknl-message-error{background:#fef2f2;border:1px solid #fecaca;color:#991b1b}
.oknl-subscribe .oknl-field-inline{display:flex;gap:8px;max-width:480px}
.oknl-subscribe .oknl-field-inline input[type=email]{flex:1;min-width:0}
.oknl-subscribe .oknl-sr-only{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}
@media (max-width:520px){.oknl-subscribe .oknl-field-inline{flex-direction:column}}
</style>';
	}

	/** Basis-URL für den Bestätigungslink: Anmelde-Seite falls konfiguriert. */
	private static function subscribe_base_url(): string {
		$page_id = (int) get_option( 'oknl_subscribe_page', 0 );
		$url     = $page_id ? get_permalink( $page_id ) : '';
		return $url ? $url : home_url( '/' );
	}

	/**
	 * Nach erfolgreicher Doi-Bestätigung ausstehende Gruppen der
	 * Standard-Anmeldeseite zuordnen. Option-Key: oknl_page_groups_{token}
	 */
	public static function apply_pending_groups( string $token ): void {
		$key     = 'oknl_page_groups_' . $token;
		$pending = get_option( $key, [] );
		if ( empty( $pending['groups'] ) || ( $pending['expires_at'] ?? 0 ) < time() ) {
			delete_option( $key );
			return;
		}
		$subscriber = SubscriberRepository::find_by_token( $token );
		if ( $subscriber ) {
			foreach ( (array) $pending['groups'] as $group_id ) {
				SubscriberRepository::add_to_group( (int) $subscriber->id, (int) $group_id );
			}
		}
		delete_option( $key );
	}

	/* ── [oknl_subscribe] ──────────────────────────────────────────────── */

	public static function subscribe_shortcode( $atts = [] ): string {
		$atts = shortcode_atts( [
			'title'  => __( 'Subscribe to the newsletter', 'oikode-newsletter' ),
			'layout' => 'standard', // 'standard' | 'compact'
			'group'  => '',         // feste Gruppen-ID(s), kommagetrennt
		], $atts );
		$compact  = 'compact' === $atts['layout'];
		$groups   = GroupRepository::list( true );
		$messages = [];

		// Ist in den Einstellungen ein oikode-forms-Formular gewählt,
		// übernimmt dieses das Anmeldeformular.
		$okf_form = ! $compact ? self::okf_form_html( 'oknl_subscribe_form' ) : '';

		$fixed_groups = [];
		if ( '' !== $atts['group'] ) {
			$valid        = array_map( static function ( $g ) { return (int) $g->id; }, $groups );
			$fixed_groups = array_values( array_intersect(
				array_map( 'absint', explode( ',', $atts['group'] ) ), $valid
			) );
		}

		if ( isset( $_GET['oknl_confirmed'] ) ) {
			$messages[] = '1' === $_GET['oknl_confirmed']
				? [ 'success', __( 'Your newsletter subscription has been confirmed. Thank you!', 'oikode-newsletter' ) ]
				: [ 'error',   __( 'The confirmation link is invalid or has already been used.', 'oikode-newsletter' ) ];
		}

		if ( isset( $_POST['oknl_subscribe_submit'] ) ) {
			$messages = array_merge( $messages, self::handle_subscribe_post( $groups, $fixed_groups ) );
		}

		$html  = self::styles();
		$html .= '<div class="oknl-subscribe' . ( $compact ? ' oknl-subscribe-compact' : '' ) . '">';
		if ( '' !== $atts['title'] ) {
			$html .= '<h2 class="oknl-subscribe-title">' . esc_html( $atts['title'] ) . '</h2>';
		}
		foreach ( $messages as [ $type, $text ] ) {
			$html .= '<p class="oknl-message oknl-message-' . esc_attr( $type ) . '">' . esc_html( $text ) . '</p>';
		}

		// Nach Doi-Bestätigung nur die Meldung zeigen, ohne Formular.
		if ( isset( $_GET['oknl_confirmed'] ) ) {
			$html .= '<p><a href="' . esc_url( remove_query_arg( 'oknl_confirmed' ) ) . '">'
				. esc_html__( 'Subscribe another address', 'oikode-newsletter' ) . '</a></p></div>';
			return $html;
		}

		if ( $okf_form ) {
			return $html . $okf_form . '</div>';
		}

		$html .= '<form method="post" class="oknl-subscribe-form">';
		$html .= wp_nonce_field( 'oknl_subscribe', 'oknl_nonce', true, false );
		foreach ( $fixed_groups as $gid ) {
			$html .= '<input type="hidden" name="oknl_fixed_groups[]" value="' . esc_attr( $gid ) . '">';
		}

		if ( $compact ) {
			$html .= '<p class="oknl-field oknl-field-inline">'
				. '<label for="oknl-email" class="oknl-sr-only">' . esc_html__( 'Email address', 'oikode-newsletter' ) . '</label>'
				. '<input type="email" id="oknl-email" name="oknl_email" required placeholder="'
				. esc_attr__( 'Email address', 'oikode-newsletter' ) . '">'
				. '<button type="submit" name="oknl_subscribe_submit" value="1">'
				. esc_html__( 'Subscribe', 'oikode-newsletter' ) . '</button></p>';
		} else {
			$html .= '<p class="oknl-field"><label for="oknl-email">' . esc_html__( 'Email address', 'oikode-newsletter' ) . ' *</label>'
				. '<input type="email" id="oknl-email" name="oknl_email" required></p>';
			$html .= '<p class="oknl-field"><label for="oknl-first-name">' . esc_html__( 'First name', 'oikode-newsletter' ) . '</label>'
				. '<input type="text" id="oknl-first-name" name="oknl_first_name"></p>';
			$html .= '<p class="oknl-field"><label for="oknl-last-name">' . esc_html__( 'Last name', 'oikode-newsletter' ) . '</label>'
				. '<input type="text" id="oknl-last-name" name="oknl_last_name"></p>';
		}

		if ( empty( $fixed_groups ) && ! empty( $groups ) ) {
			$html .= '<fieldset class="oknl-field"><legend>' . esc_html__( 'Lists', 'oikode-newsletter' ) . '</legend>';
			foreach ( $groups as $group ) {
				$html .= '<label class="oknl-check"><input type="checkbox" name="oknl_groups[]" value="'
					. esc_attr( $group->id ) . '"> ' . esc_html( $group->name ) . '</label>';
			}
			$html .= '</fieldset>';
		}

		$html .= '<p class="oknl-field"><label class="oknl-check"><input type="checkbox" name="oknl_consent" value="1" required> '
			. esc_html__( 'I would like to subscribe to the newsletter. The subscription can be revoked at any time.', 'oikode-newsletter' )
			. '</label></p>';
		if ( ! $compact ) {
			$html .= '<p class="oknl-field"><button type="submit" name="oknl_subscribe_submit" value="1">'
				. esc_html__( 'Subscribe', 'oikode-newsletter' ) . '</button></p>';
		}
		$html .= '</form></div>';

		return $html;
	}

	private static function handle_subscribe_post( array $groups, array $fixed_groups = [] ): array {
		if ( empty( $_POST['oknl_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['oknl_nonce'] ) ), 'oknl_subscribe' ) ) {
			return [ [ 'error', __( 'Invalid request. Please reload the page and try again.', 'oikode-newsletter' ) ] ];
		}

		$email      = sanitize_email( wp_unslash( $_POST['oknl_email'] ?? '' ) );
		$first_name = sanitize_text_field( wp_unslash( $_POST['oknl_first_name'] ?? '' ) );
		$last_name  = sanitize_text_field( wp_unslash( $_POST['oknl_last_name'] ?? '' ) );
		$consent    = ! empty( $_POST['oknl_consent'] );
		$chosen     = array_map( 'absint', (array) ( $_POST['oknl_groups'] ?? [] ) );

		if ( ! $consent ) {
			return [ [ 'error', __( 'Please confirm the consent to receive the newsletter.', 'oikode-newsletter' ) ] ];
		}
		if ( ! is_email( $email ) ) {
			return [ [ 'error', __( 'Please enter a valid email address.', 'oikode-newsletter' ) ] ];
		}

		$valid_ids = array_map( static function ( $g ) { return (int) $g->id; }, $groups );
		$chosen    = $fixed_groups
			? array_values( array_intersect( $fixed_groups, $valid_ids ) )
			: array_values( array_intersect( $chosen, $valid_ids ) );

		$subscriber_id = Subscriber::upsert( [
			'email'      => $email,
			'first_name' => $first_name,
			'last_name'  => $last_name,
		] );
		$subscriber = $subscriber_id ? SubscriberRepository::get( $subscriber_id ) : null;
		if ( ! $subscriber || 'bounced' === $subscriber->status ) {
			return [ [ 'error', __( 'The subscription could not be processed. Please try again later.', 'oikode-newsletter' ) ] ];
		}

		$doi_enabled = '1' === (string) Settings::get( 'doi_enabled' );

		if ( 'active' === $subscriber->status ) {
			foreach ( $chosen as $group_id ) {
				SubscriberRepository::add_to_group( $subscriber_id, $group_id );
			}
			return [ [ 'success', __( 'Your subscription has been updated.', 'oikode-newsletter' ) ] ];
		}

		if ( ! $doi_enabled ) {
			SubscriberRepository::save( [ 'id' => $subscriber_id, 'status' => 'active' ] );
			foreach ( $chosen as $group_id ) {
				SubscriberRepository::add_to_group( $subscriber_id, $group_id );
			}
			return [ [ 'success', __( 'Thank you for subscribing!', 'oikode-newsletter' ) ] ];
		}

		if ( 'pending' !== $subscriber->status ) {
			SubscriberRepository::save( [ 'id' => $subscriber_id, 'status' => 'pending' ] );
		}
		update_option( 'oknl_page_groups_' . $subscriber->token, [
			'groups'     => $chosen,
			'expires_at' => time() + 48 * HOUR_IN_SECONDS,
		], false );

		$sent = self::send_optin_mail( $email, $subscriber->token );
		return [ $sent
			? [ 'success', __( 'Please check your inbox: we sent you an email with a confirmation link.', 'oikode-newsletter' ) ]
			: [ 'error',   __( 'The confirmation email could not be sent. Please try again later.', 'oikode-newsletter' ) ] ];
	}

	private static function send_optin_mail( string $email, string $token ): bool {
		$url  = add_query_arg( [ 'oknl_action' => 'confirm', 'oknl_token' => $token ], self::subscribe_base_url() );
		$body = '<p>' . esc_html__( 'Please confirm your newsletter subscription via the following link. The link is valid for 48 hours.', 'oikode-newsletter' ) . '</p>'
			. '<p><a href="' . esc_url( $url ) . '">' . esc_html__( 'Confirm newsletter subscription', 'oikode-newsletter' ) . '</a></p>'
			. '<p>' . esc_html__( 'If you did not request this subscription, please ignore this message.', 'oikode-newsletter' ) . '</p>';
		try {
			return Mailer::send_mail(
				$email,
				__( 'Please confirm your newsletter subscription', 'oikode-newsletter' ),
				$body,
				[ 'Content-Type: text/html; charset=UTF-8' ]
			);
		} catch ( Throwable $error ) {
			return false;
		}
	}

	/* ── [oknl_unsubscribe] ────────────────────────────────────────────── */

	public static function unsubscribe_shortcode( $atts = [] ): string {
		$atts     = shortcode_atts( [ 'title' => __( 'Unsubscribe from the newsletter', 'oikode-newsletter' ) ], $atts );
		$messages = [];

		if ( isset( $_GET['oknl_unsubscribed'] ) ) {
			$messages[] = '1' === $_GET['oknl_unsubscribed']
				? [ 'success', __( 'You have been unsubscribed from the newsletter.', 'oikode-newsletter' ) ]
				: [ 'error',   __( 'The unsubscribe link is invalid or has already been used.', 'oikode-newsletter' ) ];
		}
		if ( isset( $_GET['oknl_confirmed'] ) && '1' === $_GET['oknl_confirmed'] ) {
			$messages[] = [ 'success', __( 'Your newsletter subscription has been confirmed.', 'oikode-newsletter' ) ];
		}

		$okf_form = self::okf_form_html( 'oknl_unsubscribe_form' );

		if ( ! $okf_form && isset( $_POST['oknl_unsubscribe_submit'] ) ) {
			$messages = array_merge( $messages, self::handle_unsubscribe_post() );
		}

		$subscribe_url = '';
		$page_id       = (int) get_option( 'oknl_subscribe_page', 0 );
		if ( $page_id ) {
			$subscribe_url = (string) get_permalink( $page_id );
		}

		$html  = self::styles();
		$html .= '<div class="oknl-unsubscribe">';
		if ( '' !== $atts['title'] ) {
			$html .= '<h2 class="oknl-unsubscribe-title">' . esc_html( $atts['title'] ) . '</h2>';
		}
		foreach ( $messages as [ $type, $text ] ) {
			$html .= '<p class="oknl-message oknl-message-' . esc_attr( $type ) . '">' . esc_html( $text ) . '</p>';
		}

		// Nach Abmeldung nur die Meldung zeigen, ohne Formular.
		if ( isset( $_GET['oknl_unsubscribed'] ) ) {
			if ( '' !== $subscribe_url ) {
				$html .= '<p><a href="' . esc_url( $subscribe_url ) . '">' . esc_html__( 'Subscribe to the newsletter', 'oikode-newsletter' ) . '</a></p>';
			}
			return $html . '</div>';
		}

		if ( $okf_form ) {
			return $html . $okf_form . '</div>';
		}

		$html .= '<p>' . esc_html__( 'The fastest way: use the unsubscribe link at the end of a newsletter. Alternatively, you can request an unsubscribe email here.', 'oikode-newsletter' ) . '</p>';
		$html .= '<form method="post" class="oknl-unsubscribe-form">';
		$html .= wp_nonce_field( 'oknl_unsubscribe', 'oknl_nonce', true, false );
		$html .= '<p class="oknl-field"><label for="oknl-unsub-email">' . esc_html__( 'Email address', 'oikode-newsletter' ) . ' *</label>'
			. '<input type="email" id="oknl-unsub-email" name="oknl_email" required></p>';
		$html .= '<p class="oknl-field"><button type="submit" name="oknl_unsubscribe_submit" value="1">'
			. esc_html__( 'Request unsubscribe link', 'oikode-newsletter' ) . '</button></p>';
		$html .= '</form>';
		if ( '' !== $subscribe_url ) {
			$html .= '<p><a href="' . esc_url( $subscribe_url ) . '">' . esc_html__( 'Subscribe to the newsletter', 'oikode-newsletter' ) . '</a></p>';
		}
		$html .= '</div>';

		return $html;
	}

	/**
	 * Rendert das in den Einstellungen gewählte oikode-forms-Formular,
	 * falls das Plugin aktiv und der Shortcode registriert ist.
	 */
	private static function okf_form_html( string $option ): string {
		$form_id = (int) get_option( $option, 0 );
		if ( ! $form_id || ! shortcode_exists( 'okf_form' ) ) {
			return '';
		}
		return do_shortcode( '[okf_form id="' . $form_id . '"]' );
	}

	private static function handle_unsubscribe_post(): array {
		if ( empty( $_POST['oknl_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['oknl_nonce'] ) ), 'oknl_unsubscribe' ) ) {
			return [ [ 'error', __( 'Invalid request. Please reload the page and try again.', 'oikode-newsletter' ) ] ];
		}
		$email      = sanitize_email( wp_unslash( $_POST['oknl_email'] ?? '' ) );
		$subscriber = $email ? SubscriberRepository::find_by_email( $email ) : null;

		// Neutrale Antwort ohne Rückschluss auf vorhandene Adressen
		$neutral = [ 'success', __( 'If this address is subscribed, you will receive an email with an unsubscribe link shortly.', 'oikode-newsletter' ) ];

		if ( ! $subscriber || in_array( $subscriber->status, [ 'unsubscribed', 'bounced' ], true ) ) {
			return [ $neutral ];
		}

		$page_id = (int) get_option( 'oknl_unsubscribe_page', 0 );
		$base    = $page_id ? get_permalink( $page_id ) : home_url( '/' );
		$url     = add_query_arg( [ 'oknl_action' => 'unsubscribe', 'oknl_token' => $subscriber->token ], $base );
		$body    = '<p>' . esc_html__( 'You requested to unsubscribe from the newsletter. Click the following link to complete the unsubscribe.', 'oikode-newsletter' ) . '</p>'
			. '<p><a href="' . esc_url( $url ) . '">' . esc_html__( 'Unsubscribe from newsletter', 'oikode-newsletter' ) . '</a></p>'
			. '<p>' . esc_html__( 'If you did not request this, please ignore this message.', 'oikode-newsletter' ) . '</p>';
		try {
			Mailer::send_mail(
				$email,
				__( 'Confirm newsletter unsubscribe', 'oikode-newsletter' ),
				$body,
				[ 'Content-Type: text/html; charset=UTF-8' ]
			);
		} catch ( Throwable $error ) {
			// Neutrale Antwort bleibt bestehen
		}
		return [ $neutral ];
	}
}
