<?php
/**
 * FoundProduct.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Admin;

/**
 * A product the Test rates screen can take a weight and size from.
 */
final class FoundProduct {

	/**
	 * A product.
	 *
	 * @param int        $id        The product's or variation's id.
	 * @param string     $name      Its name.
	 * @param string     $sku       Its SKU; '' when it has none.
	 * @param float|null $weight_kg Its weight in kg; null when it has none.
	 * @param float|null $length_cm Its length in cm; null when it has none.
	 * @param float|null $width_cm  Its width in cm; null when it has none.
	 * @param float|null $height_cm Its height in cm; null when it has none.
	 */
	public function __construct(
		public readonly int $id,
		public readonly string $name,
		public readonly string $sku,
		public readonly ?float $weight_kg,
		public readonly ?float $length_cm,
		public readonly ?float $width_cm,
		public readonly ?float $height_cm,
	) {}

	/**
	 * The product for the admin app. The size is all three sides or nothing, as a quote takes it.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		$has_size = null !== $this->length_cm && null !== $this->width_cm && null !== $this->height_cm;
		return array(
			'id'           => $this->id,
			'name'         => $this->name,
			'sku'          => $this->sku,
			'weightKg'     => $this->weight_kg,
			'dimensionsCm' => $has_size ? array(
				'length' => $this->length_cm,
				'width'  => $this->width_cm,
				'height' => $this->height_cm,
			) : null,
		);
	}
}
