<?php
/**
 * Outcome.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Quoting;

/**
 * What a quote offers the shopper.
 */
enum Outcome: string {
	case Priced   = 'PRICED';
	case Free     = 'FREE';
	case Fallback = 'FALLBACK';
	case None     = 'NONE';
}
