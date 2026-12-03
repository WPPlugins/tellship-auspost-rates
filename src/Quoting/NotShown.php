<?php
/**
 * NotShown.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Quoting;

/**
 * A service the shopper is not offered, and why.
 */
final class NotShown {

	/**
	 * A service not shown.
	 *
	 * @param string $id      The Australia Post service code.
	 * @param string $code    The reason as a code, such as DOMESTIC_WEIGHT_LIMIT.
	 * @param string $message The reason in words, from the gateway.
	 */
	public function __construct(
		public readonly string $id,
		public readonly string $code,
		public readonly string $message,
	) {}

	/**
	 * The entry in the gateway's own field names.
	 *
	 * @return array<string, string>
	 */
	public function to_array(): array {
		return array(
			'id'      => $this->id,
			'code'    => $this->code,
			'message' => $this->message,
		);
	}
}
