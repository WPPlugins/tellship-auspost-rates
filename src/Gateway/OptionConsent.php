<?php
/**
 * OptionConsent.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Gateway;

/**
 * The owner's consent in a WordPress option. Autoloaded: every checkout asks, and must not cost a query to be told no.
 */
final class OptionConsent implements Consent {

	public const OPTION = 'tellship_auspost_rates_connected';

	/**
	 * Whether the owner has connected the store.
	 */
	public function given(): bool {
		return 'yes' === get_option( self::OPTION );
	}

	/**
	 * Records that they have.
	 */
	public function give(): void {
		update_option( self::OPTION, 'yes', true );
	}
}
