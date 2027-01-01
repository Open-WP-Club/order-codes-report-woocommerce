<?php
/**
 * The columns a report can contain.
 *
 * @package OpenWPClub\OrderCodesReport
 */

namespace OpenWPClub\OrderCodesReport;

defined( 'ABSPATH' ) || exit;

/**
 * Column keys, labels and defaults. Every key is also a key of a report line (see Snapshot::lines()).
 */
final class Columns {

	/**
	 * Every column, in report order, with its header label.
	 *
	 * @return array<string, string>
	 */
	public static function all(): array {
		return array(
			'sku'                 => __( 'SKU', 'order-codes-report-woocommerce' ),
			'name'                => __( 'Product', 'order-codes-report-woocommerce' ),
			'gtin'                => __( 'EAN / GTIN', 'order-codes-report-woocommerce' ),
			'mpn'                 => __( 'MPN', 'order-codes-report-woocommerce' ),
			'commodity_code'      => __( 'Commodity code (CN8 / HS)', 'order-codes-report-woocommerce' ),
			'country_of_origin'   => __( 'Country of origin', 'order-codes-report-woocommerce' ),
			'customs_description' => __( 'Customs description', 'order-codes-report-woocommerce' ),
			'quantity'            => __( 'Quantity', 'order-codes-report-woocommerce' ),
		);
	}

	/**
	 * The columns a new install shows.
	 *
	 * @return list<string>
	 */
	public static function defaults(): array {
		return array( 'sku', 'name', 'gtin', 'commodity_code', 'quantity' );
	}

	/**
	 * Keep the known column keys, in report order.
	 *
	 * @param array<mixed> $keys Column keys to keep.
	 * @return list<string>
	 */
	public static function filter( array $keys ): array {
		$keys = array_map( 'strval', $keys );

		return array_values( array_intersect( array_keys( self::all() ), $keys ) );
	}
}
