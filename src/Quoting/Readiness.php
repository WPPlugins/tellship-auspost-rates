<?php
/**
 * Readiness.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Quoting;

/**
 * What this site knows, without asking the gateway, about whether the store's setup lets a cart be priced.
 */
interface Readiness {

	public const CURRENCY_MISMATCH = 'CURRENCY_MISMATCH';

	/**
	 * Why no Australia Post price may be offered yet, as a code for the rate log; null when nothing known here stands in the way.
	 */
	public function not_ready_reason(): ?string;
}
