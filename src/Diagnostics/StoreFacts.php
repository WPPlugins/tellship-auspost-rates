<?php
/**
 * StoreFacts.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Diagnostics;

/**
 * What the checks need to know about this WooCommerce store.
 */
interface StoreFacts {

	/**
	 * The store's currency code, such as AUD.
	 */
	public function currency(): string;

	/**
	 * The names of the shipping zones in which Australia Post Rates is switched on.
	 *
	 * @return string[]
	 */
	public function zones_offering_the_method(): array;

	/**
	 * How many published products that need shipping have no weight; null when they could not be counted.
	 */
	public function products_without_weight(): ?int;

	/**
	 * How many published products that need shipping lack a length, a width or a height; null when they could not be counted.
	 */
	public function products_without_size(): ?int;

	/**
	 * The versions in play.
	 *
	 * @return array{plugin: string, php: string, WordPress: string, woocommerce: string}
	 */
	public function versions(): array;
}
