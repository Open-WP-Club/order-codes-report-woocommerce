<?php
/**
 * The settings screen under WooCommerce.
 *
 * @package OpenWPClub\OrderCodesReport
 */

namespace OpenWPClub\OrderCodesReport;

defined( 'ABSPATH' ) || exit;

/**
 * Stores and edits the plugin settings (one option, through the Settings API) and shows the plugin screen:
 * the Settings, Product check and Export tabs.
 *
 * @phpstan-type Options array{format: string, delimiter: string, columns: list<string>, unit: string, audience: string, customer_types: list<string>, business_only: bool, business_fields: list<string>, my_account: bool, guest_links: bool, guest_link_days: int}
 */
final class Settings {

	public const OPTION = 'ocrw_settings';
	public const PAGE   = 'ocrw-settings';
	public const GROUP  = 'ocrw_settings_group';

	/**
	 * Customer type of orders placed without an account.
	 */
	public const GUEST = 'guest';

	/**
	 * Default values of every setting.
	 *
	 * @return Options
	 */
	public static function defaults(): array {
		return array(
			'format'          => 'xlsx',
			'delimiter'       => ';',
			'columns'         => Columns::defaults(),
			'unit'            => '',
			'audience'        => 'all',
			'customer_types'  => array(),
			'business_only'   => false,
			'business_fields' => array(),
			'my_account'      => true,
			'guest_links'     => false,
			'guest_link_days' => 30,
		);
	}

	/**
	 * The saved settings, completed with the defaults.
	 *
	 * @return Options
	 */
	public static function get(): array {
		$saved = get_option( self::OPTION, array() );

		return self::sanitize( is_array( $saved ) ? $saved : array() );
	}

	/**
	 * Clean submitted or stored values. Unknown keys are dropped, invalid values fall back to the defaults.
	 * The settings form sends a "submitted" marker: there a missing checkbox means "not ticked".
	 *
	 * @param mixed $input Raw values.
	 * @return Options
	 */
	public static function sanitize( $input ): array {
		$defaults = self::defaults();
		if ( ! is_array( $input ) ) {
			return $defaults;
		}
		$input = self::upgrade( $input );

		$submitted = isset( $input['submitted'] );
		$format    = isset( $input['format'] ) ? sanitize_key( (string) $input['format'] ) : $defaults['format'];
		$delimiter = isset( $input['delimiter'] ) ? (string) $input['delimiter'] : $defaults['delimiter'];
		$audience  = isset( $input['audience'] ) ? sanitize_key( (string) $input['audience'] ) : $defaults['audience'];
		$days      = isset( $input['guest_link_days'] ) ? absint( $input['guest_link_days'] ) : $defaults['guest_link_days'];

		$columns = isset( $input['columns'] ) && is_array( $input['columns'] ) ? Columns::filter( $input['columns'] ) : $defaults['columns'];
		if ( array() === $columns ) {
			$columns = $defaults['columns'];
		}

		$checkbox = static fn ( string $key ): bool => isset( $input[ $key ] ) ? (bool) $input[ $key ] : ( $submitted ? false : (bool) $defaults[ $key ] );

		return array(
			'format'          => in_array( $format, array( 'xlsx', 'csv' ), true ) ? $format : $defaults['format'],
			'delimiter'       => in_array( $delimiter, array( ',', ';' ), true ) ? $delimiter : $defaults['delimiter'],
			'columns'         => $columns,
			'unit'            => isset( $input['unit'] ) ? mb_substr( sanitize_text_field( (string) $input['unit'] ), 0, 20 ) : $defaults['unit'],
			'audience'        => in_array( $audience, array( 'all', 'types' ), true ) ? $audience : $defaults['audience'],
			'customer_types'  => isset( $input['customer_types'] ) ? self::keys( $input['customer_types'] ) : ( $submitted ? array() : $defaults['customer_types'] ),
			'business_only'   => $checkbox( 'business_only' ),
			'business_fields' => isset( $input['business_fields'] ) ? self::meta_keys( $input['business_fields'] ) : $defaults['business_fields'],
			'my_account'      => $checkbox( 'my_account' ),
			'guest_links'     => $checkbox( 'guest_links' ),
			'guest_link_days' => min( 365, max( 1, $days ) ),
		);
	}

