<?php
/**
 * WpdbRateLogStore.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\RateLog;

use Tellship\AuspostRates\Quoting\Outcome;

/**
 * The rate log in the site's database. Thin: the SQL and the mapping of an entry to a row.
 */
final class WpdbRateLogStore implements RateLogStore, RateLogReader {

	/**
	 * The table's name on this site.
	 *
	 * @var string
	 */
	private readonly string $table;

	/**
	 * A store.
	 *
	 * @param \wpdb $db WordPress's database object.
	 */
	public function __construct( private readonly \wpdb $db ) {
		$this->table = RateLogSchema::table_name( $db->prefix );
	}

	/**
	 * Adds an entry.
	 *
	 * @param RateLogEntry $entry The entry.
	 * @throws \RuntimeException When the insert failed.
	 */
	public function add( RateLogEntry $entry ): void {
		$row = array(
			'created_at'           => $entry->created_at,
			'source'               => $entry->source->value,
			'postcode'             => substr( $entry->postcode, 0, RateLogSchema::POSTCODE_MAX ),
			'weight_kg'            => $entry->weight_kg,
			'item_count'           => $entry->item_count,
			'lines_without_weight' => $entry->lines_without_weight,
			'outcome'              => $entry->outcome->value,
			'took_ms'              => $entry->took_ms,
			'rates'                => wp_json_encode( $entry->rates ),
			'not_shown'            => wp_json_encode( $entry->not_shown ),
		);
		// What the entry lacks is left out, not passed as null, so the column's own NULL default is what is stored.
		foreach ( array( 'order_value_ore', 'reason', 'quote_ref', 'from_postcode', 'price_list', 'country' ) as $optional ) {
			if ( null !== $entry->$optional ) {
				$row[ $optional ] = $entry->$optional;
			}
		}
		if ( null !== $entry->dimensions_cm ) {
			$row['length_cm'] = $entry->dimensions_cm['length'];
			$row['width_cm']  = $entry->dimensions_cm['width'];
			$row['height_cm'] = $entry->dimensions_cm['height'];
		}
		if ( array() !== $entry->packed ) {
			$row['packed'] = wp_json_encode( $entry->packed );
		}
		if ( null !== $entry->from_postcode ) {
			$row['from_postcode'] = substr( $entry->from_postcode, 0, RateLogSchema::POSTCODE_MAX );
		}
		if ( null === $entry->took_ms ) {
			unset( $row['took_ms'] );
		}

		// wpdb prints its errors on the page when WP_DEBUG_DISPLAY is on, which would corrupt a checkout response; the failure is thrown instead.
		$printed = $this->db->suppress_errors( true );
		try {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- The plugin's own table; there is no WordPress API over it.
			if ( false === $this->db->insert( $this->table, $row ) ) {
				throw new \RuntimeException( 'rate log insert failed: ' . $this->db->last_error );
			}
		} finally {
			$this->db->suppress_errors( $printed );
		}
	}

