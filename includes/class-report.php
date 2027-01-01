<?php
/**
 * Builds the report file of an order.
 *
 * @package OpenWPClub\OrderCodesReport
 */

namespace OpenWPClub\OrderCodesReport;

defined( 'ABSPATH' ) || exit;

/**
 * Turns an order into a CSV or XLSX file in a private temporary folder.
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
	 * The file name customers see, such as order-1042-codes.xlsx.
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
	 * Write the report of an order into a new temporary folder.
	 *
	 * @param \WC_Order $order The order.
	 * @return string|null Path of the file, or null when the order has no product lines or the file could not be written.
	 */
	public static function write( \WC_Order $order ): ?string {
		$settings = Settings::get();
		$lines    = Snapshot::lines( $order );
		if ( array() === $lines ) {
			return null;
		}

		$folder = self::temp_folder();
		if ( null === $folder ) {
			return null;
		}

		$format  = self::format( $settings );
		$path    = $folder . '/' . self::filename( $order, $format );
		$columns = $settings['columns'];
		$rows    = self::rows( $lines, $columns );

		if ( 'xlsx' === $format ) {
			$quantity_index = array_search( 'quantity', $columns, true );
			$written        = Spreadsheet::xlsx(
				$rows,
				$path,
				/* translators: Spreadsheet sheet name, at most 31 characters. */
				__( 'Order codes', 'order-codes-report-woocommerce' ),
				false === $quantity_index ? array() : array( (int) $quantity_index )
			);
		} else {
			$written = false !== file_put_contents( $path, Spreadsheet::csv( $rows, $settings['delimiter'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- temporary file in our own folder, removed after use.
		}

		if ( ! $written ) {
			self::delete( $path );
			return null;
		}

		return $path;
	}

	/**
	 * Remove a report file and its temporary folder.
	 *
	 * @param string $path File path returned by write().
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
	 * Create a folder only this request knows, so two reports with the same file name never collide.
	 */
	private static function temp_folder(): ?string {
		$folder = untrailingslashit( get_temp_dir() ) . '/ocrw-' . wp_generate_password( 20, false );

		return wp_mkdir_p( $folder ) ? $folder : null;
	}
}
