<?php
/**
 * Quote.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Quoting;

/**
 * What checkout offers for a cart, and why.
 */
final class Quote {

	/**
	 * Use from_gateway_answer() or without_prices().
	 *
	 * @param Outcome                                                                                                                            $outcome       What the shopper is offered.
	 * @param string|null                                                                                                                        $reason        Why there are no Australia Post prices; null when there are.
	 * @param Rate[]                                                                                                                             $rates         The options, in the order to show them.
	 * @param NotShown[]                                                                                                                         $not_shown     The services left out.
	 * @param string|null                                                                                                                        $quote_ref     The gateway's reference for this quote; null when the gateway gave none.
	 * @param string|null                                                                                                                        $from_postcode The ship-from postcode the gateway priced from; null when it named none.
	 * @param string|null                                                                                                                        $price_list    The edition of Australia Post's price list the prices came from; null when there are no Australia Post prices.
	 * @param array<int, array{box: string, dimensionsCm: array{length: float, width: float, height: float}|null, weightKg: float, why: string}> $packed The parcels the gateway packed the cart into; none when it packed nothing.
	 * @param bool                                                                                                                               $prices_include_tax Whether GST is in Australia Post's prices of this quote: it is within Australia, and not to other countries.
	 */
	private function __construct(
		public readonly Outcome $outcome,
		public readonly ?string $reason,
		public readonly array $rates,
		public readonly array $not_shown,
		public readonly ?string $quote_ref,
		public readonly ?string $from_postcode = null,
		public readonly ?string $price_list = null,
		public readonly array $packed = array(),
		public readonly bool $prices_include_tax = false,
	) {}

	/**
	 * Whether GST is already in a rate's price. The store's flat rate is what the shopper pays, GST included, whatever the
	 * gateway says of the prices it found; any other rate goes by the quote.
	 *
	 * @param Rate $rate One of this quote's rates.
	 */
	public function includes_tax( Rate $rate ): bool {
		return Rate::FALLBACK === $rate->id || $this->prices_include_tax;
	}

	/**
	 * The quote in a 200 answer of POST /v1/auspost/quotes. Fields this version does not know are ignored.
	 *
	 * @param array<string, mixed> $answer The decoded JSON body.
	 * @throws QuoteFailure With reason MALFORMED_ANSWER when a field this version needs is missing or of the wrong kind.
	 */
	public static function from_gateway_answer( array $answer ): self {
		$outcome = Outcome::tryFrom( self::text( $answer, 'outcome' ) );
		if ( null === $outcome ) {
			throw self::malformed( 'outcome' );
		}
		$reason        = $answer['reason'] ?? null;
		$quote_ref     = $answer['quoteRef'] ?? null;
		$sent          = $answer['sent'] ?? null;
		$from_postcode = is_array( $sent ) ? ( $sent['fromPostcode'] ?? null ) : null;
		$price_list    = $answer['priceList'] ?? null;
		return new self(
			$outcome,
			is_string( $reason ) ? $reason : null,
			array_map( self::rate( ... ), self::items( $answer, 'rates' ) ),
			array_map( self::not_shown( ... ), self::items( $answer, 'notShown' ) ),
			is_string( $quote_ref ) ? $quote_ref : null,
			is_string( $from_postcode ) ? $from_postcode : null,
			is_string( $price_list ) ? $price_list : null,
			self::packed( $answer['packed'] ?? null ),
			// An answer that does not say is taken as not including tax, so that nothing is ever taken out of a price that has none.
			true === ( $answer['vatInclusive'] ?? null )
		);
	}

	/**
	 * The quote for a cart the gateway gave no quote for: the store's flat rate if it has one, else nothing.
	 *
	 * @param string        $reason    Why there are no Australia Post prices.
	 * @param FlatRate|null $flat_rate The store's flat rate.
	 */
	public static function without_prices( string $reason, ?FlatRate $flat_rate ): self {
		if ( null === $flat_rate ) {
			return new self( Outcome::None, $reason, array(), array(), null );
		}
		$rate = new Rate( Rate::FALLBACK, $flat_rate->label, $flat_rate->price_ore, array() );
		return new self( Outcome::Fallback, $reason, array( $rate ), array(), null );
	}

