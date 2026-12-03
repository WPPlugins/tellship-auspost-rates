<?php
/**
 * OptionPackagingStore.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Packaging;

/**
 * Keeps the packaging settings in a WordPress option. Autoloaded: every checkout quote reads it.
 */
final class OptionPackagingStore implements PackagingStore {

	public const OPTION = 'tellship_auspost_rates_packaging';

	/**
	 * The settings; NONE when the site has saved none or the option holds something else.
	 */
	public function packaging(): array {
		$stored = get_option( self::OPTION );
		if ( ! is_array( $stored ) || ! is_array( $stored['boxes'] ?? null ) || ! array_is_list( $stored['boxes'] ) ) {
			return self::NONE;
		}
		$spare_room = $stored['spareRoom'] ?? null;
		$satchels   = $stored['satchels'] ?? null;
		// Spare room is there only when the store set one: without it the gateway uses its own. Satchels are there once the store saved them.
		return ( is_int( $spare_room ) || is_float( $spare_room ) ? array( 'spareRoom' => $spare_room ) : array() ) + ( is_array( $satchels ) && array_is_list( $satchels ) ? array( 'satchels' => $satchels ) : array() ) + array(
			'boxes'      => $stored['boxes'],
			'usualBoxId' => is_string( $stored['usualBoxId'] ?? null ) ? $stored['usualBoxId'] : null,
			// Settings saved before rules existed hold none.
			'rules'      => is_array( $stored['rules'] ?? null ) && array_is_list( $stored['rules'] ) ? $stored['rules'] : array(),
		);
	}

	/**
	 * Keeps the settings.
	 *
	 * @param array{boxes: array<int, array<string, mixed>>, usualBoxId: string|null, rules: array<int, array<string, mixed>>} $packaging The settings.
	 */
	public function save( array $packaging ): void {
		update_option( self::OPTION, $packaging, true );
	}
}
