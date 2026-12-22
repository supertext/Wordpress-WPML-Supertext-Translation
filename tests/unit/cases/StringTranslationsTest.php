<?php
/**
 * @package Supertext_Wpml
 */

namespace Supertext\Wpml\Tests\Cases;

use Brain\Monkey\Actions;
use Brain\Monkey\Functions;
use Supertext\Wpml\Admin\String_Table;
use Supertext\Wpml\Human_Translation\Human_Strings;
use Supertext\Wpml\Strings\String_Store;
use Supertext\Wpml\Tests\TestCase;

/**
 * Supertext → String translations: saving through WPML's hook and mapping order files.
 */
class StringTranslationsTest extends TestCase {
	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'sanitize_text_field' )->alias( static fn( $s ) => trim( (string) $s ) );
		Functions\when( 'wp_kses_post' )->returnArg();
	}

	public function test_save_calls_wpml_hook_as_complete(): void {
		Actions\expectDone( 'wpml_add_string_translation' )->once()->with( 12, 'de', 'Ihr Name', 10 );

		$this->assertSame( 1, String_Store::save( 'de', array( 12 => 'Ihr Name' ) ) );
	}

	public function test_save_skips_empty_values_and_bad_ids(): void {
		Actions\expectDone( 'wpml_add_string_translation' )->never();

		$this->assertSame( 0, String_Store::save( 'de', array( 0 => 'x', 5 => '  ' ) ) );
	}

	public function test_save_grid_saves_only_changed_non_empty_cells(): void {
		Actions\expectDone( 'wpml_add_string_translation' )->once()->with( 13, 'de', 'Ihr Name', 10 );

		$saved = String_Table::save_grid(
			array(
				'de' => array(
					12 => 'Name',     // Unchanged.
					13 => 'Ihr Name', // New.
					14 => '',         // Empty: left alone.
				),
			),
			array( 12 => array( 'de' => 'Name' ) )
		);

		$this->assertSame( 1, $saved );
	}

	public function test_pairs_maps_string_contexts_to_ids(): void {
		$pairs = Human_Strings::pairs(
			array(
				'string:12'                             => 'Nom',
				'string:10'                             => 'S’abonner',
				'string:11'                             => '   ',
				'{"field":"post_title","id":"","x":""}' => 'Titre',
			)
		);

		$this->assertSame( array( 12 => 'Nom', 10 => 'S’abonner' ), $pairs );
	}

	public function test_default_domains_hide_wordpress_core_and_wpml(): void {
		$this->assertSame(
			array( 'kdgs-domain', 'Widgets', 'WP' ),
			String_Store::default_domains( array( 'default', 'kdgs-domain', 'WPML', 'wpml-string-translation', 'sitepress', 'Widgets', 'WP' ) )
		);
	}

	public function test_domain_rows_from_icl_strings(): void {
		$rows = String_Store::to_domain_rows(
			array(
				(object) array( 'id' => 7, 'context' => 'kdgs-domain', 'name' => 'Saison', 'value' => 'Saison', 'language' => 'de', 'gettext_context' => '' ),
				(object) array( 'id' => 8, 'context' => 'kdgs-domain', 'name' => md5( 'x' ), 'value' => 'Mehr <b>lesen</b>', 'language' => 'de', 'gettext_context' => 'Button' ),
				(object) array( 'id' => 9, 'context' => 'kdgs-domain', 'name' => 'empty', 'value' => '  ', 'language' => 'de', 'gettext_context' => '' ),
			)
		);

		$this->assertSame( array( 7, 8 ), array_keys( $rows ) );
		$this->assertSame( 'Text domain: kdgs-domain', $rows[7]['group'] );
		$this->assertSame( '', $rows[7]['name'] );
		$this->assertSame( 'de', $rows[7]['lang'] );
		$this->assertFalse( $rows[7]['html'] );
		$this->assertNull( $rows[7]['package'] );
		$this->assertSame( 'Button', $rows[8]['name'] );
		$this->assertTrue( $rows[8]['html'] );
	}
}
