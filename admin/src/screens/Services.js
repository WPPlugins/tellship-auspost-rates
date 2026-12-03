import { Button, Notice } from '@wordpress/components';
import { useCallback, useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { getSettings, saveSettings, testRates } from '../api';
import { countryOf, formFromSettings, serviceGroups, settingsFromForm } from '../settings-form';
import { Card, Failure, Loading, Pill, RateList } from '../parts';

const DOMAIN = 'tellship-auspost-rates';

/** What checkout shows for 2 kg sent to the store's own postcode, with the settings as saved. */
function AtCheckout( { shipFrom, savedAt } ) {
	const [ quote, setQuote ] = useState( null );
	useEffect( () => {
		setQuote( null );
		if ( shipFrom ) {
			testRates( { destinationPostcode: shipFrom, weightKg: 2 } ).then( setQuote, () => setQuote( { rates: [] } ) );
		}
	}, [ shipFrom, savedAt ] );
	return (
		<aside className="tpr-card tpr-card--dark">
			<h2>{ __( 'At checkout', DOMAIN ) }</h2>
			{ shipFrom ? (
				<>
					{ /* translators: %s: a postcode */ }
					<p>{ sprintf( __( '2 kg from %1$s to %1$s, with your saved settings.', DOMAIN ), shipFrom ) }</p>
					<div className="tpr-card__inset">{ quote ? <RateList rates={ quote.rates } /> : <Loading /> }</div>
					<p className="tpr-small">{ __( 'Calculated from Australia Post’s published prices.', DOMAIN ) }</p>
				</>
			) : (
				<p>{ __( 'Save a ship-from postcode to see your checkout prices here.', DOMAIN ) }</p>
			) }
		</aside>
	);
}

export default function Services( { onCountry } ) {
	const [ answer, setAnswer ] = useState( null );
	const [ form, setForm ] = useState( null );
	const [ failure, setFailure ] = useState( null );
	const [ saving, setSaving ] = useState( false );
	const [ savedAt, setSavedAt ] = useState( null );

	const take = useCallback(
		( loaded ) => {
			setAnswer( loaded );
			setForm( formFromSettings( loaded.settings ) );
			onCountry( countryOf( loaded ) );
		},
		[ onCountry ]
	);
	useEffect( () => {
		getSettings().then( take, setFailure );
	}, [ take ] );

	if ( ! form ) {
		return failure ? <Failure failure={ failure } /> : <Loading />;
	}
	const { options } = answer;
	// The bands to choose from, as the gateway lists them.
	const bands = options.savingsBands ?? [];
	const names = Object.fromEntries( options.services.map( ( service ) => [ service.code, service.name ] ) );
	const limits = Object.fromEntries( options.services.map( ( service ) => [ service.code, service.maxWeightKg ] ) );
	const set = ( change ) => setForm( ( before ) => ( { ...before, ...change } ) );
	const setService = ( code, change ) =>
		setForm( ( before ) => ( { ...before, services: before.services.map( ( service ) => ( service.code === code ? { ...service, ...change } : service ) ) } ) );
	const groups = serviceGroups( options.services, form.services );

	const save = () => {
		const result = settingsFromForm( form, names );
		if ( result.problems ) {
			setFailure( { message: __( 'The settings were not saved', DOMAIN ), problems: result.problems } );
			return;
		}
		setSaving( true );
		setFailure( null );
		saveSettings( result.settings )
			.then( ( saved ) => {
				take( saved );
				setSavedAt( Date.now() );
			}, setFailure )
			.finally( () => setSaving( false ) );
	};

	return (
		<div className="tpr-columns">
			<div className="tpr-columns__main">
				<Card title={ __( 'Services', DOMAIN ) }>
					<p className="tpr-muted">{ __( 'Switch a service off, rename it for your shoppers, or nudge its price.', DOMAIN ) }</p>
					<div className="tpr-scroll">
						<table className="tpr-table">
							<thead>
								<tr>
									<th scope="col">{ __( 'Offer', DOMAIN ) }</th>
									<th scope="col">{ __( 'Australia Post service', DOMAIN ) }</th>
									<th scope="col">{ __( 'Name at checkout', DOMAIN ) }</th>
									<th scope="col">{ __( 'Your adjustment', DOMAIN ) }</th>
								</tr>
							</thead>
							{ groups.map( ( group ) => (
								<tbody key={ group.scope }>
									<tr className="tpr-table__group">
										<th scope="rowgroup" colSpan={ 4 }>
											{ group.title }
										</th>
									</tr>
									{ group.rows.map( ( service ) => {
										const name = names[ service.code ];
										return (
											<tr key={ service.code }>
												<td>
													{ /* translators: %s: an Australia Post service */ }
													<input type="checkbox" checked={ service.enabled } aria-label={ sprintf( __( 'Offer %s', DOMAIN ), name ) } onChange={ ( event ) => setService( service.code, { enabled: event.target.checked } ) } />
												</td>
												<td>
													<div className="tpr-rate__name">{ name }</div>
													{ /* translators: %d: a weight in kg */ }
													{ limits[ service.code ] > 0 && <div className="tpr-small tpr-muted">{ sprintf( __( 'up to %d kg', DOMAIN ), limits[ service.code ] ) }</div> }
												</td>
												<td>
													{ /* translators: %s: an Australia Post service */ }
													<input className="tpr-in" value={ service.label } aria-label={ sprintf( __( 'Name at checkout for %s', DOMAIN ), name ) } onChange={ ( event ) => setService( service.code, { label: event.target.value } ) } />
												</td>
												<td>
													{ /* translators: %s: an Australia Post service */ }
													<input className="tpr-in tpr-in--num" value={ service.adjustment } aria-label={ sprintf( __( 'Adjustment for %s', DOMAIN ), name ) } onChange={ ( event ) => setService( service.code, { adjustment: event.target.value } ) } /> %
												</td>
											</tr>
										);
									} ) }
								</tbody>
							) ) }
						</table>
					</div>
					<p className="tpr-hint">{ __( 'A shopper in Australia is offered the first two; a shopper in another country, the last two. Tick an international service to sell overseas.', DOMAIN ) }</p>
				</Card>
				{ bands.length > 0 && (
					<Card title={ __( 'Savings band', DOMAIN ) }>
						<label className="tpr-label" htmlFor="tpr-band">
							{ __( 'Your band', DOMAIN ) }
						</label>
						<select id="tpr-band" className="tpr-in" value={ form.savingsBand } onChange={ ( event ) => set( { savingsBand: Number( event.target.value ) } ) }>
							{ bands.map( ( band ) => (
								<option key={ band.value } value={ band.value }>
									{ band.label }
								</option>
							) ) }
						</select>
						<p className="tpr-hint">{ __( 'Australia Post discounts its prices by the band your account is on. Choose the band your account shows.', DOMAIN ) }</p>
						<p className="tpr-hint">
							<Pill tone="warn">{ __( 'Check this', DOMAIN ) }</Pill> { __( 'Nobody can verify your band for you: on the wrong band every price at checkout is wrong.', DOMAIN ) }
						</p>
					</Card>
				) }
				<Card title={ __( 'What shoppers see', DOMAIN ) }>
					<div className="tpr-row">
						<fieldset className="tpr-fieldset">
							<legend className="tpr-label">{ __( 'Rates shown', DOMAIN ) }</legend>
							{ options.ratesShown.map( ( option ) => (
								<label className="tpr-check" key={ option.value }>
									<input type="radio" name="tpr-rates-shown" checked={ form.ratesShown === option.value } onChange={ () => set( { ratesShown: option.value } ) } /> { option.label }
								</label>
							) ) }
						</fieldset>
						<div>
							<label className="tpr-label" htmlFor="tpr-rounding">
								{ __( 'Round prices', DOMAIN ) }
							</label>
							<select id="tpr-rounding" className="tpr-in" value={ form.rounding } onChange={ ( event ) => set( { rounding: event.target.value } ) }>
								{ options.rounding.map( ( option ) => (
									<option key={ option.value } value={ option.value }>
										{ option.label }
									</option>
								) ) }
							</select>
							<p className="tpr-hint">{ __( 'Applied last, after the adjustment.', DOMAIN ) }</p>
						</div>
					</div>
					<p className="tpr-hint">{ __( 'Australia Post’s prices within Australia include GST. Where your store taxes shipping, the GST is shown as part of the price, not added on top. Your flat rate is what the shopper pays, GST included.', DOMAIN ) }</p>
				</Card>
				<Card title={ __( 'Free shipping', DOMAIN ) }>
					<label className="tpr-check">
						<input type="checkbox" checked={ form.freeShippingOn } onChange={ ( event ) => set( { freeShippingOn: event.target.checked } ) } /> { __( 'Ship free when the order is at least', DOMAIN ) }
					</label>{ ' ' }
					$ <input className="tpr-in tpr-in--num" value={ form.freeShippingFrom } aria-label={ __( 'Free shipping threshold', DOMAIN ) } disabled={ ! form.freeShippingOn } onChange={ ( event ) => set( { freeShippingFrom: event.target.value } ) } />
					<div>
						<label className="tpr-label" htmlFor="tpr-free-label">
							{ __( 'Name at checkout', DOMAIN ) }
						</label>
						<input id="tpr-free-label" className="tpr-in" value={ form.freeShippingLabel } disabled={ ! form.freeShippingOn } onChange={ ( event ) => set( { freeShippingLabel: event.target.value } ) } />
					</div>
				</Card>
				<Card title={ __( 'When Australia Post can’t price a cart', DOMAIN ) }>
					<p className="tpr-muted">{ __( 'Too heavy, a postcode Australia Post doesn’t serve, or the rates service is slow.', DOMAIN ) }</p>
					<label className="tpr-check">
						<input type="radio" name="tpr-fallback" checked={ form.fallbackOn } onChange={ () => set( { fallbackOn: true } ) } /> { __( 'Offer a flat rate of', DOMAIN ) }
					</label>{ ' ' }
					$ <input className="tpr-in tpr-in--num" value={ form.fallbackPrice } aria-label={ __( 'Fallback price', DOMAIN ) } disabled={ ! form.fallbackOn } onChange={ ( event ) => set( { fallbackPrice: event.target.value } ) } />, { __( 'called', DOMAIN ) }{ ' ' }
					<input className="tpr-in" value={ form.fallbackLabel } aria-label={ __( 'Fallback name', DOMAIN ) } disabled={ ! form.fallbackOn } onChange={ ( event ) => set( { fallbackLabel: event.target.value } ) } />
					<div>
						<label className="tpr-check">
							<input type="radio" name="tpr-fallback" checked={ ! form.fallbackOn } onChange={ () => set( { fallbackOn: false } ) } /> { __( 'Offer nothing from Australia Post Rates', DOMAIN ) }
						</label>
					</div>
				</Card>
				<Card title={ __( 'Ship from', DOMAIN ) }>
					<label className="tpr-label" htmlFor="tpr-ship-from">
						{ __( 'Postcode', DOMAIN ) }
					</label>
					<input id="tpr-ship-from" className="tpr-in tpr-in--num" value={ form.shipFromPostcode } onChange={ ( event ) => set( { shipFromPostcode: event.target.value } ) } />
					<p className="tpr-hint">{ __( 'Filled from your store address. Australia Post prices are for parcels sent from Australia, so there is no country to choose.', DOMAIN ) }</p>
				</Card>
				<Failure failure={ failure } />
				{ savedAt && ! failure && (
					<Notice status="success" isDismissible={ false }>
						{ __( 'Saved.', DOMAIN ) }
					</Notice>
				) }
				<div className="tpr-actions">
					<Button variant="primary" isBusy={ saving } disabled={ saving } onClick={ save }>
						{ __( 'Save changes', DOMAIN ) }
					</Button>
					<span className="tpr-muted">{ __( 'Applies from the next checkout. Nothing to publish.', DOMAIN ) }</span>
				</div>
			</div>
			<div className="tpr-columns__side">
				<AtCheckout shipFrom={ answer.settings.shipFromPostcode } savedAt={ savedAt } />
			</div>
		</div>
	);
}
