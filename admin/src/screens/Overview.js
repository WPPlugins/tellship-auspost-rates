import { useEffect } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { getOverview, links } from '../api';
import { checkWording, problemAddress, reasonSentence, setupCaption, shownSummary, timeOf } from '../format';
import { Card, Failure, Loading, Pill, useLoaded } from '../parts';
import LicenceCard from './LicenceCard';

const DOMAIN = 'tellship-auspost-rates';

/** The link beside a setup item. An item that is done can still be changed where that makes sense; one that is not gets the way to fix it. */
function fixFor( check, go ) {
	const done = check.status === 'ok';
	const fixes = {
		ship_from: [ __( 'Change', DOMAIN ), () => go( 'services' ) ],
		savings_band: [ done ? __( 'Change', DOMAIN ) : __( 'Choose band', DOMAIN ), () => go( 'services' ) ],
		zone: [ __( 'Manage zones', DOMAIN ), links.zones ],
		product_weights: done ? null : [ __( 'See products', DOMAIN ), links.products ],
	};
	const fix = fixes[ check.id ];
	if ( ! fix ) {
		return null;
	}
	const [ label, target ] = fix;
	return typeof target === 'string' ? (
		<a href={ target }>{ label }</a>
	) : (
		<button type="button" className="tpr-link" onClick={ target }>
			{ label }
		</button>
	);
}

/** Done, or "Needs you": amber for something to look at, red for something that stops checkout. The savings band asks only for a look. */
function SetupPill( { status, id } ) {
	if ( status === 'ok' ) {
		return <Pill tone="ok">{ __( 'Done', DOMAIN ) }</Pill>;
	}
	if ( id === 'savings_band' ) {
		return <Pill tone="warn">{ __( 'Look', DOMAIN ) }</Pill>;
	}
	return <Pill tone={ status === 'fail' ? 'bad' : 'warn' }>{ __( 'Needs you', DOMAIN ) }</Pill>;
}

export default function Overview( { go, onLive, onCountry } ) {
	const { loading, data, failure } = useLoaded( getOverview );
	useEffect( () => {
		if ( data ) {
			onLive( data.live );
			if ( data.country ) {
				onCountry( data.country );
			}
		}
	}, [ data, onLive, onCountry ] );
	if ( loading && ! data ) {
		return <Loading />;
	}
	if ( ! data ) {
		return <Failure failure={ failure } />;
	}
	const done = data.setup.filter( ( check ) => check.status === 'ok' ).length;
	return (
		<div className="tpr-columns">
			<div className="tpr-columns__main">
				<Failure failure={ failure } />
				{ data.gatewayProblem && (
					<p>
						<Pill tone="warn">{ __( 'Showing the settings as last read', DOMAIN ) }</Pill> { reasonSentence( data.gatewayProblem ) }
					</p>
				) }
				<Card title={ __( 'Checkout right now', DOMAIN ) }>
					<p className="tpr-muted">{ __( 'What your shoppers got from Australia Post Rates today.', DOMAIN ) }</p>
					<div className="tpr-figures">
						<div>
							<div className="tpr-muted">{ __( 'Quotes today', DOMAIN ) }</div>
							<div className="tpr-figure">{ data.today.quotes }</div>
							{ /* translators: %d: how many quotes */ }
							<div className="tpr-muted">{ sprintf( __( '%d priced by Australia Post', DOMAIN ), data.today.pricedByAuspost ) }</div>
						</div>
						<div>
							<div className="tpr-muted">{ __( 'Fallback or no rate', DOMAIN ) }</div>
							<div className="tpr-figure">{ data.today.fallbackOrNoRate }</div>
							<button type="button" className="tpr-link" onClick={ () => go( 'rate-log' ) }>
								{ __( 'See why', DOMAIN ) }
							</button>
						</div>
						<div>
							<div className="tpr-muted">{ __( 'Rates service', DOMAIN ) }</div>
							<div className="tpr-figure">{ data.lastQuote?.tookMs !== null && data.lastQuote?.tookMs !== undefined ? `${ data.lastQuote.tookMs } ms` : '—' }</div>
							<div className="tpr-muted">
								{ data.lastQuote
									? /* translators: %s: a time */
									  sprintf( __( 'Last answer %s', DOMAIN ), timeOf( data.lastQuote.createdAt ) )
									: __( 'No quote yet', DOMAIN ) }
							</div>
						</div>
					</div>
				</Card>
				<Card title={ __( 'Setup', DOMAIN ) }>
					<p className="tpr-muted">{ setupCaption( done, data.setup.length, data.live ) }</p>
					<ul className="tpr-checks">
						{ data.setup.map( ( check ) => {
							const { title, detail } = checkWording( check );
							return (
								<li key={ check.id }>
									<div>
										<div className="tpr-rate__name">{ title }</div>
										<div className="tpr-muted">{ detail }</div>
									</div>
									<div className="tpr-checks__right">
										<SetupPill status={ check.status } id={ check.id } />
										{ fixFor( check, go ) }
									</div>
								</li>
							);
						} ) }
					</ul>
				</Card>
			</div>
			<div className="tpr-columns__side">
				<LicenceCard />
				<Card title={ __( 'Last problem', DOMAIN ) }>
					{ data.lastProblem ? (
						<>
							<p>
								<Pill tone={ data.lastProblem.outcome === 'FALLBACK' ? 'warn' : 'bad' }>
									{ data.lastProblem.outcome === 'FALLBACK' ? __( 'Fallback shown', DOMAIN ) : __( 'No rate', DOMAIN ) }
								</Pill>{ ' ' }
								<span className="tpr-muted">{ timeOf( data.lastProblem.createdAt ) }</span>
							</p>
							<p>
								{ /* translators: %s: a postcode */ }
								{ sprintf( __( 'To %s.', DOMAIN ), data.lastProblem.postcode ) } { reasonSentence( data.lastProblem.reason ) } { shownSummary( data.lastProblem.rates ) }.
							</p>
							<button type="button" className="tpr-link" onClick={ () => go( 'rate-log', problemAddress( data.lastProblem ) ) }>
								{ __( 'Open this quote in the rate log', DOMAIN ) }
							</button>
						</>
					) : (
						<p className="tpr-muted">{ __( 'None in the last 30 days.', DOMAIN ) }</p>
					) }
				</Card>
				<Card title={ __( 'Improves without an update', DOMAIN ) }>
					<p className="tpr-muted">
						{ __( 'Prices, the service list and the options on these screens come from the TellShip rates service. Changes reach your checkout without installing a new plugin version.', DOMAIN ) }
					</p>
					<dl className="tpr-kv">
						<dt>{ __( 'Plugin', DOMAIN ) }</dt>
						<dd>{ data.versions.plugin }</dd>
						<dt>{ __( 'Price list', DOMAIN ) }</dt>
						<dd>{ data.priceList ? `Australia Post ${ data.priceList }` : __( 'Shown once Australia Post has priced a quote', DOMAIN ) }</dd>
						<dt>{ __( 'Store', DOMAIN ) }</dt>
						<dd>{ data.storeId ?? __( 'Not registered yet', DOMAIN ) }</dd>
						<dt>{ __( 'Rates service', DOMAIN ) }</dt>
						<dd className="tpr-break">{ data.gatewayUrl }</dd>
					</dl>
				</Card>
			</div>
		</div>
	);
}
