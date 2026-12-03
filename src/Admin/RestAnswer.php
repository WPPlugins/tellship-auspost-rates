<?php
/**
 * RestAnswer.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Admin;

/**
 * What a route answers the admin app: a status and a JSON body.
 */
final class RestAnswer {

	/**
	 * An answer.
	 *
	 * @param int                  $status The HTTP status.
	 * @param array<string, mixed> $body   The JSON body.
	 */
	public function __construct(
		public readonly int $status,
		public readonly array $body,
	) {}

	/**
	 * A refusal in the shape every route uses: an error code, a sentence, and whatever else explains it.
	 *
	 * @param int                  $status  The HTTP status.
	 * @param string               $code    The error code.
	 * @param string               $message What happened.
	 * @param array<string, mixed> $extra   More fields for the body.
	 */
	public static function refusal( int $status, string $code, string $message, array $extra = array() ): self {
		return new self(
			$status,
			array(
				'error'   => $code,
				'message' => $message,
			) + $extra
		);
	}
}