	/**
	 * Drops every entry older than a moment.
	 *
	 * @param int $created_before Unix seconds; entries created before it go.
	 * @throws \RuntimeException When the delete failed.
	 */
	public function prune_before( int $created_before ): void {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The plugin's own table, and a delete has nothing to cache.
		if ( false === $this->db->query( $this->db->prepare( 'DELETE FROM %i WHERE created_at < %d', $this->table, $created_before ) ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw new \RuntimeException( 'rate log prune failed: ' . $this->db->last_error );
		}
	}

	/**
	 * The newest entries of a group, newest first.
	 *
	 * @param RateLogFilter $filter          The group.
	 * @param int           $created_since   Unix seconds; older entries are left out.
	 * @param string        $postcode_prefix Only postcodes starting with this; '' for all.
	 * @param int           $limit           How many at most.
	 * @param int           $offset          How many to skip.
	 * @return RateLogEntry[]
	 * @throws \RuntimeException When the read failed.
	 */
	public function newest( RateLogFilter $filter, int $created_since, string $postcode_prefix, int $limit, int $offset ): array {
		// The group's condition is one of five fixed texts with nothing of the caller's in it.
		$group = match ( $filter ) {
			RateLogFilter::All      => '1 = 1',
			RateLogFilter::Test     => "source = 'test'",
			RateLogFilter::Fallback => "source = 'checkout' AND outcome = 'FALLBACK'",
			RateLogFilter::NoRate   => "source = 'checkout' AND outcome = 'NONE'",
			RateLogFilter::Auspost => "source = 'checkout' AND outcome IN ('PRICED', 'FREE')",
		};
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The plugin's own table, read fresh; $group is fixed text (above).
		$rows = $this->db->get_results(
			$this->db->prepare(
				"SELECT * FROM %i WHERE created_at >= %d AND postcode LIKE %s AND $group ORDER BY id DESC LIMIT %d OFFSET %d",
				$this->table,
				$created_since,
				$this->db->esc_like( $postcode_prefix ) . '%',
				$limit,
				$offset
			),
			ARRAY_A
		);
		// phpcs:enable
		if ( null === $rows ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw new \RuntimeException( 'rate log read failed: ' . $this->db->last_error );
		}
		return array_map( self::entry( ... ), $rows );
	}

	/**
	 * How many entries each group holds.
	 *
	 * @param int    $created_since   Unix seconds; older entries are left out.
	 * @param string $postcode_prefix Only postcodes starting with this; '' for all.
	 * @return array<string, int> Keyed by RateLogFilter value, every group present.
	 * @throws \RuntimeException When the read failed.
	 */
	public function counts( int $created_since, string $postcode_prefix ): array {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- The plugin's own table, read fresh.
		$rows = $this->db->get_results(
			$this->db->prepare(
				'SELECT source, outcome, COUNT(*) AS entries FROM %i WHERE created_at >= %d AND postcode LIKE %s GROUP BY source, outcome',
				$this->table,
				$created_since,
				$this->db->esc_like( $postcode_prefix ) . '%'
			),
			ARRAY_A
		);
		if ( null === $rows ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw new \RuntimeException( 'rate log count failed: ' . $this->db->last_error );
		}
		$counts = array_fill_keys( array_map( static fn( RateLogFilter $filter ) => $filter->value, RateLogFilter::cases() ), 0 );
		foreach ( $rows as $row ) {
			$counts[ RateLogFilter::of( $row['source'], $row['outcome'] )->value ] += (int) $row['entries'];
			$counts[ RateLogFilter::All->value ]                                   += (int) $row['entries'];
		}
		return $counts;
	}

	/**
	 * The edition of Australia Post's price list that priced the newest quote Australia Post priced; null when it has priced none.
	 *
	 * @throws \RuntimeException When the read failed.
	 */
	public function latest_price_list(): ?string {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- The plugin's own table, read fresh.
		$rows = $this->db->get_results( $this->db->prepare( 'SELECT price_list FROM %i WHERE price_list IS NOT NULL ORDER BY id DESC LIMIT 1', $this->table ), ARRAY_A );
		if ( null === $rows ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw new \RuntimeException( 'rate log read failed: ' . $this->db->last_error );
		}
		return $rows[0]['price_list'] ?? null;
	}

	/**
	 * The entry in a row. wpdb answers every column as text or null.
	 *
	 * @param array<string, string|null> $row The row.
	 * @throws \RuntimeException When the row holds something this version cannot read.
	 */
	private static function entry( array $row ): RateLogEntry {
		$source  = RateSource::tryFrom( (string) $row['source'] );
		$outcome = \Tellship\AuspostRates\Quoting\Outcome::tryFrom( (string) $row['outcome'] );
		$rates   = json_decode( (string) $row['rates'], true );
		$hidden  = json_decode( (string) $row['not_shown'], true );
		if ( null === $source || null === $outcome || ! is_array( $rates ) || ! is_array( $hidden ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw new \RuntimeException( "rate log entry {$row['id']} cannot be read" );
		}
		return new RateLogEntry(
			(int) $row['created_at'],
			$source,
			(string) $row['postcode'],
			(float) $row['weight_kg'],
			(int) $row['item_count'],
			(int) $row['lines_without_weight'],
			null === $row['order_value_ore'] ? null : (int) $row['order_value_ore'],
			$outcome,
			$row['reason'],
			$row['quote_ref'],
			null === $row['took_ms'] ? null : (int) $row['took_ms'],
			$rates,
			$hidden,
			(int) $row['id'],
			$row['from_postcode'],
			$row['price_list'],
			null === $row['length_cm'] || null === $row['width_cm'] || null === $row['height_cm'] ? null : array(
				'length' => (float) $row['length_cm'],
				'width'  => (float) $row['width_cm'],
				'height' => (float) $row['height_cm'],
			),
			self::packed( $row['packed'] ?? null ),
			// A row written before the column existed has none.
			is_string( $row['country'] ?? null ) ? $row['country'] : null
		);
	}

	/**
	 * The packed parcels in a row; none for a row written before the column existed, or holding something that is not a list.
	 *
	 * @param string|null $stored The column.
	 * @return array<int, array<string, mixed>>
	 */
	private static function packed( ?string $stored ): array {
		$packed = null === $stored ? null : json_decode( $stored, true );
		return is_array( $packed ) && array_is_list( $packed ) ? $packed : array();
	}
}
