<?php
/**
 * Runs when the plugin is deleted from the Plugins screen: removes its settings, the settings of its email
 * and the per-customer choices.
 *
 * The codes stored on each order line and the unit of measure of products stay: they belong to those records.
 *
 * @package OpenWPClub\OrderCodesReport
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'ocrw_settings' );
delete_option( 'woocommerce_ocrw_product_codes_settings' );
delete_option( 'ocrw_version' );
delete_metadata( 'user', 0, 'ocrw_access', '', true );
