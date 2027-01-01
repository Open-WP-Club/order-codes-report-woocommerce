<?php
/**
 * WooCommerce email integration.
 *
 * @package OpenWPClub\OrderCodesReport
 */

namespace OpenWPClub\OrderCodesReport;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the "Product codes" email, attaches the report to the other emails chosen in its settings,
 * and adds the "Email product codes to customer" order action.
 */
final class Emails {

	/**
	 * The order action ID.
	 */
	public const ORDER_ACTION = 'ocrw_send_product_codes';

	/**
	 * Files written in this request, removed at shutdown once the emails are sent.
	 *
	 * @var list<string>
	 */
	private static array $files = array();

	/**
	 * Add the "Product codes" email to WooCommerce → Settings → Emails.
	 *
	 * @param mixed $emails Email objects keyed by class key.
	 * @return mixed
	 */
	public static function register( $emails ) {
		if ( ! is_array( $emails ) || ! class_exists( \WC_Email::class ) ) {
			return $emails;
		}

		require_once OCRW_DIR . 'includes/class-product-codes-email.php';
		$emails[ Email_Options::KEY ] = new Product_Codes_Email();

		return $emails;
	}

	/**
	 * Opt the "Product codes" email in to the WooCommerce block email editor.
	 *
	 * @param mixed $email_ids Email IDs the editor handles.
	 * @return mixed
	 */
	public static function register_for_block_editor( $email_ids ) {
		if ( is_array( $email_ids ) ) {
			$email_ids[] = Email_Options::ID;
		}

		return $email_ids;
	}

	/**
	 * Add the report to the other WooCommerce emails chosen in the "Product codes" email settings.
	 * The "Product codes" email adds its own file (see Product_Codes_Email::get_attachments()).
	 *
	 * @param mixed  $attachments Attachment paths.
	 * @param string $email_id    Email ID, such as customer_completed_order.
	 * @param mixed  $order       The object the email is about.
	 * @param mixed  $email       The email.
	 * @return mixed
	 */
	public static function attach( $attachments, $email_id = '', $order = null, $email = null ) {
		unset( $email );

		if ( ! is_array( $attachments ) || ! $order instanceof \WC_Order || Email_Options::ID === $email_id ) {
			return $attachments;
		}

		if ( ! in_array( (string) $email_id, Email_Options::attach_to(), true ) || ! Access::customer_receives( $order, Settings::get() ) ) {
			return $attachments;
		}

		$path = Report::write( $order );
		if ( null !== $path ) {
			self::remove_after_request( $path );
			$attachments[] = $path;
		}

		return $attachments;
	}

	/**
	 * Remove a report file at the end of the request, after the emails are sent.
	 *
	 * @param string $path File written by Report::write().
	 */
	public static function remove_after_request( string $path ): void {
		if ( array() === self::$files ) {
			add_action( 'shutdown', array( self::class, 'cleanup' ) );
		}
		self::$files[] = $path;
	}

	/**
	 * Remove the files written for emails.
	 */
	public static function cleanup(): void {
		foreach ( self::$files as $path ) {
			Report::delete( $path );
		}
		self::$files = array();
	}

	/**
	 * Add "Email product codes to customer" to the order actions.
	 *
	 * @param mixed $actions Order actions.
	 * @return mixed
	 */
	public static function add_order_action( $actions ) {
		if ( is_array( $actions ) && current_user_can( 'edit_shop_orders' ) ) {
			$actions[ self::ORDER_ACTION ] = __( 'Email product codes to customer', 'order-codes-report-woocommerce' );
		}

		return $actions;
	}

	/**
	 * Send the "Product codes" email from the order action, whatever the customer rules and the email's on/off switch.
	 *
	 * @param mixed $order The order.
	 */
	public static function run_order_action( $order ): void {
		if ( ! $order instanceof \WC_Order || ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}

		$email = WC()->mailer()->get_emails()[ Email_Options::KEY ] ?? null;
		if ( ! $email instanceof Product_Codes_Email || ! $email->trigger( $order->get_id(), $order, true ) ) {
			$order->add_order_note( __( 'Product codes could not be emailed. Check that the order has a billing email and products, and that the site can send email.', 'order-codes-report-woocommerce' ) );
		}
	}
}
