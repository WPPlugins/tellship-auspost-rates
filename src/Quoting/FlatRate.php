<?php
/**
 * FlatRate.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Quoting;

/**
 * The store's own rate for a cart Australia Post prices could not be had for.
 */
final class FlatRate {

	/**
	 * A flat rate.
	 *
	 * @param int    $price_ore The price, excluding VAT.
	 * @param string $label     The name the shopper reads.
	 */
	public function __construct(
		public readonly int $price_ore,
		public readonly string $label,
	) {}
}
