<?php
/**
 * WpStoreFacts.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Diagnostics;

use Tellship\AuspostRates\Checkout\ShippingMethod;
use Tellship\AuspostRates\Settings\StoreAddress;

/**
 * The store's facts from WordPress and WooCommerce. It only runs inside WordPress, so no unit test covers it.
 */
final class WpStoreFacts implements StoreFacts, StoreAddress {

	/**
	 * The count never goes past this, so the query's work is bounded however large the catalogue is.
	 */
	public const WEIGHT_COUNT_CAP = 1000;

	private const WEIGHT_COUNT_TRANSIENT = 'tellship_auspost_rates_unweighed';
	private const SIZE_COUNT_TRANSIENT   = 'tellship_auspost_rates_unsized';

	/**
	 * Facts.
	 *
	 * @param \wpdb    $db     WordPress's database object.
	 * @param \Closure $report Takes a problem, a string, for the diagnostic log.
	 */
	public function __construct(
		private readonly \wpdb $db,
		private readonly \Closure $report,
	) {}

	/**
	 * The store's country as an ISO code.
	 */
	public function country(): string {
		return (string) WC()->countries->get_base_country();
	}

	/**
	 * The store's postcode as typed.
	 */
	public function postcode(): string {
		return (string) WC()->countries->get_base_postcode();
	}

	/**
	 * The store's currency code.
	 */
	public function currency(): string {
		return (string) get_woocommerce_currency();
	}

	/**
	 * The names of the shipping zones in which Australia Post Rates is switched on, the catch-all zone included.
	 *
	 * @return string[]
	 */
	public function zones_offering_the_method(): array {
		$zones = array();
		foreach ( \WC_Shipping_Zones::get_zones() as $zone ) {
			$zones[] = array( (string) $zone['zone_name'], $zone['shipping_methods'] );
		}
		// get_zones() leaves out zone 0, "locations not covered by your other zones".
		$rest    = new \WC_Shipping_Zone( 0 );
		$zones[] = array( (string) $rest->get_zone_name(), $rest->get_shipping_methods() );

		$offering = array();
		foreach ( $zones as [ $name, $methods ] ) {
			foreach ( $methods as $method ) {
				if ( ShippingMethod::ID === $method->id && 'yes' === $method->enabled ) {
					$offering[] = $name;
					break;
				}
			}
		}
		return $offering;
	}

	/**
	 * How many published products that need shipping have no weight, at most WEIGHT_COUNT_CAP, kept for an hour; null when the database could not say.
	 * The query is the AusPost plugin's (WeightlessProducts), which has run against real stores: simple products and variations, a variation
	 * weighing its own weight or else its parent's, virtual products and the variable, grouped and external parents left out.
	 */
	public function products_without_weight(): ?int {
		return $this->products_lacking( array( '_weight' ), self::WEIGHT_COUNT_TRANSIENT, 'a weight' );
	}

	/**
	 * How many of the same products lack a length, a width or a height, counted and kept the same way.
	 */
	public function products_without_size(): ?int {
		return $this->products_lacking( array( '_length', '_width', '_height' ), self::SIZE_COUNT_TRANSIENT, 'a size' );
	}

	/**
	 * How many published products that need shipping have no value above 0 in at least one of these fields, their own or else their parent's.
	 *
	 * @param string[] $meta_keys The fields, as WooCommerce's meta keys. Constants of this class, never from a request.
	 * @param string   $transient Where the count is kept for an hour.
	 * @param string   $what      What is missing, for the diagnostic log.
	 */
	private function products_lacking( array $meta_keys, string $transient, string $what ): ?int {
		$kept = get_transient( $transient );
		if ( false !== $kept ) {
			return (int) $kept;
		}
		$joins   = '';
		$lacking = array();
		foreach ( $meta_keys as $index => $key ) {
			$value     = "COALESCE(NULLIF(own$index.meta_value, ''), inherited$index.meta_value)";
			$joins    .= " LEFT JOIN {$this->db->postmeta} own$index ON own$index.post_id = p.ID AND own$index.meta_key = '$key'"
				. " LEFT JOIN {$this->db->postmeta} inherited$index ON inherited$index.post_id = parent.ID AND inherited$index.meta_key = '$key'";
			$lacking[] = "$value IS NULL OR $value = '' OR CAST($value AS DECIMAL(20,6)) <= 0";
		}
		$lacks = implode( ' OR ', $lacking );
		$cap   = self::WEIGHT_COUNT_CAP;
		// phpcs:disable WordPress.DB -- One bounded COUNT over WordPress's own tables, kept in a transient; nothing in it comes from a request.
		$count = $this->db->get_var(
			"SELECT COUNT(*) FROM (
				SELECT p.ID
				FROM {$this->db->posts} p
				LEFT JOIN {$this->db->posts} parent ON p.post_type = 'product_variation' AND parent.ID = p.post_parent
				$joins
				LEFT JOIN {$this->db->postmeta} virt ON virt.post_id = p.ID AND virt.meta_key = '_virtual'
				WHERE p.post_type IN ('product', 'product_variation')
				AND p.post_status = 'publish'
				AND (p.post_type = 'product' OR (parent.post_type = 'product' AND parent.post_status = 'publish'))
				AND (virt.meta_value IS NULL OR virt.meta_value <> 'yes')
				AND NOT EXISTS (
					SELECT 1 FROM {$this->db->term_relationships} tr
					JOIN {$this->db->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'product_type'
					JOIN {$this->db->terms} t ON t.term_id = tt.term_id AND t.slug IN ('variable', 'grouped', 'external')
					WHERE tr.object_id = p.ID
				)
				AND ($lacks)
				LIMIT $cap
			) AS lacking"
		);
		// phpcs:enable
		if ( null === $count ) {
			( $this->report )( "Products without $what could not be counted: " . $this->db->last_error );
			return null;
		}
		set_transient( $transient, (int) $count, HOUR_IN_SECONDS );
		return (int) $count;
	}

	/**
	 * The versions in play.
	 *
	 * @return array{plugin: string, php: string, WordPress: string, woocommerce: string}
	 */
	public function versions(): array {
		return array(
			'plugin'      => TELLSHIP_AUSPOST_RATES_VERSION,
			'php'         => PHP_VERSION,
			'wordpress'   => (string) get_bloginfo( 'version' ),
			'woocommerce' => (string) WC_VERSION,
		);
	}
}