	/**
	 * The quote for the admin screens.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'quoteRef'     => $this->quote_ref,
			'outcome'      => $this->outcome->value,
			'reason'       => $this->reason,
			'rates'        => array_map( static fn( Rate $rate ) => $rate->to_array(), $this->rates ),
			'notShown'     => array_map( static fn( NotShown $entry ) => $entry->to_array(), $this->not_shown ),
			'fromPostcode' => $this->from_postcode,
			'priceList'    => $this->price_list,
			'packed'       => $this->packed,
			'vatInclusive' => $this->prices_include_tax,
		);
	}

	/**
	 * The parcels the answer says the cart was packed into. It explains a price and decides nothing here, so an entry this version cannot
	 * read is left out and the quote still stands.
	 *
	 * @param mixed $packed The field as decoded.
	 * @return array<int, array{box: string, dimensionsCm: array{length: float, width: float, height: float}|null, weightKg: float, why: string}>
	 */
	private static function packed( mixed $packed ): array {
		$read = array();
		foreach ( is_array( $packed ) ? $packed : array() as $parcel ) {
			if ( ! is_array( $parcel ) || ! is_string( $parcel['box'] ?? null ) || ! is_numeric( $parcel['weightKg'] ?? null ) || ! is_string( $parcel['why'] ?? null ) ) {
				continue;
			}
			$size   = $parcel['dimensionsCm'] ?? null;
			$sized  = is_array( $size ) && is_numeric( $size['length'] ?? null ) && is_numeric( $size['width'] ?? null ) && is_numeric( $size['height'] ?? null );
			$read[] = array(
				'box'          => $parcel['box'],
				'dimensionsCm' => $sized ? array(
					'length' => (float) $size['length'],
					'width'  => (float) $size['width'],
					'height' => (float) $size['height'],
				) : null,
				'weightKg'     => (float) $parcel['weightKg'],
				'why'          => $parcel['why'],
				// The Australia Post satchel the parcel is, by size (XS to XL); there only for a satchel.
			) + ( is_string( $parcel['satchel'] ?? null ) ? array( 'satchel' => $parcel['satchel'] ) : array() );
		}
		return $read;
	}

	/**
	 * A rate of the answer.
	 *
	 * @param array<string, mixed> $rate The rate as decoded.
	 */
	private static function rate( array $rate ): Rate {
		$steps = array_map(
			static fn( array $step ) => new PriceStep( self::text( $step, 'kind' ), self::ore( $step, 'totalOre' ), is_string( $step['label'] ?? null ) ? $step['label'] : null ),
			self::items( $rate, 'steps' )
		);
		return new Rate( self::text( $rate, 'id' ), self::text( $rate, 'label' ), self::ore( $rate, 'priceOre' ), $steps );
	}

	/**
	 * A service the answer says is not shown.
	 *
	 * @param array<string, mixed> $entry The entry as decoded.
	 */
	private static function not_shown( array $entry ): NotShown {
		return new NotShown( self::text( $entry, 'id' ), self::text( $entry, 'code' ), self::text( $entry, 'message' ) );
	}

	/**
	 * A list of objects.
	 *
	 * @param array<string, mixed> $from Where to read.
	 * @param string               $name The field.
	 * @return array<int, array<string, mixed>>
	 * @throws QuoteFailure When the field is not a list of objects.
	 */
	private static function items( array $from, string $name ): array {
		$items = $from[ $name ] ?? null;
		if ( ! is_array( $items ) || ! array_is_list( $items ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw self::malformed( $name );
		}
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
				throw self::malformed( $name );
			}
		}
		return $items;
	}

	/**
	 * A text that is not empty.
	 *
	 * @param array<string, mixed> $from Where to read.
	 * @param string               $name The field.
	 * @throws QuoteFailure When the field is not a text or is empty.
	 */
	private static function text( array $from, string $name ): string {
		$value = $from[ $name ] ?? null;
		if ( ! is_string( $value ) || '' === $value ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw self::malformed( $name );
		}
		return $value;
	}

	/**
	 * A whole number of ore, 0 or more.
	 *
	 * @param array<string, mixed> $from Where to read.
	 * @param string               $name The field.
	 * @throws QuoteFailure When the field is not a whole number of 0 or more.
	 */
	private static function ore( array $from, string $name ): int {
		$value = $from[ $name ] ?? null;
		if ( ! is_int( $value ) || $value < 0 ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw self::malformed( $name );
		}
		return $value;
	}

	/**
	 * The failure for an answer that cannot be read.
	 *
	 * @param string $name The field that is missing or of the wrong kind.
	 */
	private static function malformed( string $name ): QuoteFailure {
		return new QuoteFailure( QuoteFailure::MALFORMED_ANSWER, "The gateway's answer has no usable \"$name\"." );
	}
}
