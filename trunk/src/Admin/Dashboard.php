<?php
/**
 * Admin dashboard: menu, page render, and asset enqueue.
 *
 * The free plugin has a single screen for creating and managing static QR
 * codes. There is no license, statistics, or logging UI.
 *
 * @package QrCombinator
 */

namespace QrCombinator\Admin;

use QrCombinator\QrStyle;

defined( 'ABSPATH' ) || exit;

final class Dashboard {

	const MENU_SLUG = 'qrcombinator';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Register the top-level admin menu page.
	 */
	public function register_menu(): void {
		add_menu_page(
			__( 'QRCombinator', 'qrcombinator' ),
			__( 'QRCombinator', 'qrcombinator' ),
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render' ),
			'dashicons-screenoptions',
			30
		);
	}

	/**
	 * Enqueue CSS/JS only on our admin page.
	 *
	 * @param string $hook_suffix
	 */
	public function enqueue( string $hook_suffix ): void {
		if ( 'toplevel_page_' . self::MENU_SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'qrcmb-admin',
			QRCMB_PLUGIN_URL . 'assets/css/admin.css',
			array( 'dashicons' ),
			QRCMB_VERSION
		);

		wp_enqueue_script(
			'qrcmb-admin',
			QRCMB_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			QRCMB_VERSION,
			true
		);

		wp_localize_script(
			'qrcmb-admin',
			'qrcmbConfig',
			array(
				'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( Ajax::NONCE_ACTION ),
				'defaults' => QrStyle::defaults(),
			)
		);
	}

	/**
	 * Emit a help icon with a hover tooltip.
	 *
	 * @param string $tip
	 */
	private function help( string $tip ): void {
		echo '<span class="qrcmb-help" data-tip="' . esc_attr( $tip ) . '" aria-label="' . esc_attr( $tip ) . '" role="tooltip" tabindex="0">?</span>';
	}

