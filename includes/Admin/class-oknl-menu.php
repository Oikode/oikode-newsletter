<?php
/**
 * Admin: Top-Level „Oikode Newsletter" + Unterseiten
 * (Übersicht, Abonnenten, Gruppen, Vorlagen, Newsletter, Verlauf, Einstellungen).
 */

namespace Oikode\Newsletter\Admin;

defined( 'ABSPATH' ) || exit;

final class Menu {

	const SLUG            = 'oikode-newsletter';
	const SLUG_SUBS       = 'oikode-newsletter-subscribers';
	const SLUG_GROUPS     = 'oikode-newsletter-groups';
	const SLUG_TEMPLATES  = 'oikode-newsletter-templates';
	const SLUG_SEND       = 'oikode-newsletter-send';
	const SLUG_HISTORY    = 'oikode-newsletter-history';
	const SLUG_MIGRATE    = 'oikode-newsletter-migrate';
	const SLUG_SETTINGS   = 'oikode-newsletter-settings';
	const SLUG_PLUGINS    = 'oikode-newsletter-plugins';

	const PAGES = [
		self::SLUG           => 'dashboard',
		self::SLUG_SUBS      => 'subscribers',
		self::SLUG_GROUPS    => 'groups',
		self::SLUG_TEMPLATES => 'templates',
		self::SLUG_SEND      => 'send',
		self::SLUG_HISTORY   => 'history',
		self::SLUG_MIGRATE   => 'migrate',
		self::SLUG_SETTINGS  => 'settings',
		self::SLUG_PLUGINS   => 'plugins',
	];

	public static function register(): void {
		add_action( 'admin_menu', [ self::class, 'menu' ] );
		add_action( 'admin_enqueue_scripts', [ self::class, 'assets' ] );
		add_action( 'admin_post_oknl_save_settings', [ self::class, 'save_settings' ] );
		add_action( 'admin_post_oknl_save_pages', [ self::class, 'save_pages' ] );
		add_action( 'admin_post_oknl_test_mail', [ self::class, 'test_mail' ] );
		add_action( 'admin_post_oknl_delete_subscriber', [ self::class, 'delete_subscriber' ] );
		add_action( 'admin_post_oknl_bulk_subscribers', [ self::class, 'bulk_subscribers' ] );
		add_action( 'admin_post_oknl_bulk_groups', [ self::class, 'bulk_groups' ] );
		add_action( 'admin_post_oknl_bulk_templates', [ self::class, 'bulk_templates' ] );
		add_action( 'admin_post_oknl_bulk_campaigns', [ self::class, 'bulk_campaigns' ] );
		Addons::instance()->run();
		add_action( 'admin_post_oknl_save_group', [ self::class, 'save_group' ] );
		add_action( 'admin_post_oknl_delete_group', [ self::class, 'delete_group' ] );
		add_action( 'admin_post_oknl_save_campaign', [ self::class, 'save_campaign' ] );
		add_action( 'admin_post_oknl_delete_campaign', [ self::class, 'delete_campaign' ] );
		add_action( 'admin_post_oknl_duplicate_campaign', [ self::class, 'duplicate_campaign' ] );
		add_action( 'admin_post_oknl_campaign_test', [ self::class, 'campaign_test' ] );
		add_action( 'admin_post_oknl_export_campaign_log', [ self::class, 'export_campaign_log' ] );
		add_action( 'admin_post_oknl_save_subscriber', [ self::class, 'save_subscriber' ] );
		add_action( 'admin_post_oknl_save_template', [ self::class, 'save_template' ] );
		add_action( 'wp_ajax_oknl_render_blocks', [ self::class, 'ajax_render_blocks' ] );
		add_action( 'admin_post_oknl_delete_template', [ self::class, 'delete_template' ] );
		add_action( 'admin_post_oknl_run_migration', [ self::class, 'run_migration' ] );
	}

