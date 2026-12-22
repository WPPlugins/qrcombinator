<?php
/**
 * Custom post type for QR codes.
 *
 * Each QR code is a post of type "qrcmb_code". The target URL and customization
 * options are stored as post meta; the generated image is a media attachment
 * whose parent is the QR-code post.
 *
 * @package QrCombinator
 */

namespace QrCombinator;

defined( 'ABSPATH' ) || exit;

final class PostType {

	const TYPE = 'qrcmb_code';

	/**
	 * Register the custom post type (hidden from the front-end admin UI list,
	 * managed entirely through the plugin's own screen).
	 */
	public static function register(): void {
		register_post_type(
			self::TYPE,
			array(
				'labels'          => array(
					'name'          => __( 'QR Codes', 'qrcombinator' ),
					'singular_name' => __( 'QR Code', 'qrcombinator' ),
				),
				'public'          => false,
				'show_ui'         => false,
				'show_in_menu'    => false,
				'show_in_rest'    => false,
				'rewrite'         => false,
				'query_var'       => false,
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'map_meta_cap'    => true,
			)
		);
	}
}
