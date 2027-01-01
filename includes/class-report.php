<?php
/**
 * Builds report files.
 *
 * @package OpenWPClub\OrderCodesReport
 */

namespace OpenWPClub\OrderCodesReport;

defined( 'ABSPATH' ) || exit;

/**
 * Turns one order, or many orders, into a CSV or XLSX file in a private temporary folder.
 */
final class Report {

	/**
	 * The header and body rows for report lines.
	 *
	 * @param list<array<string, string>> $lines   Report lines (see Snapshot::lines()).
	 * @param list<string>                $columns Column keys.
	 * @return list<list<string>>
	 */
	public static function rows( array $lines, array $columns ): array {
		$labels = Columns::all();
		$rows   = array(
			array_map( static fn ( string $column ): string => $labels[ $column ] ?? $column, $columns ),
		);

		foreach ( $lines as $line ) {
			$rows[] = array_map( static fn ( string $column ): string => $line[ $column ] ?? '', $columns );
		}

		return $rows;
	}

	/**
	 * The file format to use: XLSX needs the PHP zip extension, CSV always works.
	 *
	 * @param array{format: string} $settings Plugin settings.
	 */
	public static function format( array $settings ): string {
		return 'xlsx' === $settings['format'] && class_exists( \ZipArchive::class ) ? 'xlsx' : 'csv';
	}

	/**
	 * The file name of an order's report, such as order-1042-codes.xlsx.
	 *
	 * @param \WC_Order $order  The order.
	 * @param string    $format File extension.
	 */
	public static function filename( \WC_Order $order, string $format ): string {
		/* translators: %s: order number. Used as a file name: keep it short, without spaces. */
		$name = sprintf( __( 'order-%s-codes', 'order-codes-report-woocommerce' ), $order->get_order_number() );

		return sanitize_file_name( $name . '.' . $format );
	}

	/**
	 * Write the report of one order into a new temporary folder.
	 *
	 * @param \WC_Order $order The order.
	 * @return string|null Path of the file, or null when the order has no product lines or the file could not be written.
	 */
	public static function write( \WC_Order $order ): ?string {
		$settings = Settings::get();
		$format   = self::format( $settings );

		return self::write_lines( Snapshot::lines( $order ), $settings['columns'], self::filename( $order, $format ) );
	}

	/**
	 * Write one report for many orders, with the order number and date first.
	 *
	 * @param iterable<\WC_Order> $orders   The orders.
	 * @param string              $basename File name without extension.
	 * @return string|null Path of the file, or null when the orders have no product lines.
	 */
	public static function write_orders( iterable $orders, string $basename ): ?string {
		$settings = Settings::get();
		$lines    = array();
		foreach ( $orders as $order ) {
			array_push( $lines, ...Snapshot::lines( $order ) );
		}

		$filename = sanitize_file_name( $basename . '.' . self::format( $settings ) );

		return self::write_lines( $lines, Columns::with_order_columns( $settings['columns'] ), $filename );
	}

	/**
	 * Write report lines to a file.
	 *
	 * @param list<array<string, string>> $lines    Report lines.
	 * @param list<string>                $columns  Column keys.
	 * @param string                      $filename File name, with its csv or xlsx extension.
	 * @return string|null Path of the file.
	 */
	public static function write_lines( array $lines, array $columns, string $filename ): ?string {
		if ( array() === $lines ) {
			return null;
		}

		return self::write_rows( self::rows( $lines, $columns ), $filename, self::indexes( $columns, Columns::numeric() ), self::indexes( $columns, Columns::money() ) );
	}

	/**
	 * Write rows (header first) to a file in a new temporary folder.
	 *
	 * @param list<list<string>> $rows            Rows.
	 * @param string             $filename        File name, with its csv or xlsx extension.
	 * @param list<int>          $numeric_columns Indexes of numeric columns.
	 * @param list<int>          $money_columns   Indexes of money columns.
	 * @return string|null Path of the file.
	 */
	public static function write_rows( array $rows, string $filename, array $numeric_columns = array(), array $money_columns = array() ): ?string {
		$folder = self::temp_folder();
		if ( null === $folder ) {
			return null;
		}

		$path = $folder . '/' . $filename;
		if ( str_ends_with( $filename, '.xlsx' ) ) {
			/* translators: Spreadsheet sheet name, at most 31 characters. */
			$written = Spreadsheet::xlsx( $rows, $path, __( 'Order codes', 'order-codes-report-woocommerce' ), $numeric_columns, $money_columns );
		} else {
			$written = false !== file_put_contents( $path, Spreadsheet::csv( $rows, Settings::get()['delimiter'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- temporary file in our own folder, removed after use.
		}

		if ( ! $written ) {
			self::delete( $path );
			return null;
		}

		return $path;
	}

	/**
	 * Send a report file to the browser, remove it and end the request.
	 *
	 * @param string $path File path returned by a write method.
	 */
	public static function send( string $path ): void {
		$type = str_ends_with( $path, '.xlsx' ) ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' : 'text/csv; charset=utf-8';

		nocache_headers();
		header( 'Content-Type: ' . $type );
		header( 'Content-Disposition: attachment; filename="' . basename( $path ) . '"' );
		header( 'Content-Length: ' . (string) filesize( $path ) );
		header( 'X-Content-Type-Options: nosniff' );

		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- streams our own temporary file.
		self::delete( $path );
		exit;
	}

	/**
	 * Remove a report file and its temporary folder.
	 *
	 * @param string $path File path returned by a write method.
	 */
	public static function delete( string $path ): void {
		if ( is_file( $path ) ) {
			wp_delete_file( $path );
		}

		$folder = dirname( $path );
		if ( str_starts_with( basename( $folder ), 'ocrw-' ) && is_dir( $folder ) ) {
			rmdir( $folder ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- empty temporary folder created by temp_folder().
		}
	}

	/**
	 * Indexes of some columns among the chosen ones.
	 *
	 * @param list<string> $columns Chosen column keys.
	 * @param list<string> $wanted  Column keys to find.
	 * @return list<int>
	 */
	private static function indexes( array $columns, array $wanted ): array {
		return array_keys( array_intersect( $columns, $wanted ) );
	}

	/**
	 * Create a folder only this request knows, so two reports with the same file name never collide.
	 */
	private static function temp_folder(): ?string {
		$folder = untrailingslashit( get_temp_dir() ) . '/ocrw-' . wp_generate_password( 20, false );

		return wp_mkdir_p( $folder ) ? $folder : null;
	}
}
