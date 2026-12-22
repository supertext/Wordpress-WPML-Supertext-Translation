<?php
/**
 * @package Supertext_Wpml
 */

namespace Supertext\Wpml\Strings;

defined( 'ABSPATH' ) || exit;

use Supertext\Wpml\Wpml\Wpml;

/**
 * The strings of WPML String Translation that live in **string packages**: one package
 * per form, field group or similar, registered by WPML's add-ons (WPForms Multilingual,
 * Gravity Forms Multilingual, Contact Form 7 Multilingual, ACF Multilingual, …) and by
 * other plugins. Packages that belong to a post (page builder content) are left out:
 * they are translated with their post.
 *
 * Only WPML's public hooks:
 * - `wpml_pt_all_packages`: every package (WPML_Package objects; their
 *   `get_package_strings()` and `get_package_language()`);
 * - `wpml_get_translated_strings`: a package's translations (admin only);
 * - `wpml_add_string_translation`: saves one translation, status complete.
 *
 * Since 1.13.0 also **domain strings**: theme and plugin texts (`__( '…', 'my-theme' )`
 * found by WPML's theme and plugin scan), widgets and other strings registered without a
 * package. WPML has no public hook that lists them, so they are read from WPML String
 * Translation's own tables (`icl_strings`, `icl_string_translations`); they are saved
 * through `wpml_add_string_translation` like package strings. Which domains are listed
 * is chosen on the page (option `supertext_wpml_string_domains`); by default every
 * domain except WordPress core and WPML's own.
 *
 * @since 1.2.0
 */
final class String_Store {
	/** WPML's "translation complete" status (ICL_TM_COMPLETE). */
	private const COMPLETE = 10;

	/** Option: the text domains listed on the page (unset = default_domains()). */
	public const DOMAINS_OPTION = 'supertext_wpml_string_domains';

	/**
	 * Whether WPML String Translation is active.
	 *
	 * @return bool
	 */
	public static function available(): bool {
		return defined( 'WPML_ST_VERSION' ) && Wpml::is_active();
	}

	/**
	 * Every string of every package (not owned by a post) and of the listed text domains.
	 *
	 * @return array<int, array{id: int, name: string, group: string, source: string, lang: string, html: bool, package: object|null}> String id => row (package null for domain strings).
	 */
	public static function rows(): array {
		$rows     = array();
		$packages = self::packages();
		$labels   = array();
		foreach ( $packages as $package ) {
			$labels[] = self::label( $package );
		}
		$counts = array_count_values( $labels );
		foreach ( $packages as $i => $package ) {
			$lang  = (string) ( method_exists( $package, 'get_package_language' ) ? $package->get_package_language() : '' );
			$lang  = '' !== $lang ? $lang : Wpml::default_code();
			$group = $labels[ $i ];
			if ( $counts[ $group ] > 1 ) {
				// Two forms with the same title: tell them apart by the package name (e.g. the form id).
				$group .= ' (' . (string) ( $package->name ?? '' ) . ')';
			}
			foreach ( (array) $package->get_package_strings() as $string ) {
				$value = (string) ( $string->value ?? '' );
				if ( '' === trim( $value ) ) {
					continue;
				}
				$id          = (int) ( $string->id ?? 0 );
				$rows[ $id ] = array(
					'id'      => $id,
					'name'    => (string) ( $string->title ?? '' ) !== '' ? (string) $string->title : (string) ( $string->name ?? '' ),
					'group'   => $group,
					'source'  => $value,
					'lang'    => $lang,
					'html'    => 'VISUAL' === ( $string->type ?? '' ) || 'AREA' === ( $string->type ?? '' ),
					'package' => $package,
				);
			}
		}

		return $rows + self::domain_rows( self::shown_domains() );
	}

