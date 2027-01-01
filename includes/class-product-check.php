<?php
/**
 * The Product check tab: products with missing or invalid codes.
 *
 * @package OpenWPClub\OrderCodesReport
 */

namespace OpenWPClub\OrderCodesReport;

defined( 'ABSPATH' ) || exit;

/**
 * Lists the products customers can buy whose codes are missing or look wrong, so the shop can fix them
 * before reports go out.
 *
 * Checked: SKU present; commodity code present and 8 digits (CN8); EAN/GTIN present and with a valid check digit.
 * Variable products are checked through their variations, which use the parent's value when they have none.
 *
 * @phpstan-type Row array{id: int, parent: int, name: string, sku: string, gtin: string, code: string}
 */
final class Product_Check {

	/**
	 * Admin-post action of the spreadsheet download.
	 */
	public const EXPORT_ACTION = 'ocrw_product_check_export';

	/**
	 * Rows per page.
	 */
	private const PER_PAGE = 50;

	/**
	 * Problem labels.
	 *
	 * @return array<string, string>
	 */
	public static function problems(): array {
		return array(
			'no_code'  => __( 'No commodity code', 'order-codes-report-woocommerce' ),
			'not_cn8'  => __( 'Commodity code is not 8 digits (CN8)', 'order-codes-report-woocommerce' ),
			'bad_gtin' => __( 'Invalid EAN / GTIN', 'order-codes-report-woocommerce' ),
			'no_sku'   => __( 'No SKU', 'order-codes-report-woocommerce' ),
			'no_gtin'  => __( 'No EAN / GTIN', 'order-codes-report-woocommerce' ),
		);
	}

	/**
	 * The problems of one product.
	 *
	 * @param string $sku  SKU.
	 * @param string $gtin EAN / GTIN.
	 * @param string $code Commodity code.
	 * @return list<string> Problem keys.
	 */
	public static function problems_of( string $sku, string $gtin, string $code ): array {
		$problems = array();

		if ( '' === $code ) {
			$problems[] = 'no_code';
		} elseif ( 1 !== preg_match( '/^\d{8}$/', $code ) ) {
			$problems[] = 'not_cn8';
		}

		if ( '' === $gtin ) {
			$problems[] = 'no_gtin';
		} elseif ( ! self::is_valid_gtin( $gtin ) ) {
			$problems[] = 'bad_gtin';
		}

		if ( '' === $sku ) {
			$problems[] = 'no_sku';
		}

		return $problems;
	}

	/**
	 * Whether an EAN / GTIN has 8, 12, 13 or 14 digits and a correct check digit.
	 *
	 * @param string $gtin The code.
	 */
	public static function is_valid_gtin( string $gtin ): bool {
		if ( 1 !== preg_match( '/^(\d{8}|\d{12,14})$/', $gtin ) ) {
			return false;
		}

		$digits = array_map( 'intval', str_split( strrev( $gtin ) ) );
		$sum    = 0;
		foreach ( array_slice( $digits, 1 ) as $position => $digit ) {
			$sum += 0 === $position % 2 ? $digit * 3 : $digit;
		}

		return ( 10 - $sum % 10 ) % 10 === $digits[0];
	}

	/**
	 * Keep the rows with a problem: any problem but a missing EAN, or only the given one.
	 *
	 * @param list<Row> $rows    Product rows.
	 * @param string    $problem Problem key, or "all".
	 * @return list<array{row: Row, problems: list<string>}>
	 */
	public static function filter( array $rows, string $problem ): array {
		$found = array();
		foreach ( $rows as $row ) {
			$problems = self::problems_of( $row['sku'], $row['gtin'], $row['code'] );
			$matches  = 'all' === $problem ? array() !== array_diff( $problems, array( 'no_gtin' ) ) : in_array( $problem, $problems, true );
			if ( $matches ) {
				$found[] = array(
					'row'      => $row,
					'problems' => $problems,
				);
			}
		}

		return $found;
	}

	/**
	 * Products and variations customers can buy, with a variation's empty values taken from its parent.
	 * Parents of variations are left out: they are never in an order themselves.
	 *
	 * @return list<Row>
	 */
	public static function rows(): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One read for an admin report; WooCommerce has no query for these meta values together.
		$results = $wpdb->get_results(
			"SELECT p.ID, p.post_parent, p.post_type, p.post_title,
				MAX( CASE WHEN m.meta_key = '_sku' THEN m.meta_value END ) AS sku,
				MAX( CASE WHEN m.meta_key = '_global_unique_id' THEN m.meta_value END ) AS gtin,
				MAX( CASE WHEN m.meta_key = '_customs_commodity_code' THEN m.meta_value END ) AS code
			FROM {$wpdb->posts} p
			LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key IN ( '_sku', '_global_unique_id', '_customs_commodity_code' )
			WHERE p.post_type IN ( 'product', 'product_variation' ) AND p.post_status IN ( 'publish', 'private' )
			GROUP BY p.ID
			ORDER BY p.post_title ASC, p.ID ASC",
			ARRAY_A
		);

