import { __, sprintf } from '@wordpress/i18n';

const DOMAIN = 'tellship-auspost-rates';
const MEASURES = [
	[ 'lengthCm', __( 'length', DOMAIN ) ],
	[ 'widthCm', __( 'width', DOMAIN ) ],
	[ 'heightCm', __( 'height', DOMAIN ) ],
	[ 'maxWeightKg', __( 'holds up to', DOMAIN ) ],
];

export const DEFAULT_SPARE_ROOM = 1.3;

/**
 * Australia Post's satchels, smallest first, by the size the gateway knows each as, with the two sides of each in cm. A satchel
 * is flat, so it has no third. The sides are those the packing module the gateway uses holds (@rates/packing 0.1.0), which is
 * what decides the order "smallest" goes by; they are here only to be shown.
 */
const SATCHELS = [
	[ 'XS', __( 'Extra small', DOMAIN ), [ 28, 21.5 ] ],
	[ 'S', __( 'Small', DOMAIN ), [ 35.5, 22 ] ],
	[ 'M', __( 'Medium', DOMAIN ), [ 38.5, 26.5 ] ],
	[ 'L', __( 'Large', DOMAIN ), [ 40.5, 31 ] ],
	[ 'XL', __( 'Extra large', DOMAIN ), [ 51, 43.5 ] ],
];
/** What Australia Post lets a satchel weigh, in kg. */
export const SATCHEL_LIMIT_KG = 5;

/** A satchel size in words: M is "Medium". A size this version does not know is shown as it is. */
export const satchelName = ( size ) => SATCHELS.find( ( [ code ] ) => code === size )?.[ 1 ] ?? size;

/** A satchel's two sides in cm: M is "38.5 × 26.5". Null for a size this version does not know. */
export function satchelSize( size ) {
	const sides = SATCHELS.find( ( [ code ] ) => code === size )?.[ 2 ];
	return sides ? sides.join( ' × ' ) : null;
}

/** The packaging as the form holds it: every number as the text in its box, so that a half-typed "2." is not lost. */
export function formFromPackaging( packaging ) {
	return {
		boxes: packaging.boxes.map( ( box ) => ( {
			id: box.id,
			name: box.name,
			lengthCm: String( box.lengthCm ),
			widthCm: String( box.widthCm ),
			heightCm: String( box.heightCm ),
			maxWeightKg: String( box.maxWeightKg ),
			enabled: box.enabled,
		} ) ),
		// Always the five sizes: one the store has not saved is one it does not use, and blank means Australia Post's own limit.
		satchels: SATCHELS.map( ( [ size ] ) => {
			const kept = ( packaging.satchels ?? [] ).find( ( satchel ) => satchel.size === size );
			return { size, enabled: kept?.enabled === true, maxWeightKg: kept?.maxWeightKg === undefined ? '' : String( kept.maxWeightKg ) };
		} ),
		usualBoxId: packaging.usualBoxId ?? '',
		// A store that set none is on the gateway's own, which is what the box shows.
		spareRoom: String( packaging.spareRoom ?? DEFAULT_SPARE_ROOM ),
		// Every rule starts closed: a row that says what it does.
		rules: packaging.rules.map( ( rule ) => ( {
			id: rule.id,
			open: false,
			lines: rule.lines.map( ( line ) => ( { kind: line.kind, value: line.value, label: line.label, quantity: String( line.quantity ) } ) ),
			boxId: rule.boxId,
			count: String( rule.count ),
		} ) ),
	};
}

/** An empty line of a rule: one product whose name starts with what is typed next. */
export const newLine = () => ( { kind: 'name', value: '', label: '', quantity: '1' } );

/** An empty rule, open for typing, under an id no rule of the form has: r1, r2, … */
export function newRule( rules ) {
	const taken = new Set( rules.map( ( rule ) => rule.id ) );
	let number = rules.length + 1;
	while ( taken.has( `r${ number }` ) ) {
		number++;
	}
	return { id: `r${ number }`, open: true, lines: [ newLine() ], boxId: '', count: '1' };
}

/** The rules with the one at a place moved up (-1) or down (+1). The order is the order they are tried in. */
export function movedRule( rules, from, by ) {
	const to = from + by;
	if ( to < 0 || to >= rules.length ) {
		return rules;
	}
	const moved = [ ...rules ];
	[ moved[ from ], moved[ to ] ] = [ moved[ to ], moved[ from ] ];
	return moved;
}

/**
 * The rules with the one at `from` dropped into a gap: gap 0 is above the first rule, gap 1 between the first and the second, and
 * the last gap is below the last rule. Dropping a rule into a gap beside itself leaves the order as it was.
 */
