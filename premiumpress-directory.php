<?php
/**
 * Plugin Name:       PremiumPress Directory – Business Listings, Maps & Reviews
 * Plugin URI:        https://www.premiumpress.com/plugin/premiumpress-directory/
 * Description:       Add a business directory to any WordPress site: listings, categories, locations, search with a map, reviews and front-end submission.
 * Version:           1.1.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            PremiumPress
 * Author URI:        https://www.premiumpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       premiumpress-directory
 *
 * @package PremiumPress
 */

defined( 'ABSPATH' ) || exit;

define( 'PREMIUMPRESS_VERSION', '1.1.0' );
define( 'PREMIUMPRESS_FILE', __FILE__ );
define( 'PREMIUMPRESS_DIR', plugin_dir_path( __FILE__ ) );
define( 'PREMIUMPRESS_URL', plugin_dir_url( __FILE__ ) );

require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-compat.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-profiles.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-post-types.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-meta.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-settings.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-fields.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-admin-ui.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-admin-editor.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-admin-reviews.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-admin-listings.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-listing.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-frontend.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-design.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-listings-grid.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-geo.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-map.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-search.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-pages.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-antispam.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-emails.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-lifecycle.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-submit.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-engage.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-sample.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-wizard.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-porting.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-switch.php';
require_once PREMIUMPRESS_DIR . 'includes/class-premiumpress-plugin.php';

register_activation_hook( __FILE__, array( 'PremiumPress_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'PremiumPress_Plugin', 'deactivate' ) );

PremiumPress_Plugin::instance();
