import { Button } from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { countries, findProducts, getSettings, testRates } from '../api';
import { centsFromDollars, productFill, productSummary, reasonSentence, toText } from '../format';
import { packedLines } from '../packaging-form';
import { Card, CopyButton, Failure, NotShownList, Pill, RateList } from '../parts';

const DOMAIN = 'tellship-auspost-rates';

/** The cart to send, or the problems in what was typed. */
function cartFrom( form ) {
	const problems = [];
	const number = ( text ) => ( /^\d+([.,]\d+)?$/.test( text.trim() ) ? Number( text.trim().replace( ',', '.' ) ) : undefined );
	const cart = { destinationCountry: form.country, destinationPostcode: form.postcode.trim(), weightKg: number( form.weight ) };
	if ( cart.destinationPostcode === '' ) {
		problems.push( __( 'Postcode: type a postcode.', DOMAIN ) );
	}
	if ( cart.weightKg === undefined ) {
		problems.push( __( 'Weight: type a weight in kg such as 2.0.', DOMAIN ) );
	}
	const sides = [ form.length, form.width, form.height ];
	if ( sides.some( ( side ) => side.trim() !== '' ) ) {
		const [ length, width, height ] = sides.map( number );
		if ( [ length, width, height ].includes( undefined ) ) {
			problems.push( __( 'Size: type all three sides in cm, or none.', DOMAIN ) );
		} else {
			cart.dimensionsCm = { length, width, height };
		}
	}
	if ( form.orderValue.trim() !== '' ) {
		const ore = centsFromDollars( form.orderValue );
		if ( ore === undefined ) {
			problems.push( __( 'Order value: type an amount in dollars such as 100 or 14.95.', DOMAIN ) );
		} else {
			cart.orderValueOre = ore;
		}
	}
	return problems.length > 0 ? { problems } : { cart };
}

/** Finds a product by name or SKU; choosing one hands its weight and size to onChoose. */
function FindProduct( { onChoose } ) {
	const [ search, setSearch ] = useState( '' );
	const [ found, setFound ] = useState( null );
	const [ chosen, setChosen ] = useState( null );
	const [ failure, setFailure ] = useState( null );
	const [ busy, setBusy ] = useState( false );
	const find = () => {
		if ( search.trim() === '' ) {
			return;
		}
		setBusy( true );
		setFailure( null );
		setChosen( null );
		findProducts( search.trim() )
			.then( ( answer ) => setFound( answer.products ), setFailure )
			.finally( () => setBusy( false ) );
	};
	const choose = ( product ) => {
		onChoose( productFill( product ) );
		setChosen( product );
		setFound( null );
	};
	// Enter in this box finds; it must not send the cart form the box sits in.
	const findOnEnter = ( event ) => {
		if ( event.key === 'Enter' ) {
			event.preventDefault();
			find();
		}
	};
	return (
		<div>
			<label className="tpr-label" htmlFor="tpr-test-find">
				{ __( 'Find a product', DOMAIN ) }
			</label>
			<div className="tpr-find">
				<input id="tpr-test-find" className="tpr-in tpr-find__box" placeholder={ __( 'Name or SKU', DOMAIN ) } value={ search } onChange={ ( event ) => setSearch( event.target.value ) } onKeyDown={ findOnEnter } />
				<Button variant="secondary" isBusy={ busy } disabled={ busy } onClick={ find }>
					{ __( 'Find', DOMAIN ) }
				</Button>
			</div>
			<p className="tpr-hint">{ __( 'Fills the weight and size below. Optional.', DOMAIN ) }</p>
			<Failure failure={ failure } />
			<div aria-live="polite">
				{ found && found.length === 0 && <p className="tpr-muted">{ __( 'No product that ships matches.', DOMAIN ) }</p> }
				{ found && found.length > 0 && (
					<ul className="tpr-found" aria-label={ __( 'Products found', DOMAIN ) }>
						{ found.map( ( product ) => (
							<li key={ product.id }>
								<button type="button" className="tpr-link" onClick={ () => choose( product ) }>
									{ productSummary( product ) }
								</button>
							</li>
						) ) }
					</ul>
				) }
				{ chosen && (
					<p className="tpr-muted">
						{ /* translators: %s: a product's name */ }
						{ sprintf( __( 'Filled from %s.', DOMAIN ), chosen.name ) }
					</p>
				) }
			</div>
		</div>
	);
}

