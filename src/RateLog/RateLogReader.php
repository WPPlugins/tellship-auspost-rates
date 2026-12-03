<?php
/**
 * RateLogReader.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\RateLog;

/**
 * Where the rate log is read from.
 */
interface RateLogReader {

	/**
	 * The newest entries of a group, newest first.
	 *
	 * @param RateLogFilter $filter          The group.
	 * @param int           $created_since   Unix seconds; older entries are left out.
	 * @param string        $postcode_prefix Only postcodes starting with this; '' for all.
	 * @param int           $limit           How many at most.
	 * @param int           $offset          How many to skip.
	 * @return RateLogEntry[]
	 * @throws \RuntimeException When the log could not be read.
	 */
	public function newest( RateLogFilter $filter, int $created_since, string $postcode_prefix, int $limit, int $offset ): array;

	/**
	 * How many entries each group holds.
	 *
	 * @param int    $created_since   Unix seconds; older entries are left out.
	 * @param string $postcode_prefix Only postcodes starting with this; '' for all.
	 * @return array<string, int> Keyed by RateLogFilter value, every group present.
	 * @throws \RuntimeException When the log could not be read.
	 */
	public function counts( int $created_since, string $postcode_prefix ): array;

	/**
	 * The edition of Australia Post's price list that priced the newest quote Australia Post priced; null when it has priced none.
	 *
	 * @throws \RuntimeException When the log could not be read.
	 */
	public function latest_price_list(): ?string;
}
