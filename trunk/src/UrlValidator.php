<?php
/**
 * Validates QR target URLs: scheme allow-list, Open Redirect protection, and
 * redirect-loop protection.
 *
 * @package QrCombinator
 */

namespace QrCombinator;

defined( 'ABSPATH' ) || exit;

final class UrlValidator {

	/**
	 * Determine whether a target URL is safe to redirect to.
	 *
	 * @param string $url Raw target URL.
	 * @return bool
	 */
	public static function is_allowed( string $url ): bool {
		$parts = wp_parse_url( trim( $url ) );

		if ( false === $parts ) {
			return false;
		}

		// Scheme allow-list: http and https only (blocks javascript:, data:, etc.).
		$scheme = isset( $parts['scheme'] ) ? strtolower( $parts['scheme'] ) : '';
		if ( 'http' !== $scheme && 'https' !== $scheme ) {
			return false;
		}

		// A host is mandatory (rejects scheme-relative // and protocol tricks).
		if ( empty( $parts['host'] ) ) {
			return false;
		}

		// Reject embedded credentials (Open Redirect / header-injection vector).
		if ( isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
			return false;
		}

		// Redirect-loop protection: a target must not itself re-enter the
		// query-string redirect endpoint.
		if ( isset( $parts['query'] ) && preg_match( '/(^|&)q=/i', $parts['query'] ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Determine whether a URL points at this WordPress site's own domain.
	 *
	 * @param string $url
	 * @return bool
	 */
	public static function is_same_site( string $url ): bool {
		$host = wp_parse_url( trim( $url ), PHP_URL_HOST );
		$site = wp_parse_url( home_url( '/' ), PHP_URL_HOST );

		return is_string( $host ) && is_string( $site ) && 0 === strcasecmp( $host, $site );
	}
}
