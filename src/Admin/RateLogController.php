<?php
/**
 * RateLogController.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Admin;

use Tellship\AuspostRates\RateLog\RateLogEntry;
use Tellship\AuspostRates\RateLog\RateLogFilter;
use Tellship\AuspostRates\RateLog\RateLogReader;

/**
 * The Rate log screen's route.
 */
final class RateLogController {

	public const PER_PAGE = 20;

	private const SECONDS_PER_DAY = 86400;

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
	 * @param RateLogReader   $log         The rate log.
	 * @param callable(): int $now         The time in unix seconds.
	 * @param callable(): int $today_began When today began on the site's clock, in unix seconds.
	 */
	public function __construct(
		private readonly RateLogReader $log,
		callable $now,
		callable $today_began,
	) {
		$this->now         = $now( ... );
		$this->today_began = $today_began( ... );
	}

	/**
	 * One page of the log, with the count of every group for the same period and postcode.
	 *
	 * @param array<string, mixed> $query The query: filter (all, auspost, fallback, none, test), period (today, 7d, 30d), postcode, page. Anything missing or unknown takes the screen's default.
	 */
	public function page( array $query ): RestAnswer {
		$filter = RateLogFilter::tryFrom( (string) ( $query['filter'] ?? '' ) ) ?? RateLogFilter::All;
		$period = (string) ( $query['period'] ?? '' );
		$since  = match ( $period ) {
			'today' => ( $this->today_began )(),
			'30d'   => ( $this->now )() - 30 * self::SECONDS_PER_DAY,
			default => ( $this->now )() - 7 * self::SECONDS_PER_DAY,
		};
		$postcode = trim( (string) ( $query['postcode'] ?? '' ) );
		$page     = max( 1, (int) ( $query['page'] ?? 1 ) );
		try {
			$counts  = $this->log->counts( $since, $postcode );
			$entries = $this->log->newest( $filter, $since, $postcode, self::PER_PAGE, ( $page - 1 ) * self::PER_PAGE );
		} catch ( \RuntimeException $problem ) {
			return RestAnswer::refusal( 500, 'RATE_LOG_UNREADABLE', $problem->getMessage() );
		}
		return new RestAnswer(
			200,
			array(
				'entries' => array_map( static fn( RateLogEntry $entry ) => $entry->to_array(), $entries ),
				'counts'  => $counts,
				'filter'  => $filter->value,
				'period'  => in_array( $period, array( 'today', '30d' ), true ) ? $period : '7d',
				'page'    => $page,
				'perPage' => self::PER_PAGE,
				'total'   => $counts[ $filter->value ],
			)
		);
	}
}
