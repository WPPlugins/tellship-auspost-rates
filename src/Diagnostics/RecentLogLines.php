<?php
/**
 * RecentLogLines.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Diagnostics;

/**
 * The last lines the plugin wrote to WooCommerce's log, kept in an option so the Diagnostics screen can show them: WooCommerce's log can be
 * a file or a database table, and has no one way to be read back. Two requests that log at the same moment can lose one of the two lines
 * here; WooCommerce's log still has both.
 */
final class RecentLogLines {

	public const OPTION = 'tellship_auspost_rates_recent_log';

	public const KEPT = 50;

	/**
	 * Keeps a line, and drops the oldest once more than KEPT are held.
	 *
	 * @param int    $at       When, in unix seconds.
	 * @param string $severity error, warning or info.
	 * @param string $line     The line.
	 */
	public function add( int $at, string $severity, string $line ): void {
		$lines   = $this->oldest_first();
		$lines[] = array(
			'at'       => $at,
			'severity' => $severity,
			'line'     => $line,
		);
		update_option( self::OPTION, array_slice( $lines, -self::KEPT ), false );
	}

	/**
	 * The lines, newest first.
	 *
	 * @return array<int, array{at: int, severity: string, line: string}>
	 */
	public function newest_first(): array {
		return array_reverse( $this->oldest_first() );
	}

	/**
	 * The lines as stored.
	 *
	 * @return array<int, array{at: int, severity: string, line: string}>
	 */
	private function oldest_first(): array {
		$stored = get_option( self::OPTION );
		return is_array( $stored ) ? array_values( $stored ) : array();
	}
}
