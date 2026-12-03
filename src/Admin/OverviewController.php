<?php
/**
 * OverviewController.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Admin;

use Tellship\AuspostRates\Diagnostics\Check;
use Tellship\AuspostRates\Diagnostics\SetupChecks;
use Tellship\AuspostRates\Diagnostics\StoreFacts;
use Tellship\AuspostRates\Gateway\CredentialStore;
use Tellship\AuspostRates\Gateway\GatewayFailure;
use Tellship\AuspostRates\RateLog\RateLogFilter;
use Tellship\AuspostRates\RateLog\RateLogReader;
use Tellship\AuspostRates\Settings\RememberedSettings;
use Tellship\AuspostRates\Settings\SettingsService;
use Tellship\AuspostRates\Settings\ShipFromCountry;

/**
 * The Overview screen's route: today's figures, the setup list, the last problem, and which price list, store and gateway are in play.
 */
final class OverviewController {

	private const PROBLEMS_FROM_THE_LAST_SECONDS = 30 * 86400;

	/**
	 * The time in unix seconds.
	 *
	 * @var \Closure(): int
	 */
	private readonly \Closure $now;

	/**
	 * When today began on the site's clock, in unix seconds.
	 *
	 * @var \Closure(): int
	 */
	private readonly \Closure $today_began;

	/**
	 * A controller.
	 *
	 * @param SettingsService    $settings    The store's settings at the gateway.
	 * @param RememberedSettings $remembered  The settings as last read, for when the gateway cannot be asked.
	 * @param RateLogReader      $log         The rate log.
	 * @param SetupChecks        $setup       The setup checks.
	 * @param StoreFacts         $store       The store.
	 * @param CredentialStore    $credentials Where the site keeps its gateway credentials; only the store id is read.
	 * @param string             $gateway_url The gateway this site asks.
	 * @param callable(): int    $now         The time in unix seconds.
	 * @param callable(): int    $today_began When today began on the site's clock, in unix seconds.
	 */
	public function __construct(
		private readonly SettingsService $settings,
		private readonly RememberedSettings $remembered,
		private readonly RateLogReader $log,
		private readonly SetupChecks $setup,
		private readonly StoreFacts $store,
		private readonly CredentialStore $credentials,
		private readonly string $gateway_url,
		callable $now,
		callable $today_began,
	) {
		$this->now         = $now( ... );
		$this->today_began = $today_began( ... );
	}

	/**
	 * Everything the Overview draws.
	 */
	public function overview(): RestAnswer {
		$gateway_problem = null;
		try {
			$answer = $this->settings->read();
		} catch ( GatewayFailure $failure ) {
			$gateway_problem = $failure->reason;
			$answer          = $this->remembered->last_answer();
		}
		$settings = is_array( $answer['settings'] ?? null ) ? $answer['settings'] : null;
		$options  = is_array( $answer['options'] ?? null ) ? $answer['options'] : null;
		$checks   = $this->setup->run( $settings, $options );
		try {
			$today      = $this->log->counts( ( $this->today_began )(), '' );
			$since      = ( $this->now )() - self::PROBLEMS_FROM_THE_LAST_SECONDS;
			$latest     = $this->log->newest( RateLogFilter::All, $since, '', 1, 0 )[0] ?? null;
			$price_list = $this->log->latest_price_list();
			$problem    = $this->newer( $this->log->newest( RateLogFilter::Fallback, $since, '', 1, 0 )[0] ?? null, $this->log->newest( RateLogFilter::NoRate, $since, '', 1, 0 )[0] ?? null );
		} catch ( \RuntimeException $unreadable ) {
			return RestAnswer::refusal( 500, 'RATE_LOG_UNREADABLE', $unreadable->getMessage() );
		}
		$checkout = $today[ RateLogFilter::All->value ] - $today[ RateLogFilter::Test->value ];
		return new RestAnswer(
			200,
			array(
				'live'           => SetupChecks::live( $checks ),
				'country'        => ShipFromCountry::of( $settings, $options )->to_array(),
				'gatewayProblem' => $gateway_problem,
				'today'          => array(
					'quotes'           => $checkout,
					'pricedByAuspost'  => $today[ RateLogFilter::Auspost->value ],
					'fallbackOrNoRate' => $today[ RateLogFilter::Fallback->value ] + $today[ RateLogFilter::NoRate->value ],
				),
				'lastQuote'      => null === $latest ? null : array(
					'createdAt' => $latest->created_at,
					'tookMs'    => $latest->took_ms,
				),
				'lastProblem'    => $problem?->to_array(),
				'setup'          => array_map( static fn( Check $check ) => $check->to_array(), $checks ),
				'versions'       => $this->store->versions(),
				'priceList'      => $price_list,
				'storeId'        => $this->credentials->credentials()?->store_id,
				'gatewayUrl'     => $this->gateway_url,
			)
		);
	}

	/**
	 * The newer of two entries; null when there is neither.
	 *
	 * @param \Tellship\AuspostRates\RateLog\RateLogEntry|null $one   An entry.
	 * @param \Tellship\AuspostRates\RateLog\RateLogEntry|null $other Another.
	 */
	private function newer( $one, $other ) {
		if ( null === $one || null === $other ) {
			return $one ?? $other;
		}
		return $one->id > $other->id ? $one : $other;
	}
}
