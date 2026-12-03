import { Button } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { connect, links } from '../api';
import { Card, Failure } from '../parts';

const DOMAIN = 'tellship-auspost-rates';

/**
 * What a store sees before its owner has connected it to TellShip's rate service. The plugin has called nothing yet and calls
 * nothing until the button is pressed; the card says what is sent from then on. Drawn in mockups/Connect.html.
 */
export default function Connect( { onConnected } ) {
	const [ busy, setBusy ] = useState( false );
	const [ refused, setRefused ] = useState( null );
	const press = () => {
		setBusy( true );
		setRefused( null );
		connect().then( onConnected, ( refusal ) => {
			setRefused( refusal );
			setBusy( false );
		} );
	};
	return (
		<Card title={ __( 'Connect to TellShip’s rate service', DOMAIN ) }>
			<p>{ __( 'This plugin gets Australia Post prices from TellShip’s rate service. It has not contacted the service, and will not until you connect.', DOMAIN ) }</p>
			<dl className="tpr-sent">
				<dt>{ __( 'When you connect', DOMAIN ) }</dt>
				<dd>{ __( 'A request to register this store. Nothing about the store is sent, not even its address. The service answers with a store id and a secret, which are kept in this site’s options.', DOMAIN ) }</dd>
				<dt>{ __( 'When you open or save these settings', DOMAIN ) }</dt>
				<dd>{ __( 'Your settings: the postcode you ship from, your services and their names, your percentages, savings band, rounding, free shipping and flat rate, your boxes, packing rules and satchels.', DOMAIN ) }</dd>
				<dt>{ __( 'Each time a price is needed', DOMAIN ) }</dt>
				<dd>{ __( 'The destination postcode and country, the cart’s weight, size and order value, and for each product its id, SKU, name, quantity, weight and dimensions.', DOMAIN ) }</dd>
				<dt>{ __( 'Never', DOMAIN ) }</dt>
				<dd>{ __( 'Shopper names, street addresses, email addresses, phone numbers or payment details.', DOMAIN ) }</dd>
			</dl>
			<p>
				<a href={ links.terms } target="_blank" rel="noreferrer">
					{ __( 'Terms', DOMAIN ) }
				</a>
				{ ' · ' }
				<a href={ links.privacy } target="_blank" rel="noreferrer">
					{ __( 'Privacy policy', DOMAIN ) }
				</a>
			</p>
			<Failure failure={ refused } />
			<div className="tpr-actions">
				<Button variant="primary" onClick={ press } isBusy={ busy } disabled={ busy }>
					{ __( 'Connect to TellShip', DOMAIN ) }
				</Button>
			</div>
			<p className="tpr-hint">{ __( 'Free for 100 quotes a day. Until you connect, checkout shows no prices from this plugin; your other shipping methods are not affected.', DOMAIN ) }</p>
		</Card>
	);
}
