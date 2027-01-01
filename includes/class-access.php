<?php
/**
 * Who gets a report.
 *
 * @package OpenWPClub\OrderCodesReport
 */

namespace OpenWPClub\OrderCodesReport;

defined( 'ABSPATH' ) || exit;

/**
 * Decides which customers receive reports and who may download one.
 */
final class Access {

	/**
	 * Whether the customer of an order receives reports: every customer, or only customers with one of the chosen roles.
	 * Guest orders have no role, so they get reports only when every customer does.
	 *
	 * @param \WC_Order                           $order    The order.
	 * @param array{audience: string, roles: list<string>} $settings Plugin settings.
	 */
	public static function customer_receives( \WC_Order $order, array $settings ): bool {
		$receives = 'all' === $settings['audience'];

		if ( ! $receives ) {
			$customer = $order->get_customer_id() > 0 ? get_userdata( $order->get_customer_id() ) : false;
			$receives = $customer instanceof \WP_User && array() !== array_intersect( (array) $customer->roles, $settings['roles'] );
		}

		/**
		 * Filters whether the customer of an order receives the codes report.
		 *
		 * @since 0.1.0
		 *
		 * @param bool      $receives Whether the customer receives it.
		 * @param \WC_Order $order    The order.
		 */
		return (bool) apply_filters( 'ocrw_customer_receives_report', $receives, $order );
	}

	/**
	 * Whether a user may download the report of an order: shop managers always, the customer from My Account
	 * once the order is paid.
	 *
	 * @param \WC_Order                                                       $order    The order.
	 * @param int                                                             $user_id  User ID.
	 * @param array{audience: string, roles: list<string>, my_account: bool} $settings Plugin settings.
	 */
	public static function user_can_download( \WC_Order $order, int $user_id, array $settings ): bool {
		if ( $user_id <= 0 ) {
			return false;
		}

		if ( user_can( $user_id, 'edit_shop_orders' ) ) {
			return true;
		}

		return self::customer_can_download( $order, $user_id, $settings );
	}

	/**
	 * Whether the customer can download the report from My Account.
	 *
	 * @param \WC_Order                                                       $order    The order.
	 * @param int                                                             $user_id  User ID.
	 * @param array{audience: string, roles: list<string>, my_account: bool} $settings Plugin settings.
	 */
	public static function customer_can_download( \WC_Order $order, int $user_id, array $settings ): bool {
		return $settings['my_account']
			&& $user_id > 0
			&& $order->get_customer_id() === $user_id
			&& $order->has_status( wc_get_is_paid_statuses() )
			&& self::customer_receives( $order, $settings );
	}
}
