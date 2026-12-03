<?php
/**
 * SettingsController.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Admin;

use Tellship\AuspostRates\Gateway\GatewayFailure;
use Tellship\AuspostRates\Settings\SettingsService;

/**
 * The admin app's settings routes. The gateway validates; this passes its verdict on.
 */
final class SettingsController {

	private const INVALID_SETTINGS = 'INVALID_SETTINGS';

	/**
	 * A controller.
	 *
	 * @param SettingsService $settings The store's settings at the gateway.
	 */
	public function __construct( private readonly SettingsService $settings ) {}

	/**
	 * The settings and the options the screens draw.
	 */
	public function read(): RestAnswer {
		try {
			return new RestAnswer( 200, $this->settings->read() );
		} catch ( GatewayFailure $failure ) {
			return self::refusal( $failure );
		}
	}

	/**
	 * Saves the settings.
	 *
	 * @param mixed $body The request's decoded JSON body.
	 */
	public function save( mixed $body ): RestAnswer {
		if ( ! is_array( $body ) ) {
			return RestAnswer::refusal( 400, self::INVALID_SETTINGS, 'The settings were not saved', array( 'problems' => array( 'the settings must be an object' ) ) );
		}
		try {
			return new RestAnswer( 200, $this->settings->save( $body ) );
		} catch ( GatewayFailure $failure ) {
			return self::refusal( $failure );
		}
	}

	/**
	 * A gateway failure for the admin app. Settings the gateway found invalid are the merchant's to fix (400, with the problems); anything else is not (502).
	 *
	 * @param GatewayFailure $failure The failure.
	 */
	private static function refusal( GatewayFailure $failure ): RestAnswer {
		if ( self::INVALID_SETTINGS === $failure->reason ) {
			$problems = $failure->body['problems'] ?? array();
			return RestAnswer::refusal( 400, self::INVALID_SETTINGS, 'The settings were not saved', array( 'problems' => is_array( $problems ) ? array_values( array_filter( $problems, 'is_string' ) ) : array() ) );
		}
		return RestAnswer::refusal( 502, $failure->reason, $failure->getMessage() );
	}
}
