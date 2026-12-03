<?php
/**
 * PackageCart.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Checkout;

use Tellship\AuspostRates\Quoting\Cart;
use Tellship\AuspostRates\Quoting\CartLine;
use Tellship\AuspostRates\Quoting\Money;

/**
 * Reads a WooCommerce shipping package (WC_Cart::get_shipping_packages()) as a cart to price.
 */
final class PackageCart {

	/**
	 * The cart for a package.
	 *
	 * @param array<string, mixed>   $package A WooCommerce shipping package. Every item in it needs shipping; WooCommerce leaves the rest out.
	 * @param callable(float): float $to_kg   Converts a weight in the store's unit to kg (wc_get_weight in WordPress).
	 * @param callable(float): float $to_cm   Converts a length in the store's unit to cm (wc_get_dimension in WordPress).
	 * @param array<string, mixed>   $packaging The store's boxes and usual box, in the gateway's shape.
	 */
	public static function from_package( array $package, callable $to_kg, callable $to_cm, array $packaging ): Cart {
		$lines = array();
		foreach ( $package['contents'] ?? array() as $item ) {
			$product = $item['data'];
			// A variation's get_weight(), get_length() and get_sku() are its own or else its parent's, and its get_parent_id() is the product.
			// The ids are read from the product and not from the item's product_id and variation_id: a package another plugin built need not carry those.
			$parent_id = (int) $product->get_parent_id();
			$lines[]   = new CartLine(
				$parent_id > 0 ? $parent_id : (int) $product->get_id(),
				$parent_id > 0 ? (int) $product->get_id() : null,
				(string) $product->get_sku(),
				(string) $product->get_name(),
				(int) $item['quantity'],
				$product->has_weight() ? $to_kg( (float) $product->get_weight() ) : null,
				self::size_cm( $product, $to_cm )
			);
		}
		$country = strtoupper( trim( (string) ( $package['destination']['country'] ?? '' ) ) );
		// WooCommerce holds the shopper's country as two capital letters. Anything else is not named, and the gateway takes the store's own.
		$named = 1 === preg_match( '/^[A-Z]{2}$/', $country ) ? $country : null;
		// The subtotal as the shopper sees it, which is also what WooCommerce's own free shipping compares with its minimum.
		$subtotal = $package['cart_subtotal'] ?? null;
		return Cart::from_lines(
			(string) ( $package['destination']['postcode'] ?? '' ),
			$lines,
			is_numeric( $subtotal ) ? Money::cents_from_dollars( (float) $subtotal ) : null,
			$packaging,
			$named
		);
	}

	/**
	 * A product's size in cm; null unless it has all three sides. WooCommerce's own has_dimensions() is true with one side alone.
	 *
	 * @param object                 $product A WC_Product.
	 * @param callable(float): float $to_cm   Converts a length in the store's unit to cm.
	 * @return array{length: float, width: float, height: float}|null
	 */
	private static function size_cm( object $product, callable $to_cm ): ?array {
		$sides = array(
			'length' => (float) $product->get_length(),
			'width'  => (float) $product->get_width(),
			'height' => (float) $product->get_height(),
		);
		foreach ( $sides as $side ) {
			if ( $side <= 0 ) {
				return null;
			}
		}
		return array_map( static fn( float $side ): float => (float) $to_cm( $side ), $sides );
	}
}
