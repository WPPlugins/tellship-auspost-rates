<?php
/**
 * SetupChecks.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Diagnostics;

use Tellship\AuspostRates\Settings\BandLooked;
use Tellship\AuspostRates\Settings\ShipFromCountry;

/**
 * The five things a store needs in place, checked without the network: the Overview's setup list, and part of the health check.
 */
final class SetupChecks {

	/**
	 * Checks.
	 *
	 * @param StoreFacts $store The store.
	 * @param BandLooked $band  Where it is kept that the merchant has looked at the savings band.
	 */
	public function __construct(
		private readonly StoreFacts $store,
		private readonly BandLooked $band = new BandLooked(),
	) {}

	/**
	 * The five checks, in the order the Overview lists them.
	 *
	 * @param array<string, mixed>|null $settings The store's settings as the gateway holds them; null when they are not known.
	 * @param array<string, mixed>|null $options  The options the gateway sent with them (its countries); null when they are not known.
	 * @return Check[]
	 */
	public function run( ?array $settings, ?array $options = null ): array {
		$ship_from = $settings['shipFromPostcode'] ?? null;
		$country   = ShipFromCountry::of( $settings, $options );
		$zones     = $this->store->zones_offering_the_method();
		$currency  = $this->store->currency();
		$unweighed = $this->store->products_without_weight();
		return array(
			new Check(
				'ship_from',
				is_string( $ship_from ) && $country->priced ? Check::OK : Check::FAIL,
				array(
					'postcode'    => $ship_from,
					'country'     => $country->code,
					'countryName' => $country->name,
					'priced'      => $country->priced,
				)
			),
			new Check( 'zone', array() === $zones ? Check::FAIL : Check::OK, array( 'zones' => $zones ) ),
			// A country that is not priced yet has no Australia Post prices to be in another currency than the store's.
			new Check(
				'currency',
				! $country->priced || $country->prices_in( $currency ) ? Check::OK : Check::FAIL,
				array(
					'currency'    => $currency,
					'expected'    => $country->priced ? $country->currency : null,
					'countryName' => $country->name,
				)
			),
			$this->savings_band( $settings ),
			new Check( 'product_weights', 0 === $unweighed ? Check::OK : Check::CHECK, array( 'products' => $unweighed ) ),
		);
	}

	/**
	 * The savings band of the store's Australia Post account. Nobody can verify it for the merchant, and a new store is on Band 0,
	 * so it asks for a look until the Services screen has been saved once. It never stops checkout: Band 0 is a valid answer.
	 *
	 * @param array<string, mixed>|null $settings The settings.
	 */
	private function savings_band( ?array $settings ): Check {
		$band   = $settings['savingsBand'] ?? null;
		$looked = $this->band->looked();
		return new Check(
			'savings_band',
			$looked ? Check::OK : Check::CHECK,
			array(
				'band'   => is_int( $band ) ? $band : null,
				'looked' => $looked,
			)
		);
	}

	/**
	 * Whether checkout can offer Australia Post prices at all: a ship-from postcode in a country that is priced, a zone, and the country's currency.
	 *
	 * @param Check[] $checks What run() answered.
	 */
	public static function live( array $checks ): bool {
		foreach ( $checks as $check ) {
			if ( Check::FAIL === $check->status ) {
				return false;
			}
		}
		return true;
	}
}
