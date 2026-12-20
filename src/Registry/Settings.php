<?php
/**
 * Which modules are switched on.
 *
 * @package CleanAddons
 */

namespace CleanAddons\Registry;

defined( 'ABSPATH' ) || exit;

/**
 * Stores only the user's overrides: a module the user never touched follows its manifest default.
 */
final class Settings {

	const OPTION = 'clad_modules';

	/**
	 * Overrides: module id => on/off.
	 *
	 * @return array<string, bool>
	 */
	public function overrides(): array {
		$value = get_option( self::OPTION, array() );
		return is_array( $value ) ? array_map( 'boolval', $value ) : array();
	}

	/**
	 * Whether a module is on.
	 *
	 * @param Module $module The module.
	 */
	public function is_enabled( Module $module ): bool {
		$overrides = $this->overrides();
		return $overrides[ $module->id() ] ?? $module->default_enabled();
	}

	/**
	 * Saves on/off values for known modules. Unknown ids are dropped.
	 *
	 * @param array<string, mixed> $values Module id => on/off.
	 * @param string[]             $known  Ids of modules that exist.
	 */
	public function save( array $values, array $known ): void {
		$overrides = $this->overrides();
		foreach ( $values as $id => $on ) {
			if ( in_array( $id, $known, true ) ) {
				$overrides[ $id ] = (bool) $on;
			}
		}
		update_option( self::OPTION, $overrides, true );
	}
}
