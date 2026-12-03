<?php
/**
 * GatewayFailure.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Gateway;

/**
 * A gateway call that did not end in a usable answer. NOT_CONNECTED is the one made of no call at all: the site's owner has
 * not connected the store.
 */
final class GatewayFailure extends \RuntimeException {

	public const UNREACHABLE      = 'GATEWAY_UNREACHABLE';
	public const MALFORMED_ANSWER = 'MALFORMED_ANSWER';
	public const NOT_CONNECTED    = 'NOT_CONNECTED';

	/**
	 * A failure.
	 *
	 * @param string               $reason  The gateway's error code, HTTP_<status> when the answer names none, or one of this class's.
	 * @param string               $message What happened, for the diagnostic log.
	 * @param int|null             $status  The HTTP status; null when there was no response.
	 * @param array<string, mixed> $body    The decoded error body; empty when there was none.
	 */
	public function __construct(
		public readonly string $reason,
		string $message,
		public readonly ?int $status = null,
		public readonly array $body = array(),
	) {
		parent::__construct( $message );
	}
}
