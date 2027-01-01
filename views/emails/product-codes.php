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
 * @var WC_Email           $email
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_header', $email_heading, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own email hook.

$ocrw_header = $rows[0] ?? array();
$ocrw_body   = array_slice( $rows, 1 );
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

<?php if ( array() !== $ocrw_body ) : ?>
	<table class="td" cellspacing="0" cellpadding="6" border="1" style="width: 100%; margin-bottom: 24px;">
		<thead>
			<tr>
				<?php foreach ( $ocrw_header as $ocrw_label ) : ?>
					<th class="td" scope="col" style="text-align: left;"><?php echo esc_html( $ocrw_label ); ?></th>
				<?php endforeach; ?>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $ocrw_body as $ocrw_row ) : ?>
				<tr>
					<?php foreach ( $ocrw_row as $ocrw_cell ) : ?>
						<td class="td" style="text-align: left;"><?php echo esc_html( $ocrw_cell ); ?></td>
					<?php endforeach; ?>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
<?php endif; ?>

<?php
if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own email hook.
