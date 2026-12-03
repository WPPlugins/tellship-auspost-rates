<?php
/**
 * ShipFromCountry.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Settings;

/**
 * The country a store ships from, as the gateway's list of countries describes it: its name, the currency Australia Post's prices
 * for it are in, and whether Australia Post Rates prices parcels sent from it yet.
 */
final class ShipFromCountry {

	/**
	 * A country.
	 *
	 * @param string      $code     The ISO code, such as SE.
	 * @param string|null $name     The name in English; null when the gateway listed none.
	 * @param string|null $currency The currency code of Australia Post's prices there; null when the gateway listed none.
	 * @param bool        $priced   Whether parcels sent from it are priced.
	 */
	private function __construct(
		public readonly string $code,
		public readonly ?string $name,
		public readonly ?string $currency,
		public readonly bool $priced,
	) {}

	/**
	 * The store's country. Settings that name none, and options that list no countries, mean Australia, in Australian dollars and priced: Australia Post prices parcels sent from Australia alone.
	 *
	 * @param array<string, mixed>|null $settings The settings; null when they are not known.
	 * @param array<string, mixed>|null $options  The options the gateway sent with them; null when they are not known.
	 */
	public static function of( ?array $settings, ?array $options ): self {
		$code   = is_string( $settings['shipFromCountry'] ?? null ) ? $settings['shipFromCountry'] : 'AU';
		$listed = is_array( $options['countries'] ?? null ) ? $options['countries'] : array();
		foreach ( $listed as $country ) {
			if ( is_array( $country ) && ( $country['code'] ?? null ) === $code ) {
				return new self(
					$code,
					is_string( $country['name'] ?? null ) ? $country['name'] : null,
					is_string( $country['currency'] ?? null ) ? $country['currency'] : null,
					true === ( $country['priced'] ?? null )
				);
			}
		}
		return 'AU' === $code ? new self( 'AU', 'Australia', 'AUD', true ) : new self( $code, null, null, array() === $listed );
	}

	/**
	 * Whether a store selling in this currency sells in the currency of Australia Post's prices. A country with no known currency asks nothing.
	 *
	 * @param string $store_currency The store's currency code.
	 */
	public function prices_in( string $store_currency ): bool {
		return null === $this->currency || $this->currency === $store_currency;
	}

	/**
	 * The country for the admin app.
	 *
	 * @return array{code: string, name: string|null, currency: string|null}
	 */
	public function to_array(): array {
		return array(
			'code'     => $this->code,
			'name'     => $this->name,
			'currency' => $this->currency,
		);
	}
}
