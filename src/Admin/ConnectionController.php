<?php
/**
 * ConnectionController.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Admin;

use Tellship\AuspostRates\Gateway\GatewayClient;
use Tellship\AuspostRates\Gateway\GatewayFailure;

/**
 * The Connect button: the owner's word that the store may call TellShip's rate service, and the first call, which registers it.
 */
final class ConnectionController {

	/**
	 * A controller.
	 *
	 * @param GatewayClient $gateway The gateway as this site.
	 */
	public function __construct(
		private readonly GatewayClient $gateway,
	) {}

	/**
	 * Connects the store. A store that could not be registered stays unconnected, and the owner may try again.
	 */
	public function connect(): RestAnswer {
		try {
			$this->gateway->connect();
		} catch ( GatewayFailure $failure ) {
			return RestAnswer::refusal( 502, $failure->reason, 'The rate service could not be reached, so the store is not connected.' );
		}
		return new RestAnswer( 200, array( 'connected' => true ) );
	}
}
