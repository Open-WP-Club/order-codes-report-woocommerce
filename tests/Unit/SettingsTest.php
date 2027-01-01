<?php

namespace OpenWPClub\OrderCodesReport\Tests\Unit;

use OpenWPClub\OrderCodesReport\Settings;

final class SettingsTest extends TestCase {

	public function test_non_array_input_gives_the_defaults(): void {
		$this->assertSame( Settings::defaults(), Settings::sanitize( 'nope' ) );
		$this->assertSame( Settings::defaults(), Settings::get() );
	}

	public function test_invalid_values_fall_back_to_the_defaults(): void {
		$settings = Settings::sanitize(
			array(
				'format'    => 'pdf',
				'delimiter' => '|',
				'audience'  => 'everyone',
				'columns'   => array( 'price' ),
			)
		);

		$this->assertSame( 'xlsx', $settings['format'] );
		$this->assertSame( ';', $settings['delimiter'] );
		$this->assertSame( 'all', $settings['audience'] );
		$this->assertSame( Settings::defaults()['columns'], $settings['columns'] );
	}

	public function test_columns_keep_the_report_order_and_drop_unknown_keys(): void {
		$settings = Settings::sanitize( array( 'columns' => array( 'quantity', 'price', 'sku', 'commodity_code' ) ) );

		$this->assertSame( array( 'sku', 'commodity_code', 'quantity' ), $settings['columns'] );
	}

	public function test_the_form_with_nothing_ticked_clears_roles_and_checkboxes(): void {
		$settings = Settings::sanitize( array( 'submitted' => '1', 'require_company' => '1' ) );
		$cleared  = Settings::sanitize( array( 'submitted' => '1' ) );

		$this->assertTrue( $settings['require_company'] );
		$this->assertFalse( $cleared['require_company'] );
		$this->assertSame( array(), $cleared['roles'] );
		$settings = $cleared;
		$this->assertFalse( $settings['my_account'] );
		$this->assertArrayNotHasKey( 'submitted', $settings );
	}

	public function test_stored_values_are_kept(): void {
		$this->options['ocrw_settings'] = array(
			'audience'   => 'allowed',
			'my_account' => false,
		);

		$settings = Settings::get();

		$this->assertSame( 'allowed', $settings['audience'] );
		$this->assertFalse( $settings['my_account'] );
	}

	public function test_roles_are_cleaned(): void {
		$settings = Settings::sanitize(
			array(
				'roles' => array( 'B2B Customer', '<b>x</b>', 'B2B Customer' ),
			)
		);

		$this->assertSame( array( 'b2bcustomer', 'bxb' ), $settings['roles'] );
	}

	public function test_account_emails_are_not_offered(): void {
		$this->assertTrue( Settings::is_order_email( 'customer_completed_order' ) );
		$this->assertTrue( Settings::is_order_email( 'customer_invoice' ) );
		$this->assertFalse( Settings::is_order_email( 'customer_reset_password' ) );
		$this->assertFalse( Settings::is_order_email( 'customer_new_account' ) );
		$this->assertFalse( Settings::is_order_email( 'customer_verify_email' ) );
	}
}
