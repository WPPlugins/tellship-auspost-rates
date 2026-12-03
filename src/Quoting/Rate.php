<?php
/**
 * Rate.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Quoting;

/**
 * One shipping option at checkout.
 */
final class Rate {

	public const FALLBACK = 'FALLBACK';

	/**
	 * A rate.
	 *
	 * @param string      $id        An Australia Post service code, or FREE or FALLBACK.
	 * @param string      $label     The name the shopper reads.
	 * @param int         $price_ore The price in cents. Whether GST is in it is the quote's to say: Quote::includes_tax().
	 * @param PriceStep[] $steps     How the price came about; empty for a free or flat rate.
	 */
	public function __construct(
		public readonly string $id,
		public readonly string $label,
		public readonly int $price_ore,
		public readonly array $steps,
	) {}

	/**
	 * The rate in the gateway's own field names.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'id'       => $this->id,
			'label'    => $this->label,
			'priceOre' => $this->price_ore,
			'steps'    => array_map( static fn( PriceStep $step ) => $step->to_array(), $this->steps ),
		);
	}
}
