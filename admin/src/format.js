import { __, _n, sprintf } from '@wordpress/i18n';

const DOMAIN = 'tellship-auspost-rates';

/** Cents as dollars for reading, always with both decimals: 965 is "$9.65", 1000 is "$10.00". */
export function dollars( cents ) {
	return `$${ ( cents / 100 ).toFixed( 2 ) }`;
}

/** Basis points as the percentage a merchant types: 1250 is "12.5", 0 is "0", unset is "". */
export function percentFromBps( bps ) {
	return bps === null || bps === undefined ? '' : String( bps / 100 );
}

/** A currency code in words, as Australia Post's prices are said to be "in Australian dollars". A code this version does not know is shown as it is. */
export function currencyName( code ) {
	const names = {
		AUD: __( 'Australian dollars', DOMAIN ),
		NZD: __( 'New Zealand dollars', DOMAIN ),
		USD: __( 'US dollars', DOMAIN ),
	};
	return names[ code ] ?? code;
}

/** "by TellShip · Australia · AUD" for the header; the country's part is left out until the store's country is known. */
export function byline( country ) {
	return [ __( 'by TellShip', DOMAIN ), country?.name, country?.currency ].filter( Boolean ).join( ' · ' );
}

/**
 * A typed percentage as basis points. Empty is null (unset). Returns undefined for anything that is not a number with at most
 * two decimals, so the caller can tell "unset" from "cannot be read".
 */
export function bpsFromPercent( text ) {
	const trimmed = String( text ).trim().replace( ',', '.' );
	if ( trimmed === '' ) {
		return null;
	}
	if ( ! /^-?\d+(\.\d{1,2})?$/.test( trimmed ) ) {
		return undefined;
	}
	return Math.round( Number( trimmed ) * 100 );
}

/** Dollars typed by the merchant as cents; undefined when it is not a number of 0 or more with at most two decimals after a point. */
export function centsFromDollars( text ) {
	const trimmed = String( text ).trim();
	if ( ! /^\d+(\.\d{1,2})?$/.test( trimmed ) ) {
		return undefined;
	}
	return Math.round( Number( trimmed ) * 100 );
}

/** Cents as the dollars a merchant types: 14900 is "149", 1495 is "14.95". */
export function dollarsInput( cents ) {
	return cents % 100 === 0 ? String( cents / 100 ) : ( cents / 100 ).toFixed( 2 );
}

/** The group a rate log entry is shown under, and the pill it gets. A test is a test whatever came of it. */
export function outcomeOf( entry ) {
	if ( entry.source === 'test' ) {
		return { label: __( 'Test', DOMAIN ), tone: 'neutral' };
	}
	switch ( entry.outcome ) {
		case 'PRICED':
			return { label: __( 'Australia Post', DOMAIN ), tone: 'ok' };
		case 'FREE':
			return { label: __( 'Free', DOMAIN ), tone: 'ok' };
		case 'FALLBACK':
			return { label: __( 'Fallback', DOMAIN ), tone: 'warn' };
		default:
			return { label: __( 'No rate', DOMAIN ), tone: 'bad' };
	}
}

/** What the shopper was shown, in a few words. */
export function shownSummary( rates ) {
	if ( rates.length === 0 ) {
		return __( 'Nothing from Australia Post Rates', DOMAIN );
	}
	if ( rates.length === 1 ) {
		return `${ rates[ 0 ].label }, ${ dollars( rates[ 0 ].priceOre ) }`;
	}
	const cheapest = Math.min( ...rates.map( ( rate ) => rate.priceOre ) );
	/* translators: 1: how many rates, 2: the lowest price */
	return sprintf( __( '%1$d rates, from %2$s', DOMAIN ), rates.length, dollars( cheapest ) );
}

export function cartSummary( entry ) {
	const weight = `${ Number( entry.weightKg ).toFixed( 1 ) } kg`;
	if ( entry.source === 'test' ) {
		return `${ __( 'Test', DOMAIN ) } · ${ weight }`;
	}
	/* translators: %d: how many items are in the cart */
	return `${ sprintf( _n( '%d item', '%d items', entry.itemCount, DOMAIN ), entry.itemCount ) } · ${ weight }`;
}

