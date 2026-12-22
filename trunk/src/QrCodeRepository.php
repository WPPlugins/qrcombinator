<?php
/**
 * Data access for QR codes stored as custom post type + media attachment.
 *
 * No SQLite and no custom tables: the QR metadata lives in post meta, and the
 * generated image is the post's featured attachment.
 *
 * @package QrCombinator
 */

namespace QrCombinator;

defined( 'ABSPATH' ) || exit;

final class QrCodeRepository {

	const META_TARGET  = '_qrcmb_target';
	const META_OPTIONS = '_qrcmb_options';
	const META_IMAGE   = '_qrcmb_image_id';

	/**
	 * List all QR codes (newest first).
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public function all(): array {
		$posts = get_posts(
			array(
				'post_type'      => PostType::TYPE,
				'post_status'    => array( 'publish', 'draft' ),
				'numberposts'    => -1,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		$out = array();

		foreach ( $posts as $post ) {
			$out[] = $this->hydrate( $post );
		}

		return $out;
	}

	/**
	 * Fetch a single QR code by ID.
	 *
	 * @param int $id Post ID.
	 * @return array<string,mixed>|null
	 */
	public function find( int $id ): ?array {
		$post = get_post( $id );

		if ( null === $post || PostType::TYPE !== $post->post_type ) {
			return null;
		}

		return $this->hydrate( $post );
	}

	/**
	 * Create a QR code post with metadata and return its ID.
	 *
	 * @param string $name    Human-readable name.
	 * @param string $target  Target URL.
	 * @param array  $options Normalized style options.
	 * @return int Post ID.
	 */
	public function create( string $name, string $target, array $options ): int {
		$id = wp_insert_post(
			array(
				'post_type'   => PostType::TYPE,
				'post_status' => 'publish',
				'post_title'  => wp_strip_all_tags( $name ),
			)
		);

		if ( is_wp_error( $id ) || 0 === $id ) {
			return 0;
		}

		update_post_meta( $id, self::META_TARGET, $target );
		update_post_meta( $id, self::META_OPTIONS, QrStyle::encode( $options ) );

		return (int) $id;
	}

	/**
	 * Update a QR code's target and options.
	 *
	 * @param int    $id      Post ID.
	 * @param string $target  New target URL.
	 * @param array  $options New normalized style options.
	 */
	public function update( int $id, string $target, array $options ): void {
		update_post_meta( $id, self::META_TARGET, $target );
		update_post_meta( $id, self::META_OPTIONS, QrStyle::encode( $options ) );
	}

	/**
	 * Delete a QR code and its attachment.
	 *
	 * @param int $id Post ID.
	 * @return bool True on success.
	 */
	public function delete( int $id ): bool {
		$image_id = (int) get_post_meta( $id, self::META_IMAGE, true );

		if ( $image_id > 0 ) {
			wp_delete_attachment( $image_id, true );
		}

		return false !== wp_delete_post( $id, true );
	}

	/**
	 * Attach a generated image to a QR code post.
	 *
	 * @param int $id      QR code post ID.
	 * @param int $image_id Attachment ID.
	 */
	public function set_image( int $id, int $image_id ): void {
		update_post_meta( $id, self::META_IMAGE, (int) $image_id );
		update_post_meta( (int) $image_id, '_wp_attachment_parent_id', $id );
	}

	/**
	 * Convert a post into the hydrated array shape used by the admin UI.
	 *
	 * @param \WP_Post $post
	 * @return array<string,mixed>
	 */
	private function hydrate( \WP_Post $post ): array {
		$image_id = (int) get_post_meta( $post->ID, self::META_IMAGE, true );

		return array(
			'id'         => (int) $post->ID,
			'name'       => (string) $post->post_title,
			'target_url' => (string) get_post_meta( $post->ID, self::META_TARGET, true ),
			'options'    => QrStyle::decode( get_post_meta( $post->ID, self::META_OPTIONS, true ) ),
			'image_url'  => $image_id > 0 ? (string) wp_get_attachment_url( $image_id ) : '',
			'status'     => (string) $post->post_status,
		);
	}
}
