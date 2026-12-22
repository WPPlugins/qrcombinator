<?php
/**
 * Logo upload handling via WordPress's media uploader.
 *
 * Uses media_handle_upload() so logos go through WordPress's built-in checks
 * and are stored in the media library.
 *
 * @package QrCombinator
 */

namespace QrCombinator;

defined( 'ABSPATH' ) || exit;

final class LogoUpload {

	/** Maximum allowed logo file size (1 MB). */
	const MAX_BYTES = 1048576;

	/** Allowed types. */
	const ALLOWED = array(
		'png'  => 'image/png',
		'jpg'  => 'image/jpeg',
		'jpeg' => 'image/jpeg',
	);

	/**
	 * Handle a logo upload from $_FILES['logo'].
	 *
	 * @param array $file The $_FILES['logo'] entry.
	 * @return array{ok:bool,url?:string,error?:string}
	 */
	public static function handle( array $file ): array {
		if ( empty( $file['tmp_name'] ) || ! is_string( $file['tmp_name'] ) ) {
			return array( 'ok' => false, 'error' => __( 'Please choose an image file.', 'qrcombinator' ) );
		}

		if ( UPLOAD_ERR_OK !== (int) $file['error'] ) {
			return array( 'ok' => false, 'error' => __( 'The upload failed. Please try again.', 'qrcombinator' ) );
		}

		if ( (int) $file['size'] > self::MAX_BYTES ) {
			return array( 'ok' => false, 'error' => __( 'The logo is too large. Maximum size is 1 MB.', 'qrcombinator' ) );
		}

		$name = isset( $file['name'] ) ? sanitize_file_name( (string) $file['name'] ) : 'logo';
		$type = wp_check_filetype_and_ext( $file['tmp_name'], $name, self::ALLOWED );

		if ( empty( $type['ext'] ) || empty( $type['type'] ) ) {
			return array( 'ok' => false, 'error' => __( 'Only PNG and JPG images are allowed.', 'qrcombinator' ) );
		}

		// Route through WordPress's uploader for built-in validation and storage.
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$overrides = array(
			'test_form' => false,
			'mimes'     => self::ALLOWED,
		);

		$move = wp_handle_upload( $file, $overrides );

		if ( isset( $move['error'] ) || ! isset( $move['url'] ) ) {
			return array( 'ok' => false, 'error' => __( 'Could not save the uploaded file.', 'qrcombinator' ) );
		}

		return array( 'ok' => true, 'url' => (string) $move['url'] );
	}
}