export function ruleDroppedAt( rules, from, gap ) {
	if ( from < 0 || from >= rules.length || gap < 0 || gap > rules.length || gap === from || gap === from + 1 ) {
		return rules;
	}
	const moved = [ ...rules ];
	const [ rule ] = moved.splice( from, 1 );
	moved.splice( gap > from ? gap - 1 : gap, 0, rule );
	return moved;
}

/** A rule in a line: "6 × Vin + 2 × KOPP- → 1 × Vinkartong". What is not filled in yet reads as "…". */
export function ruleSummary( rule, boxes ) {
	const lines = rule.lines.map( ( line ) => `${ line.quantity.trim() || '…' } × ${ ( line.kind === 'product' ? line.label : line.value ).trim() || '…' }` );
	const box = boxes.find( ( one ) => one.id === rule.boxId );
	return `${ lines.join( ' + ' ) } → ${ rule.count.trim() || '…' } × ${ box?.name.trim() || '…' }`;
}

/** An empty box under an id no box of the form has: b1, b2, … */
export function newBox( boxes ) {
	const taken = new Set( boxes.map( ( box ) => box.id ) );
	let number = boxes.length + 1;
	while ( taken.has( `b${ number }` ) ) {
		number++;
	}
	return { id: `b${ number }`, name: '', lengthCm: '', widthCm: '', heightCm: '', maxWeightKg: '', enabled: true };
}

/** The form without a box. A usual box that is removed is no longer the usual box, and a rule that named it names none and opens to be given one. */
export function withoutBox( form, id ) {
	return {
		...form,
		boxes: form.boxes.filter( ( box ) => box.id !== id ),
		usualBoxId: form.usualBoxId === id ? '' : form.usualBoxId,
		rules: form.rules.map( ( rule ) => ( rule.boxId === id ? { ...rule, boxId: '', open: true } : rule ) ),
	};
}

/** A whole number, 1 or more; undefined for anything else. */
function typedCount( text ) {
	return /^[1-9]\d*$/.test( String( text ).trim() ) ? Number( String( text ).trim() ) : undefined;
}

/** A rule to save; what stops it is added to the problems, each naming the rule by its place. */
function ruleFromForm( rule, place, problems ) {
	const lines = rule.lines.map( ( line, index ) => {
		/* translators: 1: a rule's place in the list, 2: a line's place in the rule */
		const at = sprintf( __( 'Rule %1$d, product %2$d', DOMAIN ), place, index + 1 );
		const value = line.value.trim();
		const quantity = typedCount( line.quantity );
		if ( quantity === undefined ) {
			/* translators: %s: which rule and line */
			problems.push( sprintf( __( '%s: type how many as a whole number, 1 or more.', DOMAIN ), at ) );
		}
		if ( value === '' ) {
			problems.push(
				line.kind === 'product'
					? /* translators: %s: which rule and line */ sprintf( __( '%s: find and choose a product.', DOMAIN ), at )
					: /* translators: %s: which rule and line */ sprintf( __( '%s: type what it matches.', DOMAIN ), at )
			);
		}
		return { kind: line.kind, value, label: line.kind === 'product' ? line.label : value, quantity };
	} );
	const count = typedCount( rule.count );
	if ( count === undefined ) {
		/* translators: %d: a rule's place in the list */
		problems.push( sprintf( __( 'Rule %d: type how many boxes as a whole number, 1 or more.', DOMAIN ), place ) );
	}
	if ( rule.boxId === '' ) {
		/* translators: %d: a rule's place in the list */
		problems.push( sprintf( __( 'Rule %d: choose the box these go in.', DOMAIN ), place ) );
	}
	return { id: rule.id, lines, boxId: rule.boxId, count };
}

/** A number typed with a comma or a point; undefined for anything else. */
function typedNumber( text ) {
	const tidy = String( text ).trim().replace( ',', '.' );
	return /^\d+(\.\d+)?$/.test( tidy ) ? Number( tidy ) : undefined;
}

/**
 * The packaging to save, or the problems that stop the save. Only what the form itself can tell is checked here (a box that does
 * not hold a number); the gateway decides everything else and its problems are shown the same way.
 *
 * @return {{packaging: Object}|{problems: string[]}} One or the other.
 */
