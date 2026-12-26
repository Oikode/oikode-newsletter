<?php
/**
 * Bootstrap: registriert alle Komponenten.
 */

namespace Oikode\Newsletter;

use Oikode\Newsletter\Support\Updater;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	private static ?Plugin $instance = null;

	public static function instance(): Plugin {
		return self::$instance ?? ( self::$instance = new self() );
	}

	public function boot(): void {
		// Phase B+: Queue-Cron, Mailer, Bounce-Checker
		// Phase C+: Admin-Menü
		// Phase D+: Shortcodes, Block, okf-Integration

		if ( is_admin() ) {
			Updater::instance()->run();
		}
	}
}
