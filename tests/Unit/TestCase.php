<?php

namespace OpenWPClub\OrderCodesReport\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;

/**
 * Sets up Brain Monkey with the WordPress helpers every test uses.
 */
abstract class TestCase extends \PHPUnit\Framework\TestCase {

	use MockeryPHPUnitIntegration;

	/**
	 * Stored options returned by get_option(), keyed by option name.
	 *
	 * @var array<string, mixed>
	 */
	protected array $options = array();

	/**
	 * User meta returned by get_user_meta(), keyed by user ID, then meta key.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	protected array $user_meta = array();

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\stubTranslationFunctions();
		Functions\stubEscapeFunctions();
		Functions\when( 'sanitize_key' )->alias( static fn ( $key ): string => preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) ) );
		Functions\when( 'get_option' )->alias( fn ( string $name, $fallback = false ) => $this->options[ $name ] ?? $fallback );
		Functions\when( 'get_user_meta' )->alias( fn ( int $user_id, string $key ) => $this->user_meta[ $user_id ][ $key ] ?? '' );
		Functions\when( 'wc_get_is_paid_statuses' )->justReturn( array( 'processing', 'completed' ) );
		Functions\when( 'wc_get_price_decimals' )->justReturn( 2 );
		Functions\when( 'sanitize_text_field' )->alias( static fn ( $text ): string => trim( strip_tags( (string) $text ) ) );
		Functions\when( 'absint' )->alias( static fn ( $value ): int => abs( (int) $value ) );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}
}
