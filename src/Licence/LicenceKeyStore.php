<?php
/**
 * LicenceKeyStore.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Licence;

/**
 * Where the site keeps the licence key its owner pasted. The key is sent to the TellShip gateway with every call and to nobody else.
 */
interface LicenceKeyStore {

	/**
	 * The key; '' when the site has none.
	 */
	public function key(): string;

	/**
	 * Keeps a key, replacing the one it had.
	 *
	 * @param string $key The key.
	 */
	public function save( string $key ): void;

	/**
	 * Forgets the key.
	 */
	public function forget(): void;
}
