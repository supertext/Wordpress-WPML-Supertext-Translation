<?php
/**
 * @package Supertext_Wpml
 */

namespace Supertext\Wpml\Tests\Cases;

use Brain\Monkey\Functions;
use Supertext\Wpml\Admin\Bulk_Actions;
use Supertext\Wpml\Admin\Settings;
use Supertext\Wpml\Machine_Translation\Ai_Settings;
use Supertext\Wpml\Tests\TestCase;

/**
 * The Supertext bulk actions appear only when their key is set.
 */
class BulkActionEntriesTest extends TestCase {
	/**
	 * The bulk actions for the given stored settings.
	 *
	 * @param array<string, mixed> $ai    AI settings.
	 * @param array<string, mixed> $human Professional-order settings.
	 * @return string[]
	 */
	private function entries( array $ai, array $human ): array {
		Functions\when( 'get_option' )->alias(
			static function ( $name, $fallback = false ) use ( $ai, $human ) {
				if ( Ai_Settings::OPTION === $name ) {
					return $ai;
				}
				return Settings::OPTION === $name ? $human : $fallback;
			}
		);
		Functions\when( 'current_user_can' )->justReturn( true );

		return array_keys( Bulk_Actions::add_bulk_actions( array( 'edit' => 'Edit' ) ) );
	}

	public function test_no_keys_no_supertext_entries(): void {
		$this->assertSame( array( 'edit' ), $this->entries( array(), array() ) );
	}

	public function test_ai_key_adds_only_ai_translation(): void {
		$this->assertSame( array( 'edit', Bulk_Actions::ACTION_AI ), $this->entries( array( 'api_key' => 'st-key' ), array() ) );
	}

	public function test_order_credentials_add_only_human_translation(): void {
		$this->assertSame(
			array( 'edit', Bulk_Actions::ACTION_HUMAN ),
			$this->entries( array(), array( 'human_email' => 'me@example.com', 'human_api_key' => 'order-key' ) )
		);
	}

	public function test_platform_api_hides_human_translation(): void {
		$this->assertSame(
			array( 'edit', Bulk_Actions::ACTION_AI ),
			$this->entries( array( 'api_key' => 'st_live_k', 'classic_api' => false ), array( 'human_email' => 'me@example.com', 'human_api_key' => 'order-key' ) )
		);
	}
}
