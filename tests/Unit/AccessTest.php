<?php

namespace OpenWPClub\OrderCodesReport\Tests\Unit;

use Brain\Monkey\Functions;
use OpenWPClub\OrderCodesReport\Access;
use OpenWPClub\OrderCodesReport\Settings;

final class AccessTest extends TestCase {

	private const WHOLESALE = 5;
	private const RETAIL    = 6;
	private const MANAGER   = 1;

	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'apply_filters' )->returnArg( 2 );
		Functions\when( 'get_userdata' )->alias( static fn ( int $id ) => self::WHOLESALE === $id ? new \WP_User( array( 'wholesale' ) ) : new \WP_User( array( 'customer' ) ) );
		Functions\when( 'user_can' )->alias( static fn ( int $id ): bool => self::MANAGER === $id );
	}

	/**
	 * @param array<string, mixed> $overrides Setting overrides.
	 * @return array{format: string, delimiter: string, columns: list<string>, audience: string, roles: list<string>, require_company: bool, my_account: bool}
	 */
	private function settings( array $overrides = array() ): array {
		return array_merge( Settings::defaults(), $overrides );
	}

	private function order( int $customer_id, string $status = 'completed', string $company = '' ): \WC_Order {
		return new \WC_Order( array(), $customer_id, $status, array(), 1042, $company );
	}

	public function test_every_customer_receives_reports_by_default(): void {
		$this->assertTrue( Access::customer_receives( $this->order( 0 ), $this->settings() ) );
	}

	public function test_role_rule_sends_only_to_customers_with_a_chosen_role(): void {
		$settings = $this->settings( array( 'audience' => 'roles', 'roles' => array( 'wholesale' ) ) );

		$this->assertTrue( Access::customer_receives( $this->order( self::WHOLESALE ), $settings ) );
		$this->assertFalse( Access::customer_receives( $this->order( self::RETAIL ), $settings ) );
		$this->assertFalse( Access::customer_receives( $this->order( 0 ), $settings ), 'Guests have no role.' );
	}

	public function test_allowed_rule_sends_only_to_customers_set_to_always(): void {
		$settings                                           = $this->settings( array( 'audience' => 'allowed' ) );
		$this->user_meta[ self::RETAIL ][ Access::USER_META ] = Access::ALWAYS;

		$this->assertTrue( Access::customer_receives( $this->order( self::RETAIL ), $settings ) );
		$this->assertFalse( Access::customer_receives( $this->order( self::WHOLESALE ), $settings ) );
		$this->assertFalse( Access::customer_receives( $this->order( 0 ), $settings ) );
	}

	public function test_a_customer_set_to_never_gets_nothing_whatever_the_rule(): void {
		$this->user_meta[ self::WHOLESALE ][ Access::USER_META ] = Access::NEVER;

		$this->assertFalse( Access::customer_receives( $this->order( self::WHOLESALE ), $this->settings() ) );
	}

	public function test_the_company_rule_leaves_out_orders_without_a_company(): void {
		$settings = $this->settings( array( 'require_company' => true ) );

		$this->assertTrue( Access::customer_receives( $this->order( self::RETAIL, 'completed', 'Balloons Ltd' ), $settings ) );
		$this->assertFalse( Access::customer_receives( $this->order( self::RETAIL, 'completed', '  ' ), $settings ) );
		$this->assertFalse( Access::customer_receives( $this->order( 0 ), $settings ) );
	}

	public function test_always_wins_over_the_company_rule_and_the_roles(): void {
		$settings                                           = $this->settings( array( 'audience' => 'roles', 'roles' => array( 'wholesale' ), 'require_company' => true ) );
		$this->user_meta[ self::RETAIL ][ Access::USER_META ] = Access::ALWAYS;

		$this->assertTrue( Access::customer_receives( $this->order( self::RETAIL ), $settings ) );
	}

	public function test_unknown_stored_choices_follow_the_shop_rule(): void {
		$this->user_meta[ self::RETAIL ][ Access::USER_META ] = 'maybe';

		$this->assertSame( '', Access::customer_choice( self::RETAIL ) );
		$this->assertTrue( Access::customer_receives( $this->order( self::RETAIL ), $this->settings() ) );
	}

	public function test_a_customer_downloads_only_their_own_paid_order(): void {
		$settings = $this->settings();

		$this->assertTrue( Access::user_can_download( $this->order( self::WHOLESALE, 'processing' ), self::WHOLESALE, $settings ) );
		$this->assertFalse( Access::user_can_download( $this->order( self::WHOLESALE, 'processing' ), self::RETAIL, $settings ), 'Another customer.' );
		$this->assertFalse( Access::user_can_download( $this->order( self::WHOLESALE, 'pending' ), self::WHOLESALE, $settings ), 'Unpaid order.' );
		$this->assertFalse( Access::user_can_download( $this->order( 0 ), 0, $settings ), 'Signed out.' );
	}

	public function test_a_blocked_customer_cannot_download_but_shop_managers_can(): void {
		$this->user_meta[ self::WHOLESALE ][ Access::USER_META ] = Access::NEVER;
		$order = $this->order( self::WHOLESALE );

		$this->assertFalse( Access::user_can_download( $order, self::WHOLESALE, $this->settings() ) );
		$this->assertTrue( Access::user_can_download( $order, self::MANAGER, $this->settings() ) );
	}

	public function test_turning_off_my_account_stops_customer_downloads(): void {
		$this->assertFalse( Access::user_can_download( $this->order( self::WHOLESALE ), self::WHOLESALE, $this->settings( array( 'my_account' => false ) ) ) );
	}
}
