<?php
/**
 * Keeps the product codes each order was placed with.
 *
 * @package OpenWPClub\OrderCodesReport
 */

namespace OpenWPClub\OrderCodesReport;

defined( 'ABSPATH' ) || exit;

/**
 * Copies the product codes into each order line, so a later catalog change does not rewrite old reports.
 */
final class Snapshot {

	/**
	 * Hidden order item meta key that holds the codes.
	 */
	public const META_KEY = '_ocrw_codes';

	/**
	 * The code fields, in the order they are stored.
	 */
	public const FIELDS = array( 'sku', 'gtin', 'mpn', 'commodity_code', 'country_of_origin', 'customs_description' );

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
	 *
	 * @param \WC_Order $order The order.
	 * @return list<array{name: string, quantity: string, sku: string, gtin: string, mpn: string, commodity_code: string, country_of_origin: string, customs_description: string}>
	 */
	public static function lines( \WC_Order $order ): array {
		$lines = array();

		foreach ( $order->get_items() as $item_id => $item ) {
			if ( ! $item instanceof \WC_Order_Item_Product ) {
				continue;
			}

			$quantity = (float) $item->get_quantity() + (float) $order->get_qty_refunded_for_item( (int) $item_id );
			if ( $quantity <= 0 ) {
				continue;
			}

			$lines[] = array_merge(
				array(
					'name'     => (string) $item->get_name(),
					'quantity' => self::format_quantity( $quantity ),
				),
				self::item_codes( $item )
			);
		}

		return $lines;
	}

	/**
	 * The codes stored on a line, storing them first when the line has none yet.
	 *
	 * @param \WC_Order_Item_Product $item Order line.
	 * @return array{sku: string, gtin: string, mpn: string, commodity_code: string, country_of_origin: string, customs_description: string}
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
	 * @return array{sku: string, gtin: string, mpn: string, commodity_code: string, country_of_origin: string, customs_description: string}
	 */
	public static function from_product( ?\WC_Product $product ): array {
		$codes = array_fill_keys( self::FIELDS, '' );
		if ( null === $product ) {
			return $codes;
		}

		$parent = null;
		if ( $product->get_parent_id() > 0 ) {
			$parent_product = wc_get_product( $product->get_parent_id() );
			$parent         = $parent_product instanceof \WC_Product ? $parent_product : null;
		}

		$getters = array(
			'sku'                 => 'get_sku',
			'gtin'                => 'get_global_unique_id',
			'mpn'                 => 'get_mpn',
			'commodity_code'      => 'get_customs_commodity_code',
			'country_of_origin'   => 'get_customs_country_of_origin',
			'customs_description' => 'get_customs_description',
		);

		foreach ( $getters as $field => $getter ) {
			$value = self::read( $product, $getter );
			if ( '' === $value && null !== $parent ) {
				$value = self::read( $parent, $getter );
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
	 * Keep the known fields as strings.
	 *
	 * @param array<mixed> $codes Raw codes.
	 * @return array{sku: string, gtin: string, mpn: string, commodity_code: string, country_of_origin: string, customs_description: string}
	 */
	public static function normalize( array $codes ): array {
		$normalized = array();
		foreach ( self::FIELDS as $field ) {
			$value                = $codes[ $field ] ?? '';
			$normalized[ $field ] = is_scalar( $value ) ? trim( (string) $value ) : '';
		}

		/** @var array{sku: string, gtin: string, mpn: string, commodity_code: string, country_of_origin: string, customs_description: string} $normalized */
		return $normalized;
	}

	/**
	 * Call a product getter the installed WooCommerce version may not have.
	 *
	 * @param \WC_Product $product The product.
	 * @param string      $getter  Method name.
	 */
	private static function read( \WC_Product $product, string $getter ): string {
		if ( ! is_callable( array( $product, $getter ) ) ) {
			return '';
		}

		$value = $product->{$getter}();

		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	/**
	 * Show whole quantities without decimals.
	 *
	 * @param float $quantity Quantity.
	 */
	private static function format_quantity( float $quantity ): string {
		if ( floor( $quantity ) === $quantity ) {
			return (string) (int) $quantity;
		}

		return rtrim( rtrim( number_format( $quantity, 4, '.', '' ), '0' ), '.' );
	}
}
