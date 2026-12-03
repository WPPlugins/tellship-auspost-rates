<?php
/**
 * PackagingStore.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Packaging;

/**
 * Where the site keeps its packaging settings: its boxes, its usual box, its packing rules and, once set, the spare room a box must have (spareRoom) and the Australia Post satchels it sends in (satchels). They are sent to the gateway with every quote; the gateway keeps none.
 */
interface PackagingStore {

	public const NONE = array(
		'boxes'      => array(),
		'usualBoxId' => null,
		'rules'      => array(),
	);

	/**
	 * The settings in the gateway's shape; NONE when the site has saved none.
	 *
	 * @return array{boxes: array<int, array<string, mixed>>, usualBoxId: string|null, rules: array<int, array<string, mixed>>}
	 */
	public function packaging(): array;

	/**
	 * Keeps settings the gateway has checked, replacing what was kept.
	 *
	 * @param array{boxes: array<int, array<string, mixed>>, usualBoxId: string|null, rules: array<int, array<string, mixed>>} $packaging The settings.
	 */
	public function save( array $packaging ): void;
}
