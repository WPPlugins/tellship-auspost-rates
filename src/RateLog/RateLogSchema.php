<?php
/**
 * RateLogSchema.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\RateLog;

/**
 * The rate log's table: its name and its CREATE TABLE statement, in the layout dbDelta reads.
 */
final class RateLogSchema {

	/**
	 * Raise it when the statement below changes: a site with an older stored version then runs dbDelta again.
	 */
	public const VERSION = '5';

	public const VERSION_OPTION = 'tellship_auspost_rates_rate_log_version';

	public const POSTCODE_MAX = 16;

	public const COLUMNS = array( 'id', 'created_at', 'source', 'postcode', 'weight_kg', 'item_count', 'lines_without_weight', 'order_value_ore', 'outcome', 'reason', 'quote_ref', 'took_ms', 'rates', 'not_shown', 'from_postcode', 'price_list', 'length_cm', 'width_cm', 'height_cm', 'packed', 'country' );

	private const TABLE = 'tellship_auspost_rate_log';

	/**
	 * A schema for one site.
	 *
	 * @param string $prefix          The site's table prefix.
	 * @param string $charset_collate The site's charset and collation clause.
	 */
	public function __construct(
		private readonly string $prefix,
		private readonly string $charset_collate,
	) {}

	/**
	 * The table's name on a site.
	 *
	 * @param string $prefix The site's table prefix.
	 */
	public static function table_name( string $prefix ): string {
		return $prefix . self::TABLE;
	}

	/**
	 * The statement. dbDelta wants: no semicolon, one field per line, two spaces after PRIMARY KEY, a named KEY line for each index.
	 * created_at is unix seconds, so no time zone is involved in what is stored; it is indexed because the log is read and pruned by age.
	 */
	public function create_sql(): string {
		$table    = self::table_name( $this->prefix );
		$postcode = self::POSTCODE_MAX;

		return "CREATE TABLE $table (\n"
			. "  id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,\n"
			. "  created_at BIGINT(20) UNSIGNED NOT NULL,\n"
			. "  source VARCHAR(8) NOT NULL,\n"
			. "  postcode VARCHAR($postcode) NOT NULL,\n"
			. "  weight_kg DECIMAL(10,3) NOT NULL,\n"
			. "  item_count INT(10) UNSIGNED NOT NULL,\n"
			. "  lines_without_weight INT(10) UNSIGNED NOT NULL,\n"
			. "  order_value_ore BIGINT(20) UNSIGNED NULL,\n"
			. "  outcome VARCHAR(8) NOT NULL,\n"
			. "  reason VARCHAR(64) NULL,\n"
			. "  quote_ref VARCHAR(32) NULL,\n"
			. "  took_ms INT(10) UNSIGNED NULL,\n"
			. "  rates TEXT NOT NULL,\n"
			. "  not_shown TEXT NOT NULL,\n"
			. "  from_postcode VARCHAR($postcode) NULL,\n"
			. "  price_list VARCHAR(32) NULL,\n"
			. "  length_cm DECIMAL(10,2) NULL,\n"
			. "  width_cm DECIMAL(10,2) NULL,\n"
			. "  height_cm DECIMAL(10,2) NULL,\n"
			. "  packed TEXT NULL,\n"
			. "  country VARCHAR(2) NULL,\n"
			. "  PRIMARY KEY  (id),\n"
			. "  KEY created_at (created_at)\n"
			. ") {$this->charset_collate}";
	}
}
