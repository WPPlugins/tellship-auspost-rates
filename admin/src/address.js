/** The screen named after # and what it should open with: "#/rate-log?filter=none&open=398". An unknown screen is the overview. */
export function screenAt( hash, screens ) {
	const [ name, query = '' ] = hash.replace( /^#\/?/, '' ).split( '?' );
	if ( ! screens.includes( name ) ) {
		return { screen: 'overview', params: {} };
	}
	return { screen: name, params: Object.fromEntries( new URLSearchParams( query ) ) };
}

export function addressOf( screen, params = {} ) {
	const query = new URLSearchParams( params ).toString();
	return `#/${ screen }${ query ? `?${ query }` : '' }`;
}