	public static function menu(): void {
		add_menu_page(
			__( 'Oikode Newsletter', 'oikode-newsletter' ), 'Oikode Newsletter',
			'manage_options', self::SLUG, [ self::class, 'render' ],
			'dashicons-email-alt', 58
		);
		add_submenu_page( self::SLUG, __( 'Overview', 'oikode-newsletter' ), __( 'Overview', 'oikode-newsletter' ), 'manage_options', self::SLUG, [ self::class, 'render' ] );
		add_submenu_page( self::SLUG, __( 'Subscribers', 'oikode-newsletter' ), __( 'Subscribers', 'oikode-newsletter' ), 'manage_options', self::SLUG_SUBS, [ self::class, 'render' ] );
		add_submenu_page( self::SLUG, __( 'Groups', 'oikode-newsletter' ), __( 'Groups', 'oikode-newsletter' ), 'manage_options', self::SLUG_GROUPS, [ self::class, 'render' ] );
		add_submenu_page( self::SLUG, __( 'Templates', 'oikode-newsletter' ), __( 'Templates', 'oikode-newsletter' ), 'manage_options', self::SLUG_TEMPLATES, [ self::class, 'render' ] );
		add_submenu_page( self::SLUG, __( 'Newsletter', 'oikode-newsletter' ), __( 'Newsletter', 'oikode-newsletter' ), 'manage_options', self::SLUG_SEND, [ self::class, 'render' ] );
		add_submenu_page( self::SLUG, __( 'History', 'oikode-newsletter' ), __( 'History', 'oikode-newsletter' ), 'manage_options', self::SLUG_HISTORY, [ self::class, 'render' ] );
		add_submenu_page( self::SLUG, __( 'Migration', 'oikode-newsletter' ), __( 'Migration', 'oikode-newsletter' ), 'manage_options', self::SLUG_MIGRATE, [ self::class, 'render' ] );
		add_submenu_page( self::SLUG, __( 'Settings', 'oikode-newsletter' ), __( 'Settings', 'oikode-newsletter' ), 'manage_options', self::SLUG_SETTINGS, [ self::class, 'render' ] );
		add_submenu_page( self::SLUG, __( 'Oikode Plugins', 'oikode-newsletter' ), __( 'Oikode Plugins', 'oikode-newsletter' ), 'manage_options', self::SLUG_PLUGINS, [ self::class, 'render' ] );
	}

