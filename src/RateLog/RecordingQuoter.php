<?php
/**
 * RecordingQuoter.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\RateLog;

use Tellship\AuspostRates\Quoting\Cart;
use Tellship\AuspostRates\Quoting\CartQuoter;
use Tellship\AuspostRates\Quoting\NotShown;
use Tellship\AuspostRates\Quoting\Quote;
use Tellship\AuspostRates\Quoting\Rate;

/**
 * Prices a cart and writes the quote to the rate log. A log that cannot be written is reported and never costs the shopper the quote.
 */
final class RecordingQuoter implements CartQuoter {

	private const SECONDS_PER_DAY = 86400;

	/**
	 * The time in unix seconds, with fractions.
	 *
	 * @var \Closure(): float
	 */
	private readonly \Closure $now;

	/**
	 * Takes a problem for the diagnostic log.
	 *
	 * @var \Closure(string): void
	 */
	private readonly \Closure $report;

	/**
	 * A recording quoter.
	 *
	 * @param CartQuoter             $quoter    What prices the cart.
	 * @param RateLogStore           $store     Where the log is written.
	 * @param RateSource             $source    Who is asking through this quoter.
	 * @param int                    $keep_days How many days of log to keep.
	 * @param callable(): float      $now       The time in unix seconds, with fractions.
	 * @param callable(string): void $report    Takes a problem for the diagnostic log.
	 */
	public function __construct(
		private readonly CartQuoter $quoter,
		private readonly RateLogStore $store,
		private readonly RateSource $source,
		private readonly int $keep_days,
		callable $now,
		callable $report,
	) {
		$this->now    = $now( ... );
		$this->report = $report( ... );
	}

	/**
	 * The quote for a cart.
	 *
	 * @param Cart $cart The cart.
	 */
	public function quote( Cart $cart ): Quote {
		$started = ( $this->now )();
		$quote   = $this->quoter->quote( $cart );
		$took_ms = (int) round( ( ( $this->now )() - $started ) * 1000 );
		try {
			$this->store->add( $this->entry( (int) $started, $cart, $quote, $took_ms ) );
			$this->store->prune_before( (int) $started - $this->keep_days * self::SECONDS_PER_DAY );
		} catch ( \Throwable $problem ) {
			( $this->report )( 'The rate log could not be written: ' . $problem->getMessage() );
		}
		return $quote;
	}

	/**
	 * The log entry for a quote.
	 *
	 * @param int   $created_at When the quote was asked for.
	 * @param Cart  $cart       The cart.
	 * @param Quote $quote      The quote.
	 * @param int   $took_ms    How long it took.
	 */
	private function entry( int $created_at, Cart $cart, Quote $quote, int $took_ms ): RateLogEntry {
		return new RateLogEntry(
			$created_at,
			$this->source,
			$cart->destination_postcode,
			$cart->weight_kg,
			$cart->item_count,
			$cart->lines_without_weight,
			$cart->order_value_ore,
			$quote->outcome,
			$quote->reason,
			$quote->quote_ref,
			$took_ms,
			array_map( static fn( Rate $rate ) => $rate->to_array(), $quote->rates ),
			array_map( static fn( NotShown $entry ) => $entry->to_array(), $quote->not_shown ),
			from_postcode: $quote->from_postcode,
			price_list: $quote->price_list,
			dimensions_cm: $cart->dimensions_cm,
			packed: $quote->packed,
			country: $cart->destination_country
		);
	}
}
