<?php
/**
 * The settings screen under WooCommerce.
 *
 * @package OpenWPClub\OrderCodesReport
 */

namespace OpenWPClub\OrderCodesReport;

defined( 'ABSPATH' ) || exit;

/**
 * Stores and edits the plugin settings (one option, through the Settings API).
 */
final class Settings {

	public const OPTION = 'ocrw_settings';
	public const PAGE   = 'ocrw-settings';
	public const GROUP  = 'ocrw_settings_group';

	/**
	 * Who receives reports: every customer, customers with chosen roles, or only customers allowed one by one.
	 */
	public const AUDIENCES = array( 'all', 'roles', 'allowed' );

	/**
	 * Default values of every setting.
	 *
	 * @return array{format: string, delimiter: string, columns: list<string>, audience: string, roles: list<string>, require_company: bool, my_account: bool}
	 */
	public static function defaults(): array {
		return array(
			'format'          => 'xlsx',
			'delimiter'       => ';',
			'columns'         => Columns::defaults(),
			'audience'        => 'all',
			'roles'           => array(),
			'require_company' => false,
			'my_account'      => true,
		);
	}

	/**
	 * The saved settings, completed with the defaults.
	 *
	 * @return array{format: string, delimiter: string, columns: list<string>, audience: string, roles: list<string>, require_company: bool, my_account: bool}
	 */
	public static function get(): array {
		$saved = get_option( self::OPTION, array() );

		return self::sanitize( is_array( $saved ) ? $saved : array() );
	}

	/**
	 * Clean submitted or stored values. Unknown keys are dropped, invalid values fall back to the defaults.
	 * The settings form sends a "submitted" marker: there a missing checkbox list means "none ticked".
	 *
	 * @param mixed $input Raw values.
	 * @return array{format: string, delimiter: string, columns: list<string>, audience: string, roles: list<string>, require_company: bool, my_account: bool}
	 */
	public static function sanitize( $input ): array {
		$defaults = self::defaults();
		if ( ! is_array( $input ) ) {
			return $defaults;
		}

		$submitted = isset( $input['submitted'] );
		$format    = isset( $input['format'] ) ? sanitize_key( (string) $input['format'] ) : $defaults['format'];
		$delimiter = isset( $input['delimiter'] ) ? (string) $input['delimiter'] : $defaults['delimiter'];
		$audience  = isset( $input['audience'] ) ? sanitize_key( (string) $input['audience'] ) : $defaults['audience'];

		$columns = isset( $input['columns'] ) && is_array( $input['columns'] ) ? Columns::filter( $input['columns'] ) : $defaults['columns'];
		if ( array() === $columns ) {
			$columns = $defaults['columns'];
		}

		return array(
			'format'          => in_array( $format, array( 'xlsx', 'csv' ), true ) ? $format : $defaults['format'],
			'delimiter'       => in_array( $delimiter, array( ',', ';' ), true ) ? $delimiter : $defaults['delimiter'],
			'columns'         => $columns,
			'audience'        => in_array( $audience, self::AUDIENCES, true ) ? $audience : $defaults['audience'],
			'roles'           => isset( $input['roles'] ) ? self::keys( $input['roles'] ) : $defaults['roles'],
			'require_company' => isset( $input['require_company'] ) ? (bool) $input['require_company'] : ( $submitted ? false : $defaults['require_company'] ),
			'my_account'      => isset( $input['my_account'] ) ? (bool) $input['my_account'] : ( $submitted ? false : $defaults['my_account'] ),
		);
	}

	/**
	 * Add the screen to the WooCommerce menu.
	 */
	public static function add_page(): void {
		add_submenu_page(
			'woocommerce',
			__( 'Order Codes Report', 'order-codes-report-woocommerce' ),
			__( 'Order Codes Report', 'order-codes-report-woocommerce' ),
			'manage_woocommerce',
			self::PAGE,
			array( self::class, 'render_page' )
		);
	}

	/**
	 * Register the option with the Settings API.
	 */
	public static function register(): void {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( self::class, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Show the settings screen.
	 */
	public static function render_page(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$settings      = self::get();
		$columns       = Columns::all();
		$email_url     = admin_url( 'admin.php?page=wc-settings&tab=email&section=' . strtolower( Email_Options::KEY ) );
		$email_enabled = Email_Options::is_turned_on();
		$old_wc        = defined( 'WC_VERSION' ) && version_compare( WC_VERSION, '11.3', '<' );
		$roles         = wp_roles()->get_names();
		$zip_available = class_exists( \ZipArchive::class );

		require OCRW_DIR . 'views/settings-page.php';
	}

	/**
	 * The other customer order emails the report can be attached to.
	 *
	 * @return array<string, string> Email ID => title.
	 */
	public static function email_choices(): array {
		$choices = array();
		if ( ! function_exists( 'WC' ) ) {
			return $choices;
		}

		foreach ( WC()->mailer()->get_emails() as $email ) {
			if ( $email instanceof \WC_Email && $email->is_customer_email() && self::is_order_email( $email->id ) && Email_Options::ID !== $email->id ) {
				$choices[ $email->id ] = $email->get_title();
			}
		}

		return $choices;
	}

	/**
	 * Clean a list of keys (email IDs, role names).
	 *
	 * @param mixed $values Raw values.
	 * @return list<string>
	 */
	private static function keys( $values ): array {
		if ( ! is_array( $values ) ) {
			return array();
		}

		return array_values( array_unique( array_filter( array_map( static fn ( $value ): string => sanitize_key( (string) $value ), $values ) ) ) );
	}

	/**
	 * Whether an email is about an order. Account emails (new account, password reset, email verification) are not.
	 *
	 * @param string $email_id Email ID.
	 */
	public static function is_order_email( string $email_id ): bool {
		return 1 !== preg_match( '/account|password|confirm|verify/', $email_id );
	}
}