	public static function assets(): void {
		$page = sanitize_key( $_GET['page'] ?? '' );
		if ( ! isset( self::PAGES[ $page ] ) ) {
			return;
		}
		$css = OKNL_DIR . 'assets/css/oknl-admin.css';
		wp_enqueue_style( 'oknl-admin', OKNL_URL . 'assets/css/oknl-admin.css', [], (string) filemtime( $css ) );
		$ajs = OKNL_DIR . 'assets/js/oknl-admin.js';
		wp_enqueue_script( 'oknl-admin', OKNL_URL . 'assets/js/oknl-admin.js', [], (string) filemtime( $ajs ), true );

		$edit_mode = ! empty( $_GET['new'] ) || ! empty( $_GET['edit'] );
		if ( $edit_mode && in_array( $page, [ self::SLUG_TEMPLATES, self::SLUG_SEND ], true ) ) {
			wp_enqueue_media();
			$js = OKNL_DIR . 'assets/js/oknl-template-editor.js';
			wp_enqueue_script( 'oknl-template-editor', OKNL_URL . 'assets/js/oknl-template-editor.js', [], (string) filemtime( $js ), true );
			wp_localize_script( 'oknl-template-editor', 'oknlEditor', [
				'ajaxurl'       => admin_url( 'admin-ajax.php' ),
				'nonce'         => wp_create_nonce( 'oknl_render_blocks' ),
				'blockTypes'    => self::block_types(),
				'placeholders'  => [
					[ 'value' => '{{first_name}}',       'label' => __( 'First name', 'oikode-newsletter' ) ],
					[ 'value' => '{{last_name}}',        'label' => __( 'Last name', 'oikode-newsletter' ) ],
					[ 'value' => '{{email}}',            'label' => __( 'Email', 'oikode-newsletter' ) ],
					[ 'value' => '{{site_name}}',        'label' => __( 'Site name', 'oikode-newsletter' ) ],
					[ 'value' => '{{site_url}}',         'label' => __( 'Site URL', 'oikode-newsletter' ) ],
					[ 'value' => '{{year}}',             'label' => __( 'Year', 'oikode-newsletter' ) ],
					[ 'value' => '{{unsubscribe_link}}', 'label' => __( 'Unsubscribe link', 'oikode-newsletter' ) ],
					[ 'value' => '{{confirm_link}}',     'label' => __( 'Confirmation link', 'oikode-newsletter' ) ],
				],
				'i18n'          => [
					'blocks'        => __( 'Blocks', 'oikode-newsletter' ),
					'content'       => __( 'Content', 'oikode-newsletter' ),
					'preview'       => __( 'Preview', 'oikode-newsletter' ),
					'dropHere'      => __( 'Click a block type or drag it here.', 'oikode-newsletter' ),
					'delete'        => __( 'Delete', 'oikode-newsletter' ),
					'duplicate'     => __( 'Duplicate', 'oikode-newsletter' ),
					'moveUp'        => __( 'Move up', 'oikode-newsletter' ),
					'moveDown'      => __( 'Move down', 'oikode-newsletter' ),
					'blockSettings' => __( 'Block settings', 'oikode-newsletter' ),
					'selectBlock'   => __( 'Select a block to edit its settings.', 'oikode-newsletter' ),
					'design'        => __( 'Design', 'oikode-newsletter' ),
					'desktop'       => __( 'Full width', 'oikode-newsletter' ),
					'mail'          => __( 'Mail width', 'oikode-newsletter' ),
					'fluid'         => __( 'Full (fluid)', 'oikode-newsletter' ),
					'mobile'        => __( 'Mobile width', 'oikode-newsletter' ),
					'group_content' => __( 'Content', 'oikode-newsletter' ),
					'group_columns' => __( 'Columns', 'oikode-newsletter' ),
					'group_layout'  => __( 'Layout', 'oikode-newsletter' ),
					'styles'        => __( 'Styles', 'oikode-newsletter' ),
					'chooseImage'   => __( 'Choose image', 'oikode-newsletter' ),
					'changeImage'   => __( 'Change image', 'oikode-newsletter' ),
					'removeImage'   => __( 'Remove', 'oikode-newsletter' ),
					'noImage'       => __( 'No image selected', 'oikode-newsletter' ),
					'resize'        => __( 'Drag to resize', 'oikode-newsletter' ),
					'close'         => __( 'Close', 'oikode-newsletter' ),
					'insertPh'      => __( 'Placeholder…', 'oikode-newsletter' ),
					'typeHere'      => __( 'Enter content…', 'oikode-newsletter' ),
				],
				'settingsI18n'  => [
					'text'        => __( 'Text', 'oikode-newsletter' ),
					'level'       => __( 'Heading level', 'oikode-newsletter' ),
					'align'       => __( 'Alignment', 'oikode-newsletter' ),
					'color'       => __( 'Color', 'oikode-newsletter' ),
					'font_size'   => __( 'Font size (px)', 'oikode-newsletter' ),
					'url'         => __( 'URL', 'oikode-newsletter' ),
					'link'        => __( 'Link URL (optional)', 'oikode-newsletter' ),
					'fit'         => __( 'Image fit', 'oikode-newsletter' ),
					'fit_auto'    => __( 'Auto (natural size)', 'oikode-newsletter' ),
					'fit_cover'   => __( 'Cover (crop to fill)', 'oikode-newsletter' ),
					'fit_contain' => __( 'Contain (letterbox)', 'oikode-newsletter' ),
					'fit_fill'    => __( 'Stretch (may distort)', 'oikode-newsletter' ),
					'alt'         => __( 'Alt text', 'oikode-newsletter' ),
					'width'       => __( 'Width (%)', 'oikode-newsletter' ),
					'bg_color'    => __( 'Background', 'oikode-newsletter' ),
					'text_color'  => __( 'Text color', 'oikode-newsletter' ),
					'link_color'  => __( 'Link color', 'oikode-newsletter' ),
					'content_bg'  => __( 'Content background', 'oikode-newsletter' ),
					'radius'      => __( 'Corner radius (px)', 'oikode-newsletter' ),
					'pad_v'       => __( 'Vertical padding (px)', 'oikode-newsletter' ),
					'pad_h'       => __( 'Horizontal padding (px)', 'oikode-newsletter' ),
					'padding'     => __( 'Padding (px)', 'oikode-newsletter' ),
					'height'      => __( 'Height (px)', 'oikode-newsletter' ),
					'col1'        => __( 'Left column', 'oikode-newsletter' ),
					'col2'        => __( 'Right column', 'oikode-newsletter' ),
					'ratio'       => __( 'Column ratio', 'oikode-newsletter' ),
					'links'       => __( 'Links (icon|label|url per line)', 'oikode-newsletter' ),
					'placeholder' => __( 'Placeholder', 'oikode-newsletter' ),
					'font_family' => __( 'Font family', 'oikode-newsletter' ),
					'block_width' => __( 'Block width (%)', 'oikode-newsletter' ),
				],
			] );
		}
	}