export default function TestRates( { go, country } ) {
	const [ form, setForm ] = useState( { country: 'AU', postcode: '', weight: '2.0', length: '', width: '', height: '', orderValue: '' } );
	const [ serviceNames, setServiceNames ] = useState( {} );
	// What the price steps say of the store's savings band and rounding; null until the settings are read.
	const [ pricing, setPricing ] = useState( { band: null, rounding: null } );
	const [ result, setResult ] = useState( null );
	const [ failure, setFailure ] = useState( null );
	const [ busy, setBusy ] = useState( false );
	const set = ( change ) => setForm( ( before ) => ( { ...before, ...change } ) );

	useEffect( () => {
		// Only for the names of the services not shown; the screen works without them.
		getSettings().then(
			( answer ) => {
				setServiceNames( Object.fromEntries( answer.options.services.map( ( service ) => [ service.code, service.name ] ) ) );
				setPricing( { band: answer.settings.savingsBand ?? null, rounding: ( answer.options.rounding ?? [] ).find( ( option ) => option.value === answer.settings.rounding )?.label ?? null } );
			},
			() => {}
		);
	}, [] );

	const submit = ( event ) => {
		event.preventDefault();
		const { cart, problems } = cartFrom( form );
		if ( problems ) {
			setFailure( { message: __( 'The cart could not be read', DOMAIN ), problems } );
			return;
		}
		setBusy( true );
		setFailure( null );
		const started = Date.now();
		testRates( cart )
			.then( ( quote ) => setResult( { quote, cart, tookMs: Date.now() - started } ), setFailure )
			.finally( () => setBusy( false ) );
	};

	return (
		<div className="tpr-columns">
			<form className="tpr-columns__side" onSubmit={ submit }>
				<Card title={ __( 'Try a cart', DOMAIN ) }>
					<p className="tpr-muted">{ __( 'Asks the rates service exactly as checkout does, with your saved settings.', DOMAIN ) }</p>
					<FindProduct onChoose={ set } />
					<div>
						<label className="tpr-label" htmlFor="tpr-test-country">
							{ __( 'Deliver to', DOMAIN ) }
						</label>
						<select id="tpr-test-country" className="tpr-in" value={ form.country } onChange={ ( event ) => set( { country: event.target.value } ) }>
							{ Object.entries( { AU: __( 'Australia', DOMAIN ), ...countries } ).map( ( [ code, name ] ) => (
								<option key={ code } value={ code }>
									{ name }
								</option>
							) ) }
						</select>
					</div>
					<div className="tpr-row">
						<div>
							<label className="tpr-label" htmlFor="tpr-test-postcode">
								{ __( 'Postcode', DOMAIN ) }
							</label>
							<input id="tpr-test-postcode" className="tpr-in tpr-in--num" value={ form.postcode } onChange={ ( event ) => set( { postcode: event.target.value } ) } />
						</div>
						<div>
							<label className="tpr-label" htmlFor="tpr-test-weight">
								{ __( 'Weight', DOMAIN ) }
							</label>
							<input id="tpr-test-weight" className="tpr-in tpr-in--num" value={ form.weight } onChange={ ( event ) => set( { weight: event.target.value } ) } /> kg
						</div>
					</div>
					<fieldset className="tpr-fieldset">
						<legend className="tpr-label">
							{ __( 'Size in cm', DOMAIN ) } <span className="tpr-muted">{ __( '(optional)', DOMAIN ) }</span>
						</legend>
						<input className="tpr-in tpr-in--num" aria-label={ __( 'Length', DOMAIN ) } placeholder="L" value={ form.length } onChange={ ( event ) => set( { length: event.target.value } ) } />{ ' ' }
						<input className="tpr-in tpr-in--num" aria-label={ __( 'Width', DOMAIN ) } placeholder="W" value={ form.width } onChange={ ( event ) => set( { width: event.target.value } ) } />{ ' ' }
						<input className="tpr-in tpr-in--num" aria-label={ __( 'Height', DOMAIN ) } placeholder="H" value={ form.height } onChange={ ( event ) => set( { height: event.target.value } ) } />
					</fieldset>
					<div>
						<label className="tpr-label" htmlFor="tpr-test-value">
							{ __( 'Order value', DOMAIN ) }
						</label>
						$ <input id="tpr-test-value" className="tpr-in tpr-in--num" value={ form.orderValue } onChange={ ( event ) => set( { orderValue: event.target.value } ) } />
						<p className="tpr-hint">{ __( 'Decides whether free shipping applies.', DOMAIN ) }</p>
					</div>
					<div className="tpr-actions">
						<Button variant="primary" type="submit" isBusy={ busy } disabled={ busy }>
							{ __( 'Get rates', DOMAIN ) }
						</Button>
						<span className="tpr-muted">{ __( 'Saved in the rate log as a test.', DOMAIN ) }</span>
					</div>
				</Card>
			</form>
			<div className="tpr-columns__main" aria-live="polite">
				<Failure failure={ failure } />
				{ result && (
					<Card
						title={ __( 'Checkout would show', DOMAIN ) }
						aside={
							<Pill tone={ result.quote.outcome === 'PRICED' || result.quote.outcome === 'FREE' ? 'ok' : 'warn' }>
								{ /* translators: 1: how many rates, 2: milliseconds */ }
								{ sprintf( __( '%1$d rates · %2$d ms', DOMAIN ), result.quote.rates.length, result.tookMs ) }
							</Pill>
						}
					>
						{ result.quote.reason && <p>{ reasonSentence( result.quote.reason ) }</p> }
						{ result.quote.rates.length > 0 ? <RateList rates={ result.quote.rates } table band={ pricing.band } rounding={ pricing.rounding } /> : <p className="tpr-muted">{ __( 'Nothing from Australia Post Rates.', DOMAIN ) }</p> }
						{ result.quote.notShown.length > 0 && (
							<>
								<h2 className="tpr-subhead">{ __( 'Not shown, and why', DOMAIN ) }</h2>
								<NotShownList notShown={ result.quote.notShown } serviceNames={ serviceNames } onChange={ () => go( 'services' ) } />
							</>
						) }
						<dl className="tpr-kv">
							<dt>{ __( 'Sent', DOMAIN ) }</dt>
							<dd>
								{ result.quote.fromPostcode ?? '' } → { toText( { postcode: result.cart.destinationPostcode, country: result.cart.destinationCountry }, countries ) } · { result.cart.weightKg } kg · { __( '1 parcel', DOMAIN ) } · { country?.currency ?? 'AUD' }
							</dd>
							{ result.quote.packed.length > 0 && (
								<>
									<dt>{ __( 'Packed in', DOMAIN ) }</dt>
									<dd>
										{ packedLines( result.quote.packed ).map( ( line, index ) => (
											<div key={ index } className="tpr-packed">
												<div className="tpr-rate__name">{ line.title }</div>
												<div className="tpr-steps">{ line.detail }</div>
											</div>
										) ) }
									</dd>
								</>
							) }
							<dt>{ __( 'Quote reference', DOMAIN ) }</dt>
							<dd>{ result.quote.quoteRef ? <>{ result.quote.quoteRef } <CopyButton className="tpr-link" text={ result.quote.quoteRef } label={ __( 'Copy', DOMAIN ) } /></> : '—' }</dd>
						</dl>
						{ result.quote.outcome === 'PRICED' && <p className="tpr-small tpr-muted">{ result.quote.vatInclusive ? __( 'Prices include GST.', DOMAIN ) : __( 'Prices do not include GST.', DOMAIN ) }</p> }
					</Card>
				) }
			</div>
		</div>
	);
}
