<?php
/**
 * Product check tab.
 *
 * @package OpenWPClub\OrderCodesReport
 *
 * @var string                                                                                                              $problem Current filter.
 * @var array<string, string>                                                                                               $labels  Problem labels.
 * @var array<string, string>                                                                                               $filters Filter labels.
 * @var list<array{row: array{id: int, parent: int, name: string, sku: string, gtin: string, code: string}, problems: list<string>}> $visible Rows on this page.
 * @var list<array{id: int, parent: int, name: string, sku: string, gtin: string, code: string}>                           $rows    Every product.
 * @var int                                                                                                                 $total   Rows with the current problem.
 * @var int                                                                                                                 $paged   Current page.
 * @var int                                                                                                                 $pages   Number of pages.
 */

use OpenWPClub\OrderCodesReport\Product_Check;
use OpenWPClub\OrderCodesReport\Settings;

defined( 'ABSPATH' ) || exit;

$ocrw_export_url = wp_nonce_url(
	add_query_arg(
		array(
			'action'  => Product_Check::EXPORT_ACTION,
			'problem' => $problem,
		),
		admin_url( 'admin-post.php' )
	),
	Product_Check::EXPORT_ACTION
);
?>
<p>
	<?php
	printf(
		/* translators: %d: number of products. */
		esc_html( _n( 'Checks the %d product and variation customers can buy. Variations use the parent product\'s value when they have none.', 'Checks the %d products and variations customers can buy. Variations use the parent product\'s value when they have none.', count( $rows ), 'order-codes-report-woocommerce' ) ),
		(int) count( $rows )
	);
	?>
</p>

<ul class="subsubsub">
	<?php foreach ( $filters as $ocrw_key => $ocrw_label ) : ?>
		<?php $ocrw_count = count( Product_Check::filter( $rows, $ocrw_key ) ); ?>
		<li>
			<a href="<?php echo esc_url( Settings::tab_url( 'products', array( 'problem' => $ocrw_key ) ) ); ?>" class="<?php echo $problem === $ocrw_key ? 'current' : ''; ?>">
				<?php echo esc_html( $ocrw_label ); ?> <span class="count">(<?php echo (int) $ocrw_count; ?>)</span>
			</a><?php echo array_key_last( $filters ) === $ocrw_key ? '' : ' |'; ?>
		</li>
	<?php endforeach; ?>
</ul>
<br class="clear" />

<?php if ( 0 === $total ) : ?>
	<div class="notice notice-success inline"><p><?php esc_html_e( 'No products with this problem.', 'order-codes-report-woocommerce' ); ?></p></div>
<?php else : ?>
	<p><a class="button" href="<?php echo esc_url( $ocrw_export_url ); ?>"><?php esc_html_e( 'Download this list', 'order-codes-report-woocommerce' ); ?></a></p>
	<table class="widefat striped">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Product', 'order-codes-report-woocommerce' ); ?></th>
				<th scope="col"><?php esc_html_e( 'SKU', 'order-codes-report-woocommerce' ); ?></th>
				<th scope="col"><?php esc_html_e( 'EAN / GTIN', 'order-codes-report-woocommerce' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Commodity code (CN8 / HS)', 'order-codes-report-woocommerce' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Problems', 'order-codes-report-woocommerce' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $visible as $ocrw_entry ) : ?>
				<?php $ocrw_edit = get_edit_post_link( $ocrw_entry['row']['parent'] > 0 ? $ocrw_entry['row']['parent'] : $ocrw_entry['row']['id'] ); ?>
				<tr>
					<td>
						<?php if ( $ocrw_edit ) : ?>
							<a href="<?php echo esc_url( $ocrw_edit ); ?>"><?php echo esc_html( $ocrw_entry['row']['name'] ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $ocrw_entry['row']['name'] ); ?>
						<?php endif; ?>
					</td>
					<td><?php echo esc_html( $ocrw_entry['row']['sku'] ); ?></td>
					<td><?php echo esc_html( $ocrw_entry['row']['gtin'] ); ?></td>
					<td><?php echo esc_html( $ocrw_entry['row']['code'] ); ?></td>
					<td><?php echo esc_html( implode( ', ', array_map( static fn ( string $key ): string => $labels[ $key ], $ocrw_entry['problems'] ) ) ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<?php if ( $pages > 1 ) : ?>
		<div class="tablenav"><div class="tablenav-pages">
			<?php
			echo wp_kses_post(
				(string) paginate_links(
					array(
						'base'    => add_query_arg( 'paged', '%#%', Settings::tab_url( 'products', array( 'problem' => $problem ) ) ),
						'format'  => '',
						'current' => $paged,
						'total'   => $pages,
					)
				)
			);
			?>
		</div></div>
	<?php endif; ?>
<?php endif; ?>
