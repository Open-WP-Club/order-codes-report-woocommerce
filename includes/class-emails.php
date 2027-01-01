<?php
/**
 * Email attachments.
 *
 * @package OpenWPClub\OrderCodesReport
 */

namespace OpenWPClub\OrderCodesReport;

defined( 'ABSPATH' ) || exit;

/**
 * Attaches the report to the chosen WooCommerce emails.
 */
final class Emails {

	/**
	 * Files written in this request, removed at shutdown once the emails are sent.
	 *
	 * @var list<string>
	 */
	private static array $files = array();

	/**
	 * Add the report to an email's attachments.
	 *
	 * @param mixed  $attachments Attachment paths.
	 * @param string $email_id    Email ID, such as customer_completed_order.
	 * @param mixed  $order       The object the email is about.
	 * @param mixed  $email       The email.
	 * @return mixed
	 */
	public static function attach( $attachments, $email_id = '', $order = null, $email = null ) {
		unset( $email );
		$settings = Settings::get();

		if ( ! is_array( $attachments ) || ! $order instanceof \WC_Order || ! in_array( (string) $email_id, $settings['emails'], true ) ) {
			return $attachments;
		}

		if ( ! Access::customer_receives( $order, $settings ) ) {
			return $attachments;
		}

		$path = Report::write( $order );
		if ( null === $path ) {
			return $attachments;
		}

		if ( array() === self::$files ) {
			add_action( 'shutdown', array( self::class, 'cleanup' ) );
		}
		self::$files[] = $path;
		$attachments[] = $path;

		return $attachments;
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
}
