<?php
/**
 * PriceStep.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Quoting;

/**
 * One step from Australia Post's price to the price at checkout.
 */
final class PriceStep {

	/**
	 * A step.
	 *
	 * @param string      $kind      POSTNORD, FUEL, ADJUSTMENT or ROUNDING; the gateway may add kinds.
	 * @param int         $total_ore The price after this step.
	 * @param string|null $label     What the gateway calls the step, such as "+5%" for the store's adjustment; null when it gave none.
	 */
	public function __construct(
		public readonly string $kind,
		public readonly int $total_ore,
		public readonly ?string $label = null,
	) {}

	/**
	 * The step in the gateway's own field names.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		$step = array(
			'kind'     => $this->kind,
			'totalOre' => $this->total_ore,
		);
		if ( null !== $this->label ) {
			$step['label'] = $this->label;
		}
		return $step;
	}
}