/**
 * The steps from Australia Post's price to the price at checkout, as one line: "Australia Post $10.85 → your savings band $9.20 →
 * your +5% $9.66 → rounded $9.70". The gateway calls the carrier's own price POSTNORD whichever carrier it is.
 */
export function stepsLine( steps ) {
	const names = {
		POSTNORD: __( 'Australia Post', DOMAIN ),
		BAND: __( 'your savings band', DOMAIN ),
				ADJUSTMENT: __( 'your adjustment', DOMAIN ),
		ROUNDING: __( 'rounded', DOMAIN ),
	};
	const name = ( step ) => {
		if ( step.kind === 'ADJUSTMENT' && step.label ) {
			/* translators: %s: a signed percentage such as +5% */
			return sprintf( __( 'your %s', DOMAIN ), step.label );
		}
		return names[ step.kind ] ?? step.kind;
	};
	return steps.map( ( step ) => `${ name( step ) } ${ dollars( step.totalOre ) }` ).join( ' → ' );
}

/**
 * The steps to a price as the rows of a table: what each step is, and the price after it. The band's number and the rounding's
 * name ("Up to 5 cents") are said when the caller knows them: the quote itself carries neither.
 */
export function stepRows( steps, { band = null, rounding = null } = {} ) {
	const label = ( step ) => {
		switch ( step.kind ) {
			case 'POSTNORD':
				return __( 'Australia Post’s price', DOMAIN );
			case 'BAND':
				/* translators: %d: a savings band, 0 to 5 */
				return band === null ? __( 'Your savings band', DOMAIN ) : sprintf( __( 'Your savings band (Band %d)', DOMAIN ), band );
			case 'ADJUSTMENT':
				/* translators: %s: a signed percentage such as +5% */
				return step.label ? sprintf( __( 'Your adjustment %s', DOMAIN ), step.label ) : __( 'Your adjustment', DOMAIN );
			case 'ROUNDING':
				/* translators: %s: how prices are rounded, such as "up to 5 cents" */
				return rounding ? sprintf( __( 'Rounded %s', DOMAIN ), rounding.charAt( 0 ).toLowerCase() + rounding.slice( 1 ) ) : __( 'Rounded', DOMAIN );
			default:
				return step.kind;
		}
	};
	return steps.map( ( step ) => ( { label: label( step ), amount: dollars( step.totalOre ) } ) );
}

/** Where a parcel was going: its postcode, and the country when that is not Australia. A country without a known name is shown by its code. */
export function toText( { postcode, country }, countries = {} ) {
	return ! country || country === 'AU' ? postcode : `${ postcode }, ${ countries[ country ] ?? country }`;
}

/** Why there are no Australia Post prices, for a merchant. Codes this version does not know are shown as they are. */
export function reasonSentence( reason ) {
	const sentences = {
		NO_SERVICE_QUOTED: __( 'Australia Post has no service for this parcel and destination.', DOMAIN ),
		LANE_NOT_PRICED: __( 'Australia Post Rates does not price this route yet.', DOMAIN ),
		GATEWAY_UNREACHABLE: __( 'The TellShip rates service could not be reached.', DOMAIN ),
		UPSTREAM_TIMEOUT: __( 'The rates service was too slow to answer.', DOMAIN ),
		UPSTREAM_UNAVAILABLE: __( 'The rates service was not available.', DOMAIN ),
		UPSTREAM_ERROR: __( 'The rates service failed.', DOMAIN ),
		UPSTREAM_MISCONFIGURED: __( 'No Australia Post price list is in effect.', DOMAIN ),
		QUOTA_EXCEEDED: __( 'The quote limit for this period was reached.', DOMAIN ),
		SHIP_FROM_NOT_SET: __( 'The store has no ship-from postcode.', DOMAIN ),
		CURRENCY_MISMATCH: __( 'The store’s currency is not Australian dollars, which Australia Post’s prices are in, so Australia Post was not asked.', DOMAIN ),
		MALFORMED_ANSWER: __( 'The rates service answered something this plugin version cannot read.', DOMAIN ),
	};
	return sentences[ reason ] ?? reason;
}

