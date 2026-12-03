<?php
/**
 * Consent.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Gateway;

/**
 * Whether the site's owner has connected the store to TellShip's rate service. Until they have, the plugin calls nothing.
 */
interface Consent {

	/**
	 * Whether the owner has connected the store.
	 */
	public function given(): bool;

	/**
	 * Records that they have.
	 */
	public function give(): void;
}
