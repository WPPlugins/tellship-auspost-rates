import { Button, Notice } from '@wordpress/components';
import { useCallback, useEffect, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import { findProducts, getPackaging, links, savePackaging } from '../api';
import { productSummary } from '../format';
import { formFromPackaging, movedRule, newBox, newLine, newRule, packagingFromForm, ruleDroppedAt, ruleSummary, satchelName, satchelSize, SATCHEL_LIMIT_KG, withoutBox } from '../packaging-form';
import { Card, Failure, Loading } from '../parts';

const DOMAIN = 'tellship-auspost-rates';

function BoxRow( { box, place, onChange, onRemove } ) {
	/* translators: %d: a box's place in the list */
	const called = box.name.trim() || sprintf( __( 'box %d', DOMAIN ), place );
	const side = ( field, label ) => <input className="tpr-in tpr-in--side" value={ box[ field ] } aria-label={ label } onChange={ ( event ) => onChange( { [ field ]: event.target.value } ) } />;
	return (
		<tr>
			<td>
				{ /* translators: %d: a box's place in the list */ }
				<input className="tpr-in" value={ box.name } aria-label={ sprintf( __( 'Name of box %d', DOMAIN ), place ) } onChange={ ( event ) => onChange( { name: event.target.value } ) } />
			</td>
			<td className="tpr-nowrap">
				{ /* translators: %s: a box's name */ }
				{ side( 'lengthCm', sprintf( __( 'Length of %s', DOMAIN ), called ) ) } × { side( 'widthCm', sprintf( __( 'Width of %s', DOMAIN ), called ) ) } ×{ ' ' }
				{ side( 'heightCm', sprintf( __( 'Height of %s', DOMAIN ), called ) ) }
			</td>
			<td className="tpr-nowrap">
				{ /* translators: %s: a box's name */ }
				{ side( 'maxWeightKg', sprintf( __( '%s holds up to', DOMAIN ), called ) ) } kg
			</td>
			<td>
				{ /* translators: %s: a box's name */ }
				<input type="checkbox" checked={ box.enabled } aria-label={ sprintf( __( '%s in use', DOMAIN ), called ) } onChange={ ( event ) => onChange( { enabled: event.target.checked } ) } />
			</td>
			<td>
				{ /* translators: %s: a box's name */ }
				<button type="button" className="tpr-link tpr-link--row" aria-label={ sprintf( __( 'Remove %s', DOMAIN ), called ) } onClick={ onRemove }>
					{ __( 'Remove', DOMAIN ) }
				</button>
			</td>
		</tr>
	);
}

/** What a line matched by product matches: the chosen product, or a search to choose one. */
function ProductMatch( { line, at, onChoose } ) {
	const [ search, setSearch ] = useState( '' );
	const [ found, setFound ] = useState( null );
	const [ busy, setBusy ] = useState( false );
	const [ failure, setFailure ] = useState( null );
	if ( line.value !== '' ) {
		return (
			<div className="tpr-chosen">
				<span>{ line.label }</span>
				{ /* translators: %s: which rule and line */ }
				<button type="button" className="tpr-link tpr-link--row" aria-label={ sprintf( __( 'Change the product of %s', DOMAIN ), at ) } onClick={ () => onChoose( { value: '', label: '' } ) }>
					{ __( 'Change', DOMAIN ) }
				</button>
			</div>
		);
	}
	const find = () => {
		if ( search.trim() === '' ) {
			return;
		}
		setBusy( true );
		setFailure( null );
		findProducts( search.trim() )
			.then( ( answer ) => setFound( answer.products ), setFailure )
			.finally( () => setBusy( false ) );
	};
	return (
		<div>
			<div className="tpr-find">
				{ /* translators: %s: which rule and line */ }
				<input className="tpr-in tpr-find__box" placeholder={ __( 'Name or SKU', DOMAIN ) } aria-label={ sprintf( __( 'Find the product of %s', DOMAIN ), at ) } value={ search } onChange={ ( event ) => setSearch( event.target.value ) } onKeyDown={ ( event ) => event.key === 'Enter' && find() } />
				<Button variant="secondary" isBusy={ busy } disabled={ busy } onClick={ find }>
					{ __( 'Find', DOMAIN ) }
				</Button>
			</div>
			<Failure failure={ failure } />
			<div aria-live="polite">
				{ found && found.length === 0 && <p className="tpr-muted">{ __( 'No product that ships matches.', DOMAIN ) }</p> }
				{ found && found.length > 0 && (
					<ul className="tpr-found" aria-label={ __( 'Products found', DOMAIN ) }>
						{ found.map( ( product ) => (
							<li key={ product.id }>
								<button type="button" className="tpr-link" onClick={ () => onChoose( { value: String( product.id ), label: product.name } ) }>
									{ productSummary( product ) }
								</button>
							</li>
						) ) }
					</ul>
				) }
			</div>
		</div>
	);
}

function RuleLines( { rule, place, onChange } ) {
	const setLine = ( index, fields ) => onChange( { lines: rule.lines.map( ( line, at ) => ( at === index ? { ...line, ...fields } : line ) ) } );
	return (
		<>
			{ rule.lines.map( ( line, index ) => {
				/* translators: 1: a rule's place in the list, 2: a line's place in the rule */
				const at = sprintf( __( 'rule %1$d, product %2$d', DOMAIN ), place, index + 1 );
				return (
					<div className="tpr-rule__line" key={ index }>
						<label>
							<span className="tpr-small-label">{ __( 'Qty', DOMAIN ) }</span>
							{ /* translators: %s: which rule and line */ }
							<input className="tpr-in tpr-in--side" value={ line.quantity } aria-label={ sprintf( __( 'Quantity of %s', DOMAIN ), at ) } onChange={ ( event ) => setLine( index, { quantity: event.target.value } ) } />
						</label>
						<label>
							<span className="tpr-small-label">{ __( 'Match by', DOMAIN ) }</span>
							{ /* translators: %s: which rule and line */ }
							<select className="tpr-in" value={ line.kind } aria-label={ sprintf( __( 'Match by of %s', DOMAIN ), at ) } onChange={ ( event ) => setLine( index, { kind: event.target.value, value: '', label: '' } ) }>
								<option value="name">{ __( 'Name starts with', DOMAIN ) }</option>
								<option value="sku">{ __( 'SKU starts with', DOMAIN ) }</option>
								<option value="product">{ __( 'Product', DOMAIN ) }</option>
							</select>
						</label>
						<div className="tpr-grow">
							<span className="tpr-small-label">{ __( 'Matches', DOMAIN ) }</span>
							{ line.kind === 'product' ? (
								<ProductMatch line={ line } at={ at } onChoose={ ( chosen ) => setLine( index, chosen ) } />
							) : (
								/* translators: %s: which rule and line */
								<input className="tpr-in tpr-in--wide" value={ line.value } aria-label={ sprintf( __( 'Matches of %s', DOMAIN ), at ) } onChange={ ( event ) => setLine( index, { value: event.target.value } ) } />
							) }
						</div>
						{ rule.lines.length > 1 && (
							/* translators: %s: which rule and line */
							<button type="button" className="tpr-link tpr-link--row" aria-label={ sprintf( __( 'Delete %s', DOMAIN ), at ) } onClick={ () => onChange( { lines: rule.lines.filter( ( _, at2 ) => at2 !== index ) } ) }>
								{ __( 'Delete', DOMAIN ) }
							</button>
						) }
					</div>
				);
			} ) }
			<p>
				<button type="button" className="tpr-link tpr-link--row" onClick={ () => onChange( { lines: [ ...rule.lines, newLine() ] } ) }>
					{ __( 'Add another product', DOMAIN ) }
				</button>
			</p>
		</>
	);
}

/** Where the green line goes while a rule is dragged: above the rule under the gap, below the last rule for the last gap, nowhere for a gap that would move nothing. */
function dropMark( drag, index, count ) {
	if ( ! drag || drag.gap === drag.from || drag.gap === drag.from + 1 ) {
		return null;
	}
	if ( drag.gap === index ) {
		return 'before';
	}
	return drag.gap === count && index === count - 1 ? 'after' : null;
}

/** The board's arrow for moving a rule: drawn, and silent to a screen reader, which reads the button's own name. */
function Chevron( { path } ) {
	return (
		<svg aria-hidden="true" width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
			<path d={ path } />
		</svg>
	);
}

/**
 * A rule. It is dragged by its handle only, so that text in its boxes can still be selected; the arrows do the same for the keyboard
 * and for touch, where a browser drags nothing. `drop` marks where a dragged rule would land: above this one, below it, or neither.
 */
function Rule( { rule, place, last, boxes, onChange, onMove, onDelete, drop, dragged, onDragStart, onDragOver, onDrop, onDragEnd } ) {
	const startDrag = ( event ) => {
		event.dataTransfer.effectAllowed = 'move';
		// Firefox starts no drag without data; what moves is known by the list, not read from here.
		event.dataTransfer.setData( 'text/plain', rule.id );
		const whole = event.currentTarget.closest( '.tpr-rule' );
		if ( whole ) {
			event.dataTransfer.setDragImage( whole, 16, 16 );
		}
		onDragStart();
	};
	const classes = [ 'tpr-rule', drop && `tpr-rule--drop-${ drop }`, dragged && 'is-dragged' ].filter( Boolean ).join( ' ' );
	return (
		<div className={ classes } onDragOver={ onDragOver } onDrop={ onDrop }>
			<div className="tpr-rule__head">
				{ /* translators: %d: a rule's place in the list */ }
				<span className="tpr-grip" draggable role="img" aria-label={ sprintf( __( 'Drag to move rule %d', DOMAIN ), place ) } title={ __( 'Drag to move', DOMAIN ) } onDragStart={ startDrag } onDragEnd={ onDragEnd }>
					⋮⋮
				</span>
				<span className="tpr-rule__num">{ place }</span>
				<span className="tpr-rule__summary">{ ruleSummary( rule, boxes ) }</span>
				{ /* translators: %d: a rule's place in the list */ }
				<button type="button" className="tpr-icon" aria-label={ sprintf( __( 'Move rule %d up', DOMAIN ), place ) } disabled={ place === 1 } onClick={ () => onMove( -1 ) }>
					<Chevron path="M4 10l4-4 4 4" />
				</button>
				{ /* translators: %d: a rule's place in the list */ }
				<button type="button" className="tpr-icon" aria-label={ sprintf( __( 'Move rule %d down', DOMAIN ), place ) } disabled={ last } onClick={ () => onMove( 1 ) }>
					<Chevron path="M4 6l4 4 4-4" />
				</button>
				{ /* translators: %d: a rule's place in the list */ }
				<button type="button" className="tpr-link tpr-link--row" aria-expanded={ rule.open } aria-label={ rule.open ? sprintf( __( 'Close rule %d', DOMAIN ), place ) : sprintf( __( 'Edit rule %d', DOMAIN ), place ) } onClick={ () => onChange( { open: ! rule.open } ) }>
					{ rule.open ? __( 'Close', DOMAIN ) : __( 'Edit', DOMAIN ) }
				</button>
			</div>
			{ rule.open && (
				<div className="tpr-rule__body">
					<RuleLines rule={ rule } place={ place } onChange={ onChange } />
					<div className="tpr-rule__line">
						<label>
							<span className="tpr-small-label">{ __( 'These go in', DOMAIN ) }</span>
							{ /* translators: %d: a rule's place in the list */ }
							<input className="tpr-in tpr-in--side" value={ rule.count } aria-label={ sprintf( __( 'How many boxes for rule %d', DOMAIN ), place ) } onChange={ ( event ) => onChange( { count: event.target.value } ) } /> ×
						</label>
						<label>
							<span className="tpr-small-label">{ __( 'Box', DOMAIN ) }</span>
							{ /* translators: %d: a rule's place in the list */ }
							<select className="tpr-in" value={ rule.boxId } aria-label={ sprintf( __( 'Box for rule %d', DOMAIN ), place ) } onChange={ ( event ) => onChange( { boxId: event.target.value } ) }>
								<option value="">{ __( 'Choose a box', DOMAIN ) }</option>
								{ boxes.map( ( box, index ) => (
									<option key={ box.id } value={ box.id }>
										{ /* translators: %d: a box's place in the list */ }
										{ box.name.trim() || sprintf( __( 'Box %d', DOMAIN ), index + 1 ) }
									</option>
								) ) }
							</select>
						</label>
						{ /* translators: %d: a rule's place in the list */ }
						<button type="button" className="tpr-link tpr-link--row tpr-link--danger" aria-label={ sprintf( __( 'Delete rule %d', DOMAIN ), place ) } onClick={ onDelete }>
							{ __( 'Delete rule', DOMAIN ) }
						</button>
					</div>
				</div>
			) }
		</div>
	);
}

function ProductSizes( { without } ) {
	return (
		<Card title={ __( 'Product sizes', DOMAIN ) }>
			<p>{ __( 'Sizes and weights come from each product’s Shipping tab in WooCommerce.', DOMAIN ) }</p>
			{ without !== null && (
				<p className="tpr-muted">
					{ without === 0
						? __( 'Every product has a size.', DOMAIN )
						: /* translators: %d: how many products */
						  sprintf( _n( '%d product has no size. It is packed by weight alone.', '%d products have no size. They are packed by weight alone.', without, DOMAIN ), without ) }
				</p>
			) }
			<p>
				<a href={ links.products }>{ __( 'See products', DOMAIN ) }</a>
			</p>
		</Card>
	);
}

export default function Packaging() {
	const [ form, setForm ] = useState( null );
	const [ withoutSize, setWithoutSize ] = useState( null );
	const [ failure, setFailure ] = useState( null );
	const [ saving, setSaving ] = useState( false );
	const [ saved, setSaved ] = useState( false );
	// The rule being dragged and the gap it is over: gap 0 is above the first rule, the last gap below the last one. Null when nothing is dragged.
	const [ drag, setDrag ] = useState( null );

	const take = useCallback( ( loaded ) => {
		setForm( formFromPackaging( loaded ) );
		setWithoutSize( loaded.productsWithoutSize );
	}, [] );
	useEffect( () => {
		getPackaging().then( take, setFailure );
	}, [ take ] );

	if ( ! form ) {
		return failure ? <Failure failure={ failure } /> : <Loading />;
	}
	const change = ( next ) => {
		setSaved( false );
		setForm( next );
	};
	const setBox = ( id, fields ) => change( { ...form, boxes: form.boxes.map( ( box ) => ( box.id === id ? { ...box, ...fields } : box ) ) } );
	const setSatchel = ( size, fields ) => change( { ...form, satchels: form.satchels.map( ( satchel ) => ( satchel.size === size ? { ...satchel, ...fields } : satchel ) ) } );
	const setRule = ( id, fields ) => change( { ...form, rules: form.rules.map( ( rule ) => ( rule.id === id ? { ...rule, ...fields } : rule ) ) } );

	const save = () => {
		const result = packagingFromForm( form );
		if ( result.problems ) {
			setFailure( { message: __( 'The packaging was not saved', DOMAIN ), problems: result.problems } );
			return;
		}
		setSaving( true );
		setFailure( null );
		savePackaging( result.packaging )
			.then( ( kept ) => {
				take( kept );
				setSaved( true );
			}, setFailure )
			.finally( () => setSaving( false ) );
	};

	return (
		<div className="tpr-columns">
			<div className="tpr-columns__main">
				<Card title={ __( 'Australia Post satchels', DOMAIN ) }>
					<p className="tpr-muted">{ __( 'Tick the satchels you send in. A satchel is priced as a satchel, whatever its contents measure.', DOMAIN ) }</p>
					<div className="tpr-scroll">
						<table className="tpr-table">
							<thead>
								<tr>
									<th scope="col">{ __( 'Use', DOMAIN ) }</th>
									<th scope="col">{ __( 'Satchel', DOMAIN ) }</th>
									<th scope="col">{ __( 'Size (cm)', DOMAIN ) }</th>
									<th scope="col">{ __( 'Heaviest you put in it', DOMAIN ) }</th>
								</tr>
							</thead>
							<tbody>
								{ form.satchels.map( ( satchel ) => {
									const name = satchelName( satchel.size );
									return (
										<tr key={ satchel.size }>
											<td>
												{ /* translators: %s: a satchel size in words, such as "small" */ }
												<input type="checkbox" checked={ satchel.enabled } aria-label={ sprintf( __( 'Use the %s satchel', DOMAIN ), name.toLowerCase() ) } onChange={ ( event ) => setSatchel( satchel.size, { enabled: event.target.checked } ) } />
											</td>
											<td>
												<div className="tpr-rate__name">{ name }</div>
											</td>
											<td>{ satchelSize( satchel.size ) ?? '—' }</td>
											<td>
												{ /* translators: %s: a satchel size in words, such as "small" */ }
												<input className="tpr-in tpr-in--num" value={ satchel.maxWeightKg } placeholder={ String( SATCHEL_LIMIT_KG ) } aria-label={ sprintf( __( 'Heaviest for %s', DOMAIN ), name.toLowerCase() ) } onChange={ ( event ) => setSatchel( satchel.size, { maxWeightKg: event.target.value } ) } /> kg
											</td>
										</tr>
									);
								} ) }
							</tbody>
						</table>
					</div>
					<p className="tpr-hint">{ __( 'Left blank, a satchel takes up to 5 kg, Australia Post’s own limit.', DOMAIN ) }</p>
					<p className="tpr-hint">{ __( 'A cart going within Australia is put in the smallest ticked satchel that takes it; otherwise it goes in your boxes. Satchels are not used to other countries.', DOMAIN ) }</p>
				</Card>
				<Card title={ __( 'Your boxes', DOMAIN ) }>
					<p className="tpr-muted">{ __( 'A parcel goes in the smallest box that can take its weight. A cart too heavy for one box is split over several. Switch off a box to stop it being used.', DOMAIN ) }</p>
					<div className="tpr-scroll">
						<table className="tpr-table">
							<thead>
								<tr>
									<th scope="col">{ __( 'Box', DOMAIN ) }</th>
									<th scope="col">{ __( 'Size (cm)', DOMAIN ) }</th>
									<th scope="col">{ __( 'Holds up to', DOMAIN ) }</th>
									<th scope="col">{ __( 'In use', DOMAIN ) }</th>
									<th scope="col">
										<span className="screen-reader-text">{ __( 'Remove', DOMAIN ) }</span>
									</th>
								</tr>
							</thead>
							<tbody>
								{ form.boxes.map( ( box, index ) => (
									<BoxRow key={ box.id } box={ box } place={ index + 1 } onChange={ ( fields ) => setBox( box.id, fields ) } onRemove={ () => change( withoutBox( form, box.id ) ) } />
								) ) }
							</tbody>
						</table>
					</div>
					<p>
						<Button variant="secondary" onClick={ () => change( { ...form, boxes: [ ...form.boxes, newBox( form.boxes ) ] } ) }>
							{ __( '+ Add a box', DOMAIN ) }
						</Button>
					</p>
					<p className="tpr-hint">{ __( 'With no box in use, a cart is priced as one parcel of its total weight.', DOMAIN ) }</p>
				</Card>
				<Card title={ __( 'Packing rules', DOMAIN ) }>
					<p className="tpr-muted">
						{ __(
							'Exceptions to your usual box: name what’s in an order and the box it goes in. Rules apply when together they cover everything in the cart, even if a box ends up over its max weight. When one rule matches the whole cart exactly, it applies; if several do, the one with the most lines wins, then the higher one.',
							DOMAIN
						) }
					</p>
					{ form.rules.map( ( rule, index ) => (
						<Rule
							key={ rule.id }
							rule={ rule }
							place={ index + 1 }
							last={ index === form.rules.length - 1 }
							boxes={ form.boxes }
							onChange={ ( fields ) => setRule( rule.id, fields ) }
							onMove={ ( by ) => change( { ...form, rules: movedRule( form.rules, index, by ) } ) }
							dragged={ drag?.from === index }
							drop={ dropMark( drag, index, form.rules.length ) }
							onDragStart={ () => setDrag( { from: index, gap: index } ) }
							onDragOver={ ( event ) => {
								if ( ! drag ) {
									return;
								}
								event.preventDefault(); // without this the browser refuses the drop
								const box = event.currentTarget.getBoundingClientRect();
								const gap = index + ( event.clientY > box.top + box.height / 2 ? 1 : 0 );
								if ( gap !== drag.gap ) {
									setDrag( { ...drag, gap } );
								}
							} }
							onDrop={ ( event ) => {
								if ( ! drag ) {
									return;
								}
								event.preventDefault();
								change( { ...form, rules: ruleDroppedAt( form.rules, drag.from, drag.gap ) } );
								setDrag( null );
							} }
							onDragEnd={ () => setDrag( null ) }
							onDelete={ () => change( { ...form, rules: form.rules.filter( ( one ) => one.id !== rule.id ) } ) }
						/>
					) ) }
					<p>
						<Button variant="secondary" onClick={ () => change( { ...form, rules: [ ...form.rules, newRule( form.rules ) ] } ) }>
							{ __( '+ Add a rule', DOMAIN ) }
						</Button>
					</p>
				</Card>
				<Failure failure={ failure } />
				{ saved && ! failure && (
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
				<Card title={ __( 'Your usual box', DOMAIN ) }>
					<label className="tpr-label" htmlFor="tpr-usual-box">
						{ __( 'Box', DOMAIN ) }
					</label>
					<select id="tpr-usual-box" className="tpr-in tpr-in--wide" value={ form.usualBoxId } onChange={ ( event ) => change( { ...form, usualBoxId: event.target.value } ) }>
						<option value="">{ __( 'None', DOMAIN ) }</option>
						{ form.boxes.map( ( box, index ) => (
							<option key={ box.id } value={ box.id }>
								{ /* translators: %d: a box's place in the list */ }
								{ box.name.trim() || sprintf( __( 'Box %d', DOMAIN ), index + 1 ) }
							</option>
						) ) }
					</select>
					<p className="tpr-hint">{ __( 'Used when every item has a size, when there are no products, or when weight alone can’t place the items.', DOMAIN ) }</p>
				</Card>
				<Card title={ __( 'Spare room in each box', DOMAIN ) }>
					<label className="tpr-label" htmlFor="tpr-spare-room">
						{ __( 'Spare room', DOMAIN ) }
					</label>
					<input id="tpr-spare-room" className="tpr-in tpr-in--num" value={ form.spareRoom } onChange={ ( event ) => change( { ...form, spareRoom: event.target.value } ) } />
					<p className="tpr-hint">{ __( 'How much roomier than its items a box needs to be. 1.3 means items fill at most 77% of a box; 1 means no spare room. Used only when every item in a cart has a size.', DOMAIN ) }</p>
				</Card>
				<ProductSizes without={ withoutSize } />
			</div>
		</div>
	);
}