/** Why a service was not shown. The gateway's own sentence is used unless the plugin has a plainer one. */
export function notShownSentence( entry ) {
	const sentences = {
		DISABLED_BY_MERCHANT: __( 'You switched this service off in Services.', DOMAIN ),
		NOT_THE_CHEAPEST: __( 'Only the cheapest rate is shown.', DOMAIN ),
		DOMESTIC_WEIGHT_LIMIT: __( 'The parcel is too heavy for this service.', DOMAIN ),
	};
	return sentences[ entry.code ] ?? entry.message;
}

/**
 * The services not shown as rows: those left out for the same reason share one. serviceNames maps a code to the name on the
 * Services screen. changedInServices marks a reason the merchant can undo there.
 */
export function groupNotShown( notShown, serviceNames = {} ) {
	const rows = new Map();
	for ( const entry of notShown ) {
		const sentence = notShownSentence( entry );
		const key = `${ entry.code } ${ sentence }`;
		const row = rows.get( key ) ?? { key, names: [], sentence, changedInServices: [ 'DISABLED_BY_MERCHANT', 'NOT_THE_CHEAPEST' ].includes( entry.code ) };
		row.names.push( serviceNames[ entry.id ] ?? entry.id );
		rows.set( key, row );
	}
	return [ ...rows.values() ].map( ( row ) => ( { ...row, names: row.names.join( ', ' ) } ) );
}

/** The line under "Setup": how much is done and, while checkout already works, that the rest is about getting prices right. */
export function setupCaption( done, total, live ) {
	/* translators: 1: how many setup items are done, 2: how many there are */
	const count = sprintf( __( '%1$d of %2$d done.', DOMAIN ), done, total );
	const open = total - done;
	if ( ! live || open === 0 ) {
		return count;
	}
	/* translators: %d: how many setup items are open */
	return `${ count } ${ sprintf( _n( 'Checkout works now; the open item makes prices right.', 'Checkout works now; the %d open items make prices right.', open, DOMAIN ), open ) }`;
}

/** Where the Overview's last problem is the first row: the rate log on its group, over the 30 days the Overview looks back. */
export function problemAddress( problem ) {
	return { filter: problem.outcome === 'FALLBACK' ? 'fallback' : 'none', period: '30d', open: problem.id };
}

/** The ship-from item: the postcode, or what is missing. A store in a country Australia Post Rates does not price is told so. */
function shipFromWording( ok, facts ) {
	const title = __( 'Ship-from postcode is an Australian postcode', DOMAIN );
	if ( facts.priced === false ) {
		/* translators: %s: a country */
		return { title, detail: sprintf( __( '%1$s. Australia Post Rates prices parcels sent from Australia only. Checkout shows no Australia Post rates; nothing else in your store changes.', DOMAIN ), facts.countryName ?? facts.country ) };
	}
	if ( ! ok ) {
		return { title, detail: __( 'Not set. Australia Post cannot price a parcel without it.', DOMAIN ) };
	}
	/* translators: %s: a postcode */
	return { title, detail: sprintf( __( '%s.', DOMAIN ), facts.postcode ) };
}

/** The store's currency against the currency of Australia Post's prices. Nothing is expected of a country that is not priced. */
function currencyDetail( ok, facts ) {
	if ( ! facts.expected || ok ) {
		return `${ facts.currency }.`;
	}
	/* translators: 1: the store's currency code, 2: a currency in words, 3: its code */
	return sprintf( __( '%1$s. Australia Post’s prices are in %2$s (%3$s). Set the store’s currency to %3$s.', DOMAIN ), facts.currency, currencyName( facts.expected ), facts.expected );
}

