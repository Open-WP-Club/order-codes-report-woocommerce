<?php
/**
 * "Product codes" email, HTML version.
 *
 * Override it by copying it to yourtheme/woocommerce/emails/product-codes.php.
 *
 * @package OpenWPClub\OrderCodesReport
 *
 * @var WC_Order|null      $order
 * @var list<list<string>> $rows               Header row, then one row per product.
 * @var string             $email_heading
 * @var string             $additional_content
 * @var string             $guest_url          Download link, or empty when the feature is off.
 * @var WC_Email           $email
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_header', $email_heading, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own email hook.
?>

<p>
	<?php
	if ( $order instanceof WC_Order && '' !== $order->get_billing_first_name() ) {
		/* translators: %s: customer first name. */
		printf( esc_html__( 'Hi %s,', 'order-codes-report-woocommerce' ), esc_html( $order->get_billing_first_name() ) );
	} else {
		esc_html_e( 'Hi,', 'order-codes-report-woocommerce' );
	}
	?>
</p>
<p>
	<?php
	/* translators: %s: order number. */
	printf( esc_html__( 'Here are the product codes for order #%s.', 'order-codes-report-woocommerce' ), esc_html( $order instanceof WC_Order ? $order->get_order_number() : '' ) );
	?>
</p>

<?php
wc_get_template(
	'emails/codes-table.php',
	array(
		'rows'      => $rows,
		'guest_url' => $guest_url,
	),
	'',
	OCRW_DIR . 'views/'
);
?>

<?php
if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own email hook.
