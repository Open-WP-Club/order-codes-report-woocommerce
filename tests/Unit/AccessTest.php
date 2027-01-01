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
	 * @return array<string, mixed>
	 */
	private function settings( array $overrides = array() ): array {
		return array_merge( Settings::defaults(), $overrides );
	}

	/**
	 * @param array<string, mixed> $meta Order meta.
	 */
	private function order( int $customer_id, string $status = 'completed', string $company = '', array $meta = array() ): \WC_Order {
		return new \WC_Order( array(), $customer_id, $status, array(), 1042, $company, $meta );
	}

	public function test_every_customer_receives_reports_by_default(): void {
		$this->assertTrue( Access::customer_receives( $this->order( 0 ), $this->settings() ) );
	}

	public function test_type_rule_sends_only_to_the_chosen_customer_types(): void {
		$settings = $this->settings( array( 'audience' => 'types', 'customer_types' => array( 'wholesale' ) ) );

		$this->assertTrue( Access::customer_receives( $this->order( self::WHOLESALE ), $settings ) );
		$this->assertFalse( Access::customer_receives( $this->order( self::RETAIL ), $settings ) );
		$this->assertFalse( Access::customer_receives( $this->order( 0 ), $settings ), 'Guests are not ticked.' );
	}

	public function test_guests_are_a_customer_type_of_their_own(): void {
		$settings = $this->settings( array( 'audience' => 'types', 'customer_types' => array( Settings::GUEST ) ) );

		$this->assertTrue( Access::customer_receives( $this->order( 0 ), $settings ) );
		$this->assertFalse( Access::customer_receives( $this->order( self::RETAIL ), $settings ) );
	}

	public function test_an_exception_set_to_always_overrides_the_type_rule(): void {
		$settings                                             = $this->settings( array( 'audience' => 'types', 'customer_types' => array() ) );
		$this->user_meta[ self::RETAIL ][ Access::USER_META ] = Access::ALWAYS;

		$this->assertTrue( Access::customer_receives( $this->order( self::RETAIL ), $settings ) );
		$this->assertFalse( Access::customer_receives( $this->order( self::WHOLESALE ), $settings ) );
	}

	public function test_user_may_receive_follows_the_type_and_the_exception(): void {
		$settings = $this->settings( array( 'audience' => 'types', 'customer_types' => array( 'wholesale' ) ) );

		$this->assertTrue( Access::user_may_receive( new \WP_User( array( 'wholesale' ), self::WHOLESALE ), $settings ) );
		$this->assertFalse( Access::user_may_receive( new \WP_User( array( 'customer' ), self::RETAIL ), $settings ) );

		$this->user_meta[ self::RETAIL ][ Access::USER_META ] = Access::ALWAYS;
		$this->assertTrue( Access::user_may_receive( new \WP_User( array( 'customer' ), self::RETAIL ), $settings ) );
	}

	public function test_a_customer_set_to_never_gets_nothing_whatever_the_rule(): void {
		$this->user_meta[ self::WHOLESALE ][ Access::USER_META ] = Access::NEVER;

		$this->assertFalse( Access::customer_receives( $this->order( self::WHOLESALE ), $this->settings() ) );
	}

	public function test_the_business_rule_leaves_out_orders_without_a_company_or_business_id(): void {
		$settings = $this->settings( array( 'business_only' => true, 'business_fields' => array( '_billing_vat_number' ) ) );

		$this->assertTrue( Access::customer_receives( $this->order( self::RETAIL, 'completed', 'Balloons Ltd' ), $settings ) );
		$this->assertTrue( Access::customer_receives( $this->order( 0, 'completed', '', array( '_billing_vat_number' => 'BG123456789' ) ), $settings ), 'A VAT number is enough.' );
		$this->assertFalse( Access::customer_receives( $this->order( self::RETAIL, 'completed', '  ', array( '_billing_vat_number' => ' ' ) ), $settings ) );
		$this->assertFalse( Access::customer_receives( $this->order( 0 ), $settings ) );
	}

	public function test_always_wins_over_the_business_rule_and_the_types(): void {
		$settings                                             = $this->settings( array( 'audience' => 'types', 'customer_types' => array( 'wholesale' ), 'business_only' => true ) );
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
