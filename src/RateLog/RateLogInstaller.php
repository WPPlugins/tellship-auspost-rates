<?php
/**
 * RateLogInstaller.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\RateLog;

/**
 * Creates or updates the rate log's table when the site's is not the current version.
 */
final class RateLogInstaller {

	/**
	 * Runs a CREATE TABLE statement through dbDelta.
	 *
	 * @var \Closure(string): void
	 */
	private readonly \Closure $db_delta;

	/**
	 * Whether the site's database has the table.
	 *
	 * @var \Closure(): bool
	 */
	private readonly \Closure $table_exists;

	/**
	 * An installer.
	 *
	 * @param RateLogSchema          $schema   The table.
	 * @param callable(string): void $db_delta     Runs a CREATE TABLE statement through dbDelta, which also adds a missing column or index to an existing table.
	 * @param callable(): bool       $table_exists Whether the site's database has the table.
	 */
	public function __construct(
		private readonly RateLogSchema $schema,
		callable $db_delta,
		callable $table_exists,
	) {
		$this->db_delta     = $db_delta( ... );
		$this->table_exists = $table_exists( ... );
	}

	/**
	 * Brings the table to the current version. Cheap when it already is: one autoloaded option is read.
	 */
	public function ensure(): void {
		if ( RateLogSchema::VERSION === get_option( RateLogSchema::VERSION_OPTION ) ) {
			return;
		}
		( $this->db_delta )( $this->schema->create_sql() );
		// dbDelta does not say whether it worked. A table that is not there is not noted, so the next request tries again.
		if ( ! ( $this->table_exists )() ) {
			return;
		}
		update_option( RateLogSchema::VERSION_OPTION, RateLogSchema::VERSION );
	}
}
