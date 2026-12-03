<?php
/**
 * RateLogFilter.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\RateLog;

/**
 * The groups the Rate log screen sorts quotes into. A test quote is a Test whatever its outcome.
 */
enum RateLogFilter: string {
	case All      = 'all';
	case Auspost  = 'auspost';
	case Fallback = 'fallback';
	case NoRate   = 'none';
	case Test     = 'test';

	/**
	 * The group a quote belongs to.
	 *
	 * @param string $source  The quote's source as stored.
	 * @param string $outcome The quote's outcome as stored.
	 */
	public static function of( string $source, string $outcome ): self {
		if ( RateSource::Test->value === $source ) {
			return self::Test;
		}
		return match ( $outcome ) {
			'FALLBACK' => self::Fallback,
			'NONE'     => self::NoRate,
			default    => self::Auspost,
		};
	}
}
