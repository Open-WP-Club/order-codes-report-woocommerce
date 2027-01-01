<?php
/**
 * Signed download links in emails, for customers without an account.
 *
 * @package OpenWPClub\OrderCodesReport
 */

namespace OpenWPClub\OrderCodesReport;

defined( 'ABSPATH' ) || exit;

/**
 * An optional feature, off by default: the "Product codes" email carries a link that downloads the report
 * without signing in. The link is signed with the site's secret key and the order key, and expires.
 * Changing the order key (or the site's keys) turns off every link already sent for it.
 */
final class Guest_Link {

	/**
	 * Admin-post action, for visitors and signed-in users.
	 */
	public const ACTION = 'ocrw_guest_download';

	/**
	 * The link of an order, or an empty string when the feature is off.
	 *
	 * @param \WC_Order $order The order.
	 * @param int|null  $now   Current time, for tests.
	 */
	public static function url( \WC_Order $order, ?int $now = null ): string {
		$settings = Settings::get();
		if ( ! $settings['guest_links'] || '' === (string) $order->get_order_key() ) {
			return '';
		}

		$expires = ( $now ?? time() ) + $settings['guest_link_days'] * DAY_IN_SECONDS;

		return add_query_arg(
			array(
				'action'  => self::ACTION,
				'order'   => $order->get_id(),
				'expires' => $expires,
				'sig'     => self::signature( $order, $expires ),
			),
			admin_url( 'admin-post.php' )
		);
	}

	/**
	 * Whether a link's signature is right and the link has not expired.
	 *
	 * @param \WC_Order $order     The order.
	 * @param int       $expires   Expiry time in the link.
	 * @param string    $signature Signature in the link.
	 * @param int|null  $now       Current time, for tests.
	 */
	public static function is_valid( \WC_Order $order, int $expires, string $signature, ?int $now = null ): bool {
		if ( '' === (string) $order->get_order_key() || $expires < ( $now ?? time() ) ) {
			return false;
		}

		return hash_equals( self::signature( $order, $expires ), $signature );
	}

	/**
	 * Send the report to whoever holds a valid link.
	 */
	public static function handle(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The link carries its own signature instead of a nonce: it must work for visitors, days later.
		$order_id  = isset( $_GET['order'] ) ? absint( wp_unslash( $_GET['order'] ) ) : 0;
		$expires   = isset( $_GET['expires'] ) ? absint( wp_unslash( $_GET['expires'] ) ) : 0;
		$signature = isset( $_GET['sig'] ) ? sanitize_text_field( wp_unslash( $_GET['sig'] ) ) : '';
		// phpcs:enable

		$settings = Settings::get();
		$order    = $order_id > 0 ? wc_get_order( $order_id ) : false;

		if ( ! $settings['guest_links'] || ! $order instanceof \WC_Order || ! self::is_valid( $order, $expires, $signature ) ) {
			wp_die( esc_html__( 'This download link is not valid or has expired. Ask the shop for a new one.', 'order-codes-report-woocommerce' ), '', array( 'response' => 403 ) );
		}

		if ( ! $order->has_status( wc_get_is_paid_statuses() ) || ! Access::customer_receives( $order, $settings ) ) {
			wp_die( esc_html__( 'The product codes of this order are not available.', 'order-codes-report-woocommerce' ), '', array( 'response' => 403 ) );
		}

		$path = Report::write( $order );
		if ( null === $path ) {
			wp_die( esc_html__( 'The codes file could not be created. Please try again later.', 'order-codes-report-woocommerce' ), '', array( 'response' => 500 ) );
		}

		Report::send( $path );
	}

	/**
	 * The signature of an order's link.
	 *
	 * @param \WC_Order $order   The order.
	 * @param int       $expires Expiry time.
	 */
	private static function signature( \WC_Order $order, int $expires ): string {
		return hash_hmac( 'sha256', $order->get_id() . '|' . $expires . '|' . $order->get_order_key(), wp_salt( 'auth' ) );
	}
}
