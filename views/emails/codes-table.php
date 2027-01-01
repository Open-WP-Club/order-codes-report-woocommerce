<?php
/**
 * The codes table and the optional download link, shared by the HTML and block email templates.
 *
 * Override it by copying it to yourtheme/woocommerce/emails/codes-table.php.
 *
 * @package OpenWPClub\OrderCodesReport
 *
 * @var list<list<string>> $rows      Header row, then one row per product.
 * @var string             $guest_url Download link, or empty when the feature is off.
 */

defined( 'ABSPATH' ) || exit;

$ocrw_header = $rows[0] ?? array();
$ocrw_body   = array_slice( $rows, 1 );
?>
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
<?php if ( '' !== $guest_url ) : ?>
	<p>
		<a href="<?php echo esc_url( $guest_url ); ?>"><?php esc_html_e( 'Download the product codes file', 'order-codes-report-woocommerce' ); ?></a>
	</p>
<?php endif; ?>