	/**
	 * Carry settings saved by version 0.2 over to the customer types.
	 *
	 * @param array<mixed> $input Raw values.
	 * @return array<mixed>
	 */
	private static function upgrade( array $input ): array {
		if ( isset( $input['roles'] ) && ! isset( $input['customer_types'] ) ) {
			$input['customer_types'] = $input['roles'];
		}
		if ( isset( $input['audience'] ) && in_array( $input['audience'], array( 'roles', 'allowed' ), true ) ) {
			$input['audience'] = 'types';
		}
		if ( isset( $input['require_company'] ) && ! isset( $input['business_only'] ) ) {
			$input['business_only'] = $input['require_company'];
		}
		unset( $input['roles'], $input['require_company'] );

		return $input;
	}

	/**
	 * The unit of measure used when a product has none.
	 *
	 * @param Options $settings Plugin settings.
	 */
	public static function default_unit( array $settings ): string {
		return '' !== $settings['unit'] ? $settings['unit'] : __( 'pcs', 'order-codes-report-woocommerce' );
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
	 * The tabs of the plugin screen.
	 *
	 * @return array<string, string>
	 */
	public static function tabs(): array {
		return array(
			'settings' => __( 'Settings', 'order-codes-report-woocommerce' ),
			'products' => __( 'Product check', 'order-codes-report-woocommerce' ),
			'export'   => __( 'Export', 'order-codes-report-woocommerce' ),
		);
	}

	/**
	 * The URL of a tab.
	 *
	 * @param string               $tab  Tab key.
	 * @param array<string, mixed> $args Extra query arguments.
	 */
	public static function tab_url( string $tab, array $args = array() ): string {
		return add_query_arg( array_merge( array( 'tab' => $tab ), $args ), admin_url( 'admin.php?page=' . self::PAGE ) );
	}

	/**
	 * Show the plugin screen.
	 */
	public static function render_page(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$tabs = self::tabs();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks the tab to show.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'settings';
		$tab = array_key_exists( $tab, $tabs ) ? $tab : 'settings';

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Order Codes Report', 'order-codes-report-woocommerce' ) . '</h1>';
		echo '<nav class="nav-tab-wrapper">';
		foreach ( $tabs as $key => $label ) {
			printf(
				'<a href="%1$s" class="nav-tab%2$s">%3$s</a>',
				esc_url( self::tab_url( $key ) ),
				$tab === $key ? ' nav-tab-active' : '',
				esc_html( $label )
			);
		}
		echo '</nav>';

		if ( defined( 'WC_VERSION' ) && version_compare( WC_VERSION, '11.3', '<' ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'The commodity code, country of origin and customs description fields need WooCommerce 11.3 or newer. Until you update WooCommerce, those columns stay empty.', 'order-codes-report-woocommerce' ) . '</p></div>';
		}

		match ( $tab ) {
			'products' => Product_Check::render_tab(),
			'export'   => Period_Export::render_admin_tab(),
			default    => self::render_settings_tab(),
		};

		echo '</div>';
	}

	/**
	 * Show the settings form.
	 */
	private static function render_settings_tab(): void {
		$settings       = self::get();
		$columns        = Columns::all();
		$email_url      = admin_url( 'admin.php?page=wc-settings&tab=email&section=' . strtolower( Email_Options::KEY ) );
		$email_enabled  = Email_Options::is_turned_on();
		$customer_types = self::customer_type_choices();
		$zip_available  = class_exists( \ZipArchive::class );

		require OCRW_DIR . 'views/settings-page.php';
	}

	/**
	 * The customer types a shop can pick: guests, then every user role.
	 *
	 * @return array<string, string> Type key => label.
	 */
	public static function customer_type_choices(): array {
		$choices = array( self::GUEST => __( 'Guests (orders without an account)', 'order-codes-report-woocommerce' ) );
		foreach ( wp_roles()->get_names() as $role => $name ) {
			$choices[ (string) $role ] = translate_user_role( $name );
		}

		return $choices;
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
	 * Whether an email is about an order. Account emails (new account, password reset, email verification) are not.
	 *
	 * @param string $email_id Email ID.
	 */
	public static function is_order_email( string $email_id ): bool {
		return 1 !== preg_match( '/account|password|confirm|verify/', $email_id );
	}

	/**
	 * Clean a list of keys (customer types, email IDs).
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
	 * Clean a list of order meta keys, given as an array or as text separated by commas or new lines.
	 *
	 * @param mixed $values Raw values.
	 * @return list<string>
	 */
	private static function meta_keys( $values ): array {
		if ( is_string( $values ) ) {
			$values = preg_split( '/[\s,]+/', $values );
		}
		if ( ! is_array( $values ) ) {
			return array();
		}

		$keys = array_map( static fn ( $value ): string => (string) preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $value ), $values );

		return array_values( array_unique( array_filter( $keys ) ) );
	}
}