/** The savings band: which band the store is on, and, until the Services screen has been saved once, that nobody has looked. */
function bandDetail( facts ) {
	const band = facts.band ?? 0;
	/* translators: %d: a savings band, 1 to 5 */
	const on = band === 0 ? __( 'Band 0, no discount', DOMAIN ) : sprintf( __( 'Band %d', DOMAIN ), band );
	if ( facts.looked ) {
		return `${ on }.`;
	}
	/* translators: %s: a savings band, such as "Band 0, no discount" */
	return sprintf( __( 'Not looked at yet: %s is in use. Choose the band your Australia Post account shows under Services & pricing, and save.', DOMAIN ), on );
}

/** A setup or health check in words: its title and what was found. */
export function checkWording( check ) {
	const { id, status, facts = {} } = check;
	const ok = status === 'ok';
	switch ( id ) {
		case 'ship_from':
			return shipFromWording( ok, facts );
		case 'zone':
			return {
				title: __( 'Shipping zone', DOMAIN ),
				detail: ok
					? /* translators: %s: one or more shipping zone names */
					  sprintf( __( 'Australia Post Rates is switched on in: %s.', DOMAIN ), ( facts.zones ?? [] ).join( ', ' ) )
					: __( 'Australia Post Rates is not switched on in any shipping zone, so checkout never asks it.', DOMAIN ),
			};
		case 'currency':
			return { title: __( 'Store currency is Australian dollars', DOMAIN ), detail: currencyDetail( ok, facts ) };
		case 'savings_band':
			return { title: __( 'Savings band chosen', DOMAIN ), detail: bandDetail( facts ) };
		case 'product_weights':
			if ( ok ) {
				return { title: __( 'Product weights', DOMAIN ), detail: __( 'Every product has a weight.', DOMAIN ) };
			}
			return {
				title: __( 'Product weights', DOMAIN ),
				detail:
					facts.products === null || facts.products === undefined
						? __( 'The products could not be counted.', DOMAIN )
						: /* translators: %d: how many products */
						  sprintf( _n( '%d product has no weight and is counted as 0 kg.', '%d products have no weight and are counted as 0 kg.', facts.products, DOMAIN ), facts.products ),
			};
		case 'gateway':
			return {
				title: __( 'Rates service', DOMAIN ),
				detail: ok ? __( 'Answered.', DOMAIN ) : reasonSentence( facts.reason ),
			};
		case 'price_list':
			if ( ok ) {
				return { title: __( 'Australia Post price list', DOMAIN ), detail: __( 'In effect.', DOMAIN ) };
			}
			return {
				title: __( 'Australia Post price list', DOMAIN ),
				detail: facts.reason === 'NOT_TESTED' ? __( 'Not tested: there is no ship-from postcode to price from.', DOMAIN ) : reasonSentence( facts.reason ),
			};
		case 'versions':
			return {
				title: __( 'Versions', DOMAIN ),
				detail: `WooCommerce ${ facts.woocommerce }, WordPress ${ facts.wordpress }, PHP ${ facts.php }, Australia Post Rates ${ facts.plugin }`,
			};
		default:
			return { title: id, detail: '' };
	}
}

const twoDigits = ( number ) => String( number ).padStart( 2, '0' );

/** A clock time today, or the date and the clock time for another day. */
function dated( at, clock, now ) {
	return at.toDateString() === now.toDateString() ? clock : `${ at.getDate() } ${ at.toLocaleString( 'en', { month: 'short' } ) } ${ clock }`;
}

/** A unix time on the site visitor's clock: "12:41" today, "19 Nov 12:41" otherwise. */
export function timeOf( unixSeconds, now = new Date() ) {
	const at = new Date( unixSeconds * 1000 );
	return dated( at, `${ twoDigits( at.getHours() ) }:${ twoDigits( at.getMinutes() ) }`, now );
}

