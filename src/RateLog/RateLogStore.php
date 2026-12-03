<?php
/**
 * RateLogStore.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\RateLog;

/**
 * Where the rate log is written.
 */
interface RateLogStore {

	/**
	 * Adds an entry.
	 *
	 * @param RateLogEntry $entry The entry.
	 * @throws \RuntimeException When it could not be stored.
	 */
	public function add( RateLogEntry $entry ): void;

	/**
	 * Drops every entry older than a moment.
	 *
	 * @param int $created_before Unix seconds; entries created before it go.
	 * @throws \RuntimeException When the store could not be changed.
	 */
	public function prune_before( int $created_before ): void;
}
