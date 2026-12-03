<?php
/**
 * QuoteSource.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Quoting;

/**
 * What prices a cart: the gateway.
 */
interface QuoteSource {

	/**
	 * The gateway's quote for the cart.
	 *
	 * @param Cart $cart The cart.
	 * @throws QuoteFailure When the gateway gave no quote.
	 */
	public function quote( Cart $cart ): Quote;
}
