<?php
/**
 * Storage helpers for generated QR images and logos.
 *
 * The free plugin keeps no database file of its own. Generated QR codes and
 * logos are stored as WordPress media attachments; this class resolves their
 * on-disk paths and public URLs via wp_upload_dir().
 *
 * @package QrCombinator
 */

namespace QrCombinator;

defined( 'ABSPATH' ) || exit;

final class Storage {

	/**
	 * Resolve a stored logo URL to its local file path.
	 *
	 * Only files inside this site's uploads directory are accepted, guarding
	 * against arbitrary local file inclusion.
	 *
	 * @param string $url Logo URL.
	 * @return string Local path, or '' when it is not a local file.
	 */
	public static function logo_path( string $url ): string {
		$uploads = wp_upload_dir();
		$baseurl = isset( $uploads['baseurl'] ) && is_string( $uploads['baseurl'] ) ? $uploads['baseurl'] : '';
		$basedir = isset( $uploads['basedir'] ) && is_string( $uploads['basedir'] ) ? $uploads['basedir'] : '';

		if ( '' === $baseurl || 0 !== strpos( $url, $baseurl ) ) {
			return '';
		}

		$rel  = substr( $url, strlen( $baseurl ) );
		$path = rtrim( $basedir, '/\\' ) . '/' . ltrim( $rel, '/\\' );

		$real = realpath( $path );

		if ( false === $real || 0 !== strpos( $real, rtrim( $basedir, '/\\' ) ) ) {
			return '';
		}

		return $real;
	}
}
