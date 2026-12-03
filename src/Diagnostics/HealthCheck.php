<?php
/**
 * HealthCheck.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Diagnostics;

use Tellship\AuspostRates\Gateway\GatewayFailure;
use Tellship\AuspostRates\Quoting\Cart;
use Tellship\AuspostRates\Quoting\CartQuoter;
use Tellship\AuspostRates\Quoting\Outcome;
use Tellship\AuspostRates\Settings\SettingsService;
use Tellship\AuspostRates\Settings\ShipFromCountry;

/**
 * The Diagnostics screen's health check: reads the settings, prices one test parcel, and runs the setup checks.
 */
final class HealthCheck {

	/**
	 * The reasons that mean no Australia Post price list is in effect at the rates service.
	 */
	private const NO_PRICE_LIST = 'UPSTREAM_MISCONFIGURED';

	/**
	 * The reason of a quote the rates service did answer, with no service for the parcel. Any other reason is a failure on the way.
	 */
	private const NO_SERVICE_QUOTED = 'NO_SERVICE_QUOTED';

	/**
	 * A health check.
	 *
	 * @param SettingsService $settings The store's settings at the gateway.
	 * @param CartQuoter      $quoter   What prices the test parcel; it records the quote as a test.
	 * @param SetupChecks     $setup    The setup checks.
	 * @param StoreFacts      $store    The store.
	 */
	public function __construct(
		private readonly SettingsService $settings,
		private readonly CartQuoter $quoter,
		private readonly SetupChecks $setup,
		private readonly StoreFacts $store,
	) {}

	/**
	 * Runs every check.
	 *
	 * @return Check[]
	 */
	public function run(): array {
		try {
			$answer   = $this->settings->read();
			$settings = is_array( $answer['settings'] ?? null ) ? $answer['settings'] : null;
			$options  = is_array( $answer['options'] ?? null ) ? $answer['options'] : null;
			$gateway  = new Check( 'gateway', Check::OK );
		} catch ( GatewayFailure $failure ) {
			$settings = null;
			$options  = null;
			$gateway  = new Check( 'gateway', Check::FAIL, array( 'reason' => $failure->reason ) );
		}
		$ship_from = $settings['shipFromPostcode'] ?? null;
		$country   = ShipFromCountry::of( $settings, $options );
		return array(
			$gateway,
			is_string( $ship_from ) ? $this->price_list( $ship_from, $country ) : new Check( 'price_list', Check::CHECK, array( 'reason' => 'NOT_TESTED' ) ),
			...$this->setup->run( $settings, $options ),
			new Check( 'versions', Check::OK, $this->store->versions() ),
		);
	}

	/**
	 * Prices 1 kg from the store to its own postcode. Only the rates service saying it has no price list, or not answering, fails this.
	 *
	 * @param string          $ship_from The store's ship-from postcode.
	 * @param ShipFromCountry $country   The store's country.
	 */
	private function price_list( string $ship_from, ShipFromCountry $country ): Check {
		$quote = $this->quoter->quote( Cart::for_test( $ship_from, 1.0, null, null ) );
		if ( in_array( $quote->outcome, array( Outcome::Priced, Outcome::Free ), true ) || self::NO_SERVICE_QUOTED === $quote->reason ) {
			return new Check(
				'price_list',
				Check::OK,
				array(
					'quoteRef'    => $quote->quote_ref,
					'countryName' => $country->name,
				)
			);
		}
		return new Check(
			'price_list',
			Check::FAIL,
			array(
				'reason'      => $quote->reason,
				'noPriceList' => self::NO_PRICE_LIST === $quote->reason,
			)
		);
	}
}
