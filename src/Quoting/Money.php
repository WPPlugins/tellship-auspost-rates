<?php
/**
 * Money.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Quoting;

/**
 * The gateway counts money in whole cents, in fields it names ore after its first carrier; WooCommerce counts it in dollars with decimals.
 */
final class Money {

	/**
	 * A WooCommerce amount as cents.
	 *
	 * @param float $dollars An amount in dollars, 0 or more.
	 * @throws \InvalidArgumentException When the amount is negative.
	 */
	public static function cents_from_dollars( float $dollars ): int {
		if ( $dollars < 0 ) {
			throw new \InvalidArgumentException( 'An amount of money cannot be negative.' );
		}
		// The first rounding removes binary float noise (10.005 is stored a little below itself), the second rounds to the cent.
		return (int) round( round( $dollars * 100, 6 ) );
	}

	/**
	 * Cents as the decimal string WooCommerce takes for a rate's cost.
	 *
	 * @param int $cents An amount in cents, 0 or more.
	 */
	public static function dollars_from_cents( int $cents ): string {
		return sprintf( '%d.%02d', intdiv( $cents, 100 ), $cents % 100 );
	}
}
