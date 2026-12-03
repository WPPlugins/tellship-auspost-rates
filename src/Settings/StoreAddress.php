<?php
/**
 * StoreAddress.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Settings;

/**
 * The store's own address in WooCommerce (Settings > General).
 */
interface StoreAddress {

	/**
	 * The store's country as an ISO code, such as NO.
	 */
	public function country(): string;

	/**
	 * The store's postcode as typed.
	 */
	public function postcode(): string;
}