		return self::resolve( is_array( $results ) ? $results : array() );
	}

	/**
	 * Fill a variation's empty values from its parent and drop parents that have variations.
	 *
	 * @param array<int, array<string, mixed>> $results Database rows.
	 * @return list<Row>
	 */
	public static function resolve( array $results ): array {
		$by_id   = array();
		$parents = array();
		foreach ( $results as $result ) {
			$by_id[ (int) $result['ID'] ] = $result;
			if ( 'product_variation' === $result['post_type'] ) {
				$parents[ (int) $result['post_parent'] ] = true;
			}
		}

		$rows = array();
		foreach ( $by_id as $id => $result ) {
			if ( isset( $parents[ $id ] ) ) {
				continue;
			}

			$parent_id = 'product_variation' === $result['post_type'] ? (int) $result['post_parent'] : 0;
			if ( $parent_id > 0 && ! isset( $by_id[ $parent_id ] ) ) {
				continue; // The parent is a draft or in the trash: nobody can buy this variation.
			}

			$value = static function ( string $key ) use ( $result, $by_id, $parent_id ): string {
				$own = trim( (string) ( $result[ $key ] ?? '' ) );

				return '' !== $own || 0 === $parent_id ? $own : trim( (string) ( $by_id[ $parent_id ][ $key ] ?? '' ) );
			};

			$rows[] = array(
				'id'     => $id,
				'parent' => $parent_id,
				'name'   => (string) $result['post_title'],
				'sku'    => $value( 'sku' ),
				'gtin'   => $value( 'gtin' ),
				'code'   => $value( 'code' ),
			);
		}

		return $rows;
	}

	/**
	 * Show the tab.
	 */
	public static function render_tab(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Filters and paging of a read-only list.
		$problem = isset( $_GET['problem'] ) ? sanitize_key( wp_unslash( $_GET['problem'] ) ) : 'all';
		$paged   = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		// phpcs:enable
		$labels  = self::problems();
		$problem = array_key_exists( $problem, $labels ) ? $problem : 'all';

		$rows    = self::rows();
		$found   = self::filter( $rows, $problem );
		$total   = count( $found );
		$pages   = max( 1, (int) ceil( $total / self::PER_PAGE ) );
		$paged   = min( $paged, $pages );
		$visible = array_slice( $found, ( $paged - 1 ) * self::PER_PAGE, self::PER_PAGE );

		$filters = array( 'all' => __( 'All problems', 'order-codes-report-woocommerce' ) ) + $labels;

		require OCRW_DIR . 'views/product-check.php';
	}

	/**
	 * Download the list shown in the tab as a spreadsheet.
	 */
	public static function handle_export(): void {
		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::EXPORT_ACTION ) || ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You cannot download this list.', 'order-codes-report-woocommerce' ), '', array( 'response' => 403 ) );
		}

		$problem = isset( $_GET['problem'] ) ? sanitize_key( wp_unslash( $_GET['problem'] ) ) : 'all';
		$labels  = self::problems();
		$problem = array_key_exists( $problem, $labels ) ? $problem : 'all';

		$rows = array(
			array(
				__( 'ID', 'order-codes-report-woocommerce' ),
				__( 'Product', 'order-codes-report-woocommerce' ),
				__( 'SKU', 'order-codes-report-woocommerce' ),
				__( 'EAN / GTIN', 'order-codes-report-woocommerce' ),
				__( 'Commodity code (CN8 / HS)', 'order-codes-report-woocommerce' ),
				__( 'Problems', 'order-codes-report-woocommerce' ),
			),
		);
		foreach ( self::filter( self::rows(), $problem ) as $entry ) {
			$rows[] = array(
				(string) $entry['row']['id'],
				$entry['row']['name'],
				$entry['row']['sku'],
				$entry['row']['gtin'],
				$entry['row']['code'],
				implode( '; ', array_map( static fn ( string $key ): string => $labels[ $key ], $entry['problems'] ) ),
			);
		}

		/* translators: %s: today's date. Used as a file name: keep it short, without spaces. */
		$basename = sprintf( __( 'product-check-%s', 'order-codes-report-woocommerce' ), current_time( 'Y-m-d' ) );
		$path     = Report::write_rows( $rows, sanitize_file_name( $basename . '.' . Report::format( Settings::get() ) ) );
		if ( null === $path ) {
			wp_die( esc_html__( 'The file could not be created. Please try again later.', 'order-codes-report-woocommerce' ), '', array( 'response' => 500 ) );
		}

		Report::send( $path );
	}
}
