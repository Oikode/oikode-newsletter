<?php
/**
 * Gutenberg-Block "oikode-newsletter/subscribe" (ServerSideRender).
 */

namespace Oikode\Newsletter\Integrations;

use Oikode\Newsletter\Frontend\Frontend;

defined( 'ABSPATH' ) || exit;

final class Block {

	public static function register(): void {
		add_action( 'init', [ self::class, 'block' ] );
		// Gemeinsamer oikode-Bereich ganz oben (dedupe mit den anderen Plugins)
		add_filter( 'block_categories_all', function ( array $cats ) {
			$cats = array_values( array_filter( $cats, fn( $c ) => 'oikode-newsletter' !== ( $c['slug'] ?? '' ) ) );
			array_unshift( $cats, [ 'slug' => 'oikode-newsletter', 'title' => 'oikode · Newsletter', 'icon' => null ] );
			return $cats;
		} );
	}

	public static function block(): void {
		register_block_type( OKNL_DIR . 'block', [
			'render_callback' => [ self::class, 'render' ],
		] );
		// Alle Gruppen für die Checkbox-Auswahl der festen Zuordnung im Editor.
		add_action( 'enqueue_block_editor_assets', function () {
			$groups = array_map(
				fn( $g ) => [ 'id' => (int) $g->id, 'name' => $g->name ],
				\Oikode\Newsletter\Storage\GroupRepository::list()
			);
			wp_add_inline_script(
				'oikode-newsletter-subscribe-editor-script',
				'window.okNlBlockGroups = ' . wp_json_encode( $groups ) . ';',
				'before'
			);
		} );
	}

	public static function render( array $attrs ): string {
		return Frontend::subscribe_shortcode( [
			'title'  => (string) ( $attrs['title'] ?? '' ),
			'layout' => in_array( $attrs['layout'] ?? '', [ 'standard', 'compact' ], true ) ? $attrs['layout'] : 'standard',
			'group'  => (string) ( $attrs['group'] ?? '' ),
		] );
	}
}
