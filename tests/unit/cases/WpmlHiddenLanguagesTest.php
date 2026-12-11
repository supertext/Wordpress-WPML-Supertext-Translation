<?php
/**
 * @package Supertext_Wpml
 */

namespace Supertext\Wpml\Tests\Cases;

use Brain\Monkey\Functions;
use Supertext\Wpml\Tests\TestCase;
use Supertext\Wpml\Wpml\Wpml;

/**
 * Hidden WPML languages are known to the plugin even when WPML's list leaves them out
 * (visitors, and Supertext's order callback, which has no user).
 */
class WpmlHiddenLanguagesTest extends TestCase {
	public function test_hidden_languages_are_added_after_the_visible_ones(): void {
		if ( ! defined( 'ICL_SITEPRESS_VERSION' ) ) {
			define( 'ICL_SITEPRESS_VERSION', '4.8.1' );
		}
		add_filter( 'wpml_active_languages', '__return_null' );
		$visible = array( 'de' => array( 'code' => 'de', 'native_name' => 'Deutsch', 'default_locale' => 'de_CH' ) );
		Functions\when( 'apply_filters' )->alias(
			static function ( $tag, $value = null, $arg = null ) use ( $visible ) {
				if ( 'wpml_active_languages' === $tag ) {
					return $visible;
				}
				if ( 'wpml_setting' === $tag && 'hidden_languages' === $arg ) {
					return array( 'en', 'de', '' );
				}
				if ( 'wpml_translated_language_name' === $tag ) {
					return 'en' === $arg ? 'Englisch' : '';
				}
				return $value;
			}
		);
		Wpml::reset();

		$this->assertSame( array( 'de', 'en' ), array_keys( Wpml::languages() ) );
		$en = Wpml::language( 'en' );
		$this->assertNotNull( $en );
		$this->assertSame( 'Englisch', $en->name );
	}
}
