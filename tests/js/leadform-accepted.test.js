/*
 * zbscrm_JS_leadform_was_accepted — decides whether the public lead form shows
 * its success message once a submission has been answered.
 *
 * The server answers a refused submission with an ordinary response that says
 * why in `code`, so the form has to read the answer rather than treat any
 * finished request as a success.
 */
const { zbscrm_JS_leadform_was_accepted } = require( '../../js/ZeroBSCRM.public.leadform.js' );

describe( 'zbscrm_JS_leadform_was_accepted', () => {
	test( 'an accepted submission shows the success message', () => {
		expect(
			zbscrm_JS_leadform_was_accepted( { message: 'Contact received.', code: 'success' } )
		).toBe( true );
	} );

	test( 'a submission caught by the hidden field is answered like an accepted one', () => {
		expect( zbscrm_JS_leadform_was_accepted( { code: 'honey' } ) ).toBe( true );
	} );

	test.each( [ 'recaptcha', 'form', 'emailfail', 'something-new', '' ] )(
		'a submission refused with the code %p does not show it',
		code => {
			expect( zbscrm_JS_leadform_was_accepted( { message: 'Nope.', code } ) ).toBe( false );
		}
	);

	test.each( [ undefined, null, '', 'success', 0, [], {} ] )(
		'an answer of %p does not show it',
		response => {
			expect( zbscrm_JS_leadform_was_accepted( response ) ).toBe( false );
		}
	);
} );
