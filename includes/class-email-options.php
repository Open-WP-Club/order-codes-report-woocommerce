<?php
/**
 * Settings of the "Product codes" email, stored by WooCommerce.
 *
 * @package OpenWPClub\OrderCodesReport
 */

namespace OpenWPClub\OrderCodesReport;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the email's settings without loading the WooCommerce mailer.
 * They are edited in WooCommerce → Settings → Emails → Product codes.
 */
final class Email_Options {

	/**
	 * Email ID.
	 */
	public const ID = 'ocrw_product_codes';

	/**
	 * Key in the woocommerce_email_classes list; its lowercase form is the settings section.
	 */
	public const KEY = 'OCRW_Product_Codes_Email';

	/**
	 * When the email is sent: the order status that triggers it.
	 */
	public const SEND_ON = array( 'completed', 'processing' );

	/**
	 * The stored email settings (WooCommerce saves them as woocommerce_{ID}_settings).
	 *
	 * @return array<string, mixed>
	 */
	public static function stored(): array {
		$stored = get_option( 'woocommerce_' . self::ID . '_settings', array() );

		return is_array( $stored ) ? $stored : array();
	}

	/**
	 * Whether the email is turned on. It is off until the shop turns it on.
	 */
	public static function is_turned_on(): bool {
		return 'yes' === ( self::stored()['enabled'] ?? 'no' );
	}

	/**
	 * The order status that sends the email.
	 */
	public static function send_on(): string {
		$status = (string) ( self::stored()['send_on'] ?? 'completed' );

		return in_array( $status, self::SEND_ON, true ) ? $status : 'completed';
	}

	/**
	 * The other WooCommerce emails the report is attached to.
	 *
	 * @return list<string>
	 */
	public static function attach_to(): array {
		$attach_to = self::stored()['attach_to'] ?? array();
		if ( ! is_array( $attach_to ) ) {
			return array();
		}

		return array_values( array_filter( array_map( 'strval', $attach_to ), static fn ( string $id ): bool => self::ID !== $id && '' !== $id ) );
	}
}
