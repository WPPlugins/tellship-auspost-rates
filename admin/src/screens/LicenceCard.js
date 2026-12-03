import { Button } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { activateLicence, getLicence, removeLicence } from '../api';
import { featureLine, licenceView, limitReachedNotice } from '../licence';
import { Card, Failure, Loading, Pill, useLoaded } from '../parts';

const DOMAIN = 'tellship-auspost-rates';

/**
 * The Licence card on Overview. It shows what the TellShip service answers for the site's key; nothing in the plugin is switched off
 * without one. The key is typed here and sent to the site; it never comes back to the browser, only its last four characters do.
 */
export default function LicenceCard() {
	const { loading, data, failure, setData } = useLoaded( getLicence );
	const [ key, setKey ] = useState( '' );
	const [ changing, setChanging ] = useState( false );
	const [ busy, setBusy ] = useState( false );
	const [ refused, setRefused ] = useState( null );

	if ( loading && ! data ) {
		return (
			<Card title={ __( 'Licence', DOMAIN ) }>
				<Loading />
			</Card>
		);
	}
	if ( ! data ) {
		return (
			<Card title={ __( 'Licence', DOMAIN ) }>
				<Failure failure={ failure } />
			</Card>
		);
	}

	const view = licenceView( data );
	const notice = limitReachedNotice( data );
	const fieldOpen = view.field || changing;

	const send = ( work ) => {
		setBusy( true );
		setRefused( null );
		return work()
			.then(
				( answer ) => {
					setData( answer );
					setKey( '' );
					setChanging( false );
				},
				( refusal ) => setRefused( refusal )
			)
			.finally( () => setBusy( false ) );
	};
	const activate = ( event ) => {
		event.preventDefault();
		send( () => activateLicence( key ) );
	};
	const remove = () => send( removeLicence );

	return (
		<Card title={ __( 'Licence', DOMAIN ) } aside={ <Pill tone={ view.pill.tone }>{ view.pill.label }</Pill> }>
			{ notice && (
				<p className="tpr-alert" role="status">
					<strong>{ notice.used }</strong> { notice.rest }
				</p>
			) }
			<p className="tpr-headline">{ view.headline }</p>
			{ view.lines.map( ( line ) => (
				<p key={ line } className={ data.status === 'NONE' ? 'tpr-muted' : undefined }>
					{ line }
				</p>
			) ) }
			{ view.features.length > 0 && (
				<ul className="tpr-features">
					{ view.features.map( ( feature ) => (
						<li key={ feature.title }>{ featureLine( feature ) }</li>
					) ) }
				</ul>
			) }
			{ view.link && ! fieldOpen && (
				<p>
					<a href={ view.link.url } target="_blank" rel="noreferrer">
						{ view.link.label }
					</a>
				</p>
			) }
			{ view.kept && ! fieldOpen && (
				<div className="tpr-key">
					<span className="tpr-key__ending">
						{ data.key.ending
							? /* translators: %s: the last characters of a licence key */
							  sprintf( __( 'Key ending %s', DOMAIN ), data.key.ending )
							: __( 'Key saved', DOMAIN ) }
					</span>
					<span className="tpr-key__acts">
						<button type="button" className="tpr-link" onClick={ () => setChanging( true ) } disabled={ busy }>
							{ __( 'Change', DOMAIN ) }
						</button>
						<button type="button" className="tpr-link" onClick={ remove } disabled={ busy }>
							{ __( 'Remove', DOMAIN ) }
						</button>
					</span>
				</div>
			) }
			{ fieldOpen && (
				<form onSubmit={ activate } className="tpr-key-form">
					<label className="tpr-label" htmlFor="tpr-licence-key">
						{ __( 'Licence key', DOMAIN ) }
					</label>
					{ view.kept && data.key.ending && (
						<p className="tpr-hint">
							{ /* translators: %s: the last characters of a licence key */ }
							{ sprintf( __( 'The saved key ends in %s.', DOMAIN ), data.key.ending ) }
						</p>
					) }
					<input
						id="tpr-licence-key"
						className="tpr-in tpr-in--wide tpr-in--mono"
						type="text"
						value={ key }
						onChange={ ( event ) => setKey( event.target.value ) }
						placeholder={ __( 'Paste your key', DOMAIN ) }
						autoComplete="off"
						spellCheck={ false }
						aria-invalid={ view.invalid && key === '' ? true : undefined }
					/>
					<Failure failure={ refused } />
					<div className="tpr-key-form__acts">
						<Button type="submit" variant="primary" isBusy={ busy } disabled={ busy || key.trim() === '' }>
							{ __( 'Activate', DOMAIN ) }
						</Button>
						{ view.kept && (
							<button type="button" className="tpr-link" onClick={ remove } disabled={ busy }>
								{ __( 'Remove', DOMAIN ) }
							</button>
						) }
						{ changing && (
							<button type="button" className="tpr-link" onClick={ () => setChanging( false ) } disabled={ busy }>
								{ __( 'Cancel', DOMAIN ) }
							</button>
						) }
						{ view.link && (
							<a href={ view.link.url } target="_blank" rel="noreferrer">
								{ view.link.label }
							</a>
						) }
					</div>
				</form>
			) }
			{ ! fieldOpen && <Failure failure={ refused } /> }
		</Card>
	);
}
