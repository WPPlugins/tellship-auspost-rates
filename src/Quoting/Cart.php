<?php
/**
 * Cart.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Quoting;

/**
 * What is priced: the products in a shopper's cart, or one parcel typed in on the Test rates screen.
 */
final class Cart {

	/**
	 * Use from_lines().
	 *
	 * @param string                                                 $destination_postcode Where the parcel goes.
	 * @param float                                                  $weight_kg            The cart's total weight.
	 * @param int                                                    $item_count           How many units are in the cart.
	 * @param int                                                    $lines_without_weight How many lines counted as 0 kg because the product has no weight.
	 * @param int|null                                               $order_value_ore      What decides free shipping; null when not known.
	 * @param array{length: float, width: float, height: float}|null $dimensions_cm        The typed parcel's size; null for a shopper's cart.
	 * @param CartLine[]                                             $lines                The products; none for a typed parcel.
	 * @param array<string, mixed>|null                              $packaging            The store's packaging settings, in the gateway's shape; null when the cart is to be priced without them.
	 * @param string|null                                            $destination_country  The shopper's country, two capital letters; null for the store's own country.
	 */
	private function __construct(
		public readonly string $destination_postcode,
		public readonly float $weight_kg,
		public readonly int $item_count,
		public readonly int $lines_without_weight,
		public readonly ?int $order_value_ore,
		public readonly ?array $dimensions_cm = null,
		public readonly array $lines = array(),
		public readonly ?array $packaging = null,
		public readonly ?string $destination_country = null,
	) {}

	/**
	 * The cart for these lines.
	 *
	 * @param string                    $destination_postcode Where the parcel goes, as the shopper typed it.
	 * @param CartLine[]                $lines                The products.
	 * @param int|null                  $order_value_ore      What decides free shipping; null when not known.
	 * @param array<string, mixed>|null $packaging The store's boxes and usual box, in the gateway's shape; null when not known.
	 * @param string|null               $destination_country The shopper's country, two capital letters; null for the store's own country.
	 */
	public static function from_lines( string $destination_postcode, array $lines, ?int $order_value_ore, ?array $packaging = null, ?string $destination_country = null ): self {
		$weight_kg      = 0.0;
		$without_weight = 0;
		$item_count     = 0;
		foreach ( $lines as $line ) {
			$item_count += $line->quantity;
			if ( null === $line->unit_weight_kg ) {
				++$without_weight;
				continue;
			}
			$weight_kg += $line->unit_weight_kg * $line->quantity;
		}
		// Grams are as fine as a weight gets; rounding to them drops the noise float addition leaves (0.1 * 3).
		return new self( trim( $destination_postcode ), round( $weight_kg, 3 ), $item_count, $without_weight, $order_value_ore, null, array_values( $lines ), $packaging, $destination_country );
	}

	/**
	 * A cart typed in on the Test rates screen.
	 *
	 * @param string                                                 $destination_postcode Where the parcel goes.
	 * @param float                                                  $weight_kg            The parcel's weight.
	 * @param int|null                                               $order_value_ore      What decides free shipping; null when not given.
	 * @param array{length: float, width: float, height: float}|null $dimensions_cm        The parcel's size; null when not given.
	 * @param array<string, mixed>|null                              $packaging            The store's packaging settings, for the gateway to pack the parcel as checkout would a product of that weight and size; null to price it as typed.
	 * @param string|null                                            $destination_country  The country the parcel goes to, two capital letters; null for the store's own country.
	 */
	public static function for_test( string $destination_postcode, float $weight_kg, ?int $order_value_ore, ?array $dimensions_cm, ?array $packaging = null, ?string $destination_country = null ): self {
		return new self( trim( $destination_postcode ), round( $weight_kg, 3 ), 1, 0, $order_value_ore, $dimensions_cm, array(), $packaging, $destination_country );
	}

	/**
	 * The body of POST /v1/auspost/quotes: everything known about the cart. Its total weight always, its products when there are any, and the
	 * store's packaging settings when it was given them (checkout and Test rates; not the health check).
	 * Which of them the quote is priced on is the gateway's decision.
	 *
	 * @return array<string, mixed>
	 */
	public function to_gateway_request(): array {
		$request = array( 'destinationPostcode' => $this->destination_postcode );
		if ( null !== $this->destination_country ) {
			$request['destinationCountry'] = $this->destination_country;
		}
		$request['weightKg'] = $this->weight_kg;
		if ( null !== $this->order_value_ore ) {
			$request['orderValueOre'] = $this->order_value_ore;
		}
		if ( null !== $this->dimensions_cm ) {
			$request['dimensionsCm'] = $this->dimensions_cm;
		}
		if ( array() !== $this->lines ) {
			$request['items'] = array_map( static fn( CartLine $line ): array => $line->to_gateway_item(), $this->lines );
		}
		if ( null !== $this->packaging ) {
			$request['packaging'] = $this->packaging;
		}
		return $request;
	}
}
