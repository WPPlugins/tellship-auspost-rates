import { Notice, Spinner } from '@wordpress/components';
import { useCopyToClipboard } from '@wordpress/compose';
import { useCallback, useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { groupNotShown, dollars, stepRows, stepsLine } from './format';

const DOMAIN = 'tellship-auspost-rates';

/** Loads once on mount and again on reload(). */
export function useLoaded( load ) {
	const [ state, setState ] = useState( { loading: true, data: null, failure: null } );
	const reload = useCallback( () => {
		setState( ( before ) => ( { ...before, loading: true, failure: null } ) );
		return load().then(
			( data ) => setState( { loading: false, data, failure: null } ),
			( failure ) => setState( ( before ) => ( { loading: false, data: before.data, failure } ) )
		);
	}, [ load ] );
	useEffect( () => {
		reload();
	}, [ reload ] );
	return { ...state, reload, setData: ( data ) => setState( { loading: false, data, failure: null } ) };
}

export function Pill( { tone, children } ) {
	return <span className={ `tpr-pill tpr-pill--${ tone }` }>{ children }</span>;
}

export function StatusPill( { status } ) {
	const pills = {
		ok: [ 'ok', __( 'OK', DOMAIN ) ],
		check: [ 'warn', __( 'Check', DOMAIN ) ],
		fail: [ 'bad', __( 'Needs you', DOMAIN ) ],
	};
	const [ tone, label ] = pills[ status ] ?? pills.check;
	return <Pill tone={ tone }>{ label }</Pill>;
}

/** Copies text when pressed and says so; className picks how it looks. */
export function CopyButton( { text, label, className } ) {
	const [ copied, setCopied ] = useState( false );
	const ref = useCopyToClipboard( text, () => setCopied( true ) );
	useEffect( () => setCopied( false ), [ text ] );
	return (
		<button type="button" ref={ ref } className={ className }>
			{ copied ? __( 'Copied', DOMAIN ) : label }
		</button>
	);
}

export function Card( { title, children, aside } ) {
	return (
		<section className="tpr-card">
			<div className="tpr-card__head">
				<h2>{ title }</h2>
				{ aside }
			</div>
			{ children }
		</section>
	);
}

/** A failure of one of the plugin's routes, with the list of problems when the route gave one. */
export function Failure( { failure } ) {
	if ( ! failure ) {
		return null;
	}
	return (
		<Notice status="error" isDismissible={ false }>
			<p>{ failure.message }</p>
			{ failure.problems.length > 0 && (
				<ul>
					{ failure.problems.map( ( problem ) => (
						<li key={ problem }>{ problem }</li>
					) ) }
				</ul>
			) }
		</Notice>
	);
}

export function Loading() {
	return (
		<p className="tpr-loading">
			<Spinner /> { __( 'Loading…', DOMAIN ) }
		</p>
	);
}

/**
 * The rates a shopper sees, each with the steps that led to its price: as one line, or with `table` as rows, one step each.
 * `band` and `rounding` are what the rows say of the store's savings band and rounding, when the screen knows them.
 */
export function RateList( { rates, table = false, band = null, rounding = null } ) {
	return (
		<div>
			{ rates.map( ( rate ) => (
				<div className="tpr-rate" key={ rate.id }>
					<div className="tpr-grow">
						<div className="tpr-rate__name">{ rate.label }</div>
						{ rate.steps.length > 0 && ! table && <div className="tpr-steps">{ stepsLine( rate.steps ) }</div> }
						{ rate.steps.length > 0 && table && (
							<table className="tpr-steps-table">
								<tbody>
									{ stepRows( rate.steps, { band, rounding } ).map( ( row, index ) => (
										<tr key={ index }>
											<th scope="row">{ row.label }</th>
											<td>{ row.amount }</td>
										</tr>
									) ) }
								</tbody>
							</table>
						) }
						{ rate.id === 'FALLBACK' && <div className="tpr-steps">{ __( 'your fallback flat rate', DOMAIN ) }</div> }
					</div>
					<div className="tpr-rate__price">{ dollars( rate.priceOre ) }</div>
				</div>
			) ) }
		</div>
	);
}

/** The services not shown and why, one row per reason. With onChange, a reason the merchant can undo in Services gets a "Change" link. */
export function NotShownList( { notShown, serviceNames = {}, onChange } ) {
	return (
		<div>
			{ groupNotShown( notShown, serviceNames ).map( ( row ) => (
				<div className="tpr-rate" key={ row.key }>
					<div>
						<div className="tpr-rate__name">{ row.names }</div>
						<div className="tpr-muted">{ row.sentence }</div>
					</div>
					{ onChange && row.changedInServices && (
						<button type="button" className="tpr-link" onClick={ onChange }>
							{ __( 'Change', DOMAIN ) }
						</button>
					) }
				</div>
			) ) }
		</div>
	);
}
