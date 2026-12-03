<?php
/**
 * RememberedSettings.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Settings;

use Tellship\AuspostRates\Quoting\FlatRate;
use Tellship\AuspostRates\Quoting\FlatRateSource;

/**
 * The gateway's last answer about this store's settings, kept on the site. The settings live at the gateway; this copy is what
 * checkout falls back on when the gateway cannot be asked. The option is not autoloaded: only a failed quote and the settings screen read it.
 */
final class RememberedSettings implements FlatRateSource {

	public const OPTION = 'tellship_auspost_rates_settings';

	/**
	 * Keeps an answer of GET or PUT /v1/auspost/settings in place of the earlier one.
	 *
	 * @param array<string, mixed> $answer The answer: settings and options.
	 */
	public function remember( array $answer ): void {
		update_option( self::OPTION, $answer, false );
	}

	/**
	 * The answer last remembered; null when there is none.
	 *
	 * @return array<string, mixed>|null
	 */
	public function last_answer(): ?array {
		$answer = get_option( self::OPTION );
		return is_array( $answer ) ? $answer : null;
	}

	/**
	 * The country the store ships from in the settings last read, as the gateway lists it; null when it is not known.
	 *
	 * @return array{code: string, name: string|null, currency: string|null}|null
	 */
	public function ship_from_country(): ?array {
		$answer = $this->last_answer();
		return null === $answer ? null : ShipFromCountry::of( is_array( $answer['settings'] ?? null ) ? $answer['settings'] : null, is_array( $answer['options'] ?? null ) ? $answer['options'] : null )->to_array();
	}

	/**
	 * The flat rate in the settings last read; null when the store has none or it cannot be read.
	 */
	public function flat_rate(): ?FlatRate {
		$fallback  = $this->last_answer()['settings']['fallback'] ?? null;
		$price_ore = is_array( $fallback ) ? ( $fallback['priceOre'] ?? null ) : null;
		$label     = is_array( $fallback ) ? ( $fallback['label'] ?? null ) : null;
		if ( ! is_int( $price_ore ) || $price_ore < 0 || ! is_string( $label ) || '' === $label ) {
			return null;
		}
		return new FlatRate( $price_ore, $label );
	}
}
