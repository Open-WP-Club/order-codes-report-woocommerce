<?php

namespace OpenWPClub\OrderCodesReport\Tests\Unit;

use OpenWPClub\OrderCodesReport\Product_Check;

final class ProductCheckTest extends TestCase {

	public function test_valid_gtins_of_every_length_pass(): void {
		$this->assertTrue( Product_Check::is_valid_gtin( '3801234567898' ), 'EAN-13' );
		$this->assertTrue( Product_Check::is_valid_gtin( '96385074' ), 'EAN-8' );
		$this->assertTrue( Product_Check::is_valid_gtin( '036000291452' ), 'UPC-A' );
		$this->assertTrue( Product_Check::is_valid_gtin( '10036000291459' ), 'GTIN-14' );
	}

	public function test_wrong_check_digits_and_lengths_fail(): void {
		$this->assertFalse( Product_Check::is_valid_gtin( '3801234567893' ) );
		$this->assertFalse( Product_Check::is_valid_gtin( '123456789' ) );
		$this->assertFalse( Product_Check::is_valid_gtin( '38012345678a3' ) );
		$this->assertFalse( Product_Check::is_valid_gtin( '' ) );
	}

	public function test_problems_of_a_product(): void {
		$this->assertSame( array(), Product_Check::problems_of( 'A', '3801234567898', '95030099' ) );
		$this->assertSame( array( 'no_code', 'no_gtin', 'no_sku' ), Product_Check::problems_of( '', '', '' ) );
		$this->assertSame( array( 'not_cn8', 'bad_gtin' ), Product_Check::problems_of( 'A', '3801234567893', '9503 00 99' ) );
		$this->assertSame( array( 'not_cn8' ), Product_Check::problems_of( 'A', '3801234567898', '950300' ), 'A 6-digit HS code is not a CN8 code.' );
	}

	public function test_all_problems_leaves_out_products_whose_only_problem_is_no_ean(): void {
		$rows = array(
			$this->row( 1, '95030099', '' ),
			$this->row( 2, '', '3801234567898' ),
		);

		$this->assertSame( array( 2 ), array_map( static fn ( array $entry ): int => $entry['row']['id'], Product_Check::filter( $rows, 'all' ) ) );
		$this->assertSame( array( 1 ), array_map( static fn ( array $entry ): int => $entry['row']['id'], Product_Check::filter( $rows, 'no_gtin' ) ) );
	}

	public function test_variations_use_the_parent_values_and_replace_their_parent(): void {
		$rows = Product_Check::resolve(
			array(
				array( 'ID' => '10', 'post_parent' => '0', 'post_type' => 'product', 'post_title' => 'Balloon', 'sku' => 'BAL', 'gtin' => null, 'code' => '95030099' ),
				array( 'ID' => '11', 'post_parent' => '10', 'post_type' => 'product_variation', 'post_title' => 'Balloon - Red', 'sku' => 'BAL-R', 'gtin' => '3801234567898', 'code' => null ),
				array( 'ID' => '12', 'post_parent' => '99', 'post_type' => 'product_variation', 'post_title' => 'Orphan', 'sku' => '', 'gtin' => '', 'code' => '' ),
				array( 'ID' => '20', 'post_parent' => '0', 'post_type' => 'product', 'post_title' => 'Ribbon', 'sku' => 'RIB', 'gtin' => '', 'code' => '' ),
			)
		);

		$this->assertSame( array( 11, 20 ), array_column( $rows, 'id' ) );
		$this->assertSame( '95030099', $rows[0]['code'] );
		$this->assertSame( 'BAL-R', $rows[0]['sku'] );
		$this->assertSame( 10, $rows[0]['parent'] );
	}

	/**
	 * @return array{id: int, parent: int, name: string, sku: string, gtin: string, code: string}
	 */
	private function row( int $id, string $code, string $gtin ): array {
		return array(
			'id'     => $id,
			'parent' => 0,
			'name'   => 'P' . $id,
			'sku'    => 'S' . $id,
			'gtin'   => $gtin,
			'code'   => $code,
		);
	}
}
