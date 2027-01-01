<?php
/**
 * Report downloads.
 *
 * @package OpenWPClub\OrderCodesReport
 */

namespace OpenWPClub\OrderCodesReport;

defined( 'ABSPATH' ) || exit;

/**
 * Builds download links and streams the report to signed-in users who may see it.
 */
final class Download {

	/**
	 * The admin-post action.
	 */
	public const ACTION = 'ocrw_download';

	/**
	 * The signed download link of an order's report.
	 *
	 * @param \WC_Order $order The order.
	 */
	public static function url( \WC_Order $order ): string {
		$url = add_query_arg(
			array(
				'action'   => self::ACTION,
				'order_id' => $order->get_id(),
			),
			admin_url( 'admin-post.php' )
		);

		return wp_nonce_url( $url, self::nonce_action( $order->get_id() ) );
	}

	/**
	 * The nonce action of an order's link.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function nonce_action( int $order_id ): string {
		return self::ACTION . '_' . $order_id;
	}

	/**
	 * Send the report file. Only signed-in users reach this handler: there is no admin_post_nopriv hook.
	 */
	public static function handle(): void {
		$order_id = isset( $_GET['order_id'] ) ? absint( wp_unslash( $_GET['order_id'] ) ) : 0;
		$nonce    = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

		if ( $order_id <= 0 || ! wp_verify_nonce( $nonce, self::nonce_action( $order_id ) ) ) {
			wp_die( esc_html__( 'This download link has expired. Open the order again and use the new link.', 'order-codes-report-woocommerce' ), '', array( 'response' => 403 ) );
		}

		$order = wc_get_order( $order_id );
		if ( ! $order instanceof \WC_Order || ! Access::user_can_download( $order, get_current_user_id(), Settings::get() ) ) {
			wp_die( esc_html__( 'You cannot download the codes of this order.', 'order-codes-report-woocommerce' ), '', array( 'response' => 403 ) );
		}

		$path = Report::write( $order );
		if ( null === $path ) {
			wp_die( esc_html__( 'The codes file could not be created. Please try again later.', 'order-codes-report-woocommerce' ), '', array( 'response' => 500 ) );
		}

		$type = str_ends_with( $path, '.xlsx' ) ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' : 'text/csv; charset=utf-8';

		nocache_headers();
		header( 'Content-Type: ' . $type );
		header( 'Content-Disposition: attachment; filename="' . basename( $path ) . '"' );
		header( 'Content-Length: ' . (string) filesize( $path ) );
		header( 'X-Content-Type-Options: nosniff' );

		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- streams our own temporary file.
		Report::delete( $path );
		exit;
	}
}
