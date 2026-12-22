<?php
/**
 * Uninstall: remove all QR-code posts, their attachments, and plugin options.
 *
 * @package QrCombinator
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$posts = get_posts(
	array(
		'post_type'      => 'qrcmb_code',
		'numberposts'    => -1,
		'post_status'    => 'any',
		'fields'         => 'ids',
	)
);

foreach ( $posts as $id ) {
	$qrcmb_image_id = (int) get_post_meta( $id, '_qrcmb_image_id', true );

	if ( $qrcmb_image_id > 0 ) {
		wp_delete_attachment( $qrcmb_image_id, true );
	}

	wp_delete_post( $id, true );
}
