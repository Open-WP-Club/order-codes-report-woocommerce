<?php
/**
 * Keeps the product codes each order was placed with.
 *
 * @package OpenWPClub\OrderCodesReport
 */

namespace OpenWPClub\OrderCodesReport;

defined( 'ABSPATH' ) || exit;

/**
 * Copies the product codes into each order line, so a later catalog change does not rewrite old reports,
 * and builds the report lines of an order.
 *
 * @phpstan-type Codes array{sku: string, gtin: string, mpn: string, commodity_code: string, country_of_origin: string, customs_description: string, unit: string, weight: string}
 * @phpstan-type Line array<string, string>
 */
final class Snapshot {

	/**
	 * Hidden order item meta key that holds the codes.
	 */
	public const META_KEY = '_ocrw_codes';

	/**
	 * The stored fields. "weight" is the weight of one unit.
	 */
	public const FIELDS = array( 'sku', 'gtin', 'mpn', 'commodity_code', 'country_of_origin', 'customs_description', 'unit', 'weight' );

	/**
	 * Store the codes on every line of a new order.
	 *
	 * @param mixed $order The order.
	 */
	public static function capture_order( $order ): void {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		foreach ( $order->get_items() as $item ) {
			if ( $item instanceof \WC_Order_Item_Product ) {
				self::item_codes( $item );
			}
		}
	}

	/**
	 * Store the codes when an order changes status (orders created in the admin or through the REST API).
	 *
	 * @param int    $order_id Order ID.
	 * @param string $from     Previous status.
	 * @param string $to       New status.
	 * @param mixed  $order    The order.
	 */
	public static function capture_on_status_change( $order_id, $from, $to, $order = null ): void {
		unset( $order_id, $from, $to );
		self::capture_order( $order );
	}

	/**
	 * The report lines of an order: one per product line still in the order after refunds.
	 * Amounts are the line amounts after discounts; a partly refunded line keeps the share of its remaining quantity.
	 *
	 * @param \WC_Order $order The order.
	 * @return list<Line>
	 */
	public static function lines( \WC_Order $order ): array {
		$lines        = array();
		$decimals     = (int) wc_get_price_decimals();
		$default_unit = Settings::default_unit( Settings::get() );
		$created      = $order->get_date_created();

		foreach ( $order->get_items() as $item_id => $item ) {
			if ( ! $item instanceof \WC_Order_Item_Product ) {
				continue;
			}

			$ordered  = (float) $item->get_quantity();
			$quantity = $ordered + (float) $order->get_qty_refunded_for_item( (int) $item_id );
			if ( $quantity <= 0 || $ordered <= 0 ) {
				continue;
			}

			$codes = self::item_codes( $item );
			$share = $quantity / $ordered;
			$total = (float) $item->get_total() * $share;
			$tax   = (float) $item->get_total_tax() * $share;

			$lines[] = array_merge(
				$codes,
				array(
					'order_number'    => (string) $order->get_order_number(),
					'order_date'      => null === $created ? '' : $created->date_i18n( 'Y-m-d' ),
					'name'            => (string) $item->get_name(),
					'unit'            => '' !== $codes['unit'] ? $codes['unit'] : $default_unit,
					'quantity'        => self::format_number( $quantity, 4 ),
					'weight'          => '' === $codes['weight'] ? '' : self::format_number( (float) $codes['weight'] * $quantity, 3 ),
					'unit_price'      => self::format_money( (float) $item->get_total() / $ordered, $decimals ),
					'line_total'      => self::format_money( $total, $decimals ),
					'vat'             => self::format_money( $tax, $decimals ),
					'line_total_incl' => self::format_money( $total + $tax, $decimals ),
					'currency'        => (string) $order->get_currency(),
				)
			);
		}

		return $lines;
	}

	/**
	 * The codes stored on a line, storing them first when the line has none yet.
	 *
	 * @param \WC_Order_Item_Product $item Order line.
	 * @return Codes
	 */
	public static function item_codes( \WC_Order_Item_Product $item ): array {
		$stored = $item->get_meta( self::META_KEY, true );
		if ( is_array( $stored ) ) {
			return self::normalize( $stored );
		}

		$product = $item->get_product();
		$codes   = self::from_product( $product instanceof \WC_Product ? $product : null );

		// Keep nothing for a deleted product: it may be restored later with its codes.
		if ( $product instanceof \WC_Product ) {
			$item->update_meta_data( self::META_KEY, $codes );
			$item->save();
		}

		return $codes;
	}

	/**
	 * Read the codes of a product. A variation falls back to its parent product for empty values.
	 *
	 * @param \WC_Product|null $product The product.
	 * @return Codes
	 */
	public static function from_product( ?\WC_Product $product ): array {
		$codes = self::normalize( array() );
		if ( null === $product ) {
			return $codes;
		}

		$parent = null;
		if ( $product->get_parent_id() > 0 ) {
			$parent_product = wc_get_product( $product->get_parent_id() );
			$parent         = $parent_product instanceof \WC_Product ? $parent_product : null;
		}

		foreach ( self::FIELDS as $field ) {
			$value = self::read( $product, $field );
			if ( '' === $value && null !== $parent ) {
				$value = self::read( $parent, $field );
			}
			$codes[ $field ] = $value;
		}

		/**
		 * Filters the codes stored for an order line.
		 *
		 * @since 0.1.0
		 *
		 * @param array<string, string> $codes   Codes keyed by field.
		 * @param \WC_Product           $product The product of the line.
		 */
		$filtered = apply_filters( 'ocrw_product_codes', $codes, $product );

		return self::normalize( is_array( $filtered ) ? $filtered : $codes );
	}

	/**
	 * Keep the known fields as strings. Lines stored by older versions get the new fields empty.
	 *
	 * @param array<mixed> $codes Raw codes.
	 * @return Codes
	 */
	public static function normalize( array $codes ): array {
		$normalized = array();
		foreach ( self::FIELDS as $field ) {
			$value                = $codes[ $field ] ?? '';
			$normalized[ $field ] = is_scalar( $value ) ? trim( (string) $value ) : '';
		}

		/** @var Codes $normalized */
		return $normalized;
	}

	/**
	 * Read one field of a product, whatever WooCommerce version is installed.
	 *
	 * @param \WC_Product $product The product.
	 * @param string      $field   Field name.
	 */
	private static function read( \WC_Product $product, string $field ): string {
		if ( 'unit' === $field ) {
			return Product_Unit::of( $product );
		}

		$getter = match ( $field ) {
			'gtin'                => 'get_global_unique_id',
			'commodity_code'      => 'get_customs_commodity_code',
			'country_of_origin'   => 'get_customs_country_of_origin',
			'customs_description' => 'get_customs_description',
			default               => 'get_' . $field,
		};

		if ( ! is_callable( array( $product, $getter ) ) ) {
			return '';
		}

		$value = $product->{$getter}();

		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	/**
	 * A number without trailing zeros: 3, 1.25.
	 *
	 * @param float $value     Number.
	 * @param int   $precision Decimals kept at most.
	 */
	private static function format_number( float $value, int $precision ): string {
		$formatted = rtrim( rtrim( number_format( $value, $precision, '.', '' ), '0' ), '.' );

		return '-0' === $formatted ? '0' : $formatted;
	}

	/**
	 * A money amount with the shop's decimals and a dot: 12.50.
	 *
	 * @param float $value    Amount.
	 * @param int   $decimals Decimals.
	 */
	private static function format_money( float $value, int $decimals ): string {
		return number_format( round( $value, $decimals ), $decimals, '.', '' );
	}
}
