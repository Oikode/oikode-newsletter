<?php
/**
 * Mailer: Template/Block-Rendering, Versand, Queue-Verarbeitung, Tracking.
 */

namespace Oikode\Newsletter\Mail;

use Oikode\Newsletter\Domain\Subscriber;
use Oikode\Newsletter\Settings;
use Oikode\Newsletter\Storage\CampaignRepository;
use Oikode\Newsletter\Storage\MailLogRepository;
use Oikode\Newsletter\Storage\SubscriberRepository;
use Oikode\Newsletter\Storage\TemplateRepository;
use RuntimeException;
use Throwable;
use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Mailer {

	private static string $smtp_debug_output = '';
	private static string $render_link_color = '#3b82f6';
	private static int $render_content_width = 552;
	private static array $embedded_images = [];

	/**
	 * PHPMailer mit den gespeicherten SMTP-Einstellungen konfigurieren.
	 *
	 * @param \PHPMailer\PHPMailer\PHPMailer $phpmailer
	 */
	public static function configure_phpmailer( $phpmailer ): void {
		$host       = (string) Settings::get( 'smtp_host' );
		$port       = (int) Settings::get( 'smtp_port' );
		$encryption = (string) Settings::get( 'smtp_secure' );
		$user       = (string) Settings::get( 'smtp_user' );
		$pass       = (string) Settings::get( 'smtp_pass' );

		if ( '' === $host ) {
			return;
		}

		self::$smtp_debug_output = '';
		$phpmailer->SMTPDebug    = 0;
		$phpmailer->Debugoutput  = [ self::class, 'phpmailer_debug_output' ];

		$phpmailer->isSMTP();
		$phpmailer->Host        = $host;
		$phpmailer->Port        = $port;
		$phpmailer->SMTPAutoTLS = true;
		$phpmailer->Username    = '';
		$phpmailer->Password    = '';

		if ( 'ssl' === $encryption ) {
			$phpmailer->SMTPSecure = 'ssl';
		} elseif ( 'tls' === $encryption ) {
			$phpmailer->SMTPSecure = 'tls';
		} else {
			$phpmailer->SMTPSecure  = '';
			$phpmailer->SMTPAutoTLS = false;
		}

		if ( '' !== $user ) {
			$phpmailer->SMTPAuth  = true;
			$phpmailer->Username  = $user;
			$phpmailer->Password  = $pass;
		} else {
			$phpmailer->SMTPAuth = false;
		}
	}

	/* ── Block-Rendering (Builder-JSON → Mail-HTML) ─────────────────────── */

	private static function mail_font_stack(): string {
		return '-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif';
	}

	/**
	 * Rich-Text (HTML) für Mail-Clients aufbereiten: Inline-Styles in
	 * Block-Elemente injizieren, da <style>-Blöcke von vielen Clients entfernt werden.
	 */
	public static function inline_text_styles( string $html ): string {
		$html = preg_replace( '/<p(?![^>]*\bstyle\s*=)([^>]*)>/i', '<p style="margin:0 0 10px"$1>', $html );
		$html = preg_replace( '/<(ul|ol)(?![^>]*\bstyle\s*=)([^>]*)>/i', '<$1 style="margin:0 0 10px;padding-left:24px"$2>', $html );
		$html = preg_replace( '/<li(?![^>]*\bstyle\s*=)([^>]*)>/i', '<li style="margin:0 0 4px"$1>', $html );
		$html = preg_replace( '/<h([1-6])(?![^>]*\bstyle\s*=)([^>]*)>/i', '<h$1 style="margin:0 0 12px;line-height:1.3"$2>', $html );
		$html = preg_replace( '/<blockquote(?![^>]*\bstyle\s*=)([^>]*)>/i', '<blockquote style="margin:0 0 10px;padding-left:12px;border-left:3px solid #e5e7eb"$1>', $html );
		$html = preg_replace( '/<a(?![^>]*\bstyle\s*=)([^>]*)(href\s*=\s*["\'][^"\']*["\'])([^>]*)>/i', '<a style="color:' . self::$render_link_color . '"$1$2$3>', $html );
		return $html;
	}

	private static function style_color( string $v, string $default ): string {
		$v = trim( $v );
		return preg_match( '/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', $v ) ? $v : $default;
	}

	private static function style_font( string $v ): string {
		$map = [
			'system'  => self::mail_font_stack(),
			'arial'   => 'Arial,Helvetica,sans-serif',
			'verdana' => 'Verdana,Geneva,sans-serif',
			'georgia' => 'Georgia,"Times New Roman",serif',
			'courier' => '"Courier New",Courier,monospace',
		];
		return $map[ $v ] ?? $map['system'];
	}

	/**
	 * Block-Array (JSON) in fertiges Mail-HTML konvertieren.
	 * Format: {blocks:[], styles:{}} oder reines Block-Array.
	 */
	public static function blocks_to_html( string $blocks_json ): string {
		$decoded = json_decode( $blocks_json, true );
		$styles  = [];
		$blocks  = $decoded;
		if ( is_array( $decoded ) && isset( $decoded['blocks'] ) && is_array( $decoded['blocks'] ) ) {
			$blocks = $decoded['blocks'];
			$styles = is_array( $decoded['styles'] ?? null ) ? $decoded['styles'] : [];
		}
		if ( ! is_array( $blocks ) ) {
			return '';
		}

		$bg         = self::style_color( $styles['bg_color']   ?? '', '#f0f0f0' );
		$content_bg = self::style_color( $styles['content_bg'] ?? '', '#ffffff' );
		$text_color = self::style_color( $styles['text_color'] ?? '', '#374151' );
		$radius     = isset( $styles['radius'] )  ? max( 0, min( 24, (int) $styles['radius'] ) )  : 6;
		$padding    = isset( $styles['padding'] ) ? max( 0, min( 64, (int) $styles['padding'] ) ) : 24;
		$width      = isset( $styles['width'] )   ? max( 0, min( 1200, (int) $styles['width'] ) ) : 800;
		$fluid      = 0 === $width;
		if ( $fluid ) { $width = 1000; } // Referenzbreite für Bild-Pixelwerte; die Tabelle bleibt fluid.
		$font       = self::style_font( (string) ( $styles['font_family'] ?? '' ) );
		self::$render_link_color = self::style_color( $styles['link_color'] ?? '', '#3b82f6' );

		try {
			$html  = '<!DOCTYPE html><html><head><meta charset="utf-8">';
			$html .= '<meta name="viewport" content="width=device-width,initial-scale=1"></head>';
			$html .= '<body style="margin:0;padding:0;background:' . $bg . ';">';
			$html .= '<div style="background:' . $bg . ';padding:24px 0;">';
			$html .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:' . $bg . ';"><tr><td align="center">';
			self::$render_content_width = $width - 2 * $padding;
			$html .= '<table role="presentation" width="' . ( $fluid ? '100%' : $width ) . '" cellpadding="0" cellspacing="0" border="0" style="width:100%;' . ( $fluid ? '' : 'max-width:' . $width . 'px;' ) . 'background:' . $content_bg . ';border-radius:' . $radius . 'px;"><tr>';
			$html .= '<td style="padding:' . $padding . 'px;font-family:' . $font . ';font-size:14px;line-height:1.7;color:' . $text_color . ';">';

			foreach ( $blocks as $block ) {
				$html .= self::render_block_html( $block );
			}

			$html .= '</td></tr></table></td></tr></table></div></body></html>';
		} finally {
			self::$render_link_color    = '#3b82f6';
			self::$render_content_width = 552;
		}
		return $html;
	}

	/**
	 * Einen einzelnen Block als HTML rendern (serverseitig, spiegelt die JS-Logik).
	 * block_width (%) begrenzt die Blockbreite über eine zentrierte Tabelle.
	 */
	public static function render_block_html( array $block ): string {
		$html = self::render_block_inner( $block );
		$bw   = isset( $block['block_width'] ) ? (int) $block['block_width'] : 100;
		if ( $bw > 0 && $bw < 100 && '' !== $html ) {
			$html = '<table role="presentation" width="' . $bw . '%" cellpadding="0" cellspacing="0" border="0" align="center" style="width:' . $bw . '%;"><tr><td>' . $html . '</td></tr></table>';
		}
		return $html;
	}

	/** Inneres HTML eines Blocks (ohne Breiten-Wrapper). */
	private static function render_block_inner( array $block ): string {
		switch ( $block['type'] ?? '' ) {
			case 'content_area':
				return ! empty( $block['text'] )
					? '<div style="font-size:16px;line-height:1.7;">' . self::inline_text_styles( wp_kses_post( $block['text'] ) ) . '</div>'
					: '{{mail_content}}';
			case 'heading':
				$tag   = in_array( $block['level'] ?? '', [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ], true ) ? $block['level'] : 'h2';
				$align = esc_attr( $block['align'] ?? 'left' );
				$color = esc_attr( $block['color'] ?? '#1f2937' );
				$fsize = (int) ( $block['font_size'] ?? 0 ) ?: 22;
				return "<{$tag} style=\"margin:0 0 12px;font-weight:700;line-height:1.3;text-align:{$align};color:{$color};font-size:{$fsize}px;\">" . esc_html( $block['text'] ?? '' ) . "</{$tag}>";
			case 'text':
				$align = esc_attr( $block['align'] ?? 'left' );
				$color = esc_attr( $block['color'] ?? '#374151' );
				$fsize = (int) ( $block['font_size'] ?? 0 ) ?: 16;
				$txt   = (string) ( $block['text'] ?? '' );
				$inner = preg_match( '/<\w+/', $txt ) ? self::inline_text_styles( wp_kses_post( $txt ) ) : nl2br( esc_html( $txt ) );
				return "<div style=\"margin:0 0 10px;text-align:{$align};color:{$color};font-size:{$fsize}px;line-height:1.7;\">{$inner}</div>";
			case 'image':
				if ( empty( $block['url'] ) ) {
					return '';
				}
				$url       = esc_url( $block['url'] );
				$alt       = esc_attr( $block['alt'] ?? '' );
				$width_pct = max( 1, min( 100, (int) ( $block['width'] ?? 100 ) ) );
				$px        = (int) round( self::$render_content_width * $width_pct / 100 );
				$height    = max( 0, (int) ( $block['height'] ?? 0 ) );
				$radius    = max( 0, min( 40, (int) ( $block['radius'] ?? 0 ) ) );
				$fit       = in_array( $block['fit'] ?? '', [ 'cover', 'contain', 'fill' ], true ) ? $block['fit'] : '';
				$align     = in_array( $block['align'] ?? '', [ 'left', 'center', 'right' ], true ) ? $block['align'] : 'center';
				$style     = 'width:' . $px . 'px;max-width:100%;border:0;display:inline-block;'
					. ( $height ? 'height:' . $height . 'px;' : 'height:auto;' )
					. ( $height && $fit ? 'object-fit:' . $fit . ';' : '' )
					. ( $radius ? 'border-radius:' . $radius . 'px;' : '' );
				$img       = '<img src="' . $url . '" width="' . $px . '"'
					. ( $height ? ' height="' . $height . '"' : '' )
					. ' alt="' . $alt . '" style="' . $style . '">';
				if ( ! empty( $block['link'] ) ) {
					$img = '<a href="' . esc_url( $block['link'] ) . '" style="border:0;text-decoration:none;">' . $img . '</a>';
				}
				return "<div style=\"margin:0 0 12px;text-align:{$align};\">{$img}</div>";
			case 'button':
				$url    = esc_url( $block['url'] ?? '#' );
				$text   = esc_html( $block['text'] ?? 'Button' );
				$align  = esc_attr( $block['align'] ?? 'center' );
				$bg     = esc_attr( $block['bg_color'] ?? '#3b82f6' );
				$tc     = esc_attr( $block['text_color'] ?? '#ffffff' );
				$fsize  = (int) ( $block['font_size'] ?? 0 ) ?: 14;
				$radius = isset( $block['radius'] ) ? (int) $block['radius'] : 6;
				$pad_v  = isset( $block['pad_v'] ) ? (int) $block['pad_v'] : 12;
				$pad_h  = isset( $block['pad_h'] ) ? (int) $block['pad_h'] : 24;
				return "<div style=\"margin:0 0 12px;text-align:{$align};padding:8px 0;\">"
					. '<table role="presentation" cellpadding="0" cellspacing="0" border="0" '
					. ( 'center' === $align ? 'align="center"' : ( 'right' === $align ? 'align="right"' : '' ) ) . '>'
					. "<tr><td bgcolor=\"{$bg}\" style=\"background:{$bg};border-radius:{$radius}px;padding:{$pad_v}px {$pad_h}px;\">"
					. "<a href=\"{$url}\" style=\"display:inline-block;color:{$tc};font-size:{$fsize}px;font-weight:600;text-decoration:none;\">{$text}</a>"
					. '</td></tr></table></div>';
			case 'divider':
				$color = esc_attr( $block['color'] ?? '#e5e7eb' );
				return "<hr style=\"border:none;border-top:1px solid {$color};margin:8px 0;\">";
			case 'spacer':
				$h = (int) ( $block['height'] ?? 24 );
				return "<div style=\"height:{$h}px;line-height:{$h}px;font-size:0;\">&nbsp;</div>";
			case 'columns2':
				$ratio = $block['ratio'] ?? '50-50';
				$w1    = '33-67' === $ratio ? '33%' : ( '67-33' === $ratio ? '67%' : '50%' );
				$w2    = '33-67' === $ratio ? '67%' : ( '67-33' === $ratio ? '33%' : '50%' );
				// Verschachtelte Kind-Blöcke (Editor-Container); Fallback: Text-Felder col1/col2.
				$cols = $block['cols'] ?? null;
				if ( is_array( $cols ) ) {
					$render_col = static function ( $children ): string {
						$h = '';
						foreach ( (array) $children as $child ) {
							if ( is_array( $child ) ) {
								$h .= self::render_block_html( $child );
							}
						}
						return $h;
					};
					$c1 = $render_col( $cols[0] ?? [] );
					$c2 = $render_col( $cols[1] ?? [] );
				} else {
					$col = static function ( string $c ): string {
						return preg_match( '/<\w+/', $c ) ? self::inline_text_styles( wp_kses_post( $c ) ) : nl2br( esc_html( $c ) );
					};
					$c1  = $col( (string) ( $block['col1'] ?? '' ) );
					$c2  = $col( (string) ( $block['col2'] ?? '' ) );
				}
				return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 12px;"><tr>'
					. "<td width=\"{$w1}\" valign=\"top\" style=\"padding-right:6px;font-size:16px;line-height:1.7;\">{$c1}</td>"
					. "<td width=\"{$w2}\" valign=\"top\" style=\"padding-left:6px;font-size:16px;line-height:1.7;\">{$c2}</td>"
					. '</tr></table>';
			case 'social':
				$align  = in_array( $block['align'] ?? '', [ 'left', 'center', 'right' ], true ) ? $block['align'] : 'center';
				$colors = [ 'facebook' => '#1877f2', 'instagram' => '#e1306c', 'x' => '#000000',
							'youtube' => '#ff0000', 'linkedin' => '#0a66c2', 'web' => '#3b82f6' ];
				$links = '';
				foreach ( (array) ( $block['links'] ?? [] ) as $l ) {
					$href  = esc_url( $l['url'] ?? '#' );
					$icon  = $l['icon'] ?? 'none';
					$label = esc_html( $l['label'] ?? '' );
					if ( 'none' !== $icon && isset( $colors[ $icon ] ) ) {
						$links .= '<a href="' . $href . '" style="display:inline-block;background:' . esc_attr( $colors[ $icon ] )
							. ';color:#ffffff;padding:6px 12px;border-radius:999px;font-size:12px;'
							. 'font-weight:600;text-decoration:none;margin:4px 5px;">' . ( $label ?: esc_html( $icon ) ) . '</a>';
					} else {
						$links .= "<a href=\"{$href}\" style=\"display:inline-block;color:#3b82f6;font-size:12px;text-decoration:none;margin:0 5px;\">{$label}</a>";
					}
				}
				return "<div style=\"margin:0 0 12px;text-align:{$align};padding:8px 0;\">{$links}</div>";
			case 'footer':
				$align = esc_attr( $block['align'] ?? 'center' );
				$color = esc_attr( $block['color'] ?? '#6b7280' );
				$fsize = (int) ( $block['font_size'] ?? 0 ) ?: 11;
				return "<div style=\"text-align:{$align};color:{$color};font-size:{$fsize}px;line-height:1.6;padding:12px;border-top:1px solid #f3f4f6;margin-top:16px;\">"
					. self::inline_text_styles( wp_kses_post( $block['text'] ?? '' ) ) . '</div>';
			case 'dynamic':
				return esc_html( $block['placeholder'] ?? '' );
			default:
				return '';
		}
	}

	/* ── Queue ──────────────────────────────────────────────────────────── */

	/**
	 * Cron: Queue abarbeiten (Batch-Größe aus Einstellungen).
	 */
	public static function process_queue(): void {
		global $wpdb;
		$batch = max( 1, (int) Settings::get( 'cron_batch_size' ) );
		$items = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT m.* FROM {$wpdb->prefix}oknl_mail_log m
				 LEFT JOIN {$wpdb->prefix}oknl_campaigns c ON c.id = m.campaign_id
				 WHERE m.status = 'queued' AND (c.id IS NULL OR c.status NOT IN ('preparing', 'scheduled', 'draft'))
				 ORDER BY m.created_at ASC, m.id ASC LIMIT %d",
				$batch
			)
		);

		$sender_name  = sanitize_text_field( Settings::get( 'mail_from_name' ) ?: get_bloginfo( 'name' ) );
		$sender_name  = preg_replace( "/[\r\n]+/", ' ', $sender_name );
		$sender_email = sanitize_email( Settings::get( 'mail_from_email' ) ?: get_option( 'admin_email' ) );
		if ( ! is_email( $sender_email ) ) {
			$sender_email = sanitize_email( get_option( 'admin_email' ) );
		}

		foreach ( $items as $item ) {
			$campaign = ! empty( $item->campaign_id ) ? CampaignRepository::get( (int) $item->campaign_id ) : null;
			if ( $campaign && in_array( $campaign->status, [ 'preparing', 'scheduled', 'draft' ], true ) ) {
				continue;
			}
			if ( ! MailLogRepository::claim( (int) $item->id ) ) {
				continue;
			}
			if ( ! empty( $item->campaign_id ) && ! $campaign ) {
				MailLogRepository::update_status( $item->id, 'failed', __( 'The associated newsletter no longer exists.', 'oikode-newsletter' ) );
				continue;
			}
			$delivery_started = false;
			try {
				self::deliver_queue_item( $item, $sender_name, $sender_email, $delivery_started );
			} catch ( Throwable $error ) {
				MailLogRepository::update_status( $item->id, $delivery_started ? 'uncertain' : 'failed',
					$delivery_started
						? __( 'Delivery result unclear. Check with the mail provider before resending.', 'oikode-newsletter' )
						: __( 'Processing failed before delivery.', 'oikode-newsletter' ) );
			}
		}

		foreach ( array_unique( array_filter( array_column( $items, 'campaign_id' ) ) ) as $cid ) {
			self::refresh_campaign_status( (int) $cid );
		}
	}

	private static function deliver_queue_item( object $item, string $sender_name, string $sender_email, bool &$delivery_started ): void {
		$item_sender_name  = ! empty( $item->sender_name )  ? sanitize_text_field( $item->sender_name )  : $sender_name;
		$item_sender_name  = preg_replace( "/[\r\n]+/", ' ', $item_sender_name );
		$item_sender_email = ! empty( $item->sender_email ) ? sanitize_email( $item->sender_email ) : $sender_email;
		if ( ! is_email( $item_sender_email ) ) {
			$item_sender_email = $sender_email;
		}
		$from_header = 'From: ' . $item_sender_name . ' <' . $item_sender_email . '>';

		$tpl       = $item->template_id ? TemplateRepository::get( (int) $item->template_id ) : null;
		$body_html = $tpl ? $tpl->body_html : '';

		$campaign = null;
		if ( ! empty( $item->campaign_id ) ) {
			$campaign = CampaignRepository::get( (int) $item->campaign_id );
			if ( $campaign ) {
				if ( ! empty( $campaign->content_json ) ) {
					$body_html = self::blocks_to_html( $campaign->content_json );
					$body_html = str_replace( '{{mail_content}}', '', $body_html );
				} elseif ( ! empty( $campaign->content_html ) ) {
					$body_html = $tpl && false !== strpos( $body_html, '{{mail_content}}' )
						? str_replace( '{{mail_content}}', $campaign->content_html, $body_html ) : $campaign->content_html;
				}
			}
		}
		$body_html = str_replace( '{{mail_content}}', '', $body_html );

		$subscriber    = SubscriberRepository::find_by_email( $item->recipient_email );
		$is_newsletter = ! empty( $item->campaign_id ) || ( $tpl
			&& 'manual' === $tpl->trigger_type
			&& in_array( $tpl->recipient, [ 'subscriber', 'group' ], true ) );
		if ( $is_newsletter && ( ! $subscriber || 'active' !== $subscriber->status ) ) {
			MailLogRepository::update_status( $item->id, 'skipped', __( 'Newsletter delivery skipped: no active subscription.', 'oikode-newsletter' ) );
			return;
		}
		$body_html = self::replace_placeholders( $body_html, $subscriber, $item->recipient_email );
		$subject   = self::replace_placeholders( $item->subject, $subscriber, $item->recipient_email );

		if ( '' === trim( $body_html ) || '' === trim( $subject ) ) {
			throw new RuntimeException( 'Newsletter content or subject is missing.' );
		}
		$attachment_paths = [];
		if ( $campaign && ! empty( $campaign->attachments ) ) {
			$attachment_paths = self::resolve_attachment_paths( json_decode( $campaign->attachments, true ) ?: [] );
		}
		if ( '1' === (string) Settings::get( 'tracking_enabled' ) ) {
			$body_html = self::inject_tracking_pixel( $body_html, (int) $item->id, $item->recipient_email );
			$body_html = self::rewrite_click_links( $body_html, (int) $item->id, $item->recipient_email );
		}
		$delivery_started = true;
		$sent = self::send_mail(
			$item->recipient_email,
			$subject,
			$body_html,
			[ 'Content-Type: text/html; charset=UTF-8', $from_header ],
			$attachment_paths
		);

		if ( $sent ) {
			MailLogRepository::update_status( $item->id, 'sent' );
		} else {
			global $phpmailer;
			$error_message = 'wp_mail() returned false';
			if ( isset( $phpmailer ) && ! empty( $phpmailer->ErrorInfo ) ) {
				$error_message .= ' | ErrorInfo: ' . $phpmailer->ErrorInfo;
			}
			if ( '' !== self::$smtp_debug_output ) {
				$error_message .= ' | SMTP Debug: ' . trim( self::$smtp_debug_output );
			}
			MailLogRepository::update_status( $item->id, 'failed', $error_message );
		}
	}

	public static function refresh_campaign_status( int $id ): string {
		$campaign = CampaignRepository::get( $id );
		if ( ! $campaign ) {
			return 'failed';
		}
		if ( in_array( $campaign->status, [ 'preparing', 'scheduled', 'draft' ], true ) ) {
			return $campaign->status;
		}
		$stats = CampaignRepository::mail_stats( $id );
		if ( ! $stats ) {
			return $campaign->status;
		}
		if ( $stats['uncertain'] > 0 ) {
			$status = 'needs_review';
		} elseif ( $stats['queued'] > 0 || $stats['processing'] > 0 ) {
			$status = 'sending';
		} elseif ( 0 === $stats['sent'] && 0 === $stats['failed'] && 0 === $stats['bounced'] ) {
			$status = 'skipped';
		} else {
			$stats['failed'] += $stats['bounced'];
			if ( $stats['failed'] > 0 && 0 === $stats['sent'] ) {
				$status = 'failed';
			} elseif ( $stats['failed'] > 0 || $stats['skipped'] > 0 ) {
				$status = 'sent_partial';
			} else {
				$status = 'sent';
			}
		}
		$sent_at = in_array( $status, [ 'sent', 'sent_partial' ], true ) ? current_time( 'mysql' ) : null;
		CampaignRepository::update_status( $id, $status, $sent_at, $campaign->status );
		$current = CampaignRepository::get( $id );
		return $current ? $current->status : 'failed';
	}

	public static function finish_campaign_queueing( int $id, int $count ): string {
		CampaignRepository::update_status( $id, $count > 0 ? 'sending' : 'skipped', null, 'preparing' );
		return self::refresh_campaign_status( $id );
	}

	/**
	 * Kampagne für Versand vorbereiten: Template + Inhalt validieren/rendern.
	 *
	 * @return array|WP_Error
	 */
	public static function prepare_newsletter( int $template_id, string $subject, string $content_html = '', string $content_json = '', bool $draft = false ) {
		$tpl          = $template_id > 0 ? TemplateRepository::get( $template_id ) : null;
		$subject      = sanitize_text_field( $subject );
		$subject      = '' !== $subject ? $subject : sanitize_text_field( $tpl->subject ?? '' );
		$content_html = trim( wp_kses_post( $content_html ) );
		$content_json = trim( $content_json );
		$body         = $tpl->body_html ?? '';
		if ( '' !== $content_json ) {
			$blocks = json_decode( $content_json, true );
			$styles = [];
			if ( is_array( $blocks ) && isset( $blocks['blocks'] ) && is_array( $blocks['blocks'] ) ) {
				$styles = is_array( $blocks['styles'] ?? null ) ? $blocks['styles'] : [];
				$blocks = $blocks['blocks'];
			}
			if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $blocks ) || array_values( $blocks ) !== $blocks ) {
				return new WP_Error( 'oknl_invalid_content', __( 'The newsletter content is invalid. Please save it again in the editor.', 'oikode-newsletter' ) );
			}
			try {
				$rendered = '';
				foreach ( $blocks as $index => $block ) {
					if ( ! is_array( $block ) || ! is_string( $block['type'] ?? null ) ) {
						return new WP_Error( 'oknl_invalid_block', __( 'The newsletter contains an invalid content block.', 'oikode-newsletter' ) );
					}
					if ( in_array( $block['type'], [ 'content_area', 'footer' ], true ) ) {
						$block['text'] = wp_kses_post( is_scalar( $block['text'] ?? '' ) ? (string) $block['text'] : '' );
					}
					if ( 'heading' === $block['type'] && ! in_array( $block['level'] ?? '', [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ], true ) ) {
						$block['level'] = 'h2';
					}
					$blocks[ $index ] = $block;
					$rendered        .= self::render_block_html( $block );
				}
				$content_json = wp_json_encode( $styles ? [ 'blocks' => $blocks, 'styles' => $styles ] : $blocks );
				$body         = '' !== trim( str_replace( '{{mail_content}}', '', $rendered ) ) ? self::blocks_to_html( $content_json ) : '';
			} catch ( Throwable $error ) {
				return new WP_Error( 'oknl_invalid_block', __( 'A newsletter content block could not be processed.', 'oikode-newsletter' ) );
			}
		} elseif ( '' !== $content_html ) {
			$body = $tpl && false !== strpos( $body, '{{mail_content}}' )
				? str_replace( '{{mail_content}}', $content_html, $body ) : $content_html;
		}
		$body        = str_replace( '{{mail_content}}', '', $body );
		$text        = html_entity_decode( wp_strip_all_tags( $body ), ENT_QUOTES, 'UTF-8' );
		$has_content = '' !== trim( str_replace( "\xc2\xa0", ' ', $text ) ) || false !== stripos( $body, '<img' );
		if ( ! $draft && ( '' === trim( $subject ) || ! $has_content ) ) {
			return new WP_Error( 'oknl_missing_content', __( 'Please enter a subject and newsletter content. A template is optional.', 'oikode-newsletter' ) );
		}
		return [
			'template_id'  => $tpl ? $template_id : 0,
			'subject'      => $subject,
			'content_html' => $content_html,
			'content_json' => $content_json,
			'body_html'    => $body,
		];
	}

	/**
	 * Kampagne an Gruppe(n) oder alle aktiven Abonnenten in die Queue stellen.
	 *
	 * @param int|int[]|null $group_id Gruppen-IDs (null = alle aktiven)
	 */
	public static function send_campaign(
		int $template_id,
		$group_id = null,
		string $subject = '',
		string $sender_name = '',
		string $sender_email = '',
		int $campaign_id = 0
	): int {
		$campaign = $campaign_id ? CampaignRepository::get( $campaign_id ) : null;
		$prepared = self::prepare_newsletter( $template_id, $subject ?: ( $campaign->subject ?? '' ),
			$campaign->content_html ?? '', $campaign->content_json ?? '' );
		if ( is_wp_error( $prepared ) ) {
			return 0;
		}
		$template_id = $prepared['template_id'];

		$selection = $campaign ? CampaignRepository::group_ids( $campaign ) : $group_id;
		if ( ! is_array( $selection ) ) {
			$selection = $selection ? [ (int) $selection ] : null;
		}
		if ( is_array( $selection ) ) {
			$selection = array_values( array_filter( array_map( 'intval', $selection ), static function ( $v ) { return $v > 0; } ) );
			if ( ! $selection ) {
				return 0;
			}
		}

		$args = [ 'status' => 'active', 'limit' => 5000 ];
		if ( $selection ) {
			$args['group_ids'] = $selection;
		}

		$subscribers    = SubscriberRepository::list( $args );
		$subject_to_use = $prepared['subject'];
		$s_name         = $sender_name ?: ( Settings::get( 'mail_from_name' ) ?: get_bloginfo( 'name' ) );
		$s_name         = preg_replace( "/[\r\n]+/", ' ', sanitize_text_field( $s_name ) );
		$s_email        = $sender_email ?: ( Settings::get( 'mail_from_email' ) ?: get_option( 'admin_email' ) );
		$s_email        = sanitize_email( $s_email );
		if ( ! is_email( $s_email ) ) {
			$s_email = sanitize_email( get_option( 'admin_email' ) );
		}
		$count = 0;

		foreach ( $subscribers as $sub ) {
			MailLogRepository::log( [
				'campaign_id'     => $campaign_id ?: null,
				'template_id'     => $template_id ?: null,
				'recipient_email' => $sub->email,
				'subject'         => $subject_to_use,
				'sender_name'     => $s_name,
				'sender_email'    => $s_email,
				'status'          => 'queued',
				'created_at'      => current_time( 'mysql' ),
			] );
			$count++;
		}

		return $count;
	}

	/**
	 * Test-Mail an eine einzelne Adresse schicken.
	 *
	 * @return true|WP_Error
	 */
	public static function send_test_mail( int $template_id, string $test_email, string $content_html = '', string $content_json = '', string $subject = '', array $attachment_ids = [] ) {
		if ( ! is_email( $test_email ) ) {
			return new WP_Error( 'oknl_invalid_email', __( 'Invalid email address.', 'oikode-newsletter' ) );
		}
		$prepared = self::prepare_newsletter( $template_id, $subject, $content_html, $content_json );
		if ( is_wp_error( $prepared ) ) {
			return $prepared;
		}

		$sender_name  = sanitize_text_field( Settings::get( 'mail_from_name' ) ?: get_bloginfo( 'name' ) );
		$sender_name  = preg_replace( "/[\r\n]+/", ' ', $sender_name );
		$sender_email = sanitize_email( Settings::get( 'mail_from_email' ) ?: get_option( 'admin_email' ) );
		if ( ! is_email( $sender_email ) ) {
			$sender_email = sanitize_email( get_option( 'admin_email' ) );
		}
		$from_header = 'From: ' . $sender_name . ' <' . $sender_email . '>';

		$body_html = self::replace_placeholders( $prepared['body_html'], null, $test_email );
		$subject   = '[TEST] ' . self::replace_placeholders( $prepared['subject'], null, $test_email );

		return self::send_logged_test_mail(
			$test_email,
			$subject,
			$body_html,
			[ 'Content-Type: text/html; charset=UTF-8', $from_header ],
			self::resolve_attachment_paths( $attachment_ids )
		);
	}

	/**
	 * Geplante Kampagnen feuern (Cron).
	 */
	public static function fire_scheduled_campaigns(): void {
		foreach ( CampaignRepository::scheduled_due() as $campaign ) {
			if ( ! CampaignRepository::claim_scheduled( (int) $campaign->id ) ) {
				continue;
			}
			$prepared = self::prepare_newsletter( (int) $campaign->template_id, $campaign->subject ?? '',
				$campaign->content_html ?? '', $campaign->content_json ?? '' );
			if ( is_wp_error( $prepared ) ) {
				CampaignRepository::update_status( $campaign->id, 'failed', null, 'preparing' );
				continue;
			}
			$count = self::send_campaign(
				(int) $campaign->template_id,
				$campaign->group_id ? (int) $campaign->group_id : null,
				$campaign->subject      ?? '',
				$campaign->sender_name  ?? '',
				$campaign->sender_email ?? '',
				(int) $campaign->id
			);
			self::finish_campaign_queueing( (int) $campaign->id, $count );
		}
	}

	/* ── Hilfsmethoden ──────────────────────────────────────────────────── */

	/**
	 * Media-Library-Attachment-IDs in existierende Dateipfade auflösen.
	 */
	public static function resolve_attachment_paths( array $ids ): array {
		$paths = [];
		foreach ( $ids as $id ) {
			$path = get_attached_file( absint( $id ) );
			if ( is_string( $path ) && '' !== $path && is_file( $path ) ) {
				$paths[] = $path;
			}
		}
		return $paths;
	}

	/* ── Öffnungs- & Klick-Tracking ─────────────────────────────────────── */

	/** Lazily erzeugtes Geheimnis zum Signieren von Tracking-URLs. */
	public static function tracking_secret(): string {
		$secret = (string) get_option( 'oknl_tracking_secret', '' );
		if ( '' === $secret ) {
			$secret = bin2hex( random_bytes( 32 ) );
			update_option( 'oknl_tracking_secret', $secret, false );
		}
		return $secret;
	}

	/** Signierte Open-Tracking-URL für einen Log-Eintrag. */
	public static function tracking_url( int $log_id, string $email ): string {
		$sig = hash_hmac( 'sha256', $log_id . '|' . $email, self::tracking_secret() );
		return add_query_arg( [
			'oknl_action' => 'open',
			'oknl_log'    => $log_id,
			'oknl_sig'    => $sig,
		], home_url( '/' ) );
	}

	/** Unsichtbares 1x1-Tracking-Pixel vor </body> (oder am Ende) einfügen. */
	public static function inject_tracking_pixel( string $html, int $log_id, string $email ): string {
		$pixel = '<img src="' . esc_url( self::tracking_url( $log_id, $email ) )
			. '" width="1" height="1" alt="" style="display:none;width:1px;height:1px;border:0">';
		if ( false !== stripos( $html, '</body>' ) ) {
			return preg_replace( '/<\/body\s*>/i', $pixel . '</body>', $html, 1 ) ?? $html . $pixel;
		}
		return $html . $pixel;
	}

	/**
	 * Signierte Klick-Redirect-URL für Log-Eintrag + Ziel-URL.
	 * Die Signatur bindet Log-ID, Empfänger und Ziel gegen Missbrauch als offener Redirect.
	 */
	public static function click_tracking_url( int $log_id, string $email, string $url ): string {
		$sig = hash_hmac( 'sha256', $log_id . '|' . $email . '|' . $url, self::tracking_secret() );
		return add_query_arg( [
			'oknl_action' => 'click',
			'oknl_log'    => $log_id,
			'oknl_sig'    => $sig,
			'oknl_url'    => $url,
		], home_url( '/' ) );
	}

	/**
	 * Alle externen Links durch signierte Klick-Redirects ersetzen.
	 * Eigene Aktions-Links (oknl_action=…) bleiben unverändert.
	 */
	public static function rewrite_click_links( string $html, int $log_id, string $email ): string {
		return preg_replace_callback(
			'/(href\s*=\s*["\'])(https?:\/\/[^"\']+)(["\'])/i',
			static function ( $m ) use ( $log_id, $email ) {
				$url = html_entity_decode( $m[2], ENT_QUOTES, 'UTF-8' );
				if ( false !== strpos( $url, 'oknl_action=' ) ) {
					return $m[0];
				}
				return $m[1] . esc_url( self::click_tracking_url( $log_id, $email, $url ) ) . $m[3];
			},
			$html
		) ?? $html;
	}

	/** Signatur eines Klick-Redirects prüfen. */
	public static function verify_click_signature( int $log_id, string $email, string $url, string $sig ): bool {
		return hash_equals(
			hash_hmac( 'sha256', $log_id . '|' . $email . '|' . $url, self::tracking_secret() ),
			$sig
		);
	}

	/** Signatur eines Open-Tracking-Requests prüfen. */
	public static function verify_open_signature( int $log_id, string $email, string $sig ): bool {
		return hash_equals(
			hash_hmac( 'sha256', $log_id . '|' . $email, self::tracking_secret() ),
			$sig
		);
	}

	/**
	 * Bounce-Rückmeldung verarbeiten: Log + Abonnent markieren.
	 */
	public static function record_bounce( string $email, string $reason = '' ): bool {
		$email = sanitize_email( $email );
		if ( ! is_email( $email ) ) {
			return false;
		}
		$updated = MailLogRepository::record_bounce( $email, sanitize_text_field( $reason ) );
		do_action( 'oknl_bounce_recorded', $email, $reason );
		return $updated;
	}

	public static function send_logged_test_mail( string $to, string $subject, string $body, array $headers = [], array $attachments = [] ): bool {
		$status  = 'test_failed';
		$error   = '';
		$caught  = null;
		try {
			$sent   = self::send_mail( $to, $subject, $body, $headers, $attachments );
			$status = $sent ? 'test_sent' : 'test_failed';
			$error  = $sent ? '' : __( 'wp_mail() returned false. Please check the delivery configuration and mail server.', 'oikode-newsletter' );
		} catch ( Throwable $exception ) {
			$sent   = false;
			$caught = $exception;
			$status = 'test_uncertain';
			$error  = __( 'Exception during test delivery. Result unclear; check with the mail provider before retrying.', 'oikode-newsletter' );
		}
		try {
			MailLogRepository::log( [
				'campaign_id'     => null,
				'template_id'     => null,
				'recipient_email' => sanitize_email( $to ),
				'subject'         => substr( sanitize_text_field( $subject ), 0, 191 ),
				'status'          => $status,
				'error_message'   => $error,
				'created_at'      => current_time( 'mysql' ),
				'sent_at'         => $sent ? current_time( 'mysql' ) : null,
			] );
		} catch ( Throwable $exception ) {
		}
		if ( $caught ) {
			throw $caught;
		}
		return $sent;
	}

	/**
	 * Lokale Uploads-Bilder als cid:-Referenzen einbetten (nur im Versand-Pfad).
	 */
	private static function embed_local_images( string $html ): string {
		$up = wp_upload_dir();
		if ( empty( $up['baseurl'] ) || empty( $up['basedir'] ) ) {
			return $html;
		}
		$base = trailingslashit( $up['baseurl'] );
		return preg_replace_callback(
			'/(<img\b[^>]*?\bsrc\s*=\s*["\'])(' . preg_quote( $base, '/' ) . '[^"\']+)(["\'])/i',
			static function ( $m ) use ( $up, $base ) {
				$path = rtrim( $up['basedir'], '/\\' ) . '/' . substr( $m[2], strlen( $base ) );
				if ( ! is_file( $path ) ) {
					return $m[0];
				}
				$cid = 'oknl_img_' . count( self::$embedded_images ) . '_' . substr( md5( $path ), 0, 8 );
				self::$embedded_images[ $cid ] = $path;
				return $m[1] . 'cid:' . $cid . $m[3];
			},
			$html
		) ?? $html;
	}

	public static function send_mail( string $to, string $subject, string $body, array $headers = [], array $attachments = [] ): bool {
		$has_from        = false;
		$has_return_path = false;
		foreach ( $headers as $header ) {
			$has_from        = $has_from || 0 === stripos( $header, 'From:' );
			$has_return_path = $has_return_path || 0 === stripos( $header, 'Return-Path:' );
		}
		if ( ! $has_return_path ) {
			$bounce_email = sanitize_email( (string) Settings::get( 'bounce_user' ) );
			if ( is_email( $bounce_email ) ) {
				$headers[] = 'Return-Path: <' . $bounce_email . '>';
			}
		}
		if ( ! $has_from ) {
			$email = sanitize_email( Settings::get( 'mail_from_email' ) ?: get_option( 'admin_email' ) );
			if ( is_email( $email ) ) {
				$name      = preg_replace( '/[\r\n]+/', ' ', sanitize_text_field( Settings::get( 'mail_from_name' ) ?: get_bloginfo( 'name' ) ) );
				$headers[] = 'From: ' . $name . ' <' . $email . '>';
			}
		}
		$reply_to = sanitize_email( (string) Settings::get( 'mail_reply_to' ) );
		if ( is_email( $reply_to ) ) {
			$headers[] = 'Reply-To: <' . $reply_to . '>';
		}
		self::$smtp_debug_output = '';
		self::$embedded_images   = [];
		$body                    = self::embed_local_images( $body );
		$embed_cb                = null;
		if ( self::$embedded_images ) {
			$embeds   = self::$embedded_images;
			$embed_cb = static function ( $mailer ) use ( $embeds ) {
				foreach ( $embeds as $cid => $path ) {
					if ( is_object( $mailer ) && method_exists( $mailer, 'addEmbeddedImage' ) ) {
						$mailer->addEmbeddedImage( $path, $cid );
					}
				}
			};
			add_action( 'phpmailer_init', $embed_cb, PHP_INT_MAX );
		}
		try {
			if ( 'smtp' !== Settings::get( 'mail_transport' ) ) {
				return (bool) wp_mail( $to, $subject, $body, $headers, $attachments );
			}

			$snapshots = [];
			$configure = static function ( $mailer ) use ( &$snapshots ) {
				$id = spl_object_id( $mailer );
				if ( ! isset( $snapshots[ $id ] ) ) {
					$state = [];
					foreach ( [ 'Mailer', 'Host', 'Port', 'SMTPSecure', 'SMTPAutoTLS', 'SMTPAuth', 'Username', 'Password', 'SMTPDebug', 'Debugoutput' ] as $property ) {
						$state[ $property ] = $mailer->$property;
					}
					$snapshots[ $id ] = [ $mailer, $state ];
				}
				self::configure_phpmailer( $mailer );
			};

			add_action( 'phpmailer_init', $configure, PHP_INT_MAX );
			try {
				return (bool) wp_mail( $to, $subject, $body, $headers, $attachments );
			} finally {
				remove_action( 'phpmailer_init', $configure, PHP_INT_MAX );
				foreach ( $snapshots as [ $mailer, $state ] ) {
					foreach ( $state as $property => $value ) {
						$mailer->$property = $value;
					}
				}
			}
		} finally {
			if ( $embed_cb ) {
				remove_action( 'phpmailer_init', $embed_cb, PHP_INT_MAX );
			}
			self::$embedded_images = [];
		}
	}

	private static function replace_placeholders( string $text, ?object $subscriber, string $email ): string {
		$token = $subscriber ? ( $subscriber->token ?? '' ) : '';

		$unsubscribe_url = add_query_arg( [
			'oknl_action' => 'unsubscribe',
			'oknl_token'  => $token,
		], home_url( '/' ) );

		$confirm_url = add_query_arg( [
			'oknl_action' => 'confirm',
			'oknl_token'  => $token,
		], home_url( '/' ) );

		$page_id = (int) get_option( 'oknl_unsubscribe_page', 0 );
		if ( $page_id ) {
			$unsubscribe_url = add_query_arg( [
				'oknl_action' => 'unsubscribe',
				'oknl_token'  => $token,
			], get_permalink( $page_id ) );
		}

		// Link-Platzhalter innerhalb eines href-Attributs nur zur URL expandieren,
		// sonst entsteht ein verschachtelter <a>-Tag und der Link zerbricht.
		$text = preg_replace_callback(
			'/(href\s*=\s*["\'])\{\{(unsubscribe|confirm)_link\}\}/i',
			static function ( $m ) use ( $unsubscribe_url, $confirm_url ) {
				$url = 'unsubscribe' === strtolower( $m[2] ) ? $unsubscribe_url : $confirm_url;
				return $m[1] . esc_url( $url );
			},
			$text
		);

		$replacements = [
			'{{unsubscribe_url}}'  => esc_url( $unsubscribe_url ),
			'{{confirm_url}}'      => esc_url( $confirm_url ),
			'{{first_name}}'       => $subscriber ? esc_html( $subscriber->first_name ?? '' ) : '',
			'{{last_name}}'        => $subscriber ? esc_html( $subscriber->last_name ?? '' ) : '',
			'{{email}}'            => esc_html( $email ),
			'{{site_name}}'        => esc_html( get_bloginfo( 'name' ) ),
			'{{site_url}}'         => esc_url( home_url( '/' ) ),
			'{{year}}'             => date_i18n( 'Y' ),
			'{{unsubscribe_link}}' => '<a href="' . esc_url( $unsubscribe_url ) . '">'
									. esc_html__( 'Unsubscribe', 'oikode-newsletter' )
									. '</a>',
			'{{confirm_link}}'     => '<a href="' . esc_url( $confirm_url ) . '">'
									. esc_html__( 'Confirm subscription', 'oikode-newsletter' )
									. '</a>',
		];

		return str_replace( array_keys( $replacements ), array_values( $replacements ), $text );
	}

	/** Platzhalter für die Editor-Vorschau mit Beispiel-Empfänger auflösen. */
	public static function preview_placeholders( string $html ): string {
		$sample = (object) [ 'first_name' => 'Max', 'last_name' => 'Mustermann' ];
		return self::replace_placeholders( $html, $sample, 'max@example.com' );
	}

	public static function phpmailer_debug_output( $message, $level = 0 ): void {
		self::$smtp_debug_output .= trim( $message ) . "\n";
	}

	public static function get_smtp_debug_output(): string {
		return self::$smtp_debug_output;
	}
}
