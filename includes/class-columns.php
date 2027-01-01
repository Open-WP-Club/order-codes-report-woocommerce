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
	 * Columns every report covering several orders starts with.
	 */
	public const ORDER_COLUMNS = array( 'order_number', 'order_date' );

	/**
	 * Every column, in report order, with its header label.
	 *
	 * @return array<string, string>
	 */
	public static function all(): array {
		$weight_unit = (string) get_option( 'woocommerce_weight_unit', 'kg' );

		return array(
			'order_number'        => __( 'Order', 'order-codes-report-woocommerce' ),
			'order_date'          => __( 'Order date', 'order-codes-report-woocommerce' ),
			'sku'                 => __( 'SKU', 'order-codes-report-woocommerce' ),
			'name'                => __( 'Product', 'order-codes-report-woocommerce' ),
			'gtin'                => __( 'EAN / GTIN', 'order-codes-report-woocommerce' ),
			'mpn'                 => __( 'MPN', 'order-codes-report-woocommerce' ),
			'commodity_code'      => __( 'Commodity code (CN8 / HS)', 'order-codes-report-woocommerce' ),
			'country_of_origin'   => __( 'Country of origin', 'order-codes-report-woocommerce' ),
			'customs_description' => __( 'Customs description', 'order-codes-report-woocommerce' ),
			'unit'                => __( 'Unit', 'order-codes-report-woocommerce' ),
			'quantity'            => __( 'Quantity', 'order-codes-report-woocommerce' ),
			/* translators: %s: weight unit, such as kg. */
			'weight'              => sprintf( __( 'Weight (%s)', 'order-codes-report-woocommerce' ), $weight_unit ),
			'unit_price'          => __( 'Unit price excl. VAT', 'order-codes-report-woocommerce' ),
			'line_total'          => __( 'Total excl. VAT', 'order-codes-report-woocommerce' ),
			'vat'                 => __( 'VAT', 'order-codes-report-woocommerce' ),
			'line_total_incl'     => __( 'Total incl. VAT', 'order-codes-report-woocommerce' ),
			'currency'            => __( 'Currency', 'order-codes-report-woocommerce' ),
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
	 * Columns whose values are numbers: spreadsheets store them as numbers, everything else as text.
	 *
	 * @return list<string>
	 */
	public static function numeric(): array {
		return array( 'quantity', 'weight', 'unit_price', 'line_total', 'vat', 'line_total_incl' );
	}

	/**
	 * Numeric columns that are money amounts, shown with two decimals.
	 *
	 * @return list<string>
	 */
	public static function money(): array {
		return array( 'unit_price', 'line_total', 'vat', 'line_total_incl' );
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

	/**
	 * The columns of a report covering several orders: the order number and date first, then the chosen columns.
	 *
	 * @param list<string> $columns Chosen columns.
	 * @return list<string>
	 */
	public static function with_order_columns( array $columns ): array {
		return self::filter( array_merge( self::ORDER_COLUMNS, $columns ) );
	}
}
