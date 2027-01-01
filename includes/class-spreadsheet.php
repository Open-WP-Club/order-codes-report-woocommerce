<?php
/**
 * CSV and XLSX writers.
 *
 * @package OpenWPClub\OrderCodesReport
 */

namespace OpenWPClub\OrderCodesReport;

defined( 'ABSPATH' ) || exit;

/**
 * Turns rows of cells into a CSV string or an XLSX file. The first row is the header.
 *
 * XLSX cells are stored as text, so spreadsheet apps keep the leading zeros of codes such as 0901210010.
 */
final class Spreadsheet {

	/**
	 * Build a CSV file: UTF-8 with a byte order mark, so Excel reads Cyrillic correctly.
	 *
	 * @param list<list<string>> $rows      Rows of cells.
	 * @param string             $delimiter Field delimiter.
	 */
	public static function csv( array $rows, string $delimiter = ';' ): string {
		$handle = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- in-memory stream, not a file.
		if ( false === $handle ) {
			return '';
		}

		foreach ( $rows as $row ) {
			fputcsv( $handle, array_map( array( self::class, 'neutralize_formula' ), $row ), $delimiter, '"', '' );
		}

		rewind( $handle );
		$csv = (string) stream_get_contents( $handle );
		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- php://temp stream, not a file.

		return "\xEF\xBB\xBF" . $csv;
	}

	/**
	 * Write an XLSX workbook with one sheet.
	 *
	 * @param list<list<string>> $rows       Rows of cells.
	 * @param string             $path       File to write.
	 * @param string             $sheet_name Sheet title.
	 * @param list<int>          $numeric_columns Indexes of columns whose body cells are numbers.
	 * @param list<int>          $money_columns   Indexes of numeric columns shown with two decimals.
	 */
	public static function xlsx( array $rows, string $path, string $sheet_name = 'Sheet1', array $numeric_columns = array(), array $money_columns = array() ): bool {
		if ( ! class_exists( \ZipArchive::class ) ) {
			return false;
		}

		$zip = new \ZipArchive();
		if ( true !== $zip->open( $path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE ) ) {
			return false;
		}

		$zip->addFromString( '[Content_Types].xml', self::content_types() );
		$zip->addFromString( '_rels/.rels', self::root_rels() );
		$zip->addFromString( 'xl/workbook.xml', self::workbook( $sheet_name ) );
		$zip->addFromString( 'xl/_rels/workbook.xml.rels', self::workbook_rels() );
		$zip->addFromString( 'xl/styles.xml', self::styles() );
		$zip->addFromString( 'xl/worksheets/sheet1.xml', self::sheet( $rows, $numeric_columns, $money_columns ) );

		return $zip->close();
	}

	/**
	 * Column letters for a zero-based index: 0 => A, 25 => Z, 26 => AA.
	 *
	 * @param int $index Column index.
	 */
	public static function column_letter( int $index ): string {
		$letters = '';
		for ( $number = $index + 1; $number > 0; $number = intdiv( $number - 1, 26 ) ) {
			$letters = chr( 65 + ( ( $number - 1 ) % 26 ) ) . $letters;
		}

		return $letters;
	}

	/**
	 * Stop spreadsheet apps from running a cell as a formula (CSV injection).
	 *
	 * @param string $value Cell value.
	 */
	public static function neutralize_formula( string $value ): string {
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			return "'" . $value;
		}

		return $value;
	}

	/**
	 * The worksheet XML.
	 *
	 * @param list<list<string>> $rows    Rows of cells.
	 * @param list<int>          $numeric_columns Indexes of numeric columns.
	 * @param list<int>          $money_columns   Indexes of numeric columns shown with two decimals.
	 */
	private static function sheet( array $rows, array $numeric_columns, array $money_columns ): string {
		$xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
			. '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
			. '<sheetData>';

		foreach ( $rows as $row_index => $row ) {
			$row_number = $row_index + 1;
			$xml       .= '<row r="' . $row_number . '">';
			foreach ( array_values( $row ) as $column_index => $value ) {
				$reference = self::column_letter( $column_index ) . $row_number;
				if ( $row_index > 0 && in_array( $column_index, $numeric_columns, true ) && is_numeric( $value ) ) {
					$number_style = in_array( $column_index, $money_columns, true ) ? ' s="3"' : '';
					$xml         .= '<c r="' . $reference . '"' . $number_style . '><v>' . $value . '</v></c>';
					continue;
				}
				$style = 0 === $row_index ? '1' : '2';
				$xml  .= '<c r="' . $reference . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' . self::xml( $value ) . '</t></is></c>';
			}
			$xml .= '</row>';
		}

		return $xml . '</sheetData></worksheet>';
	}

	/**
	 * Escape text for XML and drop characters XML 1.0 does not allow.
	 *
	 * @param string $value Text.
	 */
	private static function xml( string $value ): string {
		$value = (string) preg_replace( '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value );

		return htmlspecialchars( $value, ENT_QUOTES | ENT_XML1, 'UTF-8' );
	}

	/**
	 * The [Content_Types].xml part.
	 */
	private static function content_types(): string {
		return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
			. '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
			. '<Default Extension="xml" ContentType="application/xml"/>'
			. '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
			. '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
			. '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
			. '</Types>';
	}

	/**
	 * The package relationships.
	 */
	private static function root_rels(): string {
		return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
			. '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
			. '</Relationships>';
	}

	/**
	 * The workbook part.
	 *
	 * @param string $sheet_name Sheet title.
	 */
	private static function workbook( string $sheet_name ): string {
		$sheet_name = trim( (string) preg_replace( '/[\[\]\*\?\/\\\\:]/', ' ', $sheet_name ) );
		$sheet_name = '' === $sheet_name ? 'Sheet1' : mb_substr( $sheet_name, 0, 31 );

		return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
			. '<sheets><sheet name="' . self::xml( $sheet_name ) . '" sheetId="1" r:id="rId1"/></sheets>'
			. '</workbook>';
	}

	/**
	 * The workbook relationships.
	 */
	private static function workbook_rels(): string {
		return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
			. '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
			. '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
			. '</Relationships>';
	}

	/**
	 * Styles: 0 default, 1 bold header, 2 text.
	 */
	private static function styles(): string {
		return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
			. '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
			. '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
			. '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
			. '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
			. '<cellXfs count="4">'
			. '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
			. '<xf numFmtId="49" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyNumberFormat="1"/>'
			. '<xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
			. '<xf numFmtId="2" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
			. '</cellXfs>'
			. '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
			. '</styleSheet>';
	}
}
