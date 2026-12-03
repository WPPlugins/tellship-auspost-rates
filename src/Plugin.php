<?php
/**
 * Plugin.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates;

use Tellship\AuspostRates\Admin\ConnectionController;
use Tellship\AuspostRates\Admin\DiagnosticsController;
use Tellship\AuspostRates\Admin\LicenceController;
use Tellship\AuspostRates\Admin\OverviewController;
use Tellship\AuspostRates\Admin\PackagingController;
use Tellship\AuspostRates\Admin\ProductsController;
use Tellship\AuspostRates\Admin\RateLogController;
use Tellship\AuspostRates\Admin\RestRoutes;
use Tellship\AuspostRates\Admin\SettingsController;
use Tellship\AuspostRates\Admin\TestRatesController;
use Tellship\AuspostRates\Admin\WcProductFinder;
use Tellship\AuspostRates\Checkout\OnlyWhenConnected;
use Tellship\AuspostRates\Diagnostics\HealthCheck;
use Tellship\AuspostRates\Diagnostics\LoggingQuoter;
use Tellship\AuspostRates\Diagnostics\LoggingSettings;
use Tellship\AuspostRates\Diagnostics\RecentLogLines;
use Tellship\AuspostRates\Diagnostics\SetupChecks;
use Tellship\AuspostRates\Diagnostics\SetupReadiness;
use Tellship\AuspostRates\Diagnostics\WpStoreFacts;
use Tellship\AuspostRates\Gateway\GatewayClient;
use Tellship\AuspostRates\Gateway\GatewayQuoteSource;
use Tellship\AuspostRates\Gateway\OptionConsent;
use Tellship\AuspostRates\Gateway\OptionCredentialStore;
use Tellship\AuspostRates\Gateway\WpHttpTransport;
use Tellship\AuspostRates\Licence\OptionLicenceKeyStore;
use Tellship\AuspostRates\Packaging\OptionPackagingStore;
use Tellship\AuspostRates\Quoting\CartQuoter;
use Tellship\AuspostRates\Quoting\Quoter;
use Tellship\AuspostRates\RateLog\RateLogInstaller;
use Tellship\AuspostRates\RateLog\RateLogSchema;
use Tellship\AuspostRates\RateLog\RateSource;
use Tellship\AuspostRates\RateLog\RecordingQuoter;
use Tellship\AuspostRates\RateLog\WpdbRateLogStore;
use Tellship\AuspostRates\Settings\RememberedSettings;
use Tellship\AuspostRates\Settings\SettingsService;

/**
 * The one place the plugin's parts are wired to WordPress. It only runs inside WordPress, so no unit test covers it.
 */
final class Plugin {

	/**
	 * The gateway client as this site.
	 */
	public static function gateway(): GatewayClient {
		return new GatewayClient( new WpHttpTransport(), TELLSHIP_AUSPOST_RATES_GATEWAY_URL, new OptionCredentialStore(), new OptionLicenceKeyStore(), new OptionConsent() );
	}

	public const LOG_SOURCE = 'auspost-rates';

	/**
	 * What prices a cart and writes the quote to the rate log.
	 *
	 * @param RateSource $source Who is asking: checkout, or a test from the admin screen.
	 */
	public static function quoter( RateSource $source ): CartQuoter {
		global $wpdb;
		$logging    = new LoggingSettings();
		$remembered = new RememberedSettings();

		$recording = new RecordingQuoter(
			new LoggingQuoter(
				new Quoter( new GatewayQuoteSource( self::gateway() ), $remembered, new SetupReadiness( $remembered, self::store() ) ),
				$logging->level( time() ),
				self::log( ... )
			),
			new WpdbRateLogStore( $wpdb ),
			$source,
			$logging->keep_days(),
			static fn(): float => microtime( true ),
			self::report( ... )
		);
		// Outermost: a store whose owner has not connected it offers nothing, asks nobody and logs nothing.
		return new OnlyWhenConnected( $recording, new OptionConsent() );
	}

	/**
	 * The store's facts from WordPress and WooCommerce.
	 */
	public static function store(): WpStoreFacts {
		global $wpdb;
		return new WpStoreFacts( $wpdb, self::report( ... ) );
	}

	/**
	 * Registers the admin app's REST routes. For rest_api_init.
	 */
	public static function register_rest_routes(): void {
		global $wpdb;
		$log         = new WpdbRateLogStore( $wpdb );
		$store       = self::store();
		$setup       = new SetupChecks( $store );
		$remembered  = new RememberedSettings();
		$test_quoter = self::quoter( RateSource::Test );
		$now         = static fn(): int => time();
		// Midnight on the site's clock (Settings > General > Timezone), as a unix time.
		$today_began = static fn(): int => ( new \DateTimeImmutable( 'today', wp_timezone() ) )->getTimestamp();
		( new RestRoutes(
			new SettingsController( self::settings() ),
			new TestRatesController( $test_quoter, new OptionPackagingStore() ),
			new ProductsController( new WcProductFinder() ),
			new RateLogController( $log, $now, $today_began ),
			new OverviewController( self::settings(), $remembered, $log, $setup, $store, new OptionCredentialStore(), TELLSHIP_AUSPOST_RATES_GATEWAY_URL, $now, $today_began ),
			new LicenceController( self::gateway(), new OptionLicenceKeyStore(), $log, $now ),
			new PackagingController( self::gateway(), new OptionPackagingStore(), $store ),
			new DiagnosticsController( new HealthCheck( self::settings(), $test_quoter, $setup, $store ), new LoggingSettings(), new RecentLogLines(), $remembered, $log, $now ),
			new ConnectionController( self::gateway() )
		) )->register();
	}

	/**
	 * Brings the rate log's table to the current version.
	 */
	public static function ensure_rate_log_table(): void {
		global $wpdb;
		( new RateLogInstaller(
			new RateLogSchema( $wpdb->prefix, $wpdb->get_charset_collate() ),
			static function ( string $sql ): void {
				require_once ABSPATH . 'wp-admin/includes/upgrade.php';
				dbDelta( $sql );
			},
			static function () use ( $wpdb ): bool {
				$table = RateLogSchema::table_name( $wpdb->prefix );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Asked only when the table was just created or changed, never on an ordinary request.
				return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
			}
		) )->ensure();
	}

	/**
	 * Writes a line to WooCommerce's log (WooCommerce > Status > Logs, source auspost-rates) and keeps it for the Diagnostics screen.
	 *
	 * @param string $severity error, warning or info.
	 * @param string $line     The line.
	 */
	public static function log( string $severity, string $line ): void {
		wc_get_logger()->log( $severity, $line, array( 'source' => self::LOG_SOURCE ) );
		( new RecentLogLines() )->add( time(), $severity, $line );
	}

	/**
	 * Logs a problem.
	 *
	 * @param string $problem What went wrong.
	 */
	public static function report( string $problem ): void {
		self::log( 'error', $problem );
	}

	/**
	 * The store's settings at the gateway.
	 */
	public static function settings(): SettingsService {
		return new SettingsService( self::gateway(), new RememberedSettings(), self::store() );
	}
}
