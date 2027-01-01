<?php

namespace OpenWPClub\OrderCodesReport\Tests\Unit;

use Brain\Monkey\Functions;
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
		$this->assertSame( array(), Emails::attach( array(), 'new_order', $this->order() ) );
		$this->assertSame( array(), Emails::attach( array(), 'customer_completed_order', null ) );
	}

	public function test_customers_outside_the_chosen_roles_get_no_report(): void {
		$this->saved_settings = array(
			'audience' => 'roles',
			'roles'    => array( 'wholesale' ),
		);

		$this->assertSame( array(), Emails::attach( array(), 'customer_completed_order', $this->order() ) );
	}

	public function test_csv_format_writes_a_csv_file(): void {
		$this->saved_settings = array(
			'format'  => 'csv',
			'columns' => array( 'sku', 'quantity' ),
		);

		$attachments = Emails::attach( array(), 'customer_completed_order', $this->order() );
		$contents    = (string) file_get_contents( $attachments[0] );
		Emails::cleanup();

		$this->assertSame( "\xEF\xBB\xBFSKU;Quantity\nBAL-001;2\n", $contents );
	}
}
