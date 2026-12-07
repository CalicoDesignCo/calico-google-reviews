// node tests/masonry-scroll.js -- no browser or provider requests required.
// Model the browser's scroll clamp when a layout read observes collapsed spans.
const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const vm = require( 'node:vm' );
const path = require( 'node:path' );
const listeners = {};
let scroll = 5000;
let measurements = 0;
let writes = 0;
let collapsed = false;
function card( height, span ) {
	let value = span;
	return {
		height,
		style: {
			get gridRowEnd() { return value; },
			set gridRowEnd( next ) { writes++; value = next; }
		},
		getBoundingClientRect() {
			measurements++;
			if ( cards.every( c => c.style.gridRowEnd === 'auto' ) ) {
				collapsed = true;
				scroll = 0;
			}
			return { height: this.height };
		}
	};
}
const cards = Array.from( { length: 90 }, () => card( 200.25, 'span 217' ) );
const list = { children: cards };
const widget = {
	dataset: { cgrMasonry: '1' },
	querySelector() { return list; },
	addEventListener( name, callback ) { listeners[ name ] = callback; }
};
let start;
const document = {
	addEventListener( name, callback ) { if ( name === 'DOMContentLoaded' ) { start = callback; } },
	querySelectorAll( selector ) { return selector.includes( 'data-cgr-masonry' ) ? [ widget ] : []; }
};
const context = {
	document,
	window: { addEventListener() {} },
	getComputedStyle() { return { gridAutoRows: '1px', rowGap: '0px', columnGap: '16px' }; },
	setTimeout( callback ) { callback(); },
	clearTimeout() {}
};
vm.runInNewContext( fs.readFileSync( process.argv[2] || path.join( __dirname, '../assets/js/reviews.js' ), 'utf8' ), context );
start();
assert.equal( scroll, 5000, 'Initial relayout must not collapse the existing page' );
assert.equal( collapsed, false );
assert.equal( cards[0].style.gridRowEnd, 'span 217' );
// Existing scroll position must survive appended rows and expanded/collapsed text.
cards.push( card( 312.75, 'auto' ) );
cards[4].height = 617.2;
listeners.toggle();
assert.equal( scroll, 5000, 'Expanded and appended cards must not clamp the scroll' );
assert.equal( cards[4].style.gridRowEnd, 'span 634' );
assert.equal( cards[90].style.gridRowEnd, 'span 329' );
cards[4].height = 200.25;
listeners.toggle();
assert.equal( cards[4].style.gridRowEnd, 'span 217' );
assert.equal( collapsed, false );
assert.equal( scroll, 5000 );
assert.ok( measurements >= 270 && writes >= 270 );
console.log( 'Masonry scroll-clamp regression, append, expand and collapse checks passed.' );
