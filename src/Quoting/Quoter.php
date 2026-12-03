<?php
/**
 * Quoter.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Quoting;

/**
 * Prices a cart. Checkout always gets a quote: when the gateway gives none, or the store's setup is not finished, it is the store's flat rate or nothing.
 */
final class Quoter implements CartQuoter {

	/**
	 * A quoter.
	 *
	 * @param QuoteSource    $source     The gateway.
	 * @param FlatRateSource $flat_rates The store's flat rate, kept on this site.
	 * @param Readiness      $readiness  Whether the store's setup lets a cart be priced.
	 */
	public function __construct(
		private readonly QuoteSource $source,
		private readonly FlatRateSource $flat_rates,
		private readonly Readiness $readiness,
	) {}

	/**
	 * The quote for a cart.
	 *
	 * @param Cart $cart The cart.
	 */
	public function quote( Cart $cart ): Quote {
		// A store that is not ready is not priced: the gateway is not asked, so no quote is counted against its plan.
		$not_ready = $this->readiness->not_ready_reason();
		if ( null !== $not_ready ) {
			return Quote::without_prices( $not_ready, $this->flat_rates->flat_rate() );
		}
		try {
			return $this->source->quote( $cart );
		} catch ( QuoteFailure $failure ) {
			return Quote::without_prices( $failure->reason, $this->flat_rates->flat_rate() );
		}
	}
}
