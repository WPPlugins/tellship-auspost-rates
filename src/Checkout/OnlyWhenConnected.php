<?php
/**
 * OnlyWhenConnected.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Checkout;

use Tellship\AuspostRates\Gateway\Consent;
use Tellship\AuspostRates\Gateway\GatewayFailure;
use Tellship\AuspostRates\Quoting\Cart;
use Tellship\AuspostRates\Quoting\CartQuoter;
use Tellship\AuspostRates\Quoting\Quote;

/**
 * A quoter that offers nothing, asks nobody and writes nothing while the store's owner has not connected it to the rate service.
 */
final class OnlyWhenConnected implements CartQuoter {

	/**
	 * A quoter.
	 *
	 * @param CartQuoter $quoter  What prices a cart once the store is connected.
	 * @param Consent    $consent Whether the owner has connected the store.
	 */
	public function __construct(
		private readonly CartQuoter $quoter,
		private readonly Consent $consent,
	) {}

	/**
	 * The quote for a cart.
	 *
	 * @param Cart $cart The cart.
	 */
	public function quote( Cart $cart ): Quote {
		if ( ! $this->consent->given() ) {
			return Quote::without_prices( GatewayFailure::NOT_CONNECTED, null );
		}
		return $this->quoter->quote( $cart );
	}
}
