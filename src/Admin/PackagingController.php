<?php
/**
 * PackagingController.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Admin;

use Tellship\AuspostRates\Diagnostics\StoreFacts;
use Tellship\AuspostRates\Gateway\GatewayClient;
use Tellship\AuspostRates\Gateway\GatewayFailure;
use Tellship\AuspostRates\Packaging\PackagingStore;

/**
 * The Packaging screen's routes. The site keeps the settings; whether they are settings a quote can use is the gateway's answer, asked on every save.
 */
final class PackagingController {

	private const INVALID_PACKAGING = 'INVALID_PACKAGING';
	private const NOT_SAVED         = 'The packaging was not saved';

	/**
	 * A controller.
	 *
	 * @param GatewayClient  $gateway   The gateway as this site.
	 * @param PackagingStore $packaging Where the site keeps its packaging settings.
	 * @param StoreFacts     $store     The store's facts, for how many products have no size.
	 */
	public function __construct(
		private readonly GatewayClient $gateway,
		private readonly PackagingStore $packaging,
		private readonly StoreFacts $store,
	) {}

	/**
	 * The settings as kept, and how many products have no size (null when they could not be counted): those are packed by weight alone.
	 */
	public function read(): RestAnswer {
		return new RestAnswer( 200, $this->packaging->packaging() + array( 'productsWithoutSize' => $this->store->products_without_size() ) );
	}

	/**
	 * Keeps the settings once the gateway has read them without a problem.
	 *
	 * @param mixed $body The request's decoded JSON body.
	 */
	public function save( mixed $body ): RestAnswer {
		if ( ! is_array( $body ) || ! is_array( $body['boxes'] ?? null ) || ! array_is_list( $body['boxes'] ) ) {
			return RestAnswer::refusal( 400, self::INVALID_PACKAGING, self::NOT_SAVED, array( 'problems' => array( 'packaging.boxes: must be a list' ) ) );
		}
		$packaging = array(
			'boxes'      => $body['boxes'],
			'usualBoxId' => $body['usualBoxId'] ?? null,
			'rules'      => $body['rules'] ?? array(),
		);
		if ( isset( $body['spareRoom'] ) ) {
			$packaging['spareRoom'] = $body['spareRoom'];
		}
		// The Australia Post satchels the store sends in. What they may be is the gateway's to check.
		if ( isset( $body['satchels'] ) ) {
			$packaging['satchels'] = $body['satchels'];
		}
		try {
			$this->gateway->check_packaging( $packaging );
		} catch ( GatewayFailure $failure ) {
			if ( self::INVALID_PACKAGING !== $failure->reason ) {
				return RestAnswer::refusal( 502, $failure->reason, $failure->getMessage() );
			}
			$problems = $failure->body['problems'] ?? array();
			return RestAnswer::refusal( 400, self::INVALID_PACKAGING, self::NOT_SAVED, array( 'problems' => is_array( $problems ) ? array_values( array_filter( $problems, 'is_string' ) ) : array() ) );
		}
		$this->packaging->save( $packaging );
		return $this->read();
	}
}
