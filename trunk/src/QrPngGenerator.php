<?php
/**
 * PNG QR generation.
 *
 * Primary path: rasterize the exact SVG (produced by QrSvgGenerator) with
 * Imagick — pixel-perfect, identical to the preview, including rounded
 * corners, dots, frame, and label.
 *
 * Fallback path (no Imagick): render with GD at 4x supersampling and
 * downsample, with manual rounded rectangles, so the result stays smooth and
 * faithful to the SVG styling.
 *
 * @package QrCombinator
 */

namespace QrCombinator;

use QrCombinator\Vendor\chillerlan\QRCode\QRCode;
use QrCombinator\Vendor\chillerlan\QRCode\QROptions;

defined( 'ABSPATH' ) || exit;

final class QrPngGenerator {

	private const ECC_MAP = array(
		'L' => QRCode::ECC_L,
		'M' => QRCode::ECC_M,
		'Q' => QRCode::ECC_Q,
		'H' => QRCode::ECC_H,
	);

	/**
	 * Render a QR code as a PNG binary string.
	 *
	 * Drawn natively with GD at 4x supersampling (then downsampled), mirroring
	 * the SVG renderer exactly: colors, square/rounded/dots shapes, finder
	 * "eyes", frame with rounded corners, and label.
	 *
	 * @param string $data
	 * @param array  $style
	 * @return string PNG bytes.
	 */
	public static function render( string $data, array $style = array() ): string {
		$s = QrStyle::normalize( $style );

		return self::render_gd( $data, $s );
	}

	/**
	 * GD renderer: supersampled raster mirroring the SVG exactly.
	 *
	 * Outputs at 3x the preview scale (capped at ~1200px) for a high-quality
	 * download, drawn at 2x supersampling for smooth anti-aliased edges.
	 *
	 * @param string $data
	 * @param array  $s Normalized style.
	 * @return string PNG bytes.
	 */
	private static function render_gd( string $data, array $s ): string {
		$options = new QROptions( array(
			'eccLevel'     => self::ECC_MAP[ $s['ecc'] ],
			'addQuietzone' => false,
		) );

		$qr    = new QRCode( $options );
		$qr->addByteSegment( $data );
		$cells = $qr->getQRMatrix()->getMatrix( true );
		$size  = count( $cells );

		// Resolution: 3x the preview scale, capped so the PNG stays reasonable.
		$total_mods = $size + 2 * $s['margin'];
		$ratio      = 3;
		$out_module = $s['scale'] * $ratio;

		if ( $out_module * $total_mods > 1200 ) {
			$out_module = max( 2, (int) floor( 1200 / $total_mods ) );
			$ratio      = $out_module / $s['scale'];
		}

		$ss     = 2; // supersampling for anti-aliased edges.
		$module = $out_module * $ss;
		$margin = $s['margin'];

		$frame_w = (int) round( $s['frame_width'] * $ratio );
		$frame_r = (int) round( $s['frame_radius'] * $ratio );

		$qr_px   = ( $size + 2 * $margin ) * $module;
		$pad     = $s['frame'] ? $module * 3 : 0;
		$label_h = ( $s['frame'] && '' !== $s['frame_label'] ) ? $module * 6 : 0;
		$W       = $qr_px + 2 * $pad;
		$H       = $W + $label_h;

		$img = imagecreatetruecolor( $W, $H );

		$bg = self::color( $img, $s['bg_color'] );
		$fg = self::color( $img, $s['fg_color'] );
		$fr = self::color( $img, $s['frame_color'] );

		imagefilledrectangle( $img, 0, 0, $W - 1, $H - 1, $bg );

		if ( $s['frame'] ) {
			$sw     = max( $ss, $frame_w * $ss );
			$radius = max( 0, $frame_r * $ss );
			$frame_bottom = $H - $label_h - 1;

			// Rounded frame: outer fill + inner punch-out in bg color.
			self::filled_rounded_rect( $img, 0, 0, $W - 1, $frame_bottom, $radius, $fr );
			self::filled_rounded_rect( $img, $sw, $sw, $W - 1 - $sw, $frame_bottom - $sw, max( 0, $radius - $sw ), $bg );
		}

		$qx     = $pad + $margin * $module;
		$qy     = $pad + $margin * $module;
		$finder = self::finder_set( $size );
		$dots   = ( 'dots' === $s['shape'] );
		$rounded = ( 'rounded' === $s['shape'] );
		$dot_r  = max( 1, (int) round( $s['dot_scale'] * $module * 0.5 ) );
		$mod_r  = (int) round( $module * 0.3 );
		$eye_r  = (int) round( $module * 0.25 );

		foreach ( $cells as $y => $row ) {
			foreach ( $row as $x => $dark ) {
				if ( empty( $dark ) ) {
					continue;
				}

				$cx  = $qx + $x * $module;
				$cy  = $qy + $y * $module;
				$key = $y . ',' . $x;

				if ( isset( $finder[ $key ] ) ) {
					// Finder "eye": rounded square, matching the SVG.
					self::filled_rounded_rect( $img, $cx, $cy, $cx + $module - 1, $cy + $module - 1, $eye_r, $fg );
				} elseif ( $dots ) {
					imagefilledellipse( $img, $cx + (int) ( $module / 2 ), $cy + (int) ( $module / 2 ), $dot_r * 2, $dot_r * 2, $fg );
				} elseif ( $rounded ) {
					self::filled_rounded_rect( $img, $cx, $cy, $cx + $module - 1, $cy + $module - 1, $mod_r, $fg );
				} else {
					imagefilledrectangle( $img, $cx, $cy, $cx + $module - 1, $cy + $module - 1, $fg );
				}
			}
		}

		if ( '' !== $s['logo'] ) {
			$logo_path = Storage::logo_path( $s['logo'] );

			if ( '' !== $logo_path && is_readable( $logo_path ) ) {
				$logo = @imagecreatefromstring( (string) file_get_contents( $logo_path ) );

				if ( false !== $logo ) {
					$box = (int) round( $qr_px * 0.26 );
					$lsz = (int) round( $qr_px * 0.20 );
					$qcx = $pad + (int) ( $qr_px / 2 );
					$qcy = $pad + (int) ( $qr_px / 2 );

					self::filled_rounded_rect( $img, $qcx - (int) ( $box / 2 ), $qcy - (int) ( $box / 2 ), $qcx + (int) ( $box / 2 ), $qcy + (int) ( $box / 2 ), (int) ( $box * 0.18 ), $bg );

					$lw    = imagesx( $logo );
					$lh    = imagesy( $logo );
					$scale = min( $lsz / max( 1, $lw ), $lsz / max( 1, $lh ) );
					$w     = max( 1, (int) round( $lw * $scale ) );
					$h     = max( 1, (int) round( $lh * $scale ) );

					imagealphablending( $img, true );
					imagecopyresampled( $img, $logo, $qcx - (int) ( $w / 2 ), $qcy - (int) ( $h / 2 ), 0, 0, $w, $h, $lw, $lh );
				}
			}
		}

		if ( $s['frame'] && '' !== $s['frame_label'] ) {
			$fs   = (int) round( $module * 0.45 );
			$text = $s['frame_label'];
			$tx   = (int) ( $W / 2 - strlen( $text ) * $fs * 0.3 );
			$ty   = $H - (int) ( $label_h / 2 ) - (int) ( $fs * 0.4 );
			imagestring( $img, 5, max( 0, $tx ), max( 0, $ty ), $text, $fr );
		}

		$out_w = (int) ( $W / $ss );
		$out_h = (int) ( $H / $ss );
		$out   = imagecreatetruecolor( $out_w, $out_h );
		imagecopyresampled( $out, $img, 0, 0, 0, 0, $out_w, $out_h, $W, $H );

		ob_start();
		imagepng( $out );
		$png = ob_get_clean();

		return $png;
	}

