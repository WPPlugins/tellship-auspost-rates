<?php
/**
 * DiagnosticsController.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Admin;

use Tellship\AuspostRates\Diagnostics\Check;
use Tellship\AuspostRates\Diagnostics\HealthCheck;
use Tellship\AuspostRates\Diagnostics\LoggingSettings;
use Tellship\AuspostRates\Diagnostics\RecentLogLines;
use Tellship\AuspostRates\RateLog\RateLogEntry;
use Tellship\AuspostRates\RateLog\RateLogFilter;
use Tellship\AuspostRates\RateLog\RateLogReader;
use Tellship\AuspostRates\Settings\RememberedSettings;

/**
 * The Diagnostics screen's routes.
 */
final class DiagnosticsController {

	private const SUPPORT_FILE_QUOTES = 50;

	/**
	 * The time in unix seconds.
	 *
	 * @var \Closure(): int
	 */
	private readonly \Closure $now;

	/**
	 * A controller.
	 *
	 * @param HealthCheck        $health     The health check.
	 * @param LoggingSettings    $logging    How much is logged and for how long.
	 * @param RecentLogLines     $log_lines  The last lines the plugin logged.
	 * @param RememberedSettings $remembered The store's settings as last read.
	 * @param RateLogReader      $log        The rate log.
	 * @param callable(): int    $now        The time in unix seconds.
	 */
	public function __construct(
		private readonly HealthCheck $health,
		private readonly LoggingSettings $logging,
		private readonly RecentLogLines $log_lines,
		private readonly RememberedSettings $remembered,
		private readonly RateLogReader $log,
		callable $now,
	) {
		$this->now = $now( ... );
	}

	/**
	 * Runs the health check. It makes one test quote.
	 */
	public function health(): RestAnswer {
		return new RestAnswer( 200, $this->health_now() );
	}

	/**
	 * The logging settings.
	 */
	public function logging(): RestAnswer {
		return new RestAnswer( 200, $this->logging->to_array( ( $this->now )() ) );
	}

	/**
	 * Saves the logging settings.
	 *
	 * @param mixed $body The request's decoded JSON body: level and keepDays.
	 */
	public function save_logging( mixed $body ): RestAnswer {
		$body     = is_array( $body ) ? $body : array();
		$problems = $this->logging->save( $body['level'] ?? null, $body['keepDays'] ?? null, ( $this->now )() );
		if ( array() !== $problems ) {
			return RestAnswer::refusal( 400, 'INVALID_LOGGING', 'The logging settings were not saved', array( 'problems' => $problems ) );
		}
		return $this->logging();
	}

	/**
	 * The last lines the plugin logged, newest first.
	 */
	public function log_lines(): RestAnswer {
		return new RestAnswer( 200, array( 'lines' => $this->log_lines->newest_first() ) );
	}

	/**
	 * One file for support: the settings, a fresh health check, the versions (in the check of that name), the last 50 quotes and the last
	 * log lines. It holds postcodes, weights and prices; the store's gateway secret is not in it.
	 */
	public function support_file(): RestAnswer {
		try {
			$quotes = $this->log->newest( RateLogFilter::All, 0, '', self::SUPPORT_FILE_QUOTES, 0 );
		} catch ( \RuntimeException $unreadable ) {
			return RestAnswer::refusal( 500, 'RATE_LOG_UNREADABLE', $unreadable->getMessage() );
		}
		return new RestAnswer(
			200,
			array(
				'generatedAt' => ( $this->now )(),
				'health'      => $this->health_now(),
				'settings'    => $this->remembered->last_answer()['settings'] ?? null,
				'logging'     => $this->logging->to_array( ( $this->now )() ),
				'quotes'      => array_map( static fn( RateLogEntry $entry ) => $entry->to_array(), $quotes ),
				'logLines'    => $this->log_lines->newest_first(),
			)
		);
	}

	/**
	 * A health check run now.
	 *
	 * @return array{ranAt: int, checks: array<int, array<string, mixed>>}
	 */
	private function health_now(): array {
		return array(
			'ranAt'  => ( $this->now )(),
			'checks' => array_map( static fn( Check $check ) => $check->to_array(), $this->health->run() ),
		);
	}
}
