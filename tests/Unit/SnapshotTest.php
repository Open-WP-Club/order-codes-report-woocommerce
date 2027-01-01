<?php

namespace OpenWPClub\OrderCodesReport\Tests\Unit;

use Brain\Monkey\Functions;
use OpenWPClub\OrderCodesReport\Snapshot;

final class SnapshotTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'apply_filters' )->returnArg( 2 );
	}

	public function test_reads_every_code_of_a_product(): void {
		$product = new \WC_Product_With_Customs(
			array(
				'sku'                 => 'BAL-001',
				'gtin'                => '3801234567893',
				'mpn'                 => 'M-1',
				'commodity_code'      => '0901210010',
				'country_of_origin'   => 'BG',
				'customs_description' => 'Latex balloons',
				'unit'                => 'pack',
				'weight'              => '0.2',
			)
		);

		$this->assertSame(
			array(
				'sku'                 => 'BAL-001',
				'gtin'                => '3801234567893',
				'mpn'                 => 'M-1',
				'commodity_code'      => '0901210010',
				'country_of_origin'   => 'BG',
				'customs_description' => 'Latex balloons',
				'unit'                => 'pack',
				'weight'              => '0.2',
			),
			Snapshot::from_product( $product )
		);
	}

	public function test_a_variation_takes_empty_codes_from_its_parent(): void {
		$parent    = new \WC_Product_With_Customs( array( 'gtin' => '3801234567893', 'commodity_code' => '95030099' ) );
		$variation = new \WC_Product_With_Customs( array( 'sku' => 'BAL-001-RED' ), 7 );
		Functions\expect( 'wc_get_product' )->once()->with( 7 )->andReturn( $parent );

		$codes = Snapshot::from_product( $variation );

		$this->assertSame( 'BAL-001-RED', $codes['sku'] );
		$this->assertSame( '3801234567893', $codes['gtin'] );
		$this->assertSame( '95030099', $codes['commodity_code'] );
	}

	public function test_a_woocommerce_without_customs_fields_gives_empty_codes(): void {
		$codes = Snapshot::from_product( new \WC_Product( array( 'sku' => 'A' ) ) );

		$this->assertSame( 'A', $codes['sku'] );
		$this->assertSame( '', $codes['commodity_code'] );
		$this->assertSame( '', $codes['mpn'] );
	}

	public function test_the_codes_are_stored_once_and_later_catalog_changes_are_ignored(): void {
		$product = new \WC_Product_With_Customs( array( 'sku' => 'OLD', 'commodity_code' => '95030099' ) );
		$item    = new \WC_Order_Item_Product( 'Balloon', 2, $product );

		Snapshot::capture_order( new \WC_Order( array( 11 => $item ) ) );
		$product->props['commodity_code'] = '11111111';
		$codes                            = Snapshot::item_codes( $item );

		$this->assertSame( 1, $item->saves );
		$this->assertSame( '95030099', $codes['commodity_code'] );
	}

	public function test_a_deleted_product_stores_nothing(): void {
		$item = new \WC_Order_Item_Product( 'Gone', 1, null );

		$codes = Snapshot::item_codes( $item );

		$this->assertSame( '', $codes['sku'] );
		$this->assertSame( 0, $item->saves );
	}

	public function test_lines_subtract_refunds_and_drop_fully_refunded_lines(): void {
		$order = new \WC_Order(
			array(
				11 => new \WC_Order_Item_Product( 'Kept', 5, new \WC_Product( array( 'sku' => 'K' ) ) ),
				12 => new \WC_Order_Item_Product( 'Refunded', 2, new \WC_Product( array( 'sku' => 'R' ) ) ),
			),
			0,
			'completed',
			array( 11 => -2.0, 12 => -2.0 )
		);

		$lines = Snapshot::lines( $order );

		$this->assertCount( 1, $lines );
		$this->assertSame( 'Kept', $lines[0]['name'] );
		$this->assertSame( '3', $lines[0]['quantity'] );
		$this->assertSame( 'K', $lines[0]['sku'] );
	}

	public function test_fractional_quantities_keep_their_decimals(): void {
		$order = new \WC_Order( array( 1 => new \WC_Order_Item_Product( 'Ribbon', 1.25, new \WC_Product() ) ) );

		$this->assertSame( '1.25', Snapshot::lines( $order )[0]['quantity'] );
	}

	public function test_lines_carry_amounts_unit_and_total_weight(): void {
		$product = new \WC_Product( array( 'sku' => 'B', 'weight' => '0.25' ) );
		$order   = new \WC_Order( array( 1 => new \WC_Order_Item_Product( 'Balloon', 4, $product, 10.0, 2.0 ) ) );

		$line = Snapshot::lines( $order )[0];

		$this->assertSame( 'pcs', $line['unit'], 'Products without a unit use the default unit.' );
		$this->assertSame( '1', $line['weight'] );
		$this->assertSame( '2.50', $line['unit_price'] );
		$this->assertSame( '10.00', $line['line_total'] );
		$this->assertSame( '2.00', $line['vat'] );
		$this->assertSame( '12.00', $line['line_total_incl'] );
		$this->assertSame( 'EUR', $line['currency'] );
		$this->assertSame( '1042', $line['order_number'] );
	}

	public function test_a_partly_refunded_line_keeps_the_amounts_of_the_kept_quantity(): void {
		$product = new \WC_Product( array( 'unit' => 'kg' ) );
		$order   = new \WC_Order( array( 1 => new \WC_Order_Item_Product( 'Flour', 4, $product, 10.0, 2.0 ) ), 0, 'completed', array( 1 => -1.0 ) );

		$line = Snapshot::lines( $order )[0];

		$this->assertSame( 'kg', $line['unit'] );
		$this->assertSame( '3', $line['quantity'] );
		$this->assertSame( '2.50', $line['unit_price'] );
		$this->assertSame( '7.50', $line['line_total'] );
		$this->assertSame( '1.50', $line['vat'] );
	}

	public function test_codes_stored_by_older_versions_get_empty_new_fields(): void {
		$item                                = new \WC_Order_Item_Product( 'Old', 1, null );
		$item->meta[ Snapshot::META_KEY ] = array( 'sku' => 'OLD' );

		$codes = Snapshot::item_codes( $item );

		$this->assertSame( 'OLD', $codes['sku'] );
		$this->assertSame( '', $codes['unit'] );
		$this->assertSame( '', $codes['weight'] );
	}
}