	/** Blocktypen für den visuellen Editor (Settings-Keys für den Inspector). */
	private static function block_types(): array {
		return [
			[ 'type' => 'heading',      'label' => __( 'Heading', 'oikode-newsletter' ),      'icon' => 'dashicons-heading',      'group' => 'content', 'settings' => [ 'text', 'level', 'align', 'color', 'font_size' ] ],
			[ 'type' => 'text',         'label' => __( 'Text', 'oikode-newsletter' ),         'icon' => 'dashicons-text',         'group' => 'content', 'settings' => [ 'align', 'color', 'font_size' ] ],
			[ 'type' => 'image',        'label' => __( 'Image', 'oikode-newsletter' ),        'icon' => 'dashicons-format-image', 'group' => 'content', 'settings' => [ 'url', 'alt', 'width', 'height', 'fit', 'link', 'radius', 'align' ] ],
			[ 'type' => 'button',       'label' => __( 'Button', 'oikode-newsletter' ),       'icon' => 'dashicons-button',       'group' => 'content', 'settings' => [ 'text', 'url', 'align', 'bg_color', 'text_color', 'font_size', 'radius', 'pad_v', 'pad_h' ] ],
			[ 'type' => 'dynamic',      'label' => __( 'Placeholder', 'oikode-newsletter' ),  'icon' => 'dashicons-editor-code',  'group' => 'content', 'settings' => [ 'placeholder' ] ],
			[ 'type' => 'content_area', 'label' => __( 'Content block', 'oikode-newsletter' ),'icon' => 'dashicons-edit',         'group' => 'content', 'settings' => [], 'topOnly' => true ],
			[ 'type' => 'columns2',     'label' => __( 'Two columns', 'oikode-newsletter' ),  'icon' => 'dashicons-columns',      'group' => 'columns', 'settings' => [ 'ratio' ], 'topOnly' => true ],
			[ 'type' => 'divider',      'label' => __( 'Divider', 'oikode-newsletter' ),      'icon' => 'dashicons-minus',        'group' => 'layout',  'settings' => [ 'color' ] ],
			[ 'type' => 'spacer',       'label' => __( 'Spacer', 'oikode-newsletter' ),       'icon' => 'dashicons-sort',         'group' => 'layout',  'settings' => [ 'height' ] ],
			[ 'type' => 'social',       'label' => __( 'Social links', 'oikode-newsletter' ), 'icon' => 'dashicons-share',        'group' => 'layout',  'settings' => [ 'align', 'links' ] ],
			[ 'type' => 'footer',       'label' => __( 'Footer', 'oikode-newsletter' ),       'icon' => 'dashicons-editor-ol',    'group' => 'layout',  'settings' => [ 'align', 'color', 'font_size' ] ],
		];
	}

