<?php
/**
 * On-the-fly, fully-customizable SVG QR generation.
 *
 * Renders vector SVG directly from the slug/target data using the isolated
 * MIT-licensed chillerlan QR library (namespaced under QrCombinator\Vendor)
 * for the matrix, then draws custom modules: color, shape (square / rounded /
 * dots), quiet-zone margin, scale, and an optional frame with a label.
 *
 * Nothing is written to disk or persisted — SVG is generated on demand.
 *
 * @package QrCombinator
 */

namespace QrCombinator;

use QrCombinator\Vendor\chillerlan\QRCode\QRCode;
use QrCombinator\Vendor\chillerlan\QRCode\QROptions;

defined( 'ABSPATH' ) || exit;

final class QrSvgGenerator {

	/** @var array<string,int> ECC level -> chillerlan constant. */
	private const ECC_MAP = array(
		'L' => QRCode::ECC_L,
		'M' => QRCode::ECC_M,
		'Q' => QRCode::ECC_Q,
		'H' => QRCode::ECC_H,
	);

	/**
	 * Render a QR code for a payload as a standalone SVG string.
	 *
	 * @param string $data  The payload (redirect URL).
	 * @param array  $style Customization options (see QrStyle).
	 * @return string SVG markup.
	 */
	public static function render( string $data, array $style = array() ): string {
		$s = QrStyle::normalize( $style );

		$options = new QROptions( array(
			'eccLevel'     => self::ECC_MAP[ $s['ecc'] ],
			'addQuietzone' => false,
		) );

		$qr     = new QRCode( $options );
		$qr->addByteSegment( $data );
		$matrix = $qr->getQRMatrix();
		$cells  = $matrix->getMatrix( true );
		$size   = count( $cells );

		$module = $s['scale'];                 // px per module
		$margin = $s['margin'];                // quiet zone in modules
		$qr_px  = ( $size + 2 * $margin ) * $module;

		// Optional frame + label.
		$pad     = $s['frame'] ? $module * 3 : 0;
		$label_h = ( $s['frame'] && '' !== $s['frame_label'] ) ? $module * 6 : 0;
		$width   = $qr_px + 2 * $pad;
		$height  = $width + $label_h;

		// QR origin: the quiet zone (margin) sits evenly on all four sides.
		$qx = $pad + $margin * $module;
		$qy = $pad + $margin * $module;

		$svg  = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $width . ' ' . $height . '" width="' . $width . '" height="' . $height . '">';
		$svg .= '<rect x="0" y="0" width="' . $width . '" height="' . $height . '" fill="' . $s['bg_color'] . '"/>';

		if ( $s['frame'] ) {
			$sw  = $s['frame_width'];
			$frx = $s['frame_radius'];
			$svg .= '<rect x="' . $sw . '" y="' . $sw . '" width="' . ( $width - 2 * $sw ) . '" height="' . ( $height - $label_h - 2 * $sw ) . '" rx="' . $frx . '" fill="none" stroke="' . $s['frame_color'] . '" stroke-width="' . $sw . '"/>';
		}

		$fg     = $s['fg_color'];
		$finder = self::finder_set( $size );

		foreach ( $cells as $y => $row ) {
			foreach ( $row as $x => $dark ) {
				if ( empty( $dark ) ) {
					continue;
				}

				$cx = $qx + $x * $module;
				$cy = $qy + $y * $module;
				$key = $y . ',' . $x;

				if ( isset( $finder[ $key ] ) ) {
					// Finder "eye": solid rounded square for reliable scanning.
					$svg .= '<rect x="' . $cx . '" y="' . $cy . '" width="' . $module . '" height="' . $module . '" rx="' . self::f( $module * 0.25 ) . '" fill="' . $fg . '"/>';
				} elseif ( 'dots' === $s['shape'] ) {
					$r = $s['dot_scale'] * $module * 0.5;
					$svg .= '<circle cx="' . self::f( $cx + $module / 2 ) . '" cy="' . self::f( $cy + $module / 2 ) . '" r="' . self::f( $r ) . '" fill="' . $fg . '"/>';
				} elseif ( 'rounded' === $s['shape'] ) {
					$svg .= '<rect x="' . $cx . '" y="' . $cy . '" width="' . $module . '" height="' . $module . '" rx="' . self::f( $module * 0.3 ) . '" fill="' . $fg . '"/>';
				} else {
					$svg .= '<rect x="' . $cx . '" y="' . $cy . '" width="' . $module . '" height="' . $module . '" fill="' . $fg . '"/>';
				}
			}
		}

		if ( '' !== $s['logo'] ) {
			$path = Storage::logo_path( $s['logo'] );

			if ( '' !== $path && is_readable( $path ) ) {
				$logo_data = base64_encode( (string) file_get_contents( $path ) );
				$logo_mime = self::mime( $path );

				$logo_box  = $qr_px * 0.26;
				$logo_size = $qr_px * 0.20;
				$lcx       = $pad + $qr_px / 2;
				$lcy       = $pad + $qr_px / 2;

				$svg .= '<rect x="' . self::f( $lcx - $logo_box / 2 ) . '" y="' . self::f( $lcy - $logo_box / 2 ) . '" width="' . self::f( $logo_box ) . '" height="' . self::f( $logo_box ) . '" rx="' . self::f( $logo_box * 0.18 ) . '" fill="' . $s['bg_color'] . '"/>';
				$svg .= '<image x="' . self::f( $lcx - $logo_size / 2 ) . '" y="' . self::f( $lcy - $logo_size / 2 ) . '" width="' . self::f( $logo_size ) . '" height="' . self::f( $logo_size ) . '" href="data:' . $logo_mime . ';base64,' . $logo_data . '" preserveAspectRatio="xMidYMid meet"/>';
			}
		}

		if ( $s['frame'] && '' !== $s['frame_label'] ) {
			$fs = max( 1, (int) round( $module * 2.4 ) );
			$svg .= '<text x="' . ( $width / 2 ) . '" y="' . ( $height - $label_h / 2 + $fs / 3 ) . '" text-anchor="middle" font-family="Arial, sans-serif" font-size="' . $fs . '" fill="' . $s['frame_color'] . '">' . esc_html( $s['frame_label'] ) . '</text>';
		}

		$svg .= '</svg>';

		return $svg;
	}

