<?php
/**
 * Plugin bootstrap: wires hooks and instantiates core services.
 *
 * The free plugin has no license, no external service, and no database of its
 * own — generated QR codes are stored as WordPress media attachments, with
 * metadata in a custom post type.
 *
 * @package QrCombinator
 */

namespace QrCombinator;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	/** @var Plugin|null */
	private static $instance;

	/**
	 * Boot the plugin exactly once.
	 */
	public static function boot(): void {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
	}

	/**
	 * Run on activation: register the custom post type and flush rewrite rules.
	 */
	public static function activate(): void {
		PostType::register();
		flush_rewrite_rules();
	}

	/**
	 * Run on deactivation.
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'init', array( __NAMESPACE__ . '\\PostType', 'register' ) );

		if ( is_admin() ) {
			new Admin\Dashboard();
			new Admin\Ajax();
		}
	}
}
