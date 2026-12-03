<?php
/**
 * ShippingMethod.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Checkout;

use Tellship\AuspostRates\Quoting\Money;
use Tellship\AuspostRates\Packaging\PackagingStore;
use Tellship\AuspostRates\Quoting\CartQuoter;
use Tellship\AuspostRates\Quoting\Rate;

/**
 * The WooCommerce shipping method: glue between a checkout package and the Quoter. WooCommerce only asks an instance that is
 * switched on in a zone, so this class checks no switch of its own. Its settings are on the Australia Post Rates screen, not per instance.
 */
final class ShippingMethod extends \WC_Shipping_Method {

	public const ID = 'tellship_auspost_rates';

	/**
	 * What prices a cart.
	 *
	 * @var CartQuoter
	 */
	private static CartQuoter $quoter;

	/**
	 * Converts a weight in the store's unit to kg.
	 *
	 * @var \Closure(float): float
	 */
	private static \Closure $to_kg;

	/**
	 * Converts a length in the store's unit to cm.
	 *
	 * @var \Closure(float): float
	 */
	private static \Closure $to_cm;

	/**
	 * Where the store keeps its boxes and usual box.
	 *
	 * @var PackagingStore
	 */
	private static PackagingStore $packaging;

	/**
	 * The tax inside a price that includes it, in cents by WooCommerce tax rate id, for the shopper being served; none where shipping is not taxed. Null when none was handed over.
	 *
	 * @var (\Closure(int): array<int, float>)|null
	 */
	private static ?\Closure $tax_within = null;

	/**
	 * WooCommerce builds the method objects itself and passes only the instance id, so what they work with is handed over here, once, by the plugin file.
	 *
	 * @param CartQuoter                              $quoter What prices a cart.
	 * @param callable(float): float                  $to_kg  Converts a weight in the store's unit to kg.
	 * @param callable(float): float                  $to_cm  Converts a length in the store's unit to cm.
	 * @param PackagingStore                          $packaging Where the store keeps its boxes and usual box.
	 * @param (callable(int): array<int, float>)|null $tax_within The tax inside a price in cents that includes it, in cents by tax rate id; none where shipping is not taxed. Null: every price goes to WooCommerce whole.
	 */
	public static function quote_with( CartQuoter $quoter, callable $to_kg, callable $to_cm, PackagingStore $packaging, ?callable $tax_within = null ): void {
		self::$quoter     = $quoter;
		self::$to_kg      = $to_kg( ... );
		self::$to_cm      = $to_cm( ... );
		self::$packaging  = $packaging;
		self::$tax_within = null === $tax_within ? null : $tax_within( ... );
	}

	/**
	 * A method instance.
	 *
	 * @param int $instance_id The zone method instance; 0 outside a zone.
	 */
	public function __construct( $instance_id = 0 ) {
		parent::__construct( $instance_id );
		$this->id                 = self::ID;
		$this->method_title       = __( 'TellShip Australia Post Rates', 'tellship-auspost-rates' );
		$this->method_description = __( "Australia Post prices at checkout, calculated from Australia Post's published prices. Set up under WooCommerce > TS AusPost Rates.", 'tellship-auspost-rates' );
		$this->supports           = array( 'shipping-zones' );
		$this->title              = $this->method_title;
		// Taxable, so that WooCommerce shows GST on shipping. A price that already has GST in it is handed over split: see rate_arguments().
		$this->tax_status = 'taxable';
	}

	/**
	 * Offers the rates for a package.
	 *
	 * @param array<string, mixed> $package A WooCommerce shipping package.
	 */
	public function calculate_shipping( $package = array() ) {
		$destination = $package['destination'] ?? array();
		// WooCommerce asks before the shopper has typed an address. Which countries can be priced is the gateway's answer, not decided here:
		// for one it does not price yet, the shopper gets the store's flat rate or nothing.
		if ( '' === trim( (string) ( $destination['country'] ?? '' ) ) || '' === trim( (string) ( $destination['postcode'] ?? '' ) ) ) {
			return;
		}
		$quote = self::$quoter->quote( PackageCart::from_package( $package, self::$to_kg, self::$to_cm, self::$packaging->packaging() ) );
		foreach ( $quote->rates as $rate ) {
			$this->add_rate( $this->rate_arguments( $rate, $quote->includes_tax( $rate ), $package ) );
		}
	}

	/**
	 * What WooCommerce is told of a rate. WooCommerce takes a cost before tax and adds the store's shipping tax to it. A price
	 * that already has GST in it is therefore handed over as the cost and the tax that add up to it, and WooCommerce adds nothing.
	 *
	 * @param Rate                 $rate         The rate.
	 * @param bool                 $includes_tax Whether GST is already in its price.
	 * @param array<string, mixed> $package      The package it is for.
	 * @return array<string, mixed>
	 */
	private function rate_arguments( Rate $rate, bool $includes_tax, array $package ): array {
		$arguments = array(
			// One stable id per service (or FREE, FALLBACK), so the shopper's choice survives a recalculation.
			'id'      => $this->get_rate_id( $rate->id ),
			'label'   => $rate->label,
			'cost'    => Money::dollars_from_cents( $rate->price_ore ),
			'package' => $package,
		);
		if ( ! $includes_tax || 0 === $rate->price_ore || null === self::$tax_within ) {
			return $arguments;
		}
		// Each tax rate's share is rounded to the cent and the cost is what is left, so the two always add up to the price.
		$taxes              = array_map( static fn( float $cents ): int => (int) round( $cents ), ( self::$tax_within )( $rate->price_ore ) );
		$arguments['cost']  = Money::dollars_from_cents( $rate->price_ore - array_sum( $taxes ) );
		$arguments['taxes'] = array_map( Money::dollars_from_cents( ... ), $taxes );
		return $arguments;
	}
}
