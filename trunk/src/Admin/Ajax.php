<?php
/**
 * Admin AJAX handlers (admin-ajax.php).
 *
 * Every handler verifies a nonce and the manage_options capability before
 * touching data, and returns JSON. The free plugin has no license gating:
 * every handler is fully functional.
 *
 * @package QrCombinator
 */

namespace QrCombinator\Admin;

use QrCombinator\LogoUpload;
use QrCombinator\QrCodeRepository;
use QrCombinator\QrPngGenerator;
use QrCombinator\QrStyle;
use QrCombinator\QrSvgGenerator;
use QrCombinator\UrlValidator;

defined( 'ABSPATH' ) || exit;

final class Ajax {

	const NONCE_ACTION = 'qrcmb_admin';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_ajax_qrcmb_refresh', array( $this, 'handle_refresh' ) );
		add_action( 'wp_ajax_qrcmb_create_code', array( $this, 'handle_create_code' ) );
		add_action( 'wp_ajax_qrcmb_update_code', array( $this, 'handle_update_code' ) );
		add_action( 'wp_ajax_qrcmb_delete_code', array( $this, 'handle_delete_code' ) );
		add_action( 'wp_ajax_qrcmb_toggle_status', array( $this, 'handle_toggle_status' ) );
		add_action( 'wp_ajax_qrcmb_preview', array( $this, 'handle_preview' ) );
		add_action( 'wp_ajax_qrcmb_check_name', array( $this, 'handle_check_name' ) );
		add_action( 'wp_ajax_qrcmb_download', array( $this, 'handle_download' ) );
		add_action( 'wp_ajax_qrcmb_upload_logo', array( $this, 'handle_upload_logo' ) );
	}

	/**
	 * Verify nonce + capability. Returns false (and emits JSON) on failure.
	 *
	 * @return bool
	 */
	private function verify(): bool {
		$nonce = isset( $_REQUEST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			$this->send_json_error( __( 'Security check failed. Please refresh the page.', 'qrcombinator' ), 403 );
			return false;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			$this->send_json_error( __( 'You do not have permission to perform this action.', 'qrcombinator' ), 403 );
			return false;
		}

		return true;
	}

	// --- Handlers ------------------------------------------------------------

	public function handle_refresh(): void {
		check_ajax_referer( self::NONCE_ACTION, '_wpnonce' );

		if ( ! $this->verify() ) {
			return;
		}

		$this->send_json_success( $this->refresh_payload() );
	}

	public function handle_create_code(): void {
		check_ajax_referer( self::NONCE_ACTION, '_wpnonce' );

		if ( ! $this->verify() ) {
			return;
		}

		$input = array(
			'name'     => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
			'target_url' => isset( $_POST['target_url'] ) ? esc_url_raw( wp_unslash( $_POST['target_url'] ) ) : '',
			'options'  => $this->collect_options(),
		);

		$result = $this->create_code( $input );

		if ( ! $result['ok'] ) {
			$this->send_json_error( $result['error'] );
			return;
		}

		$this->send_json_success( $result['data'] );
	}

	public function handle_update_code(): void {
		check_ajax_referer( self::NONCE_ACTION, '_wpnonce' );

		if ( ! $this->verify() ) {
			return;
		}

		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$input = array(
			'name'     => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
			'target_url' => isset( $_POST['target_url'] ) ? esc_url_raw( wp_unslash( $_POST['target_url'] ) ) : '',
			'options'  => $this->collect_options(),
		);

		$result = $this->update_code( $id, $input );

		if ( ! $result['ok'] ) {
			$this->send_json_error( $result['error'] );
			return;
		}

		$this->send_json_success( $result['data'] );
	}

	public function handle_delete_code(): void {
		check_ajax_referer( self::NONCE_ACTION, '_wpnonce' );

		if ( ! $this->verify() ) {
			return;
		}

		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;

		if ( ( new QrCodeRepository() )->delete( $id ) ) {
			$this->send_json_success( array( 'deleted' => $id ) );
		}

		$this->send_json_error( __( 'QR code not found.', 'qrcombinator' ), 404 );
	}

	public function handle_toggle_status(): void {
		check_ajax_referer( self::NONCE_ACTION, '_wpnonce' );

		if ( ! $this->verify() ) {
			return;
		}

		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$repo = new QrCodeRepository();
		$code = $repo->find( $id );

		if ( null === $code ) {
			$this->send_json_error( __( 'QR code not found.', 'qrcombinator' ), 404 );
			return;
		}

		$new = 'publish' === $code['status'] ? 'draft' : 'publish';
		wp_update_post( array( 'ID' => $id, 'post_status' => $new ) );

		$this->send_json_success( array( 'id' => $id, 'status' => $new ) );
	}

	public function handle_preview(): void {
		check_ajax_referer( self::NONCE_ACTION, '_wpnonce' );

		if ( ! $this->verify() ) {
			return;
		}

		$style = QrStyle::normalize( $this->collect_options() );
		$qr    = QrSvgGenerator::data_uri( 'https://example.com/', $style );

		$this->send_json_success( array( 'qr' => $qr ) );
	}

	public function handle_check_name(): void {
		check_ajax_referer( self::NONCE_ACTION, '_wpnonce' );

		if ( ! $this->verify() ) {
			return;
		}

		$name  = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$exists = false;

		if ( '' !== $name ) {
			$posts = get_posts(
				array(
					'post_type'   => \QrCombinator\PostType::TYPE,
					'title'       => $name,
					'numberposts' => 1,
				)
			);
			$exists = ! empty( $posts );
		}

		$this->send_json_success( array( 'exists' => $exists ) );
	}

	public function handle_download(): void {
		check_ajax_referer( self::NONCE_ACTION, '_wpnonce' );

		if ( ! $this->verify() ) {
			return;
		}

		$id     = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$format = isset( $_POST['format'] ) ? sanitize_key( wp_unslash( $_POST['format'] ) ) : 'png';

		$code = ( new QrCodeRepository() )->find( $id );

		if ( null === $code ) {
			$this->send_json_error( __( 'QR code not found.', 'qrcombinator' ), 404 );
			return;
		}

		$style = $code['options'];
		$url   = (string) $code['target_url'];

		if ( 'svg' === $format ) {
			$mime = 'image/svg+xml';
			$ext  = 'svg';
			$data = base64_encode( QrSvgGenerator::render( $url, $style ) );
		} else {
			$mime = 'image/png';
			$ext  = 'png';
			$data = base64_encode( QrPngGenerator::render( $url, $style ) );
		}

		$filename = sanitize_title( $code['name'] ) . '.' . $ext;

		$this->send_json_success( array(
			'data'     => 'data:' . $mime . ';base64,' . $data,
			'filename' => $filename,
		) );
	}

	public function handle_upload_logo(): void {
		check_ajax_referer( self::NONCE_ACTION, '_wpnonce' );

		if ( ! $this->verify() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- validated in LogoUpload.
		$file = isset( $_FILES['logo'] ) && is_array( $_FILES['logo'] ) ? $_FILES['logo'] : array();

		$result = LogoUpload::handle( $file );

		if ( ! $result['ok'] ) {
			$this->send_json_error( $result['error'] );
			return;
		}

		$this->send_json_success( array( 'url' => $result['url'] ) );
	}

	// --- Core logic (testable, no output) -----------------------------------

	public function refresh_payload(): array {
		$repo  = new QrCodeRepository();
		$codes = $repo->all();

		$payload = array();

		foreach ( $codes as $code ) {
			$url = (string) $code['target_url'];

			$payload[] = array(
				'id'         => (int) $code['id'],
				'name'       => $code['name'],
				'target_url' => $code['target_url'],
				'status'     => $code['status'],
				'image_url'  => $code['image_url'],
				'qr'         => QrSvgGenerator::data_uri( $url, $code['options'] ),
			);
		}

		return array( 'codes' => $payload );
	}

	public function create_code( array $input ): array {
		$name = trim( $input['name'] );

		if ( '' === $name ) {
			return array( 'ok' => false, 'error' => __( 'Please enter a name for this QR code.', 'qrcombinator' ) );
		}

		$target = trim( (string) $input['target_url'] );

		if ( '' === $target || ! UrlValidator::is_allowed( $target ) ) {
			return array( 'ok' => false, 'error' => __( 'Please enter a valid http or https URL.', 'qrcombinator' ) );
		}

		$repo = new QrCodeRepository();

		$existing = get_posts(
			array(
				'post_type'   => \QrCombinator\PostType::TYPE,
				'title'       => $name,
				'numberposts' => 1,
			)
		);

		if ( ! empty( $existing ) ) {
			return array( 'ok' => false, 'error' => __( 'A QR code with this name already exists. Please choose a unique name.', 'qrcombinator' ) );
		}

		$options = QrStyle::normalize( $input['options'] ?? array() );

		$id = $repo->create( $name, $target, $options );

		if ( 0 === $id ) {
			return array( 'ok' => false, 'error' => __( 'Could not save the QR code.', 'qrcombinator' ) );
		}

		$image_id = $this->store_image( $id, $name, $target, $options );

		if ( $image_id > 0 ) {
			$repo->set_image( $id, $image_id );
		}

		return array(
			'ok'   => true,
			'data' => $repo->find( $id ),
		);
	}

	public function update_code( int $id, array $input ): array {
		$repo = new QrCodeRepository();
		$code = $repo->find( $id );

		if ( null === $code ) {
			return array( 'ok' => false, 'error' => __( 'QR code not found.', 'qrcombinator' ) );
		}

		$name = trim( $input['name'] );

		if ( '' === $name ) {
			return array( 'ok' => false, 'error' => __( 'Please enter a name for this QR code.', 'qrcombinator' ) );
		}

		$target = trim( (string) $input['target_url'] );

		if ( '' === $target || ! UrlValidator::is_allowed( $target ) ) {
			return array( 'ok' => false, 'error' => __( 'Please enter a valid http or https URL.', 'qrcombinator' ) );
		}

		$options = QrStyle::normalize( $input['options'] ?? array() );

		wp_update_post( array( 'ID' => $id, 'post_title' => wp_strip_all_tags( $name ) ) );
		$repo->update( $id, $target, $options );

		// Regenerate the stored image.
		$this->store_image( $id, $name, $target, $options );

		return array(
			'ok'   => true,
			'data' => $repo->find( $id ),
		);
	}

	/**
	 * Generate a PNG for a code and store it as a media attachment.
	 *
	 * @param int    $post_id QR code post ID.
	 * @param string $name    Code name.
	 * @param string $target  Target URL.
	 * @param array  $options Normalized style options.
	 * @return int Attachment ID (0 on failure).
	 */
	private function store_image( int $post_id, string $name, string $target, array $options ): int {
		$png = QrPngGenerator::render( $target, $options );

		if ( '' === $png ) {
			return 0;
		}

		$filename = sanitize_title( $name ) . '-' . wp_generate_password( 6, false, false ) . '.png';

		$upload = wp_upload_bits( $filename, null, $png );

		if ( ! empty( $upload['error'] ) ) {
			return 0;
		}

		require_once ABSPATH . 'wp-admin/includes/image.php';

		$attachment = array(
			'post_mime_type' => 'image/png',
			'post_title'     => wp_strip_all_tags( $name ),
			'post_status'    => 'inherit',
		);

		$attach_id = wp_insert_attachment( $attachment, $upload['file'], $post_id );

		if ( 0 === $attach_id || is_wp_error( $attach_id ) ) {
			return 0;
		}

		$meta = wp_generate_attachment_metadata( (int) $attach_id, $upload['file'] );
		wp_update_attachment_metadata( (int) $attach_id, $meta );

		return (int) $attach_id;
	}

	/**
	 * Collect QR customization options from the request (sanitized).
	 *
	 * Data is only read here after the calling handler has verified the
	 * request nonce via check_ajax_referer().
	 *
	 * @return array
	 */
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified by the calling handler.
	private function collect_options(): array {
		return array(
			'fg_color'     => isset( $_POST['fg_color'] ) ? sanitize_text_field( wp_unslash( $_POST['fg_color'] ) ) : '',
			'bg_color'     => isset( $_POST['bg_color'] ) ? sanitize_text_field( wp_unslash( $_POST['bg_color'] ) ) : '',
			'shape'        => isset( $_POST['shape'] ) ? sanitize_key( wp_unslash( $_POST['shape'] ) ) : 'square',
			'margin'       => isset( $_POST['margin'] ) ? absint( $_POST['margin'] ) : 4,
			'scale'        => isset( $_POST['scale'] ) ? absint( $_POST['scale'] ) : 8,
			'ecc'          => isset( $_POST['ecc'] ) ? sanitize_key( wp_unslash( $_POST['ecc'] ) ) : 'M',
			'dot_scale'    => isset( $_POST['dot_scale'] ) ? (float) $_POST['dot_scale'] : 0.7,
			'logo'         => isset( $_POST['logo'] ) ? sanitize_text_field( wp_unslash( $_POST['logo'] ) ) : '',
			'frame'        => ! empty( $_POST['frame'] ),
			'frame_color'  => isset( $_POST['frame_color'] ) ? sanitize_text_field( wp_unslash( $_POST['frame_color'] ) ) : '',
			'frame_width'  => isset( $_POST['frame_width'] ) ? absint( $_POST['frame_width'] ) : 3,
			'frame_radius' => isset( $_POST['frame_radius'] ) ? absint( $_POST['frame_radius'] ) : 16,
			'frame_label'  => isset( $_POST['frame_label'] ) ? sanitize_text_field( wp_unslash( $_POST['frame_label'] ) ) : '',
		);
	}
	// phpcs:enable WordPress.Security.NonceVerification.Missing

	// --- JSON helpers --------------------------------------------------------

	private function send_json_success( $data ): void {
		wp_send_json_success( $data );
	}

	private function send_json_error( string $message, int $status = 400 ): void {
		wp_send_json_error( array( 'message' => $message ), $status );
	}
}
