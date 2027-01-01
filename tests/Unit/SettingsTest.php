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

	public function test_the_form_with_nothing_ticked_clears_types_and_checkboxes(): void {
		$ticked  = Settings::sanitize( array( 'submitted' => '1', 'business_only' => '1', 'guest_links' => '1' ) );
		$cleared = Settings::sanitize( array( 'submitted' => '1' ) );

		$this->assertTrue( $ticked['business_only'] );
		$this->assertTrue( $ticked['guest_links'] );
		$this->assertFalse( $cleared['business_only'] );
		$this->assertFalse( $cleared['guest_links'] );
		$this->assertFalse( $cleared['my_account'] );
		$this->assertSame( array(), $cleared['customer_types'] );
		$this->assertArrayNotHasKey( 'submitted', $cleared );
	}

	public function test_guest_links_are_off_by_default(): void {
		$this->assertFalse( Settings::defaults()['guest_links'] );
		$this->assertFalse( Settings::get()['guest_links'] );
	}

	public function test_link_days_stay_between_one_and_365(): void {
		$this->assertSame( 1, Settings::sanitize( array( 'guest_link_days' => '0' ) )['guest_link_days'] );
		$this->assertSame( 365, Settings::sanitize( array( 'guest_link_days' => '9999' ) )['guest_link_days'] );
		$this->assertSame( 14, Settings::sanitize( array( 'guest_link_days' => '14' ) )['guest_link_days'] );
	}

	public function test_settings_of_version_0_2_become_customer_types(): void {
		$this->options['ocrw_settings'] = array(
			'audience'        => 'roles',
			'roles'           => array( 'wholesale' ),
			'require_company' => true,
			'my_account'      => false,
		);

		$settings = Settings::get();

		$this->assertSame( 'types', $settings['audience'] );
		$this->assertSame( array( 'wholesale' ), $settings['customer_types'] );
		$this->assertTrue( $settings['business_only'] );
		$this->assertFalse( $settings['my_account'] );
		$this->assertSame( 'types', Settings::sanitize( array( 'audience' => 'allowed' ) )['audience'], 'Customers chosen one by one keep only their exceptions.' );
	}

	public function test_types_and_business_fields_are_cleaned(): void {
		$settings = Settings::sanitize(
			array(
				'customer_types'  => array( 'B2B Customer', '<b>x</b>', 'B2B Customer' ),
				'business_fields' => "_billing_vat_number, _billing_eik\n bad key!",
			)
		);

		$this->assertSame( array( 'b2bcustomer', 'bxb' ), $settings['customer_types'] );
		$this->assertSame( array( '_billing_vat_number', '_billing_eik', 'bad', 'key' ), $settings['business_fields'] );
	}

	public function test_account_emails_are_not_offered(): void {
		$this->assertTrue( Settings::is_order_email( 'customer_completed_order' ) );
		$this->assertTrue( Settings::is_order_email( 'customer_invoice' ) );
		$this->assertFalse( Settings::is_order_email( 'customer_reset_password' ) );
		$this->assertFalse( Settings::is_order_email( 'customer_new_account' ) );
		$this->assertFalse( Settings::is_order_email( 'customer_verify_email' ) );
	}
}
