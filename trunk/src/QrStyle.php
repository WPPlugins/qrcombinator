<?php
/**
 * QR customization options: defaults, validation, and normalization.
 *
 * @package QrCombinator
 */

namespace QrCombinator;

defined( 'ABSPATH' ) || exit;

final class QrStyle {

	const SHAPES = array( 'square', 'rounded', 'dots' );
	const ECC    = array( 'L', 'M', 'Q', 'H' );

	/**
	 * Default customization options.
	 *
	 * @return array
	 */
	public static function defaults(): array {
		return array(
			'fg_color'    => '#000000',
			'bg_color'    => '#ffffff',
			'shape'       => 'square',
			'margin'      => 4,
			'scale'       => 8,
			'ecc'         => 'M',
			'dot_scale'   => 0.7,
			'logo'        => '',
			'frame'       => false,
			'frame_color' => '#000000',
			'frame_width' => 3,
			'frame_radius'=> 16,
			'frame_label' => '',
		);
	}

	/**
	 * Normalize raw (user) input into valid options, filling defaults.
	 *
	 * @param array $raw
	 * @return array
	 */
	public static function normalize( array $raw ): array {
		$d = self::defaults();

		$logo = sanitize_text_field( (string) ( $raw['logo'] ?? '' ) );
		$ecc  = in_array( $raw['ecc'] ?? '', self::ECC, true ) ? $raw['ecc'] : $d['ecc'];

		// A centered logo destroys data modules; raise error correction to Q
		// so the code remains reliably scannable.
		if ( '' !== $logo && ( 'L' === $ecc || 'M' === $ecc ) ) {
			$ecc = 'Q';
		}

		$out = array(
			'fg_color'    => self::color( $raw['fg_color'] ?? '', $d['fg_color'] ),
			'bg_color'    => self::color( $raw['bg_color'] ?? '', $d['bg_color'] ),
			'shape'       => in_array( $raw['shape'] ?? '', self::SHAPES, true ) ? $raw['shape'] : $d['shape'],
			'margin'      => self::clamp( (int) ( $raw['margin'] ?? $d['margin'] ), 0, 20, $d['margin'] ),
			'scale'       => self::clamp( (int) ( $raw['scale'] ?? $d['scale'] ), 1, 50, $d['scale'] ),
			'ecc'         => $ecc,
			'dot_scale'   => self::clamp_float( (float) ( $raw['dot_scale'] ?? $d['dot_scale'] ), 0.5, 1.0, $d['dot_scale'] ),
			'logo'        => $logo,
			'frame'       => ! empty( $raw['frame'] ),
			'frame_color' => self::color( $raw['frame_color'] ?? '', $d['frame_color'] ),
			'frame_width' => self::clamp( (int) ( $raw['frame_width'] ?? $d['frame_width'] ), 1, 15, $d['frame_width'] ),
			'frame_radius'=> self::clamp( (int) ( $raw['frame_radius'] ?? $d['frame_radius'] ), 0, 50, $d['frame_radius'] ),
			'frame_label' => mb_substr( sanitize_text_field( $raw['frame_label'] ?? '' ), 0, 64 ),
		);

		return $out;
	}

	/**
	 * Decode a stored options value (JSON string or array) into normalized options.
	 *
	 * @param string|array|null $stored
	 * @return array
	 */
	public static function decode( $stored ): array {
		if ( is_array( $stored ) ) {
			return self::normalize( $stored );
		}

		if ( is_string( $stored ) && '' !== $stored ) {
			$data = json_decode( $stored, true );

			return self::normalize( is_array( $data ) ? $data : array() );
		}

		return self::defaults();
	}

	/**
	 * Encode options for storage.
	 *
	 * @param array $options
	 * @return string
	 */
	public static function encode( array $options ): string {
		return wp_json_encode( self::normalize( $options ) );
	}

	/**
	 * Validate a hex color, falling back to a default.
	 *
	 * @param mixed  $value
	 * @param string $default
	 * @return string
	 */
	private static function color( $value, string $default ): string {
		$value = trim( (string) $value );

		if ( 1 === preg_match( '/^#[0-9a-fA-F]{6}$/', $value ) ) {
			return strtolower( $value );
		}

		return $default;
	}

	/**
	 * Clamp an integer within [min,max], falling back to a default when invalid.
	 *
	 * @param int $value
	 * @param int $min
	 * @param int $max
	 * @param int $default
	 * @return int
	 */
	private static function clamp( int $value, int $min, int $max, int $default ): int {
		if ( $value < $min || $value > $max ) {
			return $default;
		}

		return $value;
	}

	/**
	 * Clamp a float within [min,max], falling back to a default when invalid.
	 *
	 * @param float $value
	 * @param float $min
	 * @param float $max
	 * @param float $default
	 * @return float
	 */
	private static function clamp_float( float $value, float $min, float $max, float $default ): float {
		if ( $value < $min || $value > $max ) {
			return $default;
		}

		return $value;
	}
}
