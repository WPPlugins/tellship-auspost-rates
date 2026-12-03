<?php
/**
 * SettingsService.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Settings;

use Tellship\AuspostRates\Gateway\GatewayClient;
use Tellship\AuspostRates\Gateway\GatewayFailure;

/**
 * Reads and saves the store's settings at the gateway, and remembers every answer for checkout's sake.
 */
final class SettingsService {

	/**
	 * A service.
	 *
	 * @param GatewayClient      $gateway    The gateway client.
	 * @param RememberedSettings $remembered Where the last answer is kept.
	 * @param StoreAddress       $address    The store's own address.
	 * @param BandLooked         $band       Where it is kept that the merchant has looked at the savings band.
	 */
	public function __construct(
		private readonly GatewayClient $gateway,
		private readonly RememberedSettings $remembered,
		private readonly StoreAddress $address,
		private readonly BandLooked $band = new BandLooked(),
	) {}

	/**
	 * The settings and the options the screens draw. A store that has no ship-from postcode yet is given its own address's country and postcode, once, when the country is one the gateway lists.
	 *
	 * @return array<string, mixed>
	 * @throws GatewayFailure When the gateway gave no answer.
	 */
	public function read(): array {
		$answer   = $this->gateway->settings();
		$settings = $answer['settings'] ?? null;
		$postcode = trim( $this->address->postcode() );
		$country  = $this->address->country();
		// The countries a store can say it ships from are the gateway's list; Australia Post prices parcels sent from Australia alone.
		$listed = array_column( is_array( $answer['options']['countries'] ?? null ) ? $answer['options']['countries'] : array(), 'code' );
		$known  = in_array( $country, array() === $listed ? array( 'AU' ) : $listed, true );
		// An Australian postcode is four digits; the gateway refuses anything else.
		$usable = 1 === preg_match( '/^\d{4}$/', $postcode );
		if ( is_array( $settings ) && null === ( $settings['shipFromPostcode'] ?? null ) && $known && $usable ) {
			$answer = $this->gateway->save_settings(
				array(
					'shipFromCountry'  => $country,
					'shipFromPostcode' => $postcode,
				) + $settings
			);
		}
		$this->remembered->remember( $answer );
		return $answer;
	}

	/**
	 * Saves the whole settings object, as the Services screen sends it.
	 *
	 * @param array<string, mixed> $settings The settings.
	 * @return array<string, mixed> The settings as now stored, with the options.
	 * @throws GatewayFailure When the gateway did not save; INVALID_SETTINGS carries the problems in its body.
	 */
	public function save( array $settings ): array {
		$answer = $this->gateway->save_settings( $settings );
		$this->remembered->remember( $answer );
		// Only the Services screen saves through here, and the savings band is on it: a save is the merchant having looked.
		$this->band->mark();
		return $answer;
	}
}
