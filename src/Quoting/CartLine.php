<?php
/**
 * CartLine.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Quoting;

/**
 * One product in a cart, as far as shipping it goes.
 */
final class CartLine {

	/**
	 * A line.
	 *
	 * @param int                                                    $product_id     The product; for a variation, its parent product.
	 * @param int|null                                               $variation_id   The variation; null for a product without variations.
	 * @param string                                                 $sku            The SKU; '' when the product has none.
	 * @param string                                                 $name           The product's name.
	 * @param int                                                    $quantity       How many units, 1 or more.
	 * @param float|null                                             $unit_weight_kg The weight of one unit; null when the product has none.
	 * @param array{length: float, width: float, height: float}|null $dimensions_cm  The size of one unit; null when the product lacks any of the three.
	 * @throws \InvalidArgumentException When the weight is negative or the quantity under 1.
	 */
	public function __construct(
		public readonly int $product_id,
		public readonly ?int $variation_id,
		public readonly string $sku,
		public readonly string $name,
		public readonly int $quantity,
		public readonly ?float $unit_weight_kg,
		public readonly ?array $dimensions_cm,
	) {
		if ( null !== $unit_weight_kg && $unit_weight_kg < 0 ) {
			throw new \InvalidArgumentException( 'A product cannot weigh less than nothing.' );
		}
		if ( $quantity < 1 ) {
			throw new \InvalidArgumentException( 'A cart line holds at least one unit.' );
		}
	}

	/**
	 * The line as an item of POST /v1/auspost/quotes.
	 *
	 * @return array<string, mixed>
	 */
	public function to_gateway_item(): array {
		$item = array( 'productId' => $this->product_id );
		if ( null !== $this->variation_id ) {
			$item['variantId'] = $this->variation_id;
		}
		return $item + array(
			'sku'          => $this->sku,
			'name'         => $this->name,
			'quantity'     => $this->quantity,
			'weightKg'     => $this->unit_weight_kg,
			'dimensionsCm' => $this->dimensions_cm,
		);
	}
}
