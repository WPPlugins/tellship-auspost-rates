<?php
/**
 * TestRatesController.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Admin;

use Tellship\AuspostRates\Packaging\PackagingStore;
use Tellship\AuspostRates\Quoting\Cart;
use Tellship\AuspostRates\Quoting\CartQuoter;

/**
 * The Test rates screen's route: prices a typed-in cart exactly as checkout would.
 */
final class TestRatesController {

	/**
	 * A controller.
	 *
	 * @param CartQuoter     $quoter    What prices the cart; it records the quote as a test.
	 * @param PackagingStore $packaging Where the store keeps its packaging settings: the typed parcel is packed with them, as checkout packs.
	 */
	public function __construct(
		private readonly CartQuoter $quoter,
		private readonly PackagingStore $packaging,
	) {}

	/**
	 * Prices a cart.
	 *
	 * @param mixed $body The request's decoded JSON body: destinationPostcode, weightKg, and optionally destinationCountry, orderValueOre and dimensionsCm.
	 */
	public function quote( mixed $body ): RestAnswer {
		$body     = is_array( $body ) ? $body : array();
		$postcode = $body['destinationPostcode'] ?? null;
		$weight   = $body['weightKg'] ?? null;
		$value    = $body['orderValueOre'] ?? null;
		$size     = $body['dimensionsCm'] ?? null;
		$country  = $body['destinationCountry'] ?? null;

		$problems = array();
		if ( ! is_string( $postcode ) || '' === trim( $postcode ) || strlen( trim( $postcode ) ) > 16 ) {
			$problems[] = 'destinationPostcode: must be 1 to 16 characters';
		}
		if ( null !== $country && ( ! is_string( $country ) || 1 !== preg_match( '/^[A-Z]{2}$/', $country ) ) ) {
			$problems[] = 'destinationCountry: must be two capital letters';
		}
		if ( ! self::is_amount( $weight ) ) {
			$problems[] = 'weightKg: must be a number, 0 or more';
		}
		if ( null !== $value && ( ! is_int( $value ) || $value < 0 ) ) {
			$problems[] = 'orderValueOre: must be a whole number of ore, 0 or more';
		}
		$sides = null;
		if ( null !== $size ) {
			$sides = is_array( $size ) ? array_intersect_key( $size, array_flip( array( 'length', 'width', 'height' ) ) ) : array();
			if ( 3 !== count( $sides ) || count( array_filter( $sides, self::is_amount( ... ) ) ) !== 3 ) {
				$problems[] = 'dimensionsCm: must have length, width and height, each a number, 0 or more';
			}
		}
		if ( array() !== $problems ) {
			return RestAnswer::refusal( 400, 'INVALID_TEST_CART', 'The cart could not be read', array( 'problems' => $problems ) );
		}

		$cart = Cart::for_test( $postcode, (float) $weight, $value, null === $sides ? null : array_map( 'floatval', $sides ), $this->packaging->packaging(), $country );
		return new RestAnswer( 200, $this->quoter->quote( $cart )->to_array() );
	}

	/**
	 * Whether a value is a number of 0 or more.
	 *
	 * @param mixed $value The value.
	 */
	private static function is_amount( mixed $value ): bool {
		return ( is_int( $value ) || is_float( $value ) ) && $value >= 0;
	}
}
