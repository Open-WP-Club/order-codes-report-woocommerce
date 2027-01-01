<?php
/**
 * Reports covering a period: for customers in My Account and for shop managers in the admin.
 *
 * @package OpenWPClub\OrderCodesReport
 */

namespace OpenWPClub\OrderCodesReport;

defined( 'ABSPATH' ) || exit;

/**
 * One file with every order line of a period.
 *
 * Customers get the "Product codes" page in My Account, with their own paid orders; shop managers get the
 * Export tab, with every paid order of the shop.
 */
final class Period_Export {

	/**
	 * My Account endpoint.
	 */
	public const ENDPOINT = 'product-codes';

	/**
	 * Admin-post actions.
	 */
	public const CUSTOMER_ACTION = 'ocrw_period_download';
	public const ADMIN_ACTION    = 'ocrw_admin_export';

	/**
	 * The longest period, in days.
	 */
	public const MAX_DAYS = 366;

	/**
	 * Orders read per database query in the admin export.
	 */
	private const BATCH = 200;

	/**
	 * Register the endpoint with WooCommerce, which adds its rewrite rule.
	 *
	 * @param mixed $vars WooCommerce query vars.
	 * @return mixed
	 */
	public static function add_query_var( $vars ) {
		if ( is_array( $vars ) ) {
			$vars[ self::ENDPOINT ] = self::ENDPOINT;
		}

		return $vars;
	}

	/**
	 * Add "Product codes" to the My Account menu, before "Log out", for customers who can receive reports.
	 *
	 * @param mixed $items Menu items.
	 * @return mixed
	 */
	public static function add_menu_item( $items ) {
		if ( ! is_array( $items ) || ! self::current_customer_can_export() ) {
			return $items;
		}

		$logout = $items['customer-logout'] ?? null;
		unset( $items['customer-logout'] );
		$items[ self::ENDPOINT ] = __( 'Product codes', 'order-codes-report-woocommerce' );
		if ( null !== $logout ) {
			$items['customer-logout'] = $logout;
		}

		return $items;
	}

	/**
	 * The title of the My Account page.
	 */
	public static function endpoint_title(): string {
		return __( 'Product codes', 'order-codes-report-woocommerce' );
	}

	/**
	 * Show the period form in My Account.
	 */
	public static function render_account_page(): void {
		if ( ! self::current_customer_can_export() ) {
			echo '<p>' . esc_html__( 'Product codes are not available for your account.', 'order-codes-report-woocommerce' ) . '</p>';
			return;
		}

		[ $from, $to ] = self::last_month();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which message to show.
		$message = isset( $_GET['ocrw_message'] ) ? sanitize_key( wp_unslash( $_GET['ocrw_message'] ) ) : '';
		if ( 'empty' === $message ) {
			wc_print_notice( __( 'There are no paid orders with products in this period.', 'order-codes-report-woocommerce' ), 'notice' );
		} elseif ( 'period' === $message ) {
			wc_print_notice( self::period_error(), 'error' );
		}
		?>
		<p><?php esc_html_e( 'Download one file with the product codes of all your paid orders in a period, for example for your accountant.', 'order-codes-report-woocommerce' ); ?></p>
		<form method="get" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ocrw-period-form">
			<input type="hidden" name="action" value="<?php echo esc_attr( self::CUSTOMER_ACTION ); ?>" />
			<?php wp_nonce_field( self::CUSTOMER_ACTION, '_wpnonce', false ); ?>
			<p class="form-row form-row-first">
				<label for="ocrw-from"><?php esc_html_e( 'From', 'order-codes-report-woocommerce' ); ?></label>
				<input type="date" class="input-text" id="ocrw-from" name="from" value="<?php echo esc_attr( $from ); ?>" required />
			</p>
			<p class="form-row form-row-last">
				<label for="ocrw-to"><?php esc_html_e( 'To', 'order-codes-report-woocommerce' ); ?></label>
				<input type="date" class="input-text" id="ocrw-to" name="to" value="<?php echo esc_attr( $to ); ?>" required />
			</p>
			<div class="clear"></div>
			<p><button type="submit" class="woocommerce-button button"><?php esc_html_e( 'Download', 'order-codes-report-woocommerce' ); ?></button></p>
		</form>
		<?php
	}

