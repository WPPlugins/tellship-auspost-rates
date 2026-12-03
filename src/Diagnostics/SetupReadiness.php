<?php
/**
 * SetupReadiness.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Diagnostics;

use Tellship\AuspostRates\Quoting\Readiness;
use Tellship\AuspostRates\Settings\RememberedSettings;
use Tellship\AuspostRates\Settings\ShipFromCountry;

/**
 * Whether the store's setup lets a cart be priced, from the settings last read and the store's own currency: what the Overview
 * calls "not live" for a reason only this site can see is not priced at checkout either. A country that is not priced yet is
 * left to the gateway, which answers for it itself and knows first when that changes.
 */
final class SetupReadiness implements Readiness {

	/**
	 * A readiness check.
	 *
	 * @param RememberedSettings $remembered The settings as last read from the gateway.
	 * @param StoreFacts         $store      The store.
	 */
	public function __construct(
		private readonly RememberedSettings $remembered,
		private readonly StoreFacts $store,
	) {}

	/**
	 * CURRENCY_MISMATCH when the store sells in another currency than Australia Post's prices are in; null otherwise, and when no
	 * settings were read yet.
	 */
	public function not_ready_reason(): ?string {
		$answer = $this->remembered->last_answer();
		if ( null === $answer ) {
			return null;
		}
		$settings = is_array( $answer['settings'] ?? null ) ? $answer['settings'] : null;
		$options  = is_array( $answer['options'] ?? null ) ? $answer['options'] : null;
		$country  = ShipFromCountry::of( $settings, $options );
		if ( $country->priced && ! $country->prices_in( $this->store->currency() ) ) {
			return Readiness::CURRENCY_MISMATCH;
		}
		return null;
	}
}