	/**
	 * Draw a filled rounded rectangle.
	 *
	 * @param resource $img
	 * @param int      $x1
	 * @param int      $y1
	 * @param int      $x2
	 * @param int      $y2
	 * @param int      $r  Corner radius.
	 * @param int      $color
	 */
	private static function filled_rounded_rect( $img, int $x1, int $y1, int $x2, int $y2, int $r, int $color ): void {
		$w = $x2 - $x1;
		$h = $y2 - $y1;
		$r = min( $r, (int) floor( $w / 2 ), (int) floor( $h / 2 ) );

		imagefilledrectangle( $img, $x1 + $r, $y1, $x2 - $r, $y2, $color );
		imagefilledrectangle( $img, $x1, $y1 + $r, $x2, $y2 - $r, $color );
		imagefilledellipse( $img, $x1 + $r, $y1 + $r, $r * 2, $r * 2, $color );
		imagefilledellipse( $img, $x2 - $r, $y1 + $r, $r * 2, $r * 2, $color );
		imagefilledellipse( $img, $x1 + $r, $y2 - $r, $r * 2, $r * 2, $color );
		imagefilledellipse( $img, $x2 - $r, $y2 - $r, $r * 2, $r * 2, $color );
	}

	/**
	 * Allocate a GD color from a hex string.
	 *
	 * @param resource $img
	 * @param string   $hex
	 * @return int
	 */
	private static function color( $img, string $hex ): int {
		$hex = ltrim( $hex, '#' );

		return imagecolorallocate( $img, hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
	}

	/**
	 * Build a lookup set of the three 7x7 finder-pattern regions.
	 *
	 * @param int $size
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
}
