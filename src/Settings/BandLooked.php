<?php
/**
 * BandLooked.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Settings;

/**
 * Whether the merchant has looked at the store's savings band. A new store is on Band 0, which is a valid answer and also what a
 * store that never looked is on, so the setting itself cannot tell. Saving the Services screen once counts as having looked.
 */
final class BandLooked {

	public const OPTION = 'tellship_auspost_rates_band_looked';

	/**
	 * Whether the Services screen has been saved on this site.
	 */
	public function looked(): bool {
		return 'yes' === get_option( self::OPTION );
	}

	/**
	 * Records that it has.
	 */
	public function mark(): void {
		if ( ! $this->looked() ) {
			update_option( self::OPTION, 'yes', false );
		}
	}
}
