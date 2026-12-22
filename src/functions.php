<?php
/**
 * Namespaced helper functions.
 *
 * @package QrCombinator
 */

namespace QrCombinator;

defined( 'ABSPATH' ) || exit;

/**
 * Current UTC timestamp in MySQL-compatible format.
 *
 * @return string
 */
function now_utc(): string {
	return gmdate( 'Y-m-d H:i:s' );
}
