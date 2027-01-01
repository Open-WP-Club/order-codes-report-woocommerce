<?php

namespace OpenWPClub\OrderCodesReport\Tests\Unit;

use Brain\Monkey\Functions;
use OpenWPClub\OrderCodesReport\Guest_Link;
use OpenWPClub\OrderCodesReport\Period_Export;

final class PeriodAndLinkTest extends TestCase {

	private const NOW = 1_800_000_000;

	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'admin_url' )->alias( static fn ( string $path = '' ): string => 'https://shop.test/wp-admin/' . $path );
		Functions\when( 'add_query_arg' )->alias( static fn ( array $args, string $url ): string => $url . '?' . http_build_query( $args ) );
		Functions\when( 'wp_salt' )->justReturn( 'secret-salt' );
	}

	public function test_a_period_needs_two_real_dates_in_order_within_a_year(): void {
		$this->assertSame( array( '2026-12-01', '2026-12-31' ), Period_Export::parse_period( '2026-12-01', '2026-12-31' ) );
		$this->assertSame( array( '2026-12-05', '2026-12-05' ), Period_Export::parse_period( '2026-12-05', '2026-12-05' ) );
		$this->assertNull( Period_Export::parse_period( '2026-12-31', '2026-12-01' ), 'Backwards.' );
		$this->assertNull( Period_Export::parse_period( '2026-02-30', '2026-03-01' ), 'No such day.' );
		$this->assertNull( Period_Export::parse_period( '2025-01-01', '2026-12-31' ), 'Too long.' );
		$this->assertNull( Period_Export::parse_period( "2026-01-01' OR 1", '2026-01-02' ) );
	}

	public function test_guest_links_are_off_by_default(): void {
		$this->assertSame( '', Guest_Link::url( new \WC_Order(), self::NOW ) );
	}

	public function test_a_link_works_until_it_expires_and_only_for_its_order(): void {
		$this->options['ocrw_settings'] = array( 'guest_links' => true, 'guest_link_days' => 2 );
		$order                          = new \WC_Order();

		parse_str( (string) parse_url( Guest_Link::url( $order, self::NOW ), PHP_URL_QUERY ), $query );
		$expires = (int) $query['expires'];

		$this->assertSame( self::NOW + 2 * 86400, $expires );
		$this->assertTrue( Guest_Link::is_valid( $order, $expires, (string) $query['sig'], self::NOW ) );
		$this->assertFalse( Guest_Link::is_valid( $order, $expires, (string) $query['sig'], $expires + 1 ), 'Expired.' );
		$this->assertFalse( Guest_Link::is_valid( $order, $expires + 86400, (string) $query['sig'], self::NOW ), 'Changed expiry.' );
		$this->assertFalse( Guest_Link::is_valid( new \WC_Order( array(), 0, 'completed', array(), 1043 ), $expires, (string) $query['sig'], self::NOW ), 'Another order.' );
		$this->assertFalse( Guest_Link::is_valid( new \WC_Order( array(), 0, 'completed', array(), 1042, '', array(), 'changed' ), $expires, (string) $query['sig'], self::NOW ), 'A new order key turns old links off.' );
	}
}
