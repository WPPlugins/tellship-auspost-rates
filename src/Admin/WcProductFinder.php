<?php
/**
 * WcProductFinder.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Admin;

/**
 * The store's products from WooCommerce. It only runs inside WordPress, so no unit test covers it.
 */
final class WcProductFinder implements ProductFinder {

	/**
	 * A variable product's search also answers its variations, and the parents are then left out, so more are asked for than are shown.
	 */
	private const SEARCHED_PER_SHOWN = 3;

	/**
	 * The products that ship and match, best match first. WooCommerce's own product search (the one its order screen uses) looks in the
	 * name, the SKU and the description, and ranks SKU and name matches first.
	 *
	 * @param string $search A name or SKU, or part of one.
	 * @param int    $limit  How many at most.
	 * @return FoundProduct[]
	 */
	public function find( string $search, int $limit ): array {
		$ids   = \WC_Data_Store::load( 'product' )->search_products( $search, '', true, false, $limit * self::SEARCHED_PER_SHOWN );
		$found = array();
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			// A variable or grouped product is never in a cart itself: its variations or children are.
			if ( ! $product instanceof \WC_Product || $product->is_type( array( 'variable', 'grouped', 'external' ) ) || ! $product->needs_shipping() ) {
				continue;
			}
			$found[] = new FoundProduct(
				$product->get_id(),
				$product->get_name(),
				(string) $product->get_sku(),
				self::amount( $product->get_weight(), static fn( float $weight ): float => (float) wc_get_weight( $weight, 'kg' ) ),
				self::amount( $product->get_length(), self::centimetres( ... ) ),
				self::amount( $product->get_width(), self::centimetres( ... ) ),
				self::amount( $product->get_height(), self::centimetres( ... ) )
			);
			if ( count( $found ) === $limit ) {
				break;
			}
		}
		return $found;
	}

	/**
	 * A weight or side in the unit a quote takes; null when the product has none.
	 *
	 * @param mixed                  $stored  What WooCommerce holds: a numeric text in the store's unit, or '' for none.
	 * @param callable(float): float $convert Converts from the store's unit.
	 */
	private static function amount( mixed $stored, callable $convert ): ?float {
		return is_numeric( $stored ) && (float) $stored > 0 ? $convert( (float) $stored ) : null;
	}

	/**
	 * A side in cm.
	 *
	 * @param float $side The side in the store's dimension unit.
	 */
	private static function centimetres( float $side ): float {
		return (float) wc_get_dimension( $side, 'cm' );
	}
}
