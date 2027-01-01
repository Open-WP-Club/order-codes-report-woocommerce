<?php

namespace OpenWPClub\OrderCodesReport\Tests\Unit;

use Brain\Monkey\Functions;
use OpenWPClub\OrderCodesReport\Email_Options;
use OpenWPClub\OrderCodesReport\Emails;

final class EmailsTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'apply_filters' )->returnArg( 2 );
		Functions\when( 'add_action' )->justReturn( true );
		Functions\when( 'get_temp_dir' )->justReturn( sys_get_temp_dir() . '/' );
		Functions\when( 'untrailingslashit' )->alias( static fn ( string $path ): string => rtrim( $path, '/\\' ) );
		Functions\when( 'wp_generate_password' )->alias( static fn (): string => bin2hex( random_bytes( 8 ) ) );
		Functions\when( 'wp_mkdir_p' )->alias( static fn ( string $dir ): bool => mkdir( $dir, 0700, true ) );
		Functions\when( 'sanitize_file_name' )->returnArg();
		Functions\when( 'wp_delete_file' )->alias( 'unlink' );

		$this->attach_to( array( 'customer_completed_order' ) );
	}

	/**
	 * @param array<mixed> $email_ids Emails chosen in the "Product codes" email settings.
	 */
	private function attach_to( array $email_ids, string $enabled = 'no' ): void {
		$this->options[ 'woocommerce_' . Email_Options::ID . '_settings' ] = array(
			'enabled'   => $enabled,
			'attach_to' => $email_ids,
		);
	}

	private function order(): \WC_Order {
		return new \WC_Order( array( 1 => new \WC_Order_Item_Product( 'Balloon', 2, new \WC_Product( array( 'sku' => 'BAL-001' ) ) ) ) );
	}

	public function test_attaches_the_report_to_a_chosen_email_and_removes_it_afterwards(): void {
		$attachments = Emails::attach( array( '/existing.pdf' ), 'customer_completed_order', $this->order() );

		$this->assertCount( 2, $attachments );
		$this->assertSame( 'order-1042-codes.xlsx', basename( $attachments[1] ) );
		$this->assertFileExists( $attachments[1] );

		Emails::cleanup();

		$this->assertFileDoesNotExist( $attachments[1] );
		$this->assertDirectoryDoesNotExist( dirname( $attachments[1] ) );
	}

	public function test_other_emails_get_no_report(): void {
		$this->assertSame( array(), Emails::attach( array(), 'customer_processing_order', $this->order() ) );
		$this->assertSame( array(), Emails::attach( array(), 'customer_completed_order', null ) );
	}

	public function test_nothing_is_attached_until_emails_are_chosen(): void {
		unset( $this->options[ 'woocommerce_' . Email_Options::ID . '_settings' ] );

		$this->assertSame( array(), Emails::attach( array(), 'customer_completed_order', $this->order() ) );
	}

	public function test_the_product_codes_email_is_left_to_its_own_class(): void {
		$this->attach_to( array( Email_Options::ID ) );

		$this->assertSame( array(), Emails::attach( array(), Email_Options::ID, $this->order() ) );
	}

	public function test_customers_outside_the_rules_get_no_report(): void {
		$this->options['ocrw_settings'] = array(
			'audience' => 'roles',
			'roles'    => array( 'wholesale' ),
		);

		$this->assertSame( array(), Emails::attach( array(), 'customer_completed_order', $this->order() ) );
	}

	public function test_csv_format_writes_a_csv_file(): void {
		$this->options['ocrw_settings'] = array(
			'format'  => 'csv',
			'columns' => array( 'sku', 'quantity' ),
		);

		$attachments = Emails::attach( array(), 'customer_completed_order', $this->order() );
		$contents    = (string) file_get_contents( $attachments[0] );
		Emails::cleanup();

		$this->assertSame( "\xEF\xBB\xBFSKU;Quantity\nBAL-001;2\n", $contents );
	}

	public function test_email_options_fall_back_to_safe_values(): void {
		$this->assertFalse( Email_Options::is_turned_on() );
		$this->assertSame( 'completed', Email_Options::send_on() );

		$this->options[ 'woocommerce_' . Email_Options::ID . '_settings' ] = array(
			'enabled'   => 'yes',
			'send_on'   => 'refunded',
			'attach_to' => 'customer_invoice',
		);

		$this->assertTrue( Email_Options::is_turned_on() );
		$this->assertSame( 'completed', Email_Options::send_on() );
		$this->assertSame( array(), Email_Options::attach_to() );
	}
}
