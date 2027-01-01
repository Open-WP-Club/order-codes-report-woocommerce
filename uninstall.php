<?php
/**
 * Runs when the plugin is deleted from the Plugins screen: removes its settings.
 *
 * The codes stored on each order line stay: they belong to the order record.
 *
 * @package OpenWPClub\OrderCodesReport
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'ocrw_settings' );
