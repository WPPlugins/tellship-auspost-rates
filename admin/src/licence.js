import { __, sprintf } from '@wordpress/i18n';
import { dollars, reasonSentence, timeOf } from './format';

const DOMAIN = 'tellship-auspost-rates';
const A_DAY = 86400;

/** 5000 as "5,000". */
function count( number ) {
	return new Intl.NumberFormat( 'en' ).format( number );
}

/** The limit in force as a headline: "100 quotes a day". */
export function limitHeadline( quota, gatewayProblem ) {
	if ( ! quota ) {
		return gatewayProblem ? __( 'Limit not known right now', DOMAIN ) : __( 'No quote limit', DOMAIN );
	}
	if ( quota.periodSeconds === A_DAY ) {
		/* translators: %s: a number of quotes */
		return sprintf( __( '%s quotes a day', DOMAIN ), count( quota.limit ) );
	}
	const hours = quota.periodSeconds / 3600;
	if ( Number.isInteger( hours ) ) {
		/* translators: 1: a number of quotes, 2: a number of hours */
		return sprintf( __( '%1$s quotes every %2$s hours', DOMAIN ), count( quota.limit ), count( hours ) );
	}
	/* translators: 1: a number of quotes, 2: a number of minutes */
	return sprintf( __( '%1$s quotes every %2$s minutes', DOMAIN ), count( quota.limit ), count( Math.round( quota.periodSeconds / 60 ) ) );
}

/** An ISO time as a date, "19 December 2026", on the UTC calendar the licence is kept on. */
export function licenceDate( iso ) {
	const at = new Date( iso );
	return Number.isNaN( at.getTime() ) ? '' : at.toLocaleDateString( 'en-GB', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' } );
}

const ON_FREE = __( 'Checkout still shows Australia Post rates.', DOMAIN );

/**
 * What the Licence card says for the answer of the plugin's /licence route. Pure, so the wording is tested without a screen.
 * `field` is whether the key field is open from the start; `kept` whether a saved key is shown by its ending with Change and Remove.
 */
export function licenceView( licence ) {
	const { status, plan, expiresAt, quota, plansUrl, gatewayProblem } = licence;
	const seePlans = plansUrl ? { url: plansUrl, label: __( 'Need more? See plans', DOMAIN ) } : null;
	const view = { headline: limitHeadline( quota, gatewayProblem ), lines: [], field: false, kept: licence.key !== null, link: seePlans, features: [] };
	switch ( status ) {
		case 'ACTIVE':
			return {
				...view,
				pill: { tone: 'ok', label: plan?.title ?? __( 'Active', DOMAIN ) },
				lines: [
					expiresAt
						? /* translators: %s: a date */
						  sprintf( __( 'Valid until %s.', DOMAIN ), licenceDate( expiresAt ) )
						: __( 'This licence does not expire.', DOMAIN ),
				],
				link: plansUrl ? { url: plansUrl, label: __( 'See plans', DOMAIN ) } : null,
				features: licence.features,
			};
		case 'EXPIRED':
		case 'CANCELLED': {
			const expired = status === 'EXPIRED';
			const what =
				expired && expiresAt
					? /* translators: %s: a date */
					  sprintf( __( 'This licence expired on %s, so the store is on the free limit.', DOMAIN ), licenceDate( expiresAt ) )
					: expired
					? __( 'This licence has expired, so the store is on the free limit.', DOMAIN )
					: __( 'This licence was cancelled, so the store is on the free limit.', DOMAIN );
			return {
				...view,
				pill: { tone: 'warn', label: expired ? __( 'Expired', DOMAIN ) : __( 'Cancelled', DOMAIN ) },
				lines: [ `${ what } ${ ON_FREE }` ],
				link: plansUrl
					? {
							url: plansUrl,
							label: plan
								? /* translators: %s: the name of a plan */
								  sprintf( __( 'Renew %s', DOMAIN ), plan.title )
								: __( 'See plans', DOMAIN ),
					  }
					: null,
			};
		}
		case 'UNKNOWN':
			return {
				...view,
				pill: { tone: 'bad', label: __( 'Key not recognised', DOMAIN ) },
				lines: [ __( 'TellShip has no licence with this key. Check that all of it was pasted. Until then the store is on the free limit.', DOMAIN ) ],
				field: true,
				invalid: true,
			};
		case 'NOT_CHECKED':
			return {
				...view,
				pill: { tone: 'neutral', label: __( 'Not checked yet', DOMAIN ) },
				lines: [
					gatewayProblem
						? `${ __( 'The key could not be checked just now.', DOMAIN ) } ${ reasonSentence( gatewayProblem ) }`
						: __( 'The key could not be checked just now. It is checked again with the next quote; until then the store is on the free limit.', DOMAIN ),
				],
			};
		default:
			return {
				...view,
				pill: { tone: 'neutral', label: __( 'Free', DOMAIN ) },
				lines: gatewayProblem
					? [ reasonSentence( gatewayProblem ) ]
					: [ __( 'Every feature is included. Past the limit, shoppers get your fallback rate, if you have set one, until the limit starts again.', DOMAIN ) ],
				field: true,
				kept: false,
			};
	}
}

/** The notice for a checkout that has just run into the quote limit; null when it has not. */
export function limitReachedNotice( licence, now = new Date() ) {
	const reached = licence.limitReached;
	if ( ! reached ) {
		return null;
	}
	const used = licence.quota
		? /* translators: %s: a number of quotes */
		  sprintf( __( 'All %s quotes are used.', DOMAIN ), count( licence.quota.limit ) )
		: __( 'The quote limit is reached.', DOMAIN );
	const back =
		! licence.quota || licence.quota.periodSeconds === A_DAY
			? __( 'Australia Post rates return within 24 hours.', DOMAIN )
			: __( 'Australia Post rates return when the limit starts again.', DOMAIN );
	// The limit can be used up before any checkout has run into it: then there is nothing yet to say about what shoppers got.
	if ( reached.at === null ) {
		return { used, rest: `${ __( 'The next shopper gets your fallback rate, if you have set one.', DOMAIN ) } ${ back }` };
	}
	const fallback = reached.rates[ 0 ];
	const at = timeOf( reached.at, now );
	const shown = fallback
		? /* translators: 1: the name of a rate, 2: a price, 3: a time */
		  sprintf( __( 'Shoppers are getting your fallback rate, “%1$s” at %2$s (last at %3$s).', DOMAIN ), fallback.label, dollars( fallback.priceOre ), at )
		: /* translators: %s: a time */
		  sprintf( __( 'Shoppers are getting no Australia Post rate (last at %s).', DOMAIN ), at );
	return { used, rest: `${ shown } ${ back }` };
}

/** A feature of the plan as one line: "Quotes a day: 5,000", or its title alone when it has no value. */
export function featureLine( { title, value } ) {
	if ( value === null || value === undefined || value === '' ) {
		return title;
	}
	return `${ title }: ${ typeof value === 'number' ? count( value ) : value }`;
}
