<?php
/**
 * Per-customer access, set by shop managers in the Users screens.
 *
 * @package OpenWPClub\OrderCodesReport
 */

namespace OpenWPClub\OrderCodesReport;

defined( 'ABSPATH' ) || exit;

/**
 * Lets shop managers allow or block single customers: a field on the user profile,
 * a column in the Users list and bulk actions there.
 */
final class Customer_Access {

	/**
	 * Bulk action names, mapped to the stored choice.
	 */
	private const BULK_ACTIONS = array(
		'ocrw_always'    => Access::ALWAYS,
		'ocrw_never'     => Access::NEVER,
		'ocrw_shop_rule' => '',
	);

	/**
	 * The column key in the Users list.
	 */
	private const COLUMN = 'ocrw_access';

	/**
	 * Labels of the choices.
	 *
	 * @return array<string, string>
	 */
	public static function choices(): array {
		return array(
			''             => __( 'Follow the shop rule (customer type)', 'order-codes-report-woocommerce' ),
			Access::ALWAYS => __( 'Always send', 'order-codes-report-woocommerce' ),
			Access::NEVER  => __( 'Never send', 'order-codes-report-woocommerce' ),
		);
	}

	/**
	 * Show the choice on the user profile, to shop managers.
	 *
	 * @param mixed $user The user being edited.
	 */
	public static function render_profile_field( $user ): void {
		if ( ! $user instanceof \WP_User || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$current = Access::customer_choice( $user->ID );
		?>
		<h2><?php esc_html_e( 'Product codes report', 'order-codes-report-woocommerce' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="ocrw-access"><?php esc_html_e( 'Send product codes', 'order-codes-report-woocommerce' ); ?></label></th>
				<td>
					<?php wp_nonce_field( 'ocrw_customer_access', 'ocrw_customer_access_nonce' ); ?>
					<select id="ocrw-access" name="ocrw_access">
						<?php foreach ( self::choices() as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'An exception for this customer only. Usually leave it to the shop rule, which chooses by customer type in WooCommerce → Order Codes Report.', 'order-codes-report-woocommerce' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Save the choice from the user profile.
	 *
	 * @param int $user_id The user being saved.
	 */
	public static function save_profile_field( $user_id ): void {
		$user_id = (int) $user_id;
		$nonce   = isset( $_POST['ocrw_customer_access_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ocrw_customer_access_nonce'] ) ) : '';

		if ( ! isset( $_POST['ocrw_access'] ) || ! wp_verify_nonce( $nonce, 'ocrw_customer_access' ) || ! self::can_manage( $user_id ) ) {
			return;
		}

		self::store( $user_id, sanitize_key( wp_unslash( $_POST['ocrw_access'] ) ) );
	}

	/**
	 * Add the column to the Users list.
	 *
	 * @param mixed $columns Columns.
	 * @return mixed
	 */
	public static function add_column( $columns ) {
		if ( is_array( $columns ) && current_user_can( 'manage_woocommerce' ) ) {
			$columns[ self::COLUMN ] = __( 'Product codes', 'order-codes-report-woocommerce' );
		}

		return $columns;
	}

	/**
	 * Fill the column.
	 *
	 * @param mixed  $output  Column HTML so far.
	 * @param string $column  Column key.
	 * @param int    $user_id User ID.
	 * @return mixed
	 */
	public static function render_column( $output, $column, $user_id ) {
		if ( self::COLUMN !== $column ) {
			return $output;
		}

		return match ( Access::customer_choice( (int) $user_id ) ) {
			Access::ALWAYS => esc_html__( 'Always', 'order-codes-report-woocommerce' ),
			Access::NEVER  => esc_html__( 'Never', 'order-codes-report-woocommerce' ),
			default        => '<span aria-hidden="true">—</span><span class="screen-reader-text">' . esc_html__( 'Shop rule', 'order-codes-report-woocommerce' ) . '</span>',
		};
	}

	/**
	 * Add the bulk actions to the Users list.
	 *
	 * @param mixed $actions Bulk actions.
	 * @return mixed
	 */
	public static function add_bulk_actions( $actions ) {
		if ( ! is_array( $actions ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return $actions;
		}

		$actions['ocrw_always']    = __( 'Product codes: always send', 'order-codes-report-woocommerce' );
		$actions['ocrw_never']     = __( 'Product codes: never send', 'order-codes-report-woocommerce' );
		$actions['ocrw_shop_rule'] = __( 'Product codes: follow the shop rule', 'order-codes-report-woocommerce' );

		return $actions;
	}

	/**
	 * Apply a bulk action. WordPress has already checked the bulk-users nonce.
	 *
	 * @param mixed  $redirect_to Where to go afterwards.
	 * @param string $action      Bulk action.
	 * @param mixed  $user_ids    Selected users.
	 * @return mixed
	 */
	public static function handle_bulk_action( $redirect_to, $action, $user_ids ) {
		if ( ! array_key_exists( (string) $action, self::BULK_ACTIONS ) || ! is_array( $user_ids ) || ! is_string( $redirect_to ) ) {
			return $redirect_to;
		}

		$updated = 0;
		foreach ( $user_ids as $user_id ) {
			if ( self::can_manage( (int) $user_id ) ) {
				self::store( (int) $user_id, self::BULK_ACTIONS[ $action ] );
				++$updated;
			}
		}

		return add_query_arg( 'ocrw_updated', $updated, $redirect_to );
	}

	/**
	 * Confirm a bulk action in the Users list.
	 */
	public static function bulk_notice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads a count to show a notice.
		if ( ! isset( $_GET['ocrw_updated'] ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$count = absint( wp_unslash( $_GET['ocrw_updated'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads a count to show a notice.
		printf(
			'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: %d: number of users. */
					_n( 'Product codes setting changed for %d user.', 'Product codes setting changed for %d users.', $count, 'order-codes-report-woocommerce' ),
					$count
				)
			)
		);
	}

	/**
	 * Store a choice. An empty choice removes it, so the shop rule applies again.
	 *
	 * @param int    $user_id User ID.
	 * @param string $choice  always, never or empty.
	 */
	public static function store( int $user_id, string $choice ): void {
		if ( in_array( $choice, array( Access::ALWAYS, Access::NEVER ), true ) ) {
			update_user_meta( $user_id, Access::USER_META, $choice );
			return;
		}

		delete_user_meta( $user_id, Access::USER_META );
	}

	/**
	 * Whether the current user may change a customer's choice.
	 *
	 * @param int $user_id The customer.
	 */
	private static function can_manage( int $user_id ): bool {
		return $user_id > 0 && current_user_can( 'manage_woocommerce' ) && current_user_can( 'edit_user', $user_id );
	}
}
