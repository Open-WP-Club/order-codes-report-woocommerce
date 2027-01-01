<?php
/**
 * Plugin Name: Order Codes Report for WooCommerce
 * Plugin URI: https://github.com/Open-WP-Club/order-codes-report-woocommerce
 * Description: Gives customers a spreadsheet of the product codes in each order (SKU, EAN/GTIN, commodity code, country of origin), attached to order emails and downloadable from My Account.
 * Version: 0.1.0
 * Author: Open WP Club
 * Author URI: https://openwpclub.com/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: order-codes-report-woocommerce
 * Domain Path: /languages
 * Requires at least: 6.8
 * Tested up to: 7.1.4
 * Requires PHP: 8.2
 * Requires Plugins: woocommerce
 * WC requires at least: 11.3
 * WC tested up to: 11.3
 *
 * @package OpenWPClub\OrderCodesReport
 */

defined( 'ABSPATH' ) || exit;

define( 'OCRW_VERSION', '0.1.0' );
define( 'OCRW_FILE', __FILE__ );
define( 'OCRW_DIR', plugin_dir_path( __FILE__ ) );
define( 'OCRW_URL', plugin_dir_url( __FILE__ ) );

require_once OCRW_DIR . 'includes/class-columns.php';
require_once OCRW_DIR . 'includes/class-settings.php';
require_once OCRW_DIR . 'includes/class-snapshot.php';
require_once OCRW_DIR . 'includes/class-spreadsheet.php';
require_once OCRW_DIR . 'includes/class-report.php';
require_once OCRW_DIR . 'includes/class-access.php';
require_once OCRW_DIR . 'includes/class-download.php';
require_once OCRW_DIR . 'includes/class-emails.php';
require_once OCRW_DIR . 'includes/class-account.php';
require_once OCRW_DIR . 'includes/functions.php';

use OpenWPClub\OrderCodesReport\Account;
use OpenWPClub\OrderCodesReport\Download;
use OpenWPClub\OrderCodesReport\Emails;
use OpenWPClub\OrderCodesReport\Settings;
use OpenWPClub\OrderCodesReport\Snapshot;

add_action( 'before_woocommerce_init', 'ocrw_declare_wc_compatibility' );
add_action( 'init', 'ocrw_load_textdomain' );

// Settings screen.
add_action( 'admin_menu', array( Settings::class, 'add_page' ), 60 );
add_action( 'admin_init', array( Settings::class, 'register' ) );
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'ocrw_plugin_action_links' );
add_filter( 'plugin_row_meta', 'ocrw_plugin_row_meta', 10, 2 );

// Keep the codes each order was placed with.
add_action( 'woocommerce_checkout_order_created', array( Snapshot::class, 'capture_order' ) );
add_action( 'woocommerce_store_api_checkout_order_processed', array( Snapshot::class, 'capture_order' ) );
add_action( 'woocommerce_order_status_changed', array( Snapshot::class, 'capture_on_status_change' ), 10, 4 );

// Delivery: emails, My Account, the order edit screen and the download handler.
add_filter( 'woocommerce_email_attachments', array( Emails::class, 'attach' ), 10, 4 );
add_filter( 'woocommerce_my_account_my_orders_actions', array( Account::class, 'add_orders_action' ), 10, 2 );
add_action( 'woocommerce_order_details_after_order_table', array( Account::class, 'render_order_button' ) );
add_action( 'woocommerce_admin_order_data_after_order_details', array( Account::class, 'render_admin_link' ) );
add_action( 'admin_post_' . Download::ACTION, array( Download::class, 'handle' ) );
