<?php
/**
 * PSR-4 autoloader scoped to the QrCombinator\ namespace.
 *
 * @package QrCombinator
 */

namespace QrCombinator;

defined( 'ABSPATH' ) || exit;

final class Autoloader {

	/** @var string Namespace prefix handled by this autoloader. */
	const PREFIX = 'QrCombinator\\';

	/** @var string Base directory corresponding to the namespace prefix. */
	private static $base_dir;

	/**
	 * Register the autoloader with SPL.
	 */
	public static function register(): void {
		self::$base_dir = QRCMB_PLUGIN_DIR . 'src/';
		spl_autoload_register( array( __CLASS__, 'load' ) );
	}

	/**
	 * Autoload callback.
	 *
	 * @param string $class Fully-qualified class name.
	 */
	public static function load( string $class ): void {
		if ( 0 !== strpos( $class, self::PREFIX ) ) {
			return;
		}

		$relative = substr( $class, strlen( self::PREFIX ) );
		$file     = self::$base_dir . str_replace( '\\', '/', $relative ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
}
