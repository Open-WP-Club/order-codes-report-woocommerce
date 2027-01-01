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
 *
 * The order of the rules:
 * 1. A choice made for one customer (Users → Edit user, or the bulk actions in Users) wins: "Always" or "Never".
 * 2. Otherwise the shop rule applies: every customer, customers with chosen roles, or only customers allowed one by one.
 * 3. "Only orders with a company name" then leaves out orders without a billing company.
 */
final class Access {

	/**
	 * Customer choice values stored in the user meta.
	 */
	public const ALWAYS = 'always';
	public const NEVER  = 'never';

	/**
	 * User meta key of the per-customer choice.
	 */
	public const USER_META = 'ocrw_access';

	/**
	 * Whether the customer of an order receives reports.
	 *
	 * @param \WC_Order                                                           $order    The order.
	 * @param array{audience: string, roles: list<string>, require_company: bool} $settings Plugin settings.
	 */
	public static function customer_receives( \WC_Order $order, array $settings ): bool {
		$customer_id = $order->get_customer_id();
		$customer    = $customer_id > 0 ? get_userdata( $customer_id ) : false;
		$customer    = $customer instanceof \WP_User ? $customer : null;
		$choice      = null === $customer ? '' : self::customer_choice( $customer_id );

		if ( self::ALWAYS === $choice ) {
			$receives = true;
		} elseif ( self::NEVER === $choice ) {
			$receives = false;
		} else {
			$receives = self::shop_rule_allows( $customer, $settings );
			if ( $receives && $settings['require_company'] ) {
				$receives = '' !== trim( (string) $order->get_billing_company() );
			}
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
	 * The choice stored for one customer: always, never, or empty for the shop rule.
	 *
	 * @param int $user_id User ID.
	 */
	public static function customer_choice( int $user_id ): string {
		$choice = (string) get_user_meta( $user_id, self::USER_META, true );

		return in_array( $choice, array( self::ALWAYS, self::NEVER ), true ) ? $choice : '';
	}

	/**
	 * Whether the shop rule lets a customer (or a guest, when null) receive reports.
	 *
	 * @param \WP_User|null                                $customer The customer.
	 * @param array{audience: string, roles: list<string>} $settings Plugin settings.
	 */
	private static function shop_rule_allows( ?\WP_User $customer, array $settings ): bool {
		return match ( $settings['audience'] ) {
			'all'   => true,
			'roles' => null !== $customer && array() !== array_intersect( (array) $customer->roles, $settings['roles'] ),
			default => false,
		};
	}

	/**
	 * Whether a user may download the report of an order: shop managers always, the customer from My Account
	 * once the order is paid.
	 *
	 * @param \WC_Order                                                                             $order    The order.
	 * @param int                                                                                   $user_id  User ID.
	 * @param array{audience: string, roles: list<string>, require_company: bool, my_account: bool} $settings Plugin settings.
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
	 * @param \WC_Order                                                                             $order    The order.
	 * @param int                                                                                   $user_id  User ID.
	 * @param array{audience: string, roles: list<string>, require_company: bool, my_account: bool} $settings Plugin settings.
	 */
	public static function customer_can_download( \WC_Order $order, int $user_id, array $settings ): bool {
		return $settings['my_account']
			&& $user_id > 0
			&& $order->get_customer_id() === $user_id
			&& $order->has_status( wc_get_is_paid_statuses() )
			&& self::customer_receives( $order, $settings );
	}
}
