<?php
/**
 * FlatRateSource.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Quoting;

/**
 * Where the store's flat rate is kept on this site, for when the gateway cannot say.
 */
interface FlatRateSource {

	/**
	 * The flat rate as last read from the gateway; null when the store has none.
	 */
	public function flat_rate(): ?FlatRate;
}
