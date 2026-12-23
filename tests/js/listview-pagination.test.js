/*
 * The list view's pagination links carry the current filters (quickfilters, search,
 * tag, sort). The filters come from the page URL, so they must reach the links as
 * data, never as markup.
 */
const {
	jpcrm_listview_generate_current_filter_url,
	jpcrm_update_listview_pagination,
} = require( '../../js/ZeroBSCRM.admin.listview.js' );

const PAYLOAD = 'x" style=animation-name:rotation onanimationstart=alert(1) x=';

function setUp( filters, extra = {} ) {
	document.body.innerHTML =
		'<div class="jpcrm-pagination-container"></div><div class="jpcrm-pagination-container"></div>';
	global.zbsListViewLink = 'http://example.test/wp-admin/admin.php?page=manage-customers';
	global.zbsListViewCount = 100;
	global.zbsListViewParams = Object.assign(
		{ count: 20, paged: 2, filters, sort: false, sortorder: false },
		extra
	);
}

describe( 'list view pagination links', () => {
	test( 'a hostile quickfilter is inert in every link', () => {
		setUp( { quickfilters: [ PAYLOAD ] } );
		jpcrm_update_listview_pagination();

		const links = document.querySelectorAll( '.jpcrm-pagination-container a' );
		expect( links.length ).toBeGreaterThan( 0 );
		links.forEach( link => {
			expect( link.getAttributeNames().sort() ).toEqual(
				link.classList.contains( 'active' ) ? [ 'class', 'href' ] : [ 'href' ]
			);
			expect( new URL( link.href ).searchParams.get( 'quickfilters' ) ).toBe( PAYLOAD );
		} );
		expect( document.querySelector( '[onanimationstart]' ) ).toBeNull();
	} );

	test( 'tag, sort and sort direction are encoded too', () => {
		setUp( { tags: [ { id: '1&x=2' } ] }, { sort: 'a b&c', sortorder: 'asc"' } );
		const url = new URL( jpcrm_listview_generate_current_filter_url() );
		expect( url.searchParams.get( 'zbs_tag' ) ).toBe( '1&x=2' );
		expect( url.searchParams.get( 'sort' ) ).toBe( 'a b&c' );
		expect( url.searchParams.get( 'sortdirection' ) ).toBe( 'asc"' );
	} );

	test( 'a valid quickfilter still produces working pages', () => {
		setUp( { quickfilters: [ 'status_lead' ] } );
		jpcrm_update_listview_pagination();

		const container = document.querySelector( '.jpcrm-pagination-container' );
		const hrefs = Array.from( container.querySelectorAll( 'a' ) ).map( a =>
			new URL( a.href ).searchParams.get( 'paged' )
		);
		// previous, 1-5, next
		expect( hrefs ).toEqual( [ '1', '1', '2', '3', '4', '5', '3' ] );
		container.querySelectorAll( 'a' ).forEach( a => {
			expect( new URL( a.href ).searchParams.get( 'quickfilters' ) ).toBe( 'status_lead' );
		} );
		expect( container.querySelector( 'a.active' ).textContent ).toBe( '2' );
		// both containers are filled
		expect( document.querySelectorAll( 'jpcrm-pagination' ) ).toHaveLength( 2 );
	} );
} );
