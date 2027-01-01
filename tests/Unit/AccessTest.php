<?php

namespace OpenWPClub\OrderCodesReport\Tests\Unit;

use Brain\Monkey\Functions;
use OpenWPClub\OrderCodesReport\Access;
use OpenWPClub\OrderCodesReport\Settings;

final class AccessTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'apply_filters' )->returnArg( 2 );
		Functions\when( 'get_userdata' )->alias( static fn ( int $id ) => 5 === $id ? new \WP_User( array( 'wholesale' ) ) : new \WP_User( array( 'customer' ) ) );
		Functions\when( 'user_can' )->alias( static fn ( int $id ): bool => 1 === $id );
	}

	/**
	 * @param array<string, mixed> $overrides Setting overrides.
	 * @return array{format: string, delimiter: string, columns: list<string>, emails: list<string>, audience: string, roles: list<string>, my_account: bool}
	 */
	private function settings( array $overrides = array() ): array {
		return array_merge( Settings::defaults(), $overrides );
	}

	public function test_every_customer_receives_reports_by_default(): void {
		$this->assertTrue( Access::customer_receives( new \WC_Order(), $this->settings() ) );
	}

	public function test_role_mode_sends_only_to_customers_with_a_chosen_role(): void {
		$settings = $this->settings( array( 'audience' => 'roles', 'roles' => array( 'wholesale' ) ) );

		$this->assertTrue( Access::customer_receives( new \WC_Order( array(), 5 ), $settings ) );
		$this->assertFalse( Access::customer_receives( new \WC_Order( array(), 6 ), $settings ) );
		$this->assertFalse( Access::customer_receives( new \WC_Order( array(), 0 ), $settings ), 'Guests have no role.' );
	}

	public function test_a_customer_downloads_only_their_own_paid_order(): void {
		$settings = $this->settings();

		$this->assertTrue( Access::user_can_download( new \WC_Order( array(), 5, 'processing' ), 5, $settings ) );
		$this->assertFalse( Access::user_can_download( new \WC_Order( array(), 5, 'processing' ), 6, $settings ), 'Another customer.' );
		$this->assertFalse( Access::user_can_download( new \WC_Order( array(), 5, 'pending' ), 5, $settings ), 'Unpaid order.' );
		$this->assertFalse( Access::user_can_download( new \WC_Order( array(), 0, 'completed' ), 0, $settings ), 'Signed out.' );
	}

	public function test_turning_off_my_account_stops_customer_downloads_but_not_shop_managers(): void {
		$settings = $this->settings( array( 'my_account' => false ) );
		$order    = new \WC_Order( array(), 5, 'completed' );

		$this->assertFalse( Access::user_can_download( $order, 5, $settings ) );
		$this->assertTrue( Access::user_can_download( $order, 1, $settings ) );
	}
}