	/**
	 * Build a lookup set of the three 7x7 finder-pattern regions.
	 *
	 * @param int $size Matrix size (modules, excluding quiet zone).
	 * @return array<string,bool>
	 */
	private static function finder_set( int $size ): array {
		$set     = array();
		$corners = array(
			array( 0, 0 ),
			array( $size - 7, 0 ),
			array( 0, $size - 7 ),
		);

		foreach ( $corners as $c ) {
			for ( $dy = 0; $dy < 7; $dy++ ) {
				for ( $dx = 0; $dx < 7; $dx++ ) {
					$set[ ( $c[1] + $dy ) . ',' . ( $c[0] + $dx ) ] = true;
				}
			}
		}

		return $set;
	}

	/**
	 * Render a QR code and return it as an <img>-safe data URI.
	 *
	 * @param string $data
	 * @param array  $style
	 * @return string data:image/svg+xml URI.
	 */
	public static function data_uri( string $data, array $style = array() ): string {
		$svg = self::render( $data, $style );

		return 'data:image/svg+xml;base64,' . base64_encode( $svg );
	}

	/**
	 * Format a float cleanly for SVG attributes.
	 *
	 * @param float $v
	 * @return string
	 */
	private static function f( float $v ): string {
		return rtrim( rtrim( sprintf( '%.2f', $v ), '0' ), '.' );
	}

	/**
	 * Determine the MIME type of a logo file from its extension.
	 *
	 * @param string $path
	 * @return string
	 */
	private static function mime( string $path ): string {
		$ext = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );

		return ( 'jpg' === $ext || 'jpeg' === $ext ) ? 'image/jpeg' : 'image/png';
	}
}
