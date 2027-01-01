<?php
/**
 * Plugin-level hooks: translations, WooCommerce feature compatibility and the Plugins screen links.
 *
 * @package OpenWPClub\OrderCodesReport
 */

defined( 'ABSPATH' ) || exit;

/**
 * Load the plugin translations.
 */
function ocrw_load_textdomain(): void {
	load_plugin_textdomain( 'order-codes-report-woocommerce', false, dirname( plugin_basename( OCRW_FILE ) ) . '/languages' );
}

/**
 * Declare support for High-Performance Order Storage: the plugin reads orders only through the WooCommerce CRUD.
 */
function ocrw_declare_wc_compatibility(): void {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', OCRW_FILE, true );
	}
}

/**
 * Add a Settings link to the plugin's row on the Plugins screen.
 *
 * @param array<int|string, string> $links Existing action links.
 * @return array<int|string, string>
 */
function ocrw_plugin_action_links( array $links ): array {
	$settings = sprintf(
		'<a href="%s">%s</a>',
		esc_url( admin_url( 'admin.php?page=' . \OpenWPClub\OrderCodesReport\Settings::PAGE ) ),
		esc_html__( 'Settings', 'order-codes-report-woocommerce' )
	);
	array_unshift( $links, $settings );

	return $links;
}

/**
 * Add Documentation and Report issues links under the plugin description.
 *
 * @param array<int|string, string> $links Existing row meta links.
 * @param string                    $file  Plugin file of the row.
 * @return array<int|string, string>
 */
function ocrw_plugin_row_meta( array $links, string $file ): array {
	if ( plugin_basename( OCRW_FILE ) !== $file ) {
		return $links;
	}

	$repository = 'https://github.com/Open-WP-Club/order-codes-report-woocommerce';
	$links[]    = sprintf( '<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( $repository . '#readme' ), esc_html__( 'Documentation', 'order-codes-report-woocommerce' ) );
	$links[]    = sprintf( '<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( $repository . '/issues' ), esc_html__( 'Report issues', 'order-codes-report-woocommerce' ) );

	return $links;
}

/**
 * On the Plugins screen, warn when WooCommerce is older than 11.3, which added the customs fields
 * (commodity code, country of origin, customs description).
 */
function ocrw_old_woocommerce_notice(): void {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( null === $screen || 'plugins' !== $screen->id || ! defined( 'WC_VERSION' ) || ! version_compare( WC_VERSION, '11.3', '<' ) || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-warning"><p>%s</p></div>',
		esc_html(
			sprintf(
				/* translators: %s: installed WooCommerce version. */
				__( 'Order Codes Report needs WooCommerce 11.3 or newer for the commodity code, country of origin and customs description. You have WooCommerce %s: until you update, those columns stay empty.', 'order-codes-report-woocommerce' ),
				WC_VERSION
			)
		)
	);
}

/**
 * Rebuild the rewrite rules once after the plugin is installed or updated, so the My Account
 * "Product codes" page works without saving the permalinks by hand.
 */
function ocrw_maybe_flush_rewrite_rules(): void {
	if ( get_option( 'ocrw_version' ) === OCRW_VERSION ) {
		return;
	}

	flush_rewrite_rules( false );
	update_option( 'ocrw_version', OCRW_VERSION, false );
}
