<?php
/**
 * Check.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Diagnostics;

/**
 * One line of the setup list or the health check. The admin app words it from the id, the status and the facts.
 */
final class Check {

	public const OK    = 'ok';
	public const CHECK = 'check';
	public const FAIL  = 'fail';

	/**
	 * A check.
	 *
	 * @param string               $id     Which check: ship_from, zone, currency, savings_band, product_weights, gateway, price_list or versions.
	 * @param string               $status ok, check (works, but the merchant should look) or fail.
	 * @param array<string, mixed> $facts  What was found.
	 */
	public function __construct(
		public readonly string $id,
		public readonly string $status,
		public readonly array $facts = array(),
	) {}

	/**
	 * The check for the admin app.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'id'     => $this->id,
			'status' => $this->status,
			'facts'  => $this->facts,
		);
	}
}
