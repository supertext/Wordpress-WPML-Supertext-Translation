<?php
/**
 * @package Supertext_Wpml
 */

namespace Supertext\Wpml\Tests\Cases;

use Brain\Monkey\Functions;
use Supertext\Wpml\Admin\Bulk_Actions;
use Supertext\Wpml\Tests\TestCase;

/**
 * WPML's duplicate bulk actions are removed from the lists, unless a site keeps them.
 */
class WpmlDuplicateActionsTest extends TestCase {
	private const ACTIONS = array(
		'edit'                         => 'Edit',
		'wpml_translate_independently' => 'Translate independently',
		'wpml_overwrite_with_original' => 'Overwrite with English content',
	);

	public function test_removed_by_default(): void {
		$this->assertSame( array( 'edit' => 'Edit' ), Bulk_Actions::remove_wpml_duplicate_actions( self::ACTIONS ) );
	}

	public function test_kept_when_the_filter_says_so(): void {
		Functions\when( 'apply_filters' )->alias( static fn( $tag, $value = null ) => 'supertext_wpml_hide_wpml_duplicate_actions' === $tag ? false : $value );

		$this->assertSame( self::ACTIONS, Bulk_Actions::remove_wpml_duplicate_actions( self::ACTIONS ) );
	}
}
