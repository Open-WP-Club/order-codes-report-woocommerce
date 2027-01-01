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
 * 1. The shop rule: every customer, or only chosen customer types (user roles, and guests).
 * 2. "Business customers only" then leaves out orders without a company name or a business ID field.
 * 3. An exception set for one customer (Users → Edit user, or the bulk actions in Users) overrides both: "Always" or "Never".
 *
 * @phpstan-import-type Options from Settings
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
	 * @param \WC_Order $order    The order.
	 * @param Options   $settings Plugin settings.
	 */
	public static function customer_receives( \WC_Order $order, array $settings ): bool {
		$customer_id = $order->get_customer_id();
		$customer    = $customer_id > 0 ? get_userdata( $customer_id ) : false;
		$customer    = $customer instanceof \WP_User ? $customer : null;
		$choice      = null === $customer ? '' : self::customer_choice( $customer_id );

		if ( '' !== $choice ) {
			$receives = self::ALWAYS === $choice;
		} else {
			$receives = self::type_allowed( $customer, $settings )
				&& ( ! $settings['business_only'] || self::is_business_order( $order, $settings['business_fields'] ) );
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
	 * Whether a signed-in customer can receive reports at all, before looking at an order: used to show the
	 * period download in My Account. The business rule is checked later, order by order.
	 *
	 * @param \WP_User $customer The customer.
	 * @param Options  $settings Plugin settings.
	 */
	public static function user_may_receive( \WP_User $customer, array $settings ): bool {
		$choice = self::customer_choice( $customer->ID );

		return '' !== $choice ? self::ALWAYS === $choice : self::type_allowed( $customer, $settings );
	}

	/**
	 * Whether an order comes from a business: it has a company name or one of the business ID fields
	 * (for example a VAT number or company ID stored by an invoicing plugin).
	 *
	 * @param \WC_Order    $order  The order.
	 * @param list<string> $fields Order meta keys that hold a business ID.
	 */
	public static function is_business_order( \WC_Order $order, array $fields ): bool {
		if ( '' !== trim( (string) $order->get_billing_company() ) ) {
			return true;
		}

		foreach ( $fields as $field ) {
			$value = $order->get_meta( $field, true );
			if ( is_scalar( $value ) && '' !== trim( (string) $value ) ) {
				return true;
			}
		}

		return false;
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
	 * Whether the shop rule allows a customer type: a user's roles, or "guest" when there is no account.
	 *
	 * @param \WP_User|null $customer The customer.
	 * @param Options       $settings Plugin settings.
	 */
	private static function type_allowed( ?\WP_User $customer, array $settings ): bool {
		if ( 'all' === $settings['audience'] ) {
			return true;
		}

		$types = null === $customer ? array( Settings::GUEST ) : array_map( 'strval', (array) $customer->roles );

		return array() !== array_intersect( $types, $settings['customer_types'] );
	}

	/**
	 * Whether a user may download the report of an order: shop managers always, the customer from My Account
	 * once the order is paid.
	 *
	 * @param \WC_Order $order    The order.
	 * @param int       $user_id  User ID.
	 * @param Options   $settings Plugin settings.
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
	 * @param \WC_Order $order    The order.
	 * @param int       $user_id  User ID.
	 * @param Options   $settings Plugin settings.
	 */
	public static function customer_can_download( \WC_Order $order, int $user_id, array $settings ): bool {
		return $settings['my_account']
			&& $user_id > 0
			&& $order->get_customer_id() === $user_id
			&& $order->has_status( wc_get_is_paid_statuses() )
			&& self::customer_receives( $order, $settings );
	}
}
