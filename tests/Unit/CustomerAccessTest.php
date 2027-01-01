<?php

namespace OpenWPClub\OrderCodesReport\Tests\Unit;

use Brain\Monkey\Functions;
use OpenWPClub\OrderCodesReport\Access;
use OpenWPClub\OrderCodesReport\Customer_Access;

final class CustomerAccessTest extends TestCase {

	/**
	 * Calls to update_user_meta and delete_user_meta, in order.
	 *
	 * @var list<string>
	 */
	private array $writes = array();

	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'update_user_meta' )->alias( function ( int $id, string $key, string $value ): bool {
			$this->writes[] = "update $id $value";
			return true;
		} );
		Functions\when( 'delete_user_meta' )->alias( function ( int $id ): bool {
			$this->writes[] = "delete $id";
			return true;
		} );
		Functions\when( 'add_query_arg' )->alias( static fn ( string $key, $value, string $url ): string => $url . '?' . $key . '=' . $value );
	}

	public function test_bulk_actions_store_the_choice_for_each_user_the_manager_may_edit(): void {
		Functions\when( 'current_user_can' )->alias( static fn ( string $cap, ...$args ): bool => 'edit_user' !== $cap || 3 !== $args[0] );

		$url = Customer_Access::handle_bulk_action( 'users.php', 'ocrw_always', array( '2', '3', '4' ) );

		$this->assertSame( array( 'update 2 always', 'update 4 always' ), $this->writes );
		$this->assertSame( 'users.php?ocrw_updated=2', $url );
	}

	public function test_following_the_shop_rule_removes_the_choice(): void {
		Functions\when( 'current_user_can' )->justReturn( true );

		Customer_Access::handle_bulk_action( 'users.php', 'ocrw_shop_rule', array( 7 ) );

		$this->assertSame( array( 'delete 7' ), $this->writes );
	}

	public function test_other_bulk_actions_and_users_without_rights_change_nothing(): void {
		Functions\when( 'current_user_can' )->justReturn( false );

		$this->assertSame( 'users.php', Customer_Access::handle_bulk_action( 'users.php', 'delete', array( 7 ) ) );
		Customer_Access::handle_bulk_action( 'users.php', 'ocrw_never', array( 7 ) );

		$this->assertSame( array(), $this->writes );
	}

	public function test_the_users_column_shows_the_choice(): void {
		$this->user_meta[8][ Access::USER_META ] = Access::NEVER;

		$this->assertSame( 'Never', Customer_Access::render_column( '', 'ocrw_access', 8 ) );
		$this->assertStringContainsString( 'Shop rule', Customer_Access::render_column( '', 'ocrw_access', 9 ) );
		$this->assertSame( 'other', Customer_Access::render_column( 'other', 'email', 8 ) );
	}
}
