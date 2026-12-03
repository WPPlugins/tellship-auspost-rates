<?php
/**
 * ProductsController.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Admin;

/**
 * The route behind "Find a product" on the Test rates screen.
 */
final class ProductsController {

	private const SHOWN = 10;

	private const SEARCH_MAX = 100;

	/**
	 * A controller.
	 *
	 * @param ProductFinder $products The store's products.
	 */
	public function __construct( private readonly ProductFinder $products ) {}

	/**
	 * The products matching a search.
	 *
	 * @param array<string, mixed> $query The request's query: search.
	 */
	public function find( array $query ): RestAnswer {
		$search = $query['search'] ?? null;
		$search = is_string( $search ) ? trim( $search ) : '';
		if ( '' === $search || strlen( $search ) > self::SEARCH_MAX ) {
			return RestAnswer::refusal( 400, 'INVALID_SEARCH', 'search: must be 1 to ' . self::SEARCH_MAX . ' characters' );
		}
		return new RestAnswer(
			200,
			array( 'products' => array_map( static fn( FoundProduct $product ) => $product->to_array(), $this->products->find( $search, self::SHOWN ) ) )
		);
	}
}
