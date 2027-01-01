<?php

namespace OpenWPClub\OrderCodesReport\Tests\Unit;

use OpenWPClub\OrderCodesReport\Report;
use OpenWPClub\OrderCodesReport\Spreadsheet;

final class SpreadsheetTest extends TestCase {

	public function test_rows_put_the_column_labels_first_and_follow_the_column_order(): void {
		$rows = Report::rows(
			array( array( 'sku' => 'A', 'quantity' => '2', 'commodity_code' => '0901210010' ) ),
			array( 'commodity_code', 'sku', 'quantity' )
		);

		$this->assertSame(
			array(
				array( 'Commodity code (CN8 / HS)', 'SKU', 'Quantity' ),
				array( '0901210010', 'A', '2' ),
			),
			$rows
		);
	}

	public function test_csv_has_a_bom_uses_the_delimiter_and_quotes_cells(): void {
		$csv = Spreadsheet::csv(
			array(
				array( 'SKU', 'Product' ),
				array( 'A-1', 'Балон "червен"; 30 см' ),
			),
			';'
		);

		$this->assertSame( "\xEF\xBB\xBFSKU;Product\nA-1;\"Балон \"\"червен\"\"; 30 см\"\n", $csv );
	}

	public function test_csv_cells_cannot_run_as_formulas(): void {
		$csv = Spreadsheet::csv( array( array( '=HYPERLINK("x")', '-1', '0901' ) ), ',' );

		$this->assertStringContainsString( "\"'=HYPERLINK(\"\"x\"\")\",'-1,0901", $csv );
	}

	public function test_column_letters(): void {
		$this->assertSame( 'A', Spreadsheet::column_letter( 0 ) );
		$this->assertSame( 'Z', Spreadsheet::column_letter( 25 ) );
		$this->assertSame( 'AA', Spreadsheet::column_letter( 26 ) );
		$this->assertSame( 'AZ', Spreadsheet::column_letter( 51 ) );
	}

	public function test_xlsx_keeps_codes_as_text_and_quantities_as_numbers(): void {
		$path = tempnam( sys_get_temp_dir(), 'ocrw' ) . '.xlsx';

		$written = Spreadsheet::xlsx(
			array(
				array( 'SKU', 'Code', 'Qty', 'Total' ),
				array( 'A&B <1>', '0901210010', '3', '12.50' ),
			),
			$path,
			'Order: codes',
			array( 2, 3 ),
			array( 3 )
		);

		$zip = new \ZipArchive();
		$zip->open( $path );
		$sheet    = (string) $zip->getFromName( 'xl/worksheets/sheet1.xml' );
		$workbook = (string) $zip->getFromName( 'xl/workbook.xml' );
		$zip->close();
		unlink( $path );

		$this->assertTrue( $written );
		$this->assertStringContainsString( '<c r="B2" s="2" t="inlineStr"><is><t xml:space="preserve">0901210010</t></is></c>', $sheet );
		$this->assertStringContainsString( '<c r="C2"><v>3</v></c>', $sheet );
		$this->assertStringContainsString( '<c r="D2" s="3"><v>12.50</v></c>', $sheet, 'Money keeps two decimals.' );
		$this->assertStringContainsString( 'A&amp;B &lt;1&gt;', $sheet );
		$this->assertStringContainsString( '<c r="A1" s="1" t="inlineStr">', $sheet );
		$this->assertStringContainsString( 'name="Order  codes"', $workbook );
		$this->assertNotFalse( simplexml_load_string( $sheet ) );
	}
}
