<?php
/**
 * Plugin Name:       QRCombinator
 * Plugin URI:        https://qrcombinator.com/
 * Description:       Create beautiful, customizable static QR codes for any URL. Generated codes are stored as WordPress media files.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      8.1
 * Author:            Viadomo Ltd
 * Author URI:        https://viadomoltd.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       qrcombinator
 * Domain Path:       /languages
 *
 * @package QrCombinator
 */

namespace QrCombinator;

defined( 'ABSPATH' ) || exit;

define( 'QRCMB_VERSION', '1.0.0' );
define( 'QRCMB_PLUGIN_FILE', __FILE__ );
define( 'QRCMB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'QRCMB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'QRCMB_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'QRCMB_SLUG', 'qrcombinator' );
define( 'QRCMB_PREFIX', 'qrcmb' );

require_once QRCMB_PLUGIN_DIR . 'src/Autoloader.php';

Autoloader::register();

require_once QRCMB_PLUGIN_DIR . 'src/functions.php';

register_activation_hook( QRCMB_PLUGIN_FILE, array( __NAMESPACE__ . '\\Plugin', 'activate' ) );
register_deactivation_hook( QRCMB_PLUGIN_FILE, array( __NAMESPACE__ . '\\Plugin', 'deactivate' ) );

Plugin::boot();
