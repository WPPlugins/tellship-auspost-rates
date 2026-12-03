<?php
/**
 * RateSource.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\RateLog;

/**
 * Who asked for a quote.
 */
enum RateSource: string {
	case Checkout = 'checkout';
	case Test     = 'test';
}
