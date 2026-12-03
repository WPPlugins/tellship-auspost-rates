import { __, sprintf } from '@wordpress/i18n';
import { bpsFromPercent, dollarsInput, centsFromDollars, percentFromBps } from './format';

const DOMAIN = 'tellship-auspost-rates';

/**
 * The settings as the form holds them: every number as the text in its box, so that a half-typed "12." is not lost,
 * and free shipping and the fallback as a switch plus their fields, so that switching one off does not empty them.
 */
export function formFromSettings( settings ) {
	return {
		shipFromPostcode: settings.shipFromPostcode ?? '',
		services: settings.services.map( ( service ) => ( {
			code: service.code,
			enabled: service.enabled,
			label: service.label,
			adjustment: percentFromBps( service.adjustmentBps ),
		} ) ),
		// The band of the store's Australia Post account. Settings that name none are on Band 0: no discount.
		savingsBand: settings.savingsBand ?? 0,
		ratesShown: settings.ratesShown,
		rounding: settings.rounding,
		freeShippingOn: settings.freeShipping !== null,
		freeShippingFrom: settings.freeShipping ? dollarsInput( settings.freeShipping.minOrderValueOre ) : '',
		freeShippingLabel: settings.freeShipping ? settings.freeShipping.label : 'Free shipping',
		fallbackOn: settings.fallback !== null,
		fallbackPrice: settings.fallback ? dollarsInput( settings.fallback.priceOre ) : '',
		fallbackLabel: settings.fallback ? settings.fallback.label : 'Shipping',
	};
}

/**
 * The services table's rows in its two groups: the services within Australia, then those to other countries, each in the order
 * the options list them, whatever order the settings hold them in. A group with no service is left out. A service whose options
 * name no scope is one within Australia.
 *
 * @param {Object[]} options The services as the options list them: { code, name, scope }.
 * @param {Object[]} rows    The services as the form holds them.
 * @return {{scope: string, title: string, rows: Object[]}[]} The groups to draw.
 */
export function serviceGroups( options, rows ) {
	const scopeOf = ( option ) => ( option.scope === 'INTERNATIONAL' ? 'INTERNATIONAL' : 'DOMESTIC' );
	return [
		{ scope: 'DOMESTIC', title: __( 'Within Australia', DOMAIN ) },
		{ scope: 'INTERNATIONAL', title: __( 'To other countries', DOMAIN ) },
	]
		.map( ( group ) => ( {
			...group,
			rows: options
				.filter( ( option ) => scopeOf( option ) === group.scope )
				.map( ( option ) => rows.find( ( service ) => service.code === option.code ) )
				.filter( Boolean ),
		} ) )
		.filter( ( group ) => group.rows.length > 0 );
}

/** The store's country as the options list it: { code, name, currency }. Australia Post prices parcels sent from Australia alone, so settings or options that name none mean Australia. */
export function countryOf( answer ) {
	const code = answer.settings.shipFromCountry ?? 'AU';
	const listed = ( answer.options.countries ?? [] ).find( ( country ) => country.code === code );
	return listed ? { code, name: listed.name, currency: listed.currency } : { code, name: code === 'AU' ? 'Australia' : null, currency: code === 'AU' ? 'AUD' : null };
}

/**
 * The settings to save, or the problems that stop the save. Only what the form itself can tell is checked here (a box that does
 * not hold a number); the gateway decides everything else and its problems are shown the same way.
 *
 * @return {{settings: Object}|{problems: string[]}} One or the other.
 */
export function settingsFromForm( form, serviceNames = {} ) {
	const problems = [];
	const percent = ( text, what ) => {
		const bps = bpsFromPercent( text );
		if ( bps === undefined || bps === null ) {
			/* translators: %s: which percentage box */
			problems.push( sprintf( __( '%s: type a percentage such as 12.5.', DOMAIN ), what ) );
			return null;
		}
		return bps;
	};
	const money = ( text, what ) => {
		const cents = centsFromDollars( text );
		if ( cents === undefined ) {
			/* translators: %s: which amount box */
			problems.push( sprintf( __( '%s: type an amount in dollars such as 100 or 14.95.', DOMAIN ), what ) );
			return 0;
		}
		return cents;
	};

	const settings = {
		// There is no country to choose: Australia Post prices parcels sent from Australia.
		shipFromCountry: 'AU',
		shipFromPostcode: form.shipFromPostcode.trim() === '' ? null : form.shipFromPostcode.trim(),
		services: form.services.map( ( service ) => ( {
			code: service.code,
			enabled: service.enabled,
			label: service.label,
			/* translators: %s: an Australia Post service */
			adjustmentBps: percent( service.adjustment === '' ? '0' : service.adjustment, sprintf( __( 'Adjustment for %s', DOMAIN ), serviceNames[ service.code ] ?? service.code ) ),
			// Australia Post's published prices carry no fuel surcharge, and the gateway takes nothing but null for one.
			fuelBps: null,
		} ) ),
		fuelBps: null,
		savingsBand: form.savingsBand,
		ratesShown: form.ratesShown,
		rounding: form.rounding,
		freeShipping: form.freeShippingOn ? { minOrderValueOre: money( form.freeShippingFrom, __( 'Free shipping threshold', DOMAIN ) ), label: form.freeShippingLabel } : null,
		fallback: form.fallbackOn ? { priceOre: money( form.fallbackPrice, __( 'Fallback price', DOMAIN ) ), label: form.fallbackLabel } : null,
	};
	return problems.length > 0 ? { problems } : { settings };
}
