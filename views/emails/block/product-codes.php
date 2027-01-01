<?php
/**
 * "Product codes" email, initial content for the WooCommerce block email editor.
 *
 * Shops edit it in the email editor. The codes table replaces the email content placeholder
 * (see Product_Codes_Email::get_block_editor_email_template_content()).
 *
 * @package OpenWPClub\OrderCodesReport
 */

use Automattic\WooCommerce\Internal\EmailEditor\BlockEmailRenderer;

defined( 'ABSPATH' ) || exit;

// phpcs:disable Squiz.PHP.EmbeddedPhp.ContentBeforeOpen -- Keeps the block markup free of empty lines.
// phpcs:disable Squiz.PHP.EmbeddedPhp.ContentAfterEnd -- Keeps the block markup free of empty lines.
?>

<!-- wp:heading -->
<h2 class="wp-block-heading"> <?php echo '<!--[woocommerce/email-heading]-->&nbsp;'; // The space keeps the editor from removing the tag. ?> </h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php
	/* translators: %s: customer first name. */
	printf( esc_html__( 'Hi %s,', 'order-codes-report-woocommerce' ), '<!--[woocommerce/customer-first-name]-->' );
?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><?php
	/* translators: %s: order number. */
	printf( esc_html__( 'Here are the product codes for order #%s.', 'order-codes-report-woocommerce' ), '<!--[woocommerce/order-number]-->' );
?></p>
<!-- /wp:paragraph -->

<!-- wp:woocommerce/email-content {"lock":{"move":false,"remove":true}} -->
<div class="wp-block-woocommerce-email-content"> <?php echo esc_html( BlockEmailRenderer::WOO_EMAIL_CONTENT_PLACEHOLDER ); ?> </div>
<!-- /wp:woocommerce/email-content -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'The attached file lists the same codes for your records.', 'order-codes-report-woocommerce' ); ?></p>
<!-- /wp:paragraph -->
