import { Button, Notice } from '@wordpress/components';
import { useCallback, useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { getLogLines, getLogging, getSupportFile, links, runHealthCheck, saveLogging } from '../api';
import { checkWording, logLineText, timeOf } from '../format';
import { Card, Failure, Loading, StatusPill, useLoaded } from '../parts';

const DOMAIN = 'tellship-auspost-rates';

function Logging() {
	const [ form, setForm ] = useState( null );
	const [ failure, setFailure ] = useState( null );
	const [ saved, setSaved ] = useState( false );
	const take = ( logging ) => setForm( { level: logging.level, keepDays: String( logging.keepDays ), everythingUntil: logging.everythingUntil } );
	useEffect( () => {
		getLogging().then( take, setFailure );
	}, [] );
	if ( ! form ) {
		return failure ? <Failure failure={ failure } /> : <Loading />;
	}
	const save = () => {
		setSaved( false );
		setFailure( null );
		saveLogging( { level: form.level, keepDays: /^\d+$/.test( form.keepDays.trim() ) ? Number( form.keepDays.trim() ) : form.keepDays } ).then( ( logging ) => {
			take( logging );
			setSaved( true );
		}, setFailure );
	};
	return (
		<Card title={ __( 'Logging', DOMAIN ) }>
			<label className="tpr-label" htmlFor="tpr-log-level">
				{ __( 'How much to record', DOMAIN ) }
			</label>
			<select id="tpr-log-level" className="tpr-in tpr-in--wide" value={ form.level } onChange={ ( event ) => setForm( { ...form, level: event.target.value } ) }>
				<option value="problems">{ __( 'Problems and fallbacks', DOMAIN ) }</option>
				<option value="errors">{ __( 'Errors only', DOMAIN ) }</option>
				<option value="everything">{ __( 'Everything, for debugging', DOMAIN ) }</option>
			</select>
			<p className="tpr-hint">
				{ form.everythingUntil
					? /* translators: %s: a time */
					  sprintf( __( 'Recording everything until %s, then problems and fallbacks again.', DOMAIN ), timeOf( form.everythingUntil ) )
					: __( '“Everything” records each request and answer in full and switches itself back after 24 hours.', DOMAIN ) }
			</p>
			<label className="tpr-label" htmlFor="tpr-keep-days">
				{ __( 'Keep the rate log for', DOMAIN ) }
			</label>
			<input id="tpr-keep-days" className="tpr-in tpr-in--num" value={ form.keepDays } onChange={ ( event ) => setForm( { ...form, keepDays: event.target.value } ) } /> { __( 'days', DOMAIN ) }
			<p className="tpr-hint">{ __( 'Logs hold postcodes, weights and prices. Never names, emails or street addresses.', DOMAIN ) }</p>
			<Failure failure={ failure } />
			{ saved && (
				<Notice status="success" isDismissible={ false }>
					{ __( 'Saved.', DOMAIN ) }
				</Notice>
			) }
			<Button variant="primary" onClick={ save }>
				{ __( 'Save', DOMAIN ) }
			</Button>
		</Card>
	);
}

/** The plugin's last log lines, read again whenever a health check has run: its test quote may have logged one. */
function LogLines( { after } ) {
	// eslint-disable-next-line react-hooks/exhaustive-deps -- "after" is the reason to load again, not something the load reads.
	const load = useCallback( () => getLogLines(), [ after ] );
	const { loading, data, failure } = useLoaded( load );
	return (
		<Card title={ __( 'Recent log lines', DOMAIN ) }>
			<p className="tpr-muted">
				{ __( 'The same lines are in', DOMAIN ) } <a href={ links.logs }>{ __( 'WooCommerce › Status › Logs', DOMAIN ) }</a>, { __( 'source', DOMAIN ) } <code>auspost-rates</code>.
			</p>
			<Failure failure={ failure } />
			{ loading && ! data && <Loading /> }
			{ data && data.lines.length === 0 && <p className="tpr-muted">{ __( 'Nothing has been logged yet.', DOMAIN ) }</p> }
			{ data && data.lines.length > 0 && (
				<div className="tpr-scroll">
					{ /* eslint-disable-next-line jsx-a11y/no-noninteractive-tabindex -- A scrolling region has to take focus to be scrolled from the keyboard. */ }
					<pre className="tpr-log" tabIndex="0" aria-label={ __( 'Recent log lines', DOMAIN ) }>
						{ data.lines.map( ( line ) => logLineText( line ) ).join( '\n' ) }
					</pre>
				</div>
			) }
		</Card>
	);
}

function SupportFile() {
	const [ failure, setFailure ] = useState( null );
	const [ busy, setBusy ] = useState( false );
	const download = () => {
		setBusy( true );
		setFailure( null );
		getSupportFile()
			.then( ( file ) => {
				const url = URL.createObjectURL( new Blob( [ JSON.stringify( file, null, 2 ) ], { type: 'application/json' } ) );
				const link = document.createElement( 'a' );
				link.href = url;
				link.download = 'auspost-rates-diagnostics.json';
				link.click();
				URL.revokeObjectURL( url );
			}, setFailure )
			.finally( () => setBusy( false ) );
	};
	return (
		<Card title={ __( 'Send to support', DOMAIN ) }>
			<p className="tpr-muted">{ __( 'One file with your settings, the health check, versions, the last 50 quotes and the recent log lines.', DOMAIN ) }</p>
			<Failure failure={ failure } />
			<Button variant="secondary" isBusy={ busy } disabled={ busy } onClick={ download }>
				{ __( 'Download diagnostics', DOMAIN ) }
			</Button>
		</Card>
	);
}

export default function Diagnostics() {
	const { loading, data, failure, reload } = useLoaded( runHealthCheck );
	return (
		<div className="tpr-columns">
			<div className="tpr-columns__main">
				<Card
					title={ __( 'Health check', DOMAIN ) }
					aside={
						<Button variant="secondary" isBusy={ loading } disabled={ loading } onClick={ reload }>
							{ __( 'Run again', DOMAIN ) }
						</Button>
					}
				>
					<p className="tpr-muted">
						{ data &&
							/* translators: %s: a time */
							sprintf( __( 'Last run %s.', DOMAIN ), timeOf( data.ranAt ) ) }{ ' ' }
						{ __( 'Makes one test request; nothing is charged to a shopper.', DOMAIN ) }
					</p>
					<Failure failure={ failure } />
					{ loading && ! data && <Loading /> }
					{ data && (
						<ul className="tpr-checks">
							{ data.checks.map( ( check ) => {
								const { title, detail } = checkWording( check );
								return (
									<li key={ check.id }>
										<div>
											<span className="tpr-rate__name">{ title }</span> <span className="tpr-muted">{ detail }</span>
										</div>
										<StatusPill status={ check.status } />
									</li>
								);
							} ) }
						</ul>
					) }
				</Card>
				<LogLines after={ data?.ranAt } />
			</div>
			<div className="tpr-columns__side">
				<Logging />
				<SupportFile />
			</div>
		</div>
	);
}