export function packagingFromForm( form ) {
	const problems = [];
	const boxes = form.boxes.map( ( box, index ) => {
		/* translators: %d: a box's place in the list */
		const called = box.name.trim() || sprintf( __( 'Box %d', DOMAIN ), index + 1 );
		const read = { id: box.id, name: box.name.trim(), enabled: box.enabled };
		for ( const [ field, what ] of MEASURES ) {
			read[ field ] = typedNumber( box[ field ] );
			if ( read[ field ] === undefined ) {
				/* translators: 1: a box's name, 2: which of its numbers */
				problems.push( sprintf( __( '%1$s, %2$s: type a number such as 2.5.', DOMAIN ), called, what ) );
			}
		}
		return read;
	} );
	const satchels = ( form.satchels ?? [] ).map( ( satchel ) => {
		const read = { size: satchel.size, enabled: satchel.enabled };
		if ( String( satchel.maxWeightKg ).trim() === '' ) {
			return read;
		}
		const heaviest = typedNumber( satchel.maxWeightKg );
		if ( heaviest === undefined || heaviest <= 0 || heaviest > SATCHEL_LIMIT_KG ) {
			/* translators: 1: a satchel size in words, 2: a weight in kg */
			problems.push( sprintf( __( '%1$s satchel: type the heaviest you put in it in kg, %2$d at most, or leave it blank.', DOMAIN ), satchelName( satchel.size ), SATCHEL_LIMIT_KG ) );
		}
		return { ...read, maxWeightKg: heaviest };
	} );
	const rules = form.rules.map( ( rule, index ) => ruleFromForm( rule, index + 1, problems ) );
	const spareRoom = typedNumber( form.spareRoom );
	if ( spareRoom === undefined ) {
		problems.push( __( 'Spare room: type a number such as 1.3.', DOMAIN ) );
	} else if ( spareRoom < 1 ) {
		problems.push( __( 'Spare room: enter 1 or more. Less than 1 would pack items into less room than they take.', DOMAIN ) );
	}
	return problems.length > 0 ? { problems } : { packaging: { boxes, usualBoxId: form.usualBoxId === '' ? null : form.usualBoxId, rules, spareRoom, satchels } };
}

const WHY = {
	PACKING_RULE: __( 'packing rule', DOMAIN ),
	YOUR_USUAL_BOX: __( 'your usual box', DOMAIN ),
	BEST_FIT_BY_WEIGHT: __( 'smallest box for the weight', DOMAIN ),
	SMALLEST_BOX_THE_ITEM_FITS: __( 'smallest box the item fits', DOMAIN ),
	SMALLEST_BOX_THE_ITEMS_FIT: __( 'smallest box the items fit', DOMAIN ),
	PACKED_BY_WEIGHT: __( 'packed by weight', DOMAIN ),
	PACKED_BY_SIZE_AND_WEIGHT: __( 'packed by size and weight', DOMAIN ),
	THE_ITEM_ITSELF: __( 'no box is big enough, sent at its own size', DOMAIN ),
	ITS_OWN_PARCEL: __( 'no box is big enough, sent as its own parcel', DOMAIN ),
	HEAVIER_THAN_EVERY_BOX: __( 'heavier than any box is set to hold', DOMAIN ),
	NOTHING_FITS: __( 'no box takes the weight', DOMAIN ),
	SMALLEST_SATCHEL_BY_WEIGHT: __( 'the smallest of your satchels that takes the weight', DOMAIN ),
};

/** The gateway's reason for a parcel, in words. A reason this version does not know is shown as the gateway named it. */
export const whyPacked = ( code ) => WHY[ code ] ?? String( code ).toLowerCase().replaceAll( '_', ' ' );

const sameParcel = ( a, b ) => a.box === b.box && a.satchel === b.satchel && a.weightKg === b.weightKg && a.why === b.why && JSON.stringify( a.dimensionsCm ) === JSON.stringify( b.dimensionsCm );

/**
 * The parcels a cart was packed into, identical ones next to each other counted together:
 * { title: "2 × Vinkartong", detail: "35 × 26 × 32 cm · 3.9 kg each · packed by weight" }.
 */
export function packedLines( packed ) {
	const groups = [];
	for ( const parcel of packed ) {
		const last = groups[ groups.length - 1 ];
		if ( last && sameParcel( last.parcel, parcel ) ) {
			last.count++;
		} else {
			groups.push( { parcel, count: 1 } );
		}
	}
	return groups.map( ( { parcel, count } ) => {
		const size = parcel.dimensionsCm;
		const weight = count > 1 ? /* translators: %s: a weight in kg */ sprintf( __( '%s kg each', DOMAIN ), parcel.weightKg ) : `${ parcel.weightKg } kg`;
		if ( parcel.satchel ) {
			// A satchel is priced as a satchel whatever is in it. The size shown is the satchel's own two sides, not its contents'.
			/* translators: %s: a satchel size in words, such as "small" */
			const name = sprintf( __( 'Satchel, %s', DOMAIN ), satchelName( parcel.satchel ).toLowerCase() );
			const sides = satchelSize( parcel.satchel );
			return { title: count > 1 ? `${ count } × ${ name }` : name, detail: [ ...( sides ? [ `${ sides } cm` ] : [] ), weight, whyPacked( parcel.why ) ].join( ' · ' ) };
		}
		return {
			title: `${ count } × ${ parcel.box }`,
			detail: [ size ? `${ size.length } × ${ size.width } × ${ size.height } cm` : __( 'no size', DOMAIN ), weight, whyPacked( parcel.why ) ].join( ' · ' ),
		};
	} );
}