	/**
	 * Render the dashboard page.
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$items = PageList::published_pages();
		?>
		<div class="wrap qrcmb-app">
			<header class="qrcmb-app__header">
				<div>
					<h1 class="qrcmb-app__title"><?php esc_html_e( 'QRCombinator', 'qrcombinator' ); ?> <span class="qrcmb-version">v<?php echo esc_html( QRCMB_VERSION ); ?></span></h1>
					<p class="qrcmb-app__subtitle">
						<?php esc_html_e( 'Create customizable static QR codes for any URL.', 'qrcombinator' ); ?>
					</p>
				</div>
			</header>

			<section class="qrcmb-panel is-active" data-panel="codes">
				<div class="qrcmb-panel__toolbar">
					<h2 class="qrcmb-panel__title"><?php esc_html_e( 'Your QR Codes', 'qrcombinator' ); ?></h2>
					<button type="button" class="qrcmb-btn qrcmb-btn--secondary" id="qrcmb-refresh" data-action="refresh">
						<span class="qrcmb-btn__icon" aria-hidden="true">&#x21bb;</span>
						<?php esc_html_e( 'Refresh', 'qrcombinator' ); ?>
					</button>
				</div>

				<div class="qrcmb-card qrcmb-card--form">
					<h3 class="qrcmb-card__title"><?php esc_html_e( 'Create a QR code', 'qrcombinator' ); ?></h3>
					<div class="qrcmb-builder">
						<div class="qrcmb-builder__fields">
							<form id="qrcmb-create-form" class="qrcmb-form">
								<div class="qrcmb-field">
									<label for="qrcmb-name"><?php esc_html_e( 'Name', 'qrcombinator' ); ?> <?php $this->help( __( 'A friendly name to identify this QR code.', 'qrcombinator' ) ); ?></label>
									<input type="text" id="qrcmb-name" name="name" required placeholder="<?php esc_attr_e( 'e.g. Summer flyer', 'qrcombinator' ); ?>" />
									<p class="qrcmb-notice qrcmb-notice--error" id="qrcmb-name-notice" hidden></p>
								</div>

								<div class="qrcmb-field">
									<label for="qrcmb-asset-id"><?php esc_html_e( 'Page or post', 'qrcombinator' ); ?> <?php $this->help( __( 'Pick a published page or post to fill in its address below. You can still type or edit the URL manually.', 'qrcombinator' ) ); ?></label>
									<select id="qrcmb-asset-id" name="asset_id">
										<option value=""><?php esc_html_e( '— Select a page or post —', 'qrcombinator' ); ?></option>
										<?php foreach ( $items as $item ) : ?>
											<option value="<?php echo esc_attr( $item['id'] ); ?>" data-url="<?php echo esc_attr( $item['url'] ); ?>" data-type="<?php echo esc_attr( $item['type'] ); ?>"><?php echo esc_html( $item['title'] ); ?> (<?php echo 'post' === $item['type'] ? esc_html__( 'Post', 'qrcombinator' ) : esc_html__( 'Page', 'qrcombinator' ); ?>)</option>
										<?php endforeach; ?>
									</select>
									<?php if ( empty( $items ) ) : ?>
										<p class="qrcmb-meta"><?php esc_html_e( 'No published pages or posts found. Type a URL below instead.', 'qrcombinator' ); ?></p>
									<?php endif; ?>
								</div>

								<div class="qrcmb-field">
									<label for="qrcmb-url"><?php esc_html_e( 'Destination URL', 'qrcombinator' ); ?> <?php $this->help( __( 'The full web address the QR code opens. Only http and https links are allowed.', 'qrcombinator' ) ); ?></label>
									<input type="url" id="qrcmb-url" name="target_url" required placeholder="https://example.com/landing" />
								</div>

								<div class="qrcmb-field">
									<button type="submit" class="qrcmb-btn qrcmb-btn--primary"><?php esc_html_e( 'Create QR code', 'qrcombinator' ); ?></button>
								</div>
								<div class="qrcmb-notice" id="qrcmb-create-notice" hidden></div>
							</form>
						</div>
						<div class="qrcmb-builder__studio">
							<div class="qrcmb-builder__preview">
								<div class="qrcmb-preview">
									<img id="qrcmb-preview-img" alt="<?php esc_attr_e( 'QR code preview', 'qrcombinator' ); ?>" />
								</div>
							</div>
							<div class="qrcmb-builder__tools">
								<div class="qrcmb-editor__tools">
									<button type="button" class="qrcmb-tool is-active" data-tool="colors" title="<?php esc_attr_e( 'Colors', 'qrcombinator' ); ?>"><span class="dashicons dashicons-art"></span></button>
									<button type="button" class="qrcmb-tool" data-tool="shape" title="<?php esc_attr_e( 'Shape', 'qrcombinator' ); ?>"><span class="dashicons dashicons-grid-view"></span></button>
									<button type="button" class="qrcmb-tool" data-tool="size" title="<?php esc_attr_e( 'Size', 'qrcombinator' ); ?>"><span class="dashicons dashicons-editor-expand"></span></button>
									<button type="button" class="qrcmb-tool" data-tool="ecc" title="<?php esc_attr_e( 'Error correction', 'qrcombinator' ); ?>"><span class="dashicons dashicons-shield-alt"></span></button>
									<button type="button" class="qrcmb-tool" data-tool="frame" title="<?php esc_attr_e( 'Frame', 'qrcombinator' ); ?>"><span class="dashicons dashicons-screenoptions"></span></button>
									<button type="button" class="qrcmb-tool" data-tool="label" title="<?php esc_attr_e( 'Label', 'qrcombinator' ); ?>"><span class="dashicons dashicons-text"></span></button>
									<button type="button" class="qrcmb-tool" data-tool="logo" title="<?php esc_attr_e( 'Logo', 'qrcombinator' ); ?>"><span class="dashicons dashicons-format-image"></span></button>
									<button type="button" class="qrcmb-tool qrcmb-tool--reset" id="qrcmb-reset" title="<?php esc_attr_e( 'Reset to defaults', 'qrcombinator' ); ?>"><span class="dashicons dashicons-image-rotate"></span></button>
								</div>

								<div class="qrcmb-popover" data-popover="colors">
									<div class="qrcmb-field">
										<label for="qrcmb-fg"><?php esc_html_e( 'Foreground color', 'qrcombinator' ); ?></label>
										<input type="color" id="qrcmb-fg" name="fg_color" value="#000000" />
									</div>
									<div class="qrcmb-field">
										<label for="qrcmb-bg"><?php esc_html_e( 'Background color', 'qrcombinator' ); ?></label>
										<input type="color" id="qrcmb-bg" name="bg_color" value="#ffffff" />
									</div>
								</div>

								<div class="qrcmb-popover" data-popover="shape" hidden>
									<div class="qrcmb-field">
										<label for="qrcmb-shape"><?php esc_html_e( 'Module shape', 'qrcombinator' ); ?></label>
										<select id="qrcmb-shape" name="shape">
											<option value="square"><?php esc_html_e( 'Square', 'qrcombinator' ); ?></option>
											<option value="rounded"><?php esc_html_e( 'Rounded', 'qrcombinator' ); ?></option>
											<option value="dots"><?php esc_html_e( 'Dots', 'qrcombinator' ); ?></option>
										</select>
									</div>
									<div class="qrcmb-field">
										<label for="qrcmb-dot-scale"><?php esc_html_e( 'Dot size', 'qrcombinator' ); ?></label>
										<input type="number" id="qrcmb-dot-scale" name="dot_scale" min="0.5" max="1.0" step="0.05" value="0.7" />
									</div>
								</div>

								<div class="qrcmb-popover" data-popover="size" hidden>
									<div class="qrcmb-field">
										<label for="qrcmb-margin"><?php esc_html_e( 'Margin (modules)', 'qrcombinator' ); ?></label>
										<input type="number" id="qrcmb-margin" name="margin" min="0" max="20" value="4" />
									</div>
									<div class="qrcmb-field">
										<label for="qrcmb-scale"><?php esc_html_e( 'Size (px/module)', 'qrcombinator' ); ?></label>
										<input type="number" id="qrcmb-scale" name="scale" min="1" max="50" value="8" />
									</div>
								</div>

								<div class="qrcmb-popover" data-popover="ecc" hidden>
									<div class="qrcmb-field">
										<label for="qrcmb-ecc"><?php esc_html_e( 'Error correction', 'qrcombinator' ); ?></label>
										<select id="qrcmb-ecc" name="ecc">
											<option value="L">L (7%)</option>
											<option value="M" selected>M (15%)</option>
											<option value="Q">Q (25%)</option>
											<option value="H">H (30%)</option>
										</select>
									</div>
								</div>

								<div class="qrcmb-popover" data-popover="frame" hidden>
									<div class="qrcmb-field">
										<label class="qrcmb-check"><input type="checkbox" id="qrcmb-frame" name="frame" value="1" /> <?php esc_html_e( 'Add a frame', 'qrcombinator' ); ?></label>
									</div>
									<div class="qrcmb-field">
										<label for="qrcmb-frame-color"><?php esc_html_e( 'Frame color', 'qrcombinator' ); ?></label>
										<input type="color" id="qrcmb-frame-color" name="frame_color" value="#000000" />
									</div>
									<div class="qrcmb-field">
										<label for="qrcmb-frame-width"><?php esc_html_e( 'Frame thickness (px)', 'qrcombinator' ); ?></label>
										<input type="number" id="qrcmb-frame-width" name="frame_width" min="1" max="15" value="3" />
									</div>
									<div class="qrcmb-field">
										<label for="qrcmb-frame-radius"><?php esc_html_e( 'Border radius (px)', 'qrcombinator' ); ?></label>
										<input type="number" id="qrcmb-frame-radius" name="frame_radius" min="0" max="50" value="16" />
									</div>
								</div>

								<div class="qrcmb-popover" data-popover="label" hidden>
									<div class="qrcmb-field">
										<label for="qrcmb-frame-label"><?php esc_html_e( 'Frame label', 'qrcombinator' ); ?></label>
										<input type="text" id="qrcmb-frame-label" name="frame_label" maxlength="64" placeholder="<?php esc_attr_e( 'Scan me', 'qrcombinator' ); ?>" />
									</div>
								</div>

								<div class="qrcmb-popover" data-popover="logo" hidden>
									<div class="qrcmb-field">
										<label for="qrcmb-logo-file"><?php esc_html_e( 'Logo image', 'qrcombinator' ); ?></label>
										<input type="file" id="qrcmb-logo-file" accept="image/png,image/jpeg" />
										<p class="qrcmb-meta"><?php esc_html_e( 'PNG or JPG, max 1 MB. Square images with transparency work best. Error correction is raised to Q automatically so the code stays scannable.', 'qrcombinator' ); ?></p>
									</div>
									<div class="qrcmb-logo-preview" id="qrcmb-logo-preview" hidden>
										<img id="qrcmb-logo-thumb" alt="<?php esc_attr_e( 'Logo preview', 'qrcombinator' ); ?>" />
										<button type="button" class="qrcmb-btn qrcmb-btn--danger" id="qrcmb-logo-remove"><?php esc_html_e( 'Remove logo', 'qrcombinator' ); ?></button>
									</div>
									<input type="hidden" id="qrcmb-logo-url" name="logo" value="" />
								</div>
							</div>
						</div>
					</div>
				</div>

				<div class="qrcmb-grid" id="qrcmb-codes-grid"></div>
			</section>

			<footer class="qrcmb-footer">
				<span><?php esc_html_e( 'Created by', 'qrcombinator' ); ?> <a href="https://viadomoltd.com/" target="_blank" rel="noopener noreferrer">Viadomo Ltd</a></span>
				<span><?php esc_html_e( 'Licensed under GPL-2.0-or-later', 'qrcombinator' ); ?></span>
				<span><?php esc_html_e( 'Includes', 'qrcombinator' ); ?> <a href="https://github.com/chillerlan/php-qrcode" target="_blank" rel="noopener noreferrer">chillerlan/php-qrcode</a> &amp; <a href="https://github.com/chillerlan/php-settings-container" target="_blank" rel="noopener noreferrer">php-settings-container</a> (MIT).</span>
			</footer>
		</div>
		<?php
	}
}
