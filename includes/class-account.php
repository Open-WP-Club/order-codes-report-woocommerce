<?php
/**
 * Download links in My Account and on the order edit screen.
 *
 * @package OpenWPClub\OrderCodesReport
 */

namespace OpenWPClub\OrderCodesReport;

defined( 'ABSPATH' ) || exit;

/**
 * Shows the download link to the customer and to shop managers.
 */
final class Account {

	/**
	 * Add a "Product codes" button to an order in My Account → Orders.
	 *
	 * @param mixed $actions Order actions.
	 * @param mixed $order   The order.
	 * @return mixed
	 */
	public static function add_orders_action( $actions, $order ) {
		if ( ! is_array( $actions ) || ! $order instanceof \WC_Order || ! Access::customer_can_download( $order, get_current_user_id(), Settings::get() ) ) {
			return $actions;
		}

		$actions['ocrw-codes'] = array(
			'url'  => Download::url( $order ),
			'name' => __( 'Product codes', 'order-codes-report-woocommerce' ),
		);

		return $actions;
	}

	/**
	 * Show the download button under the order details in My Account → View order.
	 *
	 * @param mixed $order The order.
	 */
	public static function render_order_button( $order ): void {
		if ( ! $order instanceof \WC_Order || ! Access::customer_can_download( $order, get_current_user_id(), Settings::get() ) ) {
			return;
		}

		printf(
			'<p class="ocrw-download"><a class="woocommerce-button button" href="%1$s">%2$s</a></p>',
			esc_url( Download::url( $order ) ),
			esc_html__( 'Download product codes', 'order-codes-report-woocommerce' )
		);
	}

	/**
	 * Show the download link in the order edit screen.
	 *
	 * @param mixed $order The order.
	 */
	public static function render_admin_link( $order ): void {
		if ( ! $order instanceof \WC_Order || ! current_user_can( 'edit_shop_orders' ) || $order->get_id() <= 0 ) {
			return;
		}

		printf(
			'<p class="form-field form-field-wide ocrw-admin-download"><a href="%1$s">%2$s</a></p>',
			esc_url( Download::url( $order ) ),
			esc_html__( 'Download product codes report', 'order-codes-report-woocommerce' )
		);
	}
}
