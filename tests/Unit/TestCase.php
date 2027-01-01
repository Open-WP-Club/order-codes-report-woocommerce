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
	 * Saved plugin settings returned by get_option().
	 *
	 * @var array<string, mixed>
	 */
	protected array $saved_settings = array();

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\stubTranslationFunctions();
		Functions\stubEscapeFunctions();
		Functions\when( 'sanitize_key' )->alias( static fn ( $key ): string => preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) ) );
		Functions\when( 'get_option' )->alias( fn (): array => $this->saved_settings );
		Functions\when( 'wc_get_is_paid_statuses' )->justReturn( array( 'processing', 'completed' ) );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}
}