	/**
	 * Send a customer the file of their own paid orders in a period.
	 */
	public static function handle_customer_download(): void {
		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::CUSTOMER_ACTION ) || ! self::current_customer_can_export() ) {
			wp_die( esc_html__( 'You cannot download product codes.', 'order-codes-report-woocommerce' ), '', array( 'response' => 403 ) );
		}

		$back   = wc_get_account_endpoint_url( self::ENDPOINT );
		$period = self::requested_period();
		if ( null === $period ) {
			wp_safe_redirect( add_query_arg( 'ocrw_message', 'period', $back ) );
			exit;
		}

		$settings = Settings::get();
		$orders   = array_filter(
			wc_get_orders(
				array(
					'customer_id'  => get_current_user_id(),
					'status'       => wc_get_is_paid_statuses(),
					'date_created' => $period[0] . '...' . $period[1],
					'limit'        => -1,
					'orderby'      => 'date',
					'order'        => 'ASC',
				)
			),
			static fn ( $order ): bool => $order instanceof \WC_Order && Access::customer_receives( $order, $settings )
		);

		$path = Report::write_orders( $orders, self::basename( $period ) );
		if ( null === $path ) {
			wp_safe_redirect( add_query_arg( 'ocrw_message', 'empty', $back ) );
			exit;
		}

		Report::send( $path );
	}

	/**
	 * Show the Export tab.
	 */
	public static function render_admin_tab(): void {
		[ $from, $to ] = self::last_month();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which message to show.
		$message = isset( $_GET['ocrw_message'] ) ? sanitize_key( wp_unslash( $_GET['ocrw_message'] ) ) : '';
		?>
		<?php if ( 'empty' === $message ) : ?>
			<div class="notice notice-info inline"><p><?php esc_html_e( 'No paid orders with products match this period.', 'order-codes-report-woocommerce' ); ?></p></div>
		<?php elseif ( 'period' === $message ) : ?>
			<div class="notice notice-error inline"><p><?php echo esc_html( self::period_error() ); ?></p></div>
		<?php endif; ?>
		<p><?php esc_html_e( 'One file with every product line of the paid orders (processing and completed) in a period, with the columns chosen in Settings and the order number and date.', 'order-codes-report-woocommerce' ); ?></p>
		<p><?php esc_html_e( 'To export chosen orders, select them in WooCommerce → Orders and use the "Download product codes" bulk action.', 'order-codes-report-woocommerce' ); ?></p>
		<form method="get" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( self::ADMIN_ACTION ); ?>" />
			<?php wp_nonce_field( self::ADMIN_ACTION, '_wpnonce', false ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="ocrw-export-from"><?php esc_html_e( 'From', 'order-codes-report-woocommerce' ); ?></label></th>
					<td><input type="date" id="ocrw-export-from" name="from" value="<?php echo esc_attr( $from ); ?>" required /></td>
				</tr>
				<tr>
					<th scope="row"><label for="ocrw-export-to"><?php esc_html_e( 'To', 'order-codes-report-woocommerce' ); ?></label></th>
					<td><input type="date" id="ocrw-export-to" name="to" value="<?php echo esc_attr( $to ); ?>" required /></td>
				</tr>
				<tr>
					<th scope="row"><label for="ocrw-export-email"><?php esc_html_e( 'Customer email', 'order-codes-report-woocommerce' ); ?></label></th>
					<td>
						<input type="email" class="regular-text" id="ocrw-export-email" name="email" value="" />
						<p class="description"><?php esc_html_e( 'Optional: only the orders with this billing email.', 'order-codes-report-woocommerce' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Customers', 'order-codes-report-woocommerce' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="receivers_only" value="1" />
							<?php esc_html_e( 'Only customers who receive reports (the customer types in Settings)', 'order-codes-report-woocommerce' ); ?>
						</label>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Download', 'order-codes-report-woocommerce' ), 'primary', 'submit', true ); ?>
		</form>
		<?php
	}

	/**
	 * Send a shop manager the file of the shop's paid orders in a period.
	 */
	public static function handle_admin_export(): void {
		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::ADMIN_ACTION ) || ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You cannot export product codes.', 'order-codes-report-woocommerce' ), '', array( 'response' => 403 ) );
		}

		$period = self::requested_period();
		if ( null === $period ) {
			wp_safe_redirect( Settings::tab_url( 'export', array( 'ocrw_message' => 'period' ) ) );
			exit;
		}

		$email          = isset( $_GET['email'] ) ? sanitize_email( wp_unslash( $_GET['email'] ) ) : '';
		$receivers_only = ! empty( $_GET['receivers_only'] );
		$settings       = Settings::get();
		$query          = array(
			'status'       => wc_get_is_paid_statuses(),
			'date_created' => $period[0] . '...' . $period[1],
			'limit'        => self::BATCH,
			'orderby'      => 'date',
			'order'        => 'ASC',
		);
		if ( '' !== $email ) {
			$query['billing_email'] = $email;
		}

		$orders = array();
		for ( $page = 1; ; $page++ ) {
			$batch = wc_get_orders( array_merge( $query, array( 'paged' => $page ) ) );
			foreach ( $batch as $order ) {
				if ( $order instanceof \WC_Order && ( ! $receivers_only || Access::customer_receives( $order, $settings ) ) ) {
					$orders[] = $order;
				}
			}
			if ( count( $batch ) < self::BATCH ) {
				break;
			}
		}

		$path = Report::write_orders( $orders, self::basename( $period ) );
		if ( null === $path ) {
			wp_safe_redirect( Settings::tab_url( 'export', array( 'ocrw_message' => 'empty' ) ) );
			exit;
		}

		Report::send( $path );
	}

	/**
	 * Check a period: two dates in Y-m-d, in order, at most MAX_DAYS days apart.
	 *
	 * @param string $from First day.
	 * @param string $to   Last day.
	 * @return array{0: string, 1: string}|null
	 */
	public static function parse_period( string $from, string $to ): ?array {
		$start = \DateTimeImmutable::createFromFormat( '!Y-m-d', $from );
		$end   = \DateTimeImmutable::createFromFormat( '!Y-m-d', $to );
		if ( false === $start || false === $end || $start->format( 'Y-m-d' ) !== $from || $end->format( 'Y-m-d' ) !== $to ) {
			return null;
		}

		$days = (int) $start->diff( $end )->format( '%r%a' );
		if ( $days < 0 || $days >= self::MAX_DAYS ) {
			return null;
		}

		return array( $from, $to );
	}

	/**
	 * Whether the signed-in user can use the period download in My Account.
	 */
	private static function current_customer_can_export(): bool {
		$settings = Settings::get();
		$user     = wp_get_current_user();

		return $settings['my_account'] && $user->exists() && Access::user_may_receive( $user, $settings );
	}

	/**
	 * The period in the request.
	 *
	 * @return array{0: string, 1: string}|null
	 */
	private static function requested_period(): ?array {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Both handlers verify their nonce first.
		$from = isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '';
		$to   = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';
		// phpcs:enable

		return self::parse_period( $from, $to );
	}

	/**
	 * The message for a period that cannot be used.
	 */
	private static function period_error(): string {
		/* translators: %d: number of days. */
		return sprintf( __( 'Choose a start date before the end date, at most %d days apart.', 'order-codes-report-woocommerce' ), self::MAX_DAYS );
	}

	/**
	 * First and last day of last month, in the site's time zone.
	 *
	 * @return array{0: string, 1: string}
	 */
	private static function last_month(): array {
		$first = new \DateTimeImmutable( 'first day of last month', wp_timezone() );

		return array( $first->format( 'Y-m-d' ), $first->modify( 'last day of this month' )->format( 'Y-m-d' ) );
	}

	/**
	 * The file name of a period report, without extension.
	 *
	 * @param array{0: string, 1: string} $period The period.
	 */
	private static function basename( array $period ): string {
		/* translators: 1: first day, 2: last day. Used as a file name: keep it short, without spaces. */
		return sprintf( __( 'product-codes-%1$s-%2$s', 'order-codes-report-woocommerce' ), $period[0], $period[1] );
	}
}