	/**
	 * Translations of the given rows.
	 *
	 * @param array<int, array{id: int, package: object|null}> $rows Rows (from rows()).
	 * @return array<int, array<string, string>> String id => [ language => translation ].
	 */
	public static function translations( array $rows ): array {
		$out     = array();
		$done    = array();
		$domains = array();
		foreach ( $rows as $row ) {
			$package = $row['package'] ?? null;
			if ( ! is_object( $package ) ) {
				$domains[] = (int) $row['id'];
				continue;
			}
			$key     = spl_object_id( $package );
			if ( isset( $done[ $key ] ) ) {
				continue;
			}
			$done[ $key ] = true;

			$by_name = array();
			foreach ( (array) $package->get_package_strings() as $string ) {
				$by_name[ (string) ( $string->name ?? '' ) ] = (int) ( $string->id ?? 0 );
			}
			$translated = apply_filters( 'wpml_get_translated_strings', array(), $package );
			foreach ( is_array( $translated ) ? $translated : array() as $name => $languages ) {
				$id = $by_name[ (string) $name ] ?? 0;
				if ( ! $id || ! is_array( $languages ) ) {
					continue;
				}
				foreach ( $languages as $lang => $data ) {
					$value = is_array( $data ) ? (string) ( $data['value'] ?? '' ) : '';
					if ( '' !== $value ) {
						$out[ $id ][ (string) $lang ] = $value;
					}
				}
			}
		}

		return $out + self::domain_translations( $domains );
	}

	/**
	 * Every text domain with strings outside packages, with its number of strings.
	 *
	 * @return array<string, int> Domain => strings.
	 */
	public static function domains(): array {
		global $wpdb;
		if ( ! self::available() || ! isset( $wpdb ) ) {
			return array();
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- WPML has no hook that lists domain strings.
		$results = $wpdb->get_results( "SELECT context, COUNT(*) AS n FROM {$wpdb->prefix}icl_strings WHERE string_package_id IS NULL GROUP BY context ORDER BY context" );
		$out     = array();
		foreach ( is_array( $results ) ? $results : array() as $r ) {
			$out[ (string) $r->context ] = (int) $r->n;
		}

		return $out;
	}

	/**
	 * The text domains listed on the page.
	 *
	 * @return string[]
	 */
	public static function shown_domains(): array {
		$saved   = get_option( self::DOMAINS_OPTION, null );
		$domains = is_array( $saved ) ? array_values( array_map( 'strval', $saved ) ) : self::default_domains( array_keys( self::domains() ) );

		/**
		 * Filters the text domains (theme and plugin texts, widgets, …) listed under
		 * Supertext → String translations.
		 *
		 * @param string[] $domains Domains.
		 */
		return array_values( (array) apply_filters( 'supertext_wpml_string_domains', $domains ) );
	}

	/**
	 * The domains listed until the administrator chooses: all but WordPress core's
	 * texts (`default`) and WPML's own.
	 *
	 * @param string[] $domains Every domain.
	 * @return string[]
	 */
	public static function default_domains( array $domains ): array {
		return array_values(
			array_filter(
				$domains,
				static fn( $d ): bool => ! self::is_internal_domain( (string) $d )
			)
		);
	}

	/**
	 * Whether a domain is WordPress core's or WPML's own (hidden by default).
	 *
	 * @param string $domain Domain.
	 * @return bool
	 */
	public static function is_internal_domain( string $domain ): bool {
		$d = strtolower( $domain );
		return 'default' === $d
			|| str_starts_with( $d, 'wpml' )
			|| str_starts_with( $d, 'sitepress' )
			|| str_starts_with( $d, 'otgs' );
	}

	/**
	 * The group label of a text domain.
	 *
	 * @param string $domain Domain.
	 * @return string
	 */
	public static function domain_label( string $domain ): string {
		/* translators: %s: text domain, e.g. "my-theme". */
		return sprintf( __( 'Text domain: %s', 'supertext-wpml' ), $domain );
	}

	/**
	 * The strings of the given text domains.
	 *
	 * @param string[] $domains Domains.
	 * @return array<int, array{id: int, name: string, group: string, source: string, lang: string, html: bool, package: null}>
	 */
	public static function domain_rows( array $domains ): array {
		global $wpdb;
		if ( array() === $domains || ! self::available() || ! isset( $wpdb ) ) {
			return array();
		}
		$placeholders = implode( ',', array_fill( 0, count( $domains ), '%s' ) );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- WPML has no hook that lists domain strings; placeholders built above.
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, context, name, value, language, gettext_context FROM {$wpdb->prefix}icl_strings WHERE string_package_id IS NULL AND context IN ($placeholders) ORDER BY context, id",
				...array_values( $domains )
			)
		);
		// phpcs:enable

