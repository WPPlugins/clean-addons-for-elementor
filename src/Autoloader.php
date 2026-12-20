<?php
/**
 * PSR-4 autoloader with no Composer at run time.
 *
 * @package CleanAddons
 */

namespace CleanAddons;

defined( 'ABSPATH' ) || exit;

/**
 * Maps namespace prefixes to folders.
 *
 * Module folders use kebab-case ids (`before-after`) while their namespaces use StudlyCase
 * (`BeforeAfter`), so a prefix can ask for its first segment to be converted.
 */
final class Autoloader {

	/**
	 * Registered prefixes: prefix => [ base dir, kebab first segment ].
	 *
	 * @var array<string, array{0: string, 1: bool}>
	 */
	private static $prefixes = array();

	/**
	 * Whether spl_autoload_register has run.
	 *
	 * @var bool
	 */
	private static $registered = false;

	/**
	 * Registers a namespace prefix.
	 *
	 * @param string $prefix      Namespace prefix, with a trailing backslash.
	 * @param string $dir         Base folder, with a trailing slash.
	 * @param bool   $kebab_first Convert the first segment after the prefix to kebab-case (module folders).
	 */
	public static function register( string $prefix, string $dir, bool $kebab_first = false ): void {
		self::$prefixes[ $prefix ] = array( $dir, $kebab_first );
		// Longest prefix first, so module namespaces win over the plugin's root namespace.
		uksort(
			self::$prefixes,
			static function ( $a, $b ) {
				return strlen( $b ) - strlen( $a );
			}
		);

		if ( ! self::$registered ) {
			spl_autoload_register( array( self::class, 'load' ) );
			self::$registered = true;
		}
	}

	/**
	 * Loads a class if one of the prefixes owns it.
	 *
	 * @param string $class_name Fully qualified class name.
	 */
	public static function load( string $class_name ): void {
		foreach ( self::$prefixes as $prefix => list( $dir, $kebab_first ) ) {
			if ( 0 !== strpos( $class_name, $prefix ) ) {
				continue;
			}

			$parts = explode( '\\', substr( $class_name, strlen( $prefix ) ) );
			if ( $kebab_first && count( $parts ) > 1 ) {
				$parts[0] = self::kebab( $parts[0] );
			}

			$file = $dir . implode( '/', $parts ) . '.php';
			if ( is_readable( $file ) ) {
				require_once $file;
				return;
			}
			// Not here: a shorter prefix may still own it.
		}
	}

	/**
	 * Converts StudlyCase to kebab-case: `BeforeAfter` → `before-after`.
	 *
	 * @param string $name StudlyCase name.
	 */
	public static function kebab( string $name ): string {
		return strtolower( (string) preg_replace( '/(?<!^)[A-Z]/', '-$0', $name ) );
	}

	/**
	 * Converts kebab-case to StudlyCase: `before-after` → `BeforeAfter`.
	 *
	 * @param string $id Kebab-case id.
	 */
	public static function studly( string $id ): string {
		return str_replace( ' ', '', ucwords( str_replace( '-', ' ', $id ) ) );
	}
}
