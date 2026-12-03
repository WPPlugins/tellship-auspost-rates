<?php
/**
 * LoggingSettings.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Diagnostics;

/**
 * How much the plugin writes to WooCommerce's log and how long the rate log is kept. These are this site's own, so they live in an option, not at the gateway.
 */
final class LoggingSettings {

	public const OPTION = 'tellship_auspost_rates_logging';

	public const ERRORS     = 'errors';
	public const PROBLEMS   = 'problems';
	public const EVERYTHING = 'everything';

	public const DEFAULT_KEEP_DAYS = 30;
	public const MAX_KEEP_DAYS     = 365;

	private const EVERYTHING_LASTS_SECONDS = 86400;

	/**
	 * What is recorded now. "Everything" holds each request in full, so it switches itself back to problems a day after it was chosen.
	 *
	 * @param int $now The time in unix seconds.
	 */
	public function level( int $now ): string {
		$stored = $this->stored();
		if ( self::EVERYTHING === $stored['level'] && $now >= $stored['everythingUntil'] ) {
			return self::PROBLEMS;
		}
		return $stored['level'];
	}

	/**
	 * How many days of rate log to keep.
	 */
	public function keep_days(): int {
		return $this->stored()['keepDays'];
	}

	/**
	 * Saves both.
	 *
	 * @param mixed $level     errors, problems or everything.
	 * @param mixed $keep_days A whole number of days from 1 to 365.
	 * @param int   $now       The time in unix seconds.
	 * @return string[] The problems; empty when saved.
	 */
	public function save( mixed $level, mixed $keep_days, int $now ): array {
		$problems = array();
		if ( ! in_array( $level, array( self::ERRORS, self::PROBLEMS, self::EVERYTHING ), true ) ) {
			$problems[] = 'level: must be one of errors, problems, everything';
		}
		if ( ! is_int( $keep_days ) || $keep_days < 1 || $keep_days > self::MAX_KEEP_DAYS ) {
			$problems[] = 'keepDays: must be a whole number from 1 to ' . self::MAX_KEEP_DAYS;
		}
		if ( array() === $problems ) {
			update_option(
				self::OPTION,
				array(
					'level'           => $level,
					'keepDays'        => $keep_days,
					'everythingUntil' => self::EVERYTHING === $level ? $now + self::EVERYTHING_LASTS_SECONDS : 0,
				),
				false
			);
		}
		return $problems;
	}

	/**
	 * The settings for the admin app.
	 *
	 * @param int $now The time in unix seconds.
	 * @return array{level: string, keepDays: int, everythingUntil: int|null}
	 */
	public function to_array( int $now ): array {
		$level = $this->level( $now );
		return array(
			'level'           => $level,
			'keepDays'        => $this->keep_days(),
			'everythingUntil' => self::EVERYTHING === $level ? $this->stored()['everythingUntil'] : null,
		);
	}

	/**
	 * What the option holds, with the defaults for whatever it lacks.
	 *
	 * @return array{level: string, keepDays: int, everythingUntil: int}
	 */
	private function stored(): array {
		$option = get_option( self::OPTION );
		$option = is_array( $option ) ? $option : array();
		$level  = $option['level'] ?? null;
		$keep   = $option['keepDays'] ?? null;
		$until  = $option['everythingUntil'] ?? null;
		return array(
			'level'           => in_array( $level, array( self::ERRORS, self::PROBLEMS, self::EVERYTHING ), true ) ? $level : self::PROBLEMS,
			'keepDays'        => is_int( $keep ) && $keep >= 1 && $keep <= self::MAX_KEEP_DAYS ? $keep : self::DEFAULT_KEEP_DAYS,
			'everythingUntil' => is_int( $until ) ? $until : 0,
		);
	}
}