/** A line of the plugin's log as a log file would print it: "11:02:13 WARN  quote q_2c81e07b …". */
export function logLineText( { at, severity, line }, now = new Date() ) {
	const levels = { error: 'ERROR', warning: 'WARN', info: 'INFO' };
	const time = new Date( at * 1000 );
	const clock = `${ twoDigits( time.getHours() ) }:${ twoDigits( time.getMinutes() ) }:${ twoDigits( time.getSeconds() ) }`;
	return `${ dated( time, clock, now ) } ${ ( levels[ severity ] ?? severity.toUpperCase() ).padEnd( 5 ) } ${ line }`;
}

/**
 * A rate log entry as text to paste to support. It is read away from the screen and by someone who works from the codes, so it is
 * English, carries codes where the screen has sentences, and gives the time in UTC.
 */
export function supportText( entry ) {
	const or = ( value, text ) => ( value === null || value === undefined ? '-' : text( value ) );
	const size = entry.dimensionsCm;
	const parcel = [ `${ entry.weightKg } kg`, size ? `${ size.length } × ${ size.width } × ${ size.height } cm` : 'no size', `${ entry.itemCount } ${ entry.itemCount === 1 ? 'item' : 'items' }` ];
	if ( entry.linesWithoutWeight > 0 ) {
		parcel.push( `${ entry.linesWithoutWeight } ${ entry.linesWithoutWeight === 1 ? 'line' : 'lines' } without a weight` );
	}
	return [
		`Australia Post Rates quote ${ entry.quoteRef ?? '-' }`,
		`Time: ${ new Date( entry.createdAt * 1000 ).toISOString().replace( '.000Z', 'Z' ) }`,
		`Asked by: ${ entry.source }`,
		`Outcome: ${ entry.outcome }${ entry.reason ? ` (${ entry.reason })` : '' }`,
		`From: ${ or( entry.fromPostcode, ( postcode ) => `${ postcode } AU` ) }`,
		`To: ${ entry.postcode } ${ entry.country ?? 'AU' }`,
		`Parcel: ${ parcel.join( ', ' ) }`,
		...( entry.packed?.length > 0 ? [ `Packed in: ${ entry.packed.map( ( packed ) => `${ packed.box } ${ packed.weightKg } kg ${ packed.why }` ).join( '; ' ) }` ] : [] ),
		`Order value: ${ or( entry.orderValueOre, dollars ) }`,
		`Answered in: ${ or( entry.tookMs, ( ms ) => `${ ms } ms` ) }`,
		`Price list: ${ entry.priceList ?? '-' }`,
		`Shown: ${ entry.rates.map( ( rate ) => `${ rate.label } ${ dollars( rate.priceOre ) }` ).join( '; ' ) || '-' }`,
		`Not shown: ${ entry.notShown.map( ( hidden ) => `${ hidden.id } ${ hidden.code }` ).join( '; ' ) || '-' }`,
	].join( '\n' );
}

/** The parcel of a rate log entry: "0.8 kg, no size" or "2 kg, 40 × 30 × 20 cm". */
export function parcelText( entry ) {
	const size = entry.dimensionsCm;
	return `${ entry.weightKg } kg, ${ size ? `${ size.length } × ${ size.width } × ${ size.height } cm` : __( 'no size', DOMAIN ) }`;
}

/** What choosing a found product types into the Test rates form. A product without a weight counts as 0 kg at checkout, so it does here. */
export function productFill( product ) {
	const { length = '', width = '', height = '' } = product.dimensionsCm ?? {};
	return { weight: String( product.weightKg ?? 0 ), length: String( length ), width: String( width ), height: String( height ) };
}

/** A found product in one line: "Test parcel (TP-1) · 2 kg · 40 × 30 × 20 cm". */
export function productSummary( product ) {
	const size = product.dimensionsCm;
	return [
		product.sku ? `${ product.name } (${ product.sku })` : product.name,
		product.weightKg === null ? __( 'no weight', DOMAIN ) : `${ product.weightKg } kg`,
		size ? `${ size.length } × ${ size.width } × ${ size.height } cm` : __( 'no size', DOMAIN ),
	].join( ' · ' );
}
