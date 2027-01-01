<?php
/**
 * The "Download product codes" bulk action of the orders list.
 *
 * @package OpenWPClub\OrderCodesReport
 */

namespace OpenWPClub\OrderCodesReport;

defined( 'ABSPATH' ) || exit;

/**
 * Downloads one file with the product codes of the selected orders. Works with both order storages:
 * the HPOS screen (woocommerce_page_wc-orders) and the posts screen (edit-shop_order).
 */
final class Bulk_Download {

	/**
	 * Bulk action name.
	 */
	public const ACTION = 'ocrw_download_codes';

	/**
	 * Add the bulk action.
	 *
	 * @param mixed $actions Bulk actions.
	 * @return mixed
	 */
	public static function add( $actions ) {
		if ( is_array( $actions ) && current_user_can( 'edit_shop_orders' ) ) {
			$actions[ self::ACTION ] = __( 'Download product codes', 'order-codes-report-woocommerce' );
		}

		return $actions;
	}

	/**
	 * Send the file. WordPress and WooCommerce have checked the bulk action nonce.
	 *
	 * @param mixed  $redirect_to Where to go afterwards.
	 * @param string $action      Bulk action.
	 * @param mixed  $order_ids   Selected orders.
	 * @return mixed
	 */
	public static function handle( $redirect_to, $action, $order_ids ) {
		if ( self::ACTION !== $action || ! is_array( $order_ids ) || ! current_user_can( 'edit_shop_orders' ) ) {
			return $redirect_to;
		}

		$orders = array();
		foreach ( $order_ids as $order_id ) {
			$order = wc_get_order( absint( $order_id ) );
			if ( $order instanceof \WC_Order ) {
				$orders[] = $order;
			}
		}
		usort( $orders, static fn ( \WC_Order $a, \WC_Order $b ): int => $a->get_id() <=> $b->get_id() );

		/* translators: %s: today's date. Used as a file name: keep it short, without spaces. */
		$path = Report::write_orders( $orders, sprintf( __( 'orders-product-codes-%s', 'order-codes-report-woocommerce' ), current_time( 'Y-m-d' ) ) );
		if ( null === $path ) {
			return is_string( $redirect_to ) ? add_query_arg( 'ocrw_bulk_empty', 1, $redirect_to ) : $redirect_to;
		}

		Report::send( $path );
		return $redirect_to;
	}

	/**
	 * Say so when the selected orders had no products.
	 */
	public static function notice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only shows a message.
		if ( isset( $_GET['ocrw_bulk_empty'] ) && current_user_can( 'edit_shop_orders' ) ) {
			echo '<div class="notice notice-info is-dismissible"><p>' . esc_html__( 'The selected orders have no products, so there are no product codes to download.', 'order-codes-report-woocommerce' ) . '</p></div>';
		}
	}
}
