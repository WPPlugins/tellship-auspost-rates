<?php
/**
 * CartQuoter.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Quoting;

/**
 * Anything that answers a cart with a quote and never fails doing so.
 */
interface CartQuoter {

	/**
	 * The quote for a cart.
	 *
	 * @param Cart $cart The cart.
	 */
	public function quote( Cart $cart ): Quote;
}