	/** AJAX: Blöcke + Dokument-Preview serverseitig rendern. */
	public static function ajax_render_blocks(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'oknl_render_blocks', 'nonce', false ) ) {
			wp_send_json_error( [ 'message' => 'forbidden' ], 403 );
		}
		$payload = json_decode( (string) wp_unslash( $_POST['payload'] ?? '' ), true );
		if ( ! is_array( $payload ) || ! isset( $payload['blocks'] ) || ! is_array( $payload['blocks'] ) ) {
			wp_send_json_error( [ 'message' => 'invalid' ], 400 );
		}
		$blocks = [];
		$walk   = static function ( array $list ) use ( &$walk, &$blocks ): void {
			foreach ( $list as $b ) {
				if ( ! is_array( $b ) ) {
					continue;
				}
				if ( isset( $b['uid'] ) ) {
					$blocks[ (string) $b['uid'] ] = \Oikode\Newsletter\Mail\Mailer::preview_placeholders(
						\Oikode\Newsletter\Mail\Mailer::render_block_html( $b )
					);
				}
				if ( isset( $b['cols'] ) && is_array( $b['cols'] ) ) {
					foreach ( $b['cols'] as $col ) {
						if ( is_array( $col ) ) {
							$walk( $col );
						}
					}
				}
			}
		};
		$walk( $payload['blocks'] );
		wp_send_json_success( [
			'blocks' => $blocks,
			'doc'    => \Oikode\Newsletter\Mail\Mailer::preview_placeholders(
				\Oikode\Newsletter\Mail\Mailer::blocks_to_html( wp_json_encode( $payload ) )
			),
		] );
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No permission.', 'oikode-newsletter' ) );
		}
		$page    = sanitize_key( $_GET['page'] ?? '' );
		$ok_view = self::PAGES[ $page ] ?? 'dashboard';
		require OKNL_DIR . 'includes/Admin/views/page.php';
	}

	private static function back( string $slug, string $extra = '' ): void {
		wp_safe_redirect( admin_url( 'admin.php?page=' . $slug . $extra ) );
		exit;
	}

	public static function run_migration(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'oknl_run_migration' ) ) {
			wp_die( 'Forbidden' );
		}
		$result = \Oikode\Newsletter\Migration\Migrator::run();
		set_transient( 'oknl_mig_report', $result, HOUR_IN_SECONDS );
		self::back( self::SLUG_MIGRATE, '&migrated=1' );
	}

	public static function save_settings(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'oknl_save_settings' ) ) {
			wp_die( 'Forbidden' );
		}
		$old_interval = (int) \Oikode\Newsletter\Settings::get( 'cron_interval' );
		\Oikode\Newsletter\Settings::save( wp_unslash( $_POST['oknl'] ?? [] ) );
		if ( (int) \Oikode\Newsletter\Settings::get( 'cron_interval' ) !== $old_interval ) {
			\Oikode\Newsletter\Plugin::reschedule_queue_cron();
		}
		$section = sanitize_key( $_POST['oknl_section'] ?? '' );
		self::back( self::SLUG_SETTINGS, '&saved=1' . ( $section ? '&section=' . $section : '' ) );
	}

	public static function save_pages(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'oknl_save_settings' ) ) {
			wp_die( 'Forbidden' );
		}
		update_option( 'oknl_subscribe_page', absint( $_POST['oknl_subscribe_page'] ?? 0 ) );
		update_option( 'oknl_unsubscribe_page', absint( $_POST['oknl_unsubscribe_page'] ?? 0 ) );
		update_option( 'oknl_subscribe_form', absint( $_POST['oknl_subscribe_form'] ?? 0 ) );
		update_option( 'oknl_unsubscribe_form', absint( $_POST['oknl_unsubscribe_form'] ?? 0 ) );
		if ( isset( $_POST['oknl'] ) ) {
			\Oikode\Newsletter\Settings::save( wp_unslash( $_POST['oknl'] ?? [] ) );
		}
		self::back( self::SLUG_SETTINGS, '&saved=1&section=pages' );
	}

	public static function test_mail(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'oknl_save_settings' ) ) {
			wp_die( 'Forbidden' );
		}
		$to  = get_option( 'admin_email' );
		$ok  = wp_mail( $to, 'oikode-newsletter test', '<p>Test mail from oikode-newsletter.</p>', [ 'Content-Type: text/html; charset=UTF-8' ] );
		set_transient( 'oknl_test_result', [ 'ok' => $ok, 'to' => $to ], MINUTE_IN_SECONDS * 5 );
		self::back( self::SLUG_SETTINGS, '&section=mail&tested=1' );
	}

	public static function delete_subscriber(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'oknl_delete_subscriber' ) ) {
			wp_die( 'Forbidden' );
		}
		\Oikode\Newsletter\Storage\SubscriberRepository::delete( absint( $_POST['id'] ?? 0 ) );
		self::back( self::SLUG_SUBS );
	}

	public static function save_group(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'oknl_save_group' ) ) {
			wp_die( 'Forbidden' );
		}
		\Oikode\Newsletter\Storage\GroupRepository::save( [
			'name'          => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
			'description'   => sanitize_textarea_field( wp_unslash( $_POST['description'] ?? '' ) ),
			'visibility'    => in_array( $_POST['visibility'] ?? 'public', [ 'public', 'private' ], true ) ? $_POST['visibility'] : 'public',
			'forms_enabled' => ! empty( $_POST['forms_enabled'] ) ? 1 : 0,
			'created_at'    => current_time( 'mysql' ),
		] );
		self::back( self::SLUG_GROUPS );
	}

	public static function delete_group(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'oknl_delete_group' ) ) {
			wp_die( 'Forbidden' );
		}
		\Oikode\Newsletter\Storage\GroupRepository::delete( absint( $_POST['id'] ?? 0 ) );
		self::back( self::SLUG_GROUPS );
	}

	public static function save_subscriber(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'oknl_save_subscriber' ) ) {
			wp_die( 'Forbidden' );
		}
		$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		if ( ! is_email( $email ) ) {
			self::back( self::SLUG_SUBS, '&error=email' );
		}
		$id      = absint( $_POST['id'] ?? 0 );
		$status  = sanitize_key( $_POST['status'] ?? 'active' );
		$sub_id  = \Oikode\Newsletter\Storage\SubscriberRepository::save( [
			'id'         => $id ?: null,
			'email'      => $email,
			'first_name' => sanitize_text_field( wp_unslash( $_POST['first_name'] ?? '' ) ),
			'last_name'  => sanitize_text_field( wp_unslash( $_POST['last_name'] ?? '' ) ),
			'status'     => in_array( $status, [ 'pending', 'active', 'unsubscribed', 'bounced' ], true ) ? $status : 'active',
			'created_at' => current_time( 'mysql' ),
		] );
		if ( $sub_id ) {
			\Oikode\Newsletter\Storage\SubscriberRepository::set_groups( $sub_id, array_map( 'absint', (array) ( $_POST['group_ids'] ?? [] ) ) );
		}
		self::back( self::SLUG_SUBS, '&saved=1' );
	}

	public static function save_template(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'oknl_save_template' ) ) {
			wp_die( 'Forbidden' );
		}
		$body_json = trim( (string) wp_unslash( $_POST['body_json'] ?? '' ) );
		$body_html = '' !== $body_json
			? \Oikode\Newsletter\Mail\Mailer::blocks_to_html( $body_json )
			: wp_kses_post( wp_unslash( $_POST['body_html'] ?? '' ) );
		\Oikode\Newsletter\Storage\TemplateRepository::save( [
			'id'             => absint( $_POST['id'] ?? 0 ) ?: null,
			'name'           => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
			'subject'        => sanitize_text_field( wp_unslash( $_POST['subject'] ?? '' ) ),
			'body_html'      => $body_html,
			'body_json'      => '' !== $body_json ? $body_json : null,
			'trigger_type'   => in_array( $_POST['trigger_type'] ?? 'manual', [ 'manual', 'on_submit' ], true ) ? $_POST['trigger_type'] : 'manual',
			'recipient'      => in_array( $_POST['recipient'] ?? 'subscriber', [ 'subscriber', 'group', 'admin', 'custom' ], true ) ? $_POST['recipient'] : 'subscriber',
			'recipient_meta' => sanitize_email( wp_unslash( $_POST['recipient_meta'] ?? '' ) ) ?: null,
			'status'         => 'inactive' === ( $_POST['status'] ?? '' ) ? 'inactive' : 'active',
			'created_at'     => current_time( 'mysql' ),
		] );
		self::back( self::SLUG_TEMPLATES, '&saved=1' );
	}

	public static function delete_template(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'oknl_delete_template' ) ) {
			wp_die( 'Forbidden' );
		}
		\Oikode\Newsletter\Storage\TemplateRepository::delete( absint( $_POST['id'] ?? 0 ) );
		self::back( self::SLUG_TEMPLATES );
	}

	public static function save_campaign(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'oknl_save_campaign' ) ) {
			wp_die( 'Forbidden' );
		}
		$id    = absint( $_POST['id'] ?? 0 );
		$mode  = sanitize_key( $_POST['mode'] ?? 'draft' );
		$all   = ! empty( $_POST['groups_all'] );
		$gids  = array_values( array_filter( array_map( 'absint', (array) ( $_POST['group_ids'] ?? [] ) ) ) );
		$sched = sanitize_text_field( wp_unslash( $_POST['scheduled_at'] ?? '' ) );
		$sched = '' !== $sched ? str_replace( 'T', ' ', $sched ) . ':00' : null;
		$attach = array_values( array_filter( array_map( 'absint', (array) json_decode( (string) wp_unslash( $_POST['attachments'] ?? '[]' ), true ) ) ) );

		$status = 'draft';
		if ( 'schedule' === $mode && $sched ) {
			$status = 'scheduled';
		} elseif ( 'send' === $mode ) {
			$status = 'preparing';
		}

		$cid = \Oikode\Newsletter\Storage\CampaignRepository::save( [
			'id'            => $id ?: null,
			'template_id'   => absint( $_POST['template_id'] ?? 0 ),
			'group_ids'     => $all ? 'all' : wp_json_encode( $gids ),
			'subject'       => sanitize_text_field( wp_unslash( $_POST['subject'] ?? '' ) ),
			'sender_name'   => sanitize_text_field( wp_unslash( $_POST['sender_name'] ?? '' ) ),
			'sender_email'  => sanitize_email( wp_unslash( $_POST['sender_email'] ?? '' ) ),
			'content_html'  => '' === trim( (string) wp_unslash( $_POST['content_json'] ?? '' ) )
				? wp_kses_post( wp_unslash( $_POST['content_html'] ?? '' ) ) : '',
			'content_json'  => trim( (string) wp_unslash( $_POST['content_json'] ?? '' ) ) ?: null,
			'scheduled_at'  => $sched,
			'attachments'   => $attach ? wp_json_encode( $attach ) : null,
			'status'        => $status,
			'created_at'    => current_time( 'mysql' ),
		] );

		if ( ! $cid ) {
			self::back( self::SLUG_SEND, '&error=save' );
		}

		if ( 'send' === $mode ) {
			$count = \Oikode\Newsletter\Mail\Mailer::send_campaign(
				absint( $_POST['template_id'] ?? 0 ),
				$all ? null : $gids,
				'',
				'',
				'',
				$cid
			);
			\Oikode\Newsletter\Mail\Mailer::finish_campaign_queueing( $cid, $count );
			self::back( self::SLUG_HISTORY, '&queued=' . $count );
		}

		self::back( self::SLUG_SEND, '&edit=' . $cid . '&saved=1' );
	}

	public static function delete_campaign(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'oknl_delete_campaign' ) ) {
			wp_die( 'Forbidden' );
		}
		$id       = absint( $_POST['id'] ?? 0 );
		$campaign = \Oikode\Newsletter\Storage\CampaignRepository::get( $id );
		if ( $campaign && 'draft' === $campaign->status ) {
			\Oikode\Newsletter\Storage\CampaignRepository::delete( $id );
		}
		self::back( self::SLUG_SEND );
	}

	public static function duplicate_campaign(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'oknl_duplicate_campaign' ) ) {
			wp_die( 'Forbidden' );
		}
		$new_id = \Oikode\Newsletter\Storage\CampaignRepository::duplicate( absint( $_POST['id'] ?? 0 ) );
		self::back( self::SLUG_SEND, $new_id ? '&edit=' . $new_id : '' );
	}

	/* ── Bulk-Aktionen ───────────────────────────────────────────────────── */

	private static function bulk_ids(): array {
		return array_values( array_filter( array_map( 'absint', (array) ( $_POST['ids'] ?? [] ) ) ) );
	}

	public static function bulk_subscribers(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'oknl_bulk_subscribers' ) ) {
			wp_die( 'Forbidden' );
		}
		$do  = sanitize_key( $_POST['do'] ?? '' );
		$gid = absint( $_POST['group_id'] ?? 0 );
		$n   = 0;
		foreach ( self::bulk_ids() as $id ) {
			switch ( $do ) {
				case 'delete':
					\Oikode\Newsletter\Storage\SubscriberRepository::delete( $id );
					$n++;
					break;
				case 'activate':
				case 'deactivate':
					\Oikode\Newsletter\Storage\SubscriberRepository::save( [
						'id'     => $id,
						'status' => 'activate' === $do ? 'active' : 'unsubscribed',
					] );
					$n++;
					break;
				case 'group_add':
					if ( $gid && \Oikode\Newsletter\Storage\SubscriberRepository::add_to_group( $id, $gid ) ) {
						$n++;
					}
					break;
				case 'group_remove':
					if ( $gid ) {
						\Oikode\Newsletter\Storage\SubscriberRepository::remove_from_group( $id, $gid );
						$n++;
					}
					break;
			}
		}
		self::back( self::SLUG_SUBS, '&bulked=' . $n );
	}

	public static function bulk_groups(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'oknl_bulk_groups' ) ) {
			wp_die( 'Forbidden' );
		}
		$n = 0;
		if ( 'delete' === sanitize_key( $_POST['do'] ?? '' ) ) {
			foreach ( self::bulk_ids() as $id ) {
				\Oikode\Newsletter\Storage\GroupRepository::delete( $id );
				$n++;
			}
		}
		self::back( self::SLUG_GROUPS, '&bulked=' . $n );
	}

	public static function bulk_templates(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'oknl_bulk_templates' ) ) {
			wp_die( 'Forbidden' );
		}
		$n = 0;
		if ( 'delete' === sanitize_key( $_POST['do'] ?? '' ) ) {
			foreach ( self::bulk_ids() as $id ) {
				\Oikode\Newsletter\Storage\TemplateRepository::delete( $id );
				$n++;
			}
		}
		self::back( self::SLUG_TEMPLATES, '&bulked=' . $n );
	}

	public static function bulk_campaigns(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'oknl_bulk_campaigns' ) ) {
			wp_die( 'Forbidden' );
		}
		// Newsletter-Liste: nur Entwürfe. Verlauf: abgeschlossene/abgebrochene Kampagnen.
		$allowed = 'history' === sanitize_key( $_POST['context'] ?? '' )
			? [ 'sent', 'sent_partial', 'failed', 'skipped', 'cancelled', 'uncertain', 'needs_review' ]
			: [ 'draft' ];
		$n = 0;
		if ( 'delete' === sanitize_key( $_POST['do'] ?? '' ) ) {
			foreach ( self::bulk_ids() as $id ) {
				$c = \Oikode\Newsletter\Storage\CampaignRepository::get( $id );
				if ( $c && in_array( $c->status, $allowed, true ) ) {
					\Oikode\Newsletter\Storage\CampaignRepository::delete( $id );
					$n++;
				}
			}
		}
		wp_safe_redirect( wp_get_referer() ?: admin_url( 'admin.php?page=' . self::SLUG_SEND ) );
		exit;
	}

	public static function campaign_test(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'oknl_campaign_test' ) ) {
			wp_die( 'Forbidden' );
		}
		$to  = sanitize_email( wp_unslash( $_POST['test_email'] ?? '' ) );
		$res = \Oikode\Newsletter\Mail\Mailer::send_test_mail( absint( $_POST['template_id'] ?? 0 ), $to, '', '', '' );
		set_transient( 'oknl_test_result', [
			'ok' => ! is_wp_error( $res ) && true === $res,
			'to' => $to,
		], MINUTE_IN_SECONDS * 5 );
		self::back( self::SLUG_SEND, '&tested=1' );
	}

	public static function export_campaign_log(): void {
		$campaign_id = absint( $_GET['campaign_id'] ?? 0 );
		if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'oknl_export_campaign_log_' . $campaign_id ) ) {
			wp_die( 'Forbidden' );
		}
		$rows = \Oikode\Newsletter\Storage\CampaignRepository::log( $campaign_id, [
			'status' => sanitize_key( $_GET['status'] ?? '' ),
			'search' => sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) ),
			'limit'  => 10000,
		] );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="oknl-campaign-' . $campaign_id . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, [ 'email', 'first_name', 'last_name', 'status', 'sent_at', 'opened_at', 'open_count', 'clicked_at', 'click_count', 'bounced_at', 'error' ] );
		foreach ( $rows as $r ) {
			fputcsv( $out, [
				$r->recipient_email, $r->first_name ?? '', $r->last_name ?? '', $r->status,
				$r->sent_at, $r->opened_at, $r->open_count, $r->clicked_at, $r->click_count,
				$r->bounced_at ?? '', $r->error_message,
			] );
		}
		fclose( $out );
		exit;
	}

	/* ── Status-Labels & Badges ─────────────────────────────────────────── */

	public static function campaign_status_label( string $status ): string {
		$map = [
			'draft'        => __( 'Draft', 'oikode-newsletter' ),
			'sent'         => __( 'Sent', 'oikode-newsletter' ),
			'sent_partial' => __( 'Partial', 'oikode-newsletter' ),
			'skipped'      => __( 'Skipped', 'oikode-newsletter' ),
			'failed'       => __( 'Failed', 'oikode-newsletter' ),
			'preparing'    => __( 'Preparing', 'oikode-newsletter' ),
			'needs_review' => __( 'Check delivery', 'oikode-newsletter' ),
			'sending'      => __( 'Sending', 'oikode-newsletter' ),
			'scheduled'    => __( 'Scheduled', 'oikode-newsletter' ),
		];
		return $map[ $status ] ?? $status;
	}

	public static function campaign_badge_class( string $status ): string {
		switch ( $status ) {
			case 'sent':         return 'success';
			case 'sent_partial':
			case 'needs_review': return 'warning';
			case 'failed':       return 'error';
			case 'sending':
			case 'preparing':    return 'info';
			case 'scheduled':    return 'warning';
			default:             return 'secondary';
		}
	}

	public static function mail_status_label( string $status ): string {
		$map = [
			'queued'     => __( 'Queued', 'oikode-newsletter' ),
			'processing' => __( 'Processing', 'oikode-newsletter' ),
			'sent'       => __( 'Sent', 'oikode-newsletter' ),
			'failed'     => __( 'Failed', 'oikode-newsletter' ),
			'uncertain'  => __( 'Uncertain', 'oikode-newsletter' ),
			'skipped'    => __( 'Skipped', 'oikode-newsletter' ),
			'bounced'    => __( 'Bounced', 'oikode-newsletter' ),
		];
		return $map[ $status ] ?? $status;
	}

	public static function mail_badge_class( string $status ): string {
		switch ( $status ) {
			case 'sent':                  return 'success';
			case 'failed':
			case 'bounced':               return 'error';
			case 'uncertain':             return 'warning';
			case 'processing':            return 'info';
			default:                      return 'secondary';
		}
	}
}
