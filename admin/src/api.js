import apiFetch from '@wordpress/api-fetch';

const config = window.tellshipAuspostRates ?? {};
const base = `/${ config.restNamespace ?? 'tellship-auspost-rates/v1' }`;

/**
 * Every route's refusal has the same body: { error, message, problems? }. apiFetch rejects with that body for a JSON error
 * and with its own { code, message } when there was no usable answer; both are turned into one shape here.
 */
async function call( path, options = {} ) {
	try {
		return await apiFetch( { path: base + path, ...options } );
	} catch ( failure ) {
		throw {
			code: failure?.error ?? failure?.code ?? 'UNKNOWN',
			message: failure?.message ?? String( failure ),
			problems: Array.isArray( failure?.problems ) ? failure.problems : [],
		};
	}
}

/** The owner's word that the store may call TellShip's rate service, and the first call, which registers it. */
export const connect = () => call( '/connect', { method: 'POST' } );
export const getOverview = () => call( '/overview' );
export const getLicence = () => call( '/licence' );
export const activateLicence = ( key ) => call( '/licence', { method: 'PUT', data: { key } } );
export const removeLicence = () => call( '/licence', { method: 'DELETE' } );
export const getSettings = () => call( '/settings' );
export const saveSettings = ( settings ) => call( '/settings', { method: 'PUT', data: settings } );
export const getPackaging = () => call( '/packaging' );
export const savePackaging = ( packaging ) => call( '/packaging', { method: 'PUT', data: packaging } );
export const testRates = ( cart ) => call( '/test-rates', { method: 'POST', data: cart } );
export const findProducts = ( search ) => call( `/products?${ new URLSearchParams( { search } ) }` );
export const getRateLog = ( query ) => call( `/rate-log?${ new URLSearchParams( query ) }` );
export const runHealthCheck = () => call( '/diagnostics/health', { method: 'POST' } );
export const getLogging = () => call( '/diagnostics/logging' );
export const saveLogging = ( logging ) => call( '/diagnostics/logging', { method: 'PUT', data: logging } );
export const getLogLines = () => call( '/diagnostics/log-lines' );
export const getSupportFile = () => call( '/diagnostics/support-file' );

/** Whether the store's owner has connected it to the rate service. Until then the app shows the Connect screen and calls no route but connect. */
export const connectedAtLoad = config.connected === true;

/** The store's country as the settings last read name it, for the header before any screen has loaded; null when it is not known. */
export const countryAtLoad = config.country ?? null;

/** The countries the store ships to, by code: { AU: 'Australia', NZ: 'New Zealand', … }. Empty when WooCommerce named none. */
export const countries = config.countries && typeof config.countries === 'object' ? config.countries : {};

export const links = {
	logs: config.logsUrl ?? '#',
	zones: config.zonesUrl ?? '#',
	products: config.productsUrl ?? '#',
	terms: 'https://tellship.com/apps/tellship-auspost-rates/terms',
	privacy: 'https://tellship.com/apps/tellship-auspost-rates/privacy',
};
