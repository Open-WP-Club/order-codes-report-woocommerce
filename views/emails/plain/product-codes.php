<?php
/**
 * "Product codes" email, plain text version.
 *
 * Override it by copying it to yourtheme/woocommerce/emails/plain/product-codes.php.
 *
 * @package OpenWPClub\OrderCodesReport
 *
 * @var WC_Order|null      $order
 * @var list<list<string>> $rows               Header row, then one row per product.
 * @var string             $email_heading
 * @var string             $additional_content
 * @var string             $guest_url          Download link, or empty when the feature is off.
 */

defined( 'ABSPATH' ) || exit;

echo "=================\n";
echo esc_html( wp_strip_all_tags( $email_heading ) );
echo "\n=================\n\n";

/* translators: %s: order number. */
echo esc_html( sprintf( __( 'Here are the product codes for order #%s.', 'order-codes-report-woocommerce' ), $order instanceof WC_Order ? $order->get_order_number() : '' ) ) . "\n\n";

$ocrw_header = $rows[0] ?? array();
foreach ( array_slice( $rows, 1 ) as $ocrw_row ) {
	foreach ( $ocrw_row as $ocrw_index => $ocrw_cell ) {
		echo esc_html( ( $ocrw_header[ $ocrw_index ] ?? '' ) . ': ' . $ocrw_cell ) . "\n";
	}
	echo "\n";
}

if ( '' !== $guest_url ) {
	echo esc_html__( 'Download the product codes file:', 'order-codes-report-woocommerce' ) . "\n" . esc_url_raw( $guest_url ) . "\n\n";
}

if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n\n";
}

echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own filter.
