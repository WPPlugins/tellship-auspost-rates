<?php
/**
 * CredentialStore.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Gateway;

/**
 * Where this site keeps its gateway credentials.
 */
interface CredentialStore {

	/**
	 * The credentials; null when the site has not registered.
	 */
	public function credentials(): ?Credentials;

	/**
	 * Keeps new credentials in place of any earlier ones.
	 *
	 * @param Credentials $credentials What the gateway issued.
	 */
	public function save( Credentials $credentials ): void;

	/**
	 * Drops the credentials.
	 */
	public function forget(): void;
}
