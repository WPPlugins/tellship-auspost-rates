<?php
/**
 * QuoteFailure.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Quoting;

/**
 * The gateway gave no quote: it could not be reached, refused, or answered something unreadable.
 */
final class QuoteFailure extends \RuntimeException {

	public const MALFORMED_ANSWER = 'MALFORMED_ANSWER';

	/**
	 * A failure.
	 *
	 * @param string $reason  A code for the rate log: the gateway's own error code, or one of this plugin's.
	 * @param string $message What happened, for the diagnostic log.
	 */
	public function __construct(
		public readonly string $reason,
		string $message,
	) {
		parent::__construct( $message );
	}
}
