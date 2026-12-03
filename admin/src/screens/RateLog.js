import { useCallback, useEffect, useRef, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { countries, getRateLog, getSettings } from '../api';
import { cartSummary, dollars, outcomeOf, parcelText, reasonSentence, shownSummary, supportText, timeOf, toText } from '../format';
import { packedLines } from '../packaging-form';
import { Card, CopyButton, Failure, Loading, NotShownList, Pill, RateList, useLoaded } from '../parts';

const DOMAIN = 'tellship-auspost-rates';

/**
 * The details open below the table, which on a long log is below the fold: without a move the click looks like it did nothing.
 * So the card is brought into view and given the focus, for each quote opened.
 */
function useBroughtIntoView( key ) {
	const ref = useRef( null );
	useEffect( () => {
		const card = ref.current;
		if ( ! card ) {
			return;
		}
		const calm = window.matchMedia?.( '(prefers-reduced-motion: reduce)' ).matches;
		card.focus( { preventScroll: true } );
		card.scrollIntoView?.( { behavior: calm ? 'auto' : 'smooth', block: 'start' } );
	}, [ key ] );
	return ref;
}

function Details( { entry, serviceNames } ) {
	const { label, tone } = outcomeOf( entry );
	const card = useBroughtIntoView( entry.id );
	return (
		<section className="tpr-card tpr-card--open" ref={ card } tabIndex={ -1 }>
			<div className="tpr-card__head">
				<div>
					<h2>
						{ /* translators: 1: a time, 2: a postcode */ }
						{ sprintf( __( '%1$s · to %2$s', DOMAIN ), timeOf( entry.createdAt ), toText( entry, countries ) ) }
					</h2>
					<p>
						<Pill tone={ tone }>{ label }</Pill> { entry.reason && <span className="tpr-muted">{ reasonSentence( entry.reason ) }</span> }
					</p>
				</div>
				<CopyButton className="tpr-filter" text={ supportText( entry ) } label={ __( 'Copy for support', DOMAIN ) } />
			</div>
			<div className="tpr-row">
				<div className="tpr-grow">
					<div className="tpr-label">{ __( 'Shown to the shopper', DOMAIN ) }</div>
					{ entry.rates.length > 0 ? <RateList rates={ entry.rates } table /> : <p className="tpr-muted">{ __( 'Nothing from Australia Post Rates.', DOMAIN ) }</p> }
				</div>
				<div className="tpr-grow">
					<div className="tpr-label">{ __( 'Not shown, and why', DOMAIN ) }</div>
					{ entry.notShown.length > 0 ? <NotShownList notShown={ entry.notShown } serviceNames={ serviceNames } /> : <p className="tpr-muted">{ __( 'Nothing was left out.', DOMAIN ) }</p> }
				</div>
				<div className="tpr-grow">
					<div className="tpr-label">{ __( 'Request', DOMAIN ) }</div>
					<dl className="tpr-kv">
						<dt>{ __( 'From', DOMAIN ) }</dt>
						<dd>{ entry.fromPostcode ?? '—' }</dd>
						<dt>{ __( 'To', DOMAIN ) }</dt>
						<dd>{ toText( entry, countries ) }</dd>
						<dt>{ __( 'Parcel', DOMAIN ) }</dt>
						<dd>{ parcelText( entry ) }</dd>
						{ entry.packed.length > 0 && (
							<>
								<dt>{ __( 'Packed in', DOMAIN ) }</dt>
								<dd>
									{ packedLines( entry.packed ).map( ( line, index ) => (
										<div key={ index } className="tpr-packed">
											<div className="tpr-rate__name">{ line.title }</div>
											<div className="tpr-steps">{ line.detail }</div>
										</div>
									) ) }
								</dd>
							</>
						) }
						<dt>{ __( 'Order value', DOMAIN ) }</dt>
						<dd>{ entry.orderValueOre === null ? '—' : dollars( entry.orderValueOre ) }</dd>
						<dt>{ __( 'Reference', DOMAIN ) }</dt>
						<dd>{ entry.quoteRef ?? '—' }</dd>
						<dt>{ __( 'Answered', DOMAIN ) }</dt>
						<dd>{ entry.tookMs === null ? '—' : `${ entry.tookMs } ms` }</dd>
					</dl>
				</div>
			</div>
		</section>
	);
}

/** params (from the address) can name the group, the period and the entry to open: the Overview's "Open this quote" sends all three. */
export default function RateLog( { params = {} } ) {
	const [ query, setQuery ] = useState( { filter: params.filter ?? 'all', period: params.period ?? '7d', postcode: '', page: 1 } );
	const [ open, setOpen ] = useState( params.open ? Number( params.open ) : null );
	const load = useCallback( () => getRateLog( query ), [ query ] );
	const { loading, data, failure } = useLoaded( load );
	const loadNames = useCallback( () => getSettings().then( ( answer ) => Object.fromEntries( answer.options.services.map( ( service ) => [ service.code, service.name ] ) ) ), [] );
	const names = useLoaded( loadNames );
	const ask = ( change ) => {
		setOpen( null );
		setQuery( ( before ) => ( { ...before, page: 1, ...change } ) );
	};

	const filters = [
		[ 'all', __( 'All', DOMAIN ) ],
		[ 'auspost', __( 'Australia Post', DOMAIN ) ],
		[ 'fallback', __( 'Fallback', DOMAIN ) ],
		[ 'none', __( 'No rate', DOMAIN ) ],
		[ 'test', __( 'Test', DOMAIN ) ],
	];
	const first = data ? ( data.page - 1 ) * data.perPage + 1 : 0;
	const last = data ? first + data.entries.length - 1 : 0;
	const opened = data?.entries.find( ( entry ) => entry.id === open );

	return (
		<>
			<Card title={ __( 'Rate log', DOMAIN ) }>
				<div className="tpr-toolbar">
					<div role="group" aria-label={ __( 'Filter by outcome', DOMAIN ) } className="tpr-filters">
						{ filters.map( ( [ value, label ] ) => (
							<button key={ value } type="button" className={ `tpr-filter${ query.filter === value ? ' is-current' : '' }` } aria-pressed={ query.filter === value } onClick={ () => ask( { filter: value } ) }>
								{ label } { data ? data.counts[ value ] : '' }
							</button>
						) ) }
					</div>
					<div>
						<input className="tpr-in tpr-in--num" placeholder={ __( 'Postcode', DOMAIN ) } aria-label={ __( 'Filter by postcode', DOMAIN ) } value={ query.postcode } onChange={ ( event ) => ask( { postcode: event.target.value } ) } />{ ' ' }
						<select className="tpr-in" aria-label={ __( 'Period', DOMAIN ) } value={ query.period } onChange={ ( event ) => ask( { period: event.target.value } ) }>
							<option value="7d">{ __( 'Last 7 days', DOMAIN ) }</option>
							<option value="today">{ __( 'Today', DOMAIN ) }</option>
							<option value="30d">{ __( 'Last 30 days', DOMAIN ) }</option>
						</select>
					</div>
				</div>
				<Failure failure={ failure } />
				{ loading && ! data && <Loading /> }
				{ data && (
					<>
						<div className="tpr-scroll">
							<table className="tpr-table">
								<thead>
									<tr>
										<th scope="col">{ __( 'Time', DOMAIN ) }</th>
										<th scope="col">{ __( 'To', DOMAIN ) }</th>
										<th scope="col">{ __( 'Cart', DOMAIN ) }</th>
										<th scope="col">{ __( 'Outcome', DOMAIN ) }</th>
										<th scope="col">{ __( 'Shown to the shopper', DOMAIN ) }</th>
										<th scope="col">{ __( 'Took', DOMAIN ) }</th>
										<th scope="col">
											<span className="screen-reader-text">{ __( 'Details', DOMAIN ) }</span>
										</th>
									</tr>
								</thead>
								<tbody>
									{ data.entries.length === 0 && (
										<tr>
											<td colSpan="7" className="tpr-muted">
												{ __( 'No quotes match.', DOMAIN ) }
											</td>
										</tr>
									) }
									{ data.entries.map( ( entry ) => {
										const { label, tone } = outcomeOf( entry );
										return (
											<tr key={ entry.id } className={ entry.id === open ? 'is-open' : '' }>
												<td>{ timeOf( entry.createdAt ) }</td>
												<td>{ toText( entry, countries ) }</td>
												<td>{ cartSummary( entry ) }</td>
												<td>
													<Pill tone={ tone }>{ label }</Pill>
												</td>
												<td>{ shownSummary( entry.rates ) }</td>
												<td>{ entry.tookMs === null ? '—' : `${ entry.tookMs } ms` }</td>
												<td>
													<button type="button" className="tpr-link" aria-expanded={ entry.id === open } onClick={ () => setOpen( entry.id === open ? null : entry.id ) }>
														{ entry.id === open ? __( 'Close', DOMAIN ) : __( 'Details', DOMAIN ) }
													</button>
												</td>
											</tr>
										);
									} ) }
								</tbody>
							</table>
						</div>
						<div className="tpr-toolbar">
							<span className="tpr-muted">
								{ data.total === 0
									? ''
									: /* translators: 1: first row shown, 2: last row shown, 3: how many rows there are */
									  sprintf( __( '%1$d–%2$d of %3$d', DOMAIN ), first, last, data.total ) }
							</span>
							<div>
								<button type="button" className="tpr-filter" disabled={ data.page <= 1 } onClick={ () => setQuery( ( before ) => ( { ...before, page: before.page - 1 } ) ) }>
									{ __( 'Previous', DOMAIN ) }
								</button>{ ' ' }
								<button type="button" className="tpr-filter" disabled={ last >= data.total } onClick={ () => setQuery( ( before ) => ( { ...before, page: before.page + 1 } ) ) }>
									{ __( 'Next', DOMAIN ) }
								</button>
							</div>
						</div>
					</>
				) }
			</Card>
			{ opened && <Details entry={ opened } serviceNames={ names.data ?? {} } /> }
		</>
	);
}
