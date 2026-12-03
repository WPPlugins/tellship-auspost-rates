import { useCallback, useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { addressOf, screenAt } from './address';
import { connectedAtLoad, countryAtLoad } from './api';
import { byline } from './format';
import { Pill } from './parts';
import Connect from './screens/Connect';
import Diagnostics from './screens/Diagnostics';
import Overview from './screens/Overview';
import Packaging from './screens/Packaging';
import RateLog from './screens/RateLog';
import Services from './screens/Services';
import TestRates from './screens/TestRates';

const DOMAIN = 'tellship-auspost-rates';

const SCREENS = {
	overview: Overview,
	services: Services,
	packaging: Packaging,
	'test-rates': TestRates,
	'rate-log': RateLog,
	diagnostics: Diagnostics,
};

/** The screen named in the address after #, so a reload or a shared link opens the same one. */
const screenInAddress = () => screenAt( window.location.hash, Object.keys( SCREENS ) );

export default function App() {
	const [ { screen, params }, setScreen ] = useState( screenInAddress );
	const [ live, setLive ] = useState( null );
	// Whether the store's owner has connected it to the rate service. Until then: one card, no tabs, no call.
	const [ connected, setConnected ] = useState( connectedAtLoad );
	// The store's country and currency, for the header and for any screen that names them. A screen that reads the settings says what it found.
	const [ country, setCountry ] = useState( countryAtLoad );
	useEffect( () => {
		const follow = () => setScreen( screenInAddress() );
		window.addEventListener( 'hashchange', follow );
		return () => window.removeEventListener( 'hashchange', follow );
	}, [] );
	const go = useCallback( ( name, openWith ) => {
		window.location.hash = addressOf( name, openWith );
	}, [] );

	const tabs = [
		[ 'overview', __( 'Overview', DOMAIN ) ],
		[ 'services', __( 'Services & pricing', DOMAIN ) ],
		[ 'packaging', __( 'Packaging', DOMAIN ) ],
		[ 'test-rates', __( 'Test rates', DOMAIN ) ],
		[ 'rate-log', __( 'Rate log', DOMAIN ) ],
		[ 'diagnostics', __( 'Diagnostics', DOMAIN ) ],
	];
	if ( ! connected ) {
		return (
			<div className="tpr">
				<div className="tpr-header">
					<div className="tpr-header__title">
						<h1>{ __( 'TellShip Australia Post Rates', DOMAIN ) }</h1>
						<Pill tone="warn">{ __( 'Not connected', DOMAIN ) }</Pill>
					</div>
					<span className="tpr-muted">{ __( 'by TellShip', DOMAIN ) }</span>
				</div>
				<Connect onConnected={ () => setConnected( true ) } />
			</div>
		);
	}
	const Screen = SCREENS[ screen ];
	return (
		<div className="tpr">
			<div className="tpr-header">
				<div className="tpr-header__title">
					<h1>{ __( 'TellShip Australia Post Rates', DOMAIN ) }</h1>
					{ live === true && <Pill tone="ok">{ __( 'Live at checkout', DOMAIN ) }</Pill> }
					{ live === false && <Pill tone="bad">{ __( 'Not live: finish setup', DOMAIN ) }</Pill> }
				</div>
				<span className="tpr-muted">{ byline( country ) }</span>
			</div>
			<nav className="tpr-tabs" aria-label={ __( 'Australia Post Rates sections', DOMAIN ) }>
				{ tabs.map( ( [ name, label ] ) => (
					<a key={ name } href={ `#/${ name }` } className={ name === screen ? 'is-current' : '' } aria-current={ name === screen ? 'page' : undefined }>
						{ label }
					</a>
				) ) }
			</nav>
			<Screen go={ go } onLive={ setLive } onCountry={ setCountry } country={ country } params={ params } />
		</div>
	);
}
