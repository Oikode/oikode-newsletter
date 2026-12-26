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
			$cats = array_values( array_filter( $cats, fn( $c ) => 'oikode' !== ( $c['slug'] ?? '' ) ) );
			array_unshift( $cats, [ 'slug' => 'oikode', 'title' => 'oikode', 'icon' => null ] );
			return $cats;
		} );
	}

	public static function block(): void {
		register_block_type( OKNL_DIR . 'block', [
			'render_callback' => [ self::class, 'render' ],
		] );
	}

	public static function render( array $attrs ): string {
		return Frontend::subscribe_shortcode( [
			'title'  => (string) ( $attrs['title'] ?? '' ),
			'layout' => in_array( $attrs['layout'] ?? '', [ 'standard', 'compact' ], true ) ? $attrs['layout'] : 'standard',
			'group'  => (string) ( $attrs['group'] ?? '' ),
		] );
	}
}
