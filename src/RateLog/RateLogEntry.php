<?php
/**
 * RateLogEntry.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\RateLog;

use Tellship\AuspostRates\Quoting\Outcome;

/**
 * One quote as the rate log keeps it: a postcode, weights and prices. Never a name, an email or a street address.
 */
final class RateLogEntry {

	/**
	 * An entry.
	 *
	 * @param int                                                    $created_at           When, in unix seconds.
	 * @param RateSource                                             $source               Who asked.
	 * @param string                                                 $postcode             Where the parcel was going.
	 * @param float                                                  $weight_kg            The cart's total weight.
	 * @param int                                                    $item_count           How many units were in the cart.
	 * @param int                                                    $lines_without_weight How many lines counted as 0 kg.
	 * @param int|null                                               $order_value_ore      The order value sent; null when none was.
	 * @param Outcome                                                $outcome              What the shopper was offered.
	 * @param string|null                                            $reason               Why there were no Australia Post prices; null when there were.
	 * @param string|null                                            $quote_ref            The gateway's reference; null when it gave none.
	 * @param int|null                                               $took_ms              How long the quote took; null when not measured.
	 * @param array<int, array<string, mixed>>                       $rates                What was shown: id, label, priceOre, steps.
	 * @param array<int, array<string, mixed>>                       $not_shown            What was not: id, code, message.
	 * @param int|null                                               $id                   The entry's number in the log; null until it is stored.
	 * @param string|null                                            $from_postcode        Where the parcel was sent from; null when the quote did not say.
	 * @param string|null                                            $price_list           The edition of Australia Post's price list that priced it; null when none did.
	 * @param array{length: float, width: float, height: float}|null $dimensions_cm The parcel's size as sent; null when none was.
	 * @param array<int, array<string, mixed>>                       $packed               The parcels the gateway packed the cart into; none when it packed nothing.
	 * @param string|null                                            $country              The country the parcel was going to, two capital letters; null when the cart named none, which means the store's own.
	 */
	public function __construct(
		public readonly int $created_at,
		public readonly RateSource $source,
		public readonly string $postcode,
		public readonly float $weight_kg,
		public readonly int $item_count,
		public readonly int $lines_without_weight,
		public readonly ?int $order_value_ore,
		public readonly Outcome $outcome,
		public readonly ?string $reason,
		public readonly ?string $quote_ref,
		public readonly ?int $took_ms,
		public readonly array $rates,
		public readonly array $not_shown,
		public readonly ?int $id = null,
		public readonly ?string $from_postcode = null,
		public readonly ?string $price_list = null,
		public readonly ?array $dimensions_cm = null,
		public readonly array $packed = array(),
		public readonly ?string $country = null,
	) {}

	/**
	 * The entry for the admin screens.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'id'                 => $this->id,
			'createdAt'          => $this->created_at,
			'source'             => $this->source->value,
			'postcode'           => $this->postcode,
			'weightKg'           => $this->weight_kg,
			'itemCount'          => $this->item_count,
			'linesWithoutWeight' => $this->lines_without_weight,
			'orderValueOre'      => $this->order_value_ore,
			'outcome'            => $this->outcome->value,
			'reason'             => $this->reason,
			'quoteRef'           => $this->quote_ref,
			'tookMs'             => $this->took_ms,
			'rates'              => $this->rates,
			'notShown'           => $this->not_shown,
			'fromPostcode'       => $this->from_postcode,
			'priceList'          => $this->price_list,
			'dimensionsCm'       => $this->dimensions_cm,
			'packed'             => $this->packed,
			'country'            => $this->country,
		);
	}
}