		return self::to_domain_rows( is_array( $results ) ? $results : array() );
	}

	/**
	 * Rows from `icl_strings` records.
	 *
	 * @param object[] $results Records (id, context, name, value, language, gettext_context).
	 * @return array<int, array{id: int, name: string, group: string, source: string, lang: string, html: bool, package: null}>
	 */
	public static function to_domain_rows( array $results ): array {
		$rows    = array();
		$default = Wpml::default_code();
		foreach ( $results as $r ) {
			$value = (string) ( $r->value ?? '' );
			$id    = (int) ( $r->id ?? 0 );
			if ( $id <= 0 || '' === trim( $value ) ) {
				continue;
			}
			$name = (string) ( $r->gettext_context ?? '' );
			if ( '' === $name ) {
				$name = (string) ( $r->name ?? '' );
				// Gettext strings are named by their text (or its md5): no extra label then.
				$name = ( $name === $value || 1 === preg_match( '/^[0-9a-f]{32}$/', $name ) ) ? '' : $name;
			}
			$lang        = (string) ( $r->language ?? '' );
			$rows[ $id ] = array(
				'id'      => $id,
				'name'    => $name,
				'group'   => self::domain_label( (string) ( $r->context ?? '' ) ),
				'source'  => $value,
				'lang'    => '' !== $lang ? $lang : $default,
				'html'    => wp_strip_all_tags( $value ) !== trim( $value ),
				'package' => null,
			);
		}

		return $rows;
	}

	/**
	 * Translations of domain strings.
	 *
	 * @param int[] $ids String ids.
	 * @return array<int, array<string, string>> String id => [ language => translation ].
	 */
	private static function domain_translations( array $ids ): array {
		global $wpdb;
		$ids = array_values( array_filter( array_map( 'intval', $ids ) ) );
		if ( array() === $ids || ! isset( $wpdb ) ) {
			return array();
		}
		$out = array();
		foreach ( array_chunk( $ids, 500 ) as $chunk ) {
			$placeholders = implode( ',', array_fill( 0, count( $chunk ), '%d' ) );
			// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- see domain_rows().
			$results = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT string_id, language, value, mo_string FROM {$wpdb->prefix}icl_string_translations WHERE string_id IN ($placeholders)",
					...$chunk
				)
			);
			// phpcs:enable
			foreach ( is_array( $results ) ? $results : array() as $r ) {
				$value = (string) ( $r->value ?? '' );
				if ( '' === $value ) {
					$value = (string) ( $r->mo_string ?? '' );
				}
				if ( '' !== $value ) {
					$out[ (int) $r->string_id ][ (string) $r->language ] = $value;
				}
			}
		}

		return $out;
	}

	/**
	 * Saves translations (empty values are skipped, never deleted).
	 *
	 * @param string             $lang  WPML language code.
	 * @param array<int, string> $pairs String id => translation.
	 * @return int How many were saved.
	 */
	public static function save( string $lang, array $pairs ): int {
		$saved = 0;
		foreach ( $pairs as $id => $value ) {
			$value = (string) $value;
			if ( (int) $id <= 0 || '' === trim( $value ) ) {
				continue;
			}
			/**
			 * WPML String Translation: saves a string translation.
			 *
			 * @param int    $string_id String id.
			 * @param string $language  Language code.
			 * @param string $value     Translation.
			 * @param int    $status    10 = complete.
			 */
			do_action( 'wpml_add_string_translation', (int) $id, $lang, $value, self::COMPLETE );
			++$saved;
		}

		return $saved;
	}

	/**
	 * A package's group label: *Kind: Title*.
	 *
	 * @param object $package WPML package.
	 * @return string
	 */
	private static function label( object $package ): string {
		return trim( (string) ( $package->kind ?? '' ) . ': ' . (string) ( $package->title ?? $package->name ?? '' ), ': ' );
	}

	/**
	 * The packages listed on the page: every package not owned by a post.
	 *
	 * @return object[]
	 */
	private static function packages(): array {
		if ( ! self::available() ) {
			return array();
		}
		$packages = apply_filters( 'wpml_pt_all_packages', array() );
		$out      = array();
		foreach ( is_array( $packages ) ? $packages : array() as $package ) {
			if ( ! is_object( $package ) || ! method_exists( $package, 'get_package_strings' ) || ! empty( $package->post_id ) ) {
				continue;
			}
			$out[] = $package;
		}
		usort(
			$out,
			static fn( $a, $b ): int => strcasecmp( (string) ( $a->kind ?? '' ) . (string) ( $a->title ?? '' ), (string) ( $b->kind ?? '' ) . (string) ( $b->title ?? '' ) )
		);

		/**
		 * Filters the string packages shown under Supertext → String translations.
		 *
		 * @param object[] $out WPML_Package objects.
		 */
		return (array) apply_filters( 'supertext_wpml_string_packages', $out );
	}
}
