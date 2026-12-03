<?php
/**
 * What deleting the plugin removes from the site.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates;

use Tellship\AuspostRates\Diagnostics\LoggingSettings;
use Tellship\AuspostRates\Diagnostics\RecentLogLines;
use Tellship\AuspostRates\Gateway\OptionConsent;
use Tellship\AuspostRates\Gateway\OptionCredentialStore;
use Tellship\AuspostRates\Licence\OptionLicenceKeyStore;
use Tellship\AuspostRates\Packaging\OptionPackagingStore;
use Tellship\AuspostRates\RateLog\RateLogSchema;
use Tellship\AuspostRates\Settings\BandLooked;
use Tellship\AuspostRates\Settings\RememberedSettings;

/**
 * Everything the plugin keeps on a site: its options, its two short-lived counts and the rate log's table. Deleting the plugin
 * removes all of it (uninstall.php). The store's registration and settings at TellShip's rate service are not on the site and
 * are not touched from here.
 */
final class Uninstaller {

	/**
	 * Every option the plugin writes. A test fails when a class gains an option that is not listed here.
	 */
	public const OPTIONS = array(
		OptionCredentialStore::OPTION,
		OptionConsent::OPTION,
		OptionLicenceKeyStore::OPTION,
		RememberedSettings::OPTION,
		OptionPackagingStore::OPTION,
		LoggingSettings::OPTION,
		RecentLogLines::OPTION,
		RateLogSchema::VERSION_OPTION,
		BandLooked::OPTION,
	);

	/**
	 * The transients the diagnostics keep for an hour: how many products have no weight, and how many no size.
	 */
	public const TRANSIENTS = array(
		'tellship_auspost_rates_unweighed',
		'tellship_auspost_rates_unsized',
	);

	/**
	 * Removes the options, the transients and the table.
	 *
	 * @param callable(string): mixed $delete_option    Deletes one option, as delete_option() does.
	 * @param callable(string): mixed $delete_transient Deletes one transient, as delete_transient() does.
	 * @param callable(string): mixed $drop_table       Drops the table of the given name when it exists.
	 * @param string                  $table_prefix     The site's table prefix.
	 */
	public static function run( callable $delete_option, callable $delete_transient, callable $drop_table, string $table_prefix ): void {
		foreach ( self::OPTIONS as $option ) {
			$delete_option( $option );
		}
		foreach ( self::TRANSIENTS as $transient ) {
			$delete_transient( $transient );
		}
		$drop_table( RateLogSchema::table_name( $table_prefix ) );
	}
}
