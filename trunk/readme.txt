=== QRCombinator ===
Contributors: viadomo
Donate link: https://viadomoltd.com/
Tags: qr code, qr, qrcode, static qr, qr generator
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create beautiful, customizable static QR codes for any URL — no account, no license, fully free.

== Description ==

QRCombinator lets you create scannable QR codes that point to any web address. Customize colors, module shape, size, error correction, frames, and logos. Generated QR codes are saved as WordPress media files, ready to download and use anywhere.

= Features =

* Create QR codes for any http or https URL.
* Customize foreground and background colors.
* Choose module shape: square, rounded, or dots.
* Adjust size, margin, and error correction.
* Add a frame with a custom label.
* Embed a logo in the center.
* Download as PNG or SVG.
* Generated images are stored in the WordPress media library.

== Installation ==

1. Upload the `qrcombinator` folder to `/wp-content/plugins/`, or install via Plugins → Add New → Upload.
2. Activate the plugin.
3. Go to **QRCombinator** in the admin menu and create your first code.

== Credits ==

This plugin uses the following open-source libraries:

* [chillerlan/php-qrcode](https://github.com/chillerlan/php-qrcode) — MIT license.
* [chillerlan/php-settings-container](https://github.com/chillerlan/php-settings-container) — MIT license.

Full license texts are included in `src/Vendor/chillerlan/`.

== Frequently Asked Questions ==

= Does this plugin require a license or account? =

No. It is fully free and fully functional. There are no license keys, no accounts, and no paid features.

= Where are my QR codes stored? =

Each QR code is stored as a WordPress post, with the generated image saved as a media attachment in your WordPress media library.

= Does this plugin send any data to external servers? =

No. The plugin runs entirely on your own site and does not connect to any external service.

= Can I customize the look of my QR codes? =

Yes — colors, module shape, size, error correction, frames, and logos are all customizable.

== Screenshots ==

1. Create QR codes from the QRCombinator dashboard.
2. Pick a page or post, or enter any custom URL.
3. Customize colors, module shape, size, error correction, frames, and logos.
4. Saved QR codes are stored in your media library and can be downloaded as PNG or SVG.

== Changelog ==

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.0 =
* Initial release.
