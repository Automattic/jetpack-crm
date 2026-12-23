<?php
/**
 * Tests for text a customer supplied that looks like a placeholder.
 *
 * Placeholders are replaced one after another over the same string, and some documents go
 * through the engine more than once, so a `##TOKEN##` in a customer's name would be expanded
 * as if the template had put it there. It could then pull in values the customer must not
 * see, such as the login, email and mobile number of the staff member they are assigned to.
 *
 * @package Automattic\Jetpack\CRM
 */

namespace Automattic\Jetpack\CRM\Templating\Tests;

use Automattic\Jetpack\CRM\Tests\JPCRM_Base_Integration_TestCase;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Test that a contact's text cannot bring placeholders of its own.
 */
class Placeholder_Tokens_Test extends JPCRM_Base_Integration_TestCase {

	/**
	 * Put the setting a test changes back.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		global $zbs;
		$zbs->settings->update( 'perusercustomers', 0 );
		parent::tear_down();
	}

	/**
	 * Remove the zero-width spaces the neutralising puts in, to compare what is displayed.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private function visible( string $text ): string {
		return str_replace( "\u{200B}", '', $text );
	}

	/**
	 * @testdox A contact's name that looks like a placeholder is shown as text and not filled in.
	 */
	#[TestDox( 'A contact\'s name that looks like a placeholder is shown as text and not filled in.' )]
	public function test_contact_values_are_not_expanded() {
		global $zbs;

		// The ASSIGNED-TO placeholders only exist where contacts can be assigned.
		$zbs->settings->update( 'perusercustomers', 1 );

		$staff_id = self::factory()->user->create(
			array(
				'user_login' => 'secret_staff_login',
				'user_email' => 'secret.staff@example.test',
				'role'       => 'zerobs_customermgr',
			)
		);
		$contact  = array(
			'fname' => '##ASSIGNED-TO-USERNAME## ##ASSIGNED-TO-EMAIL##',
			'lname' => 'Smith',
		);

		$templating = $zbs->get_templating();

		// An invoice email goes through the engine twice: first the customer's details are put
		// in, then the whole document is run again with the invoice (and so its owner).
		$out = $templating->replace_placeholders(
			array( 'contact' ),
			'Hello ##CONTACT-FNAME## ##CONTACT-LNAME##. Your contact is ##ASSIGNED-TO-USERNAME##.',
			array(),
			array( ZBS_TYPE_CONTACT => $contact )
		);
		$out = $templating->replace_placeholders(
			array( 'global' ),
			$out,
			array(),
			array( ZBS_TYPE_INVOICE => array( 'owner' => $staff_id ) )
		);

		$this->assertSame(
			'Hello ##ASSIGNED-TO-USERNAME## ##ASSIGNED-TO-EMAIL## Smith. Your contact is secret_staff_login.',
			$this->visible( $out ),
			'The name should read as typed, and the template\'s own placeholder should still be filled in.'
		);
		// The staff login appears once (the template's own placeholder), not for the name's tokens.
		$this->assertSame( 1, substr_count( $out, 'secret_staff_login' ) );
		$this->assertStringNotContainsString( 'secret.staff@example.test', $out );
	}

	/**
	 * @testdox A company's values are neutralised too.
	 */
	#[TestDox( 'A company\'s values are neutralised too.' )]
	public function test_company_values_are_neutralised() {
		global $zbs;

		$out = $zbs->get_templating()->replace_placeholders(
			array( 'global', 'company' ),
			'##COMPANY-NAME## / ##COMPANY-NAME##',
			array(),
			array( ZBS_TYPE_COMPANY => array( 'name' => '##BIZ-NAME## Ltd' ) )
		);

		$this->assertSame( '##BIZ-NAME## Ltd / ##BIZ-NAME## Ltd', $this->visible( $out ) );
		$this->assertStringContainsString( "#\u{200B}#BIZ-NAME#\u{200B}# Ltd", $out );
	}

	/**
	 * @testdox The quote contact placeholders do not expand a placeholder in the contact's values either.
	 */
	#[TestDox( 'The quote contact placeholders do not expand a placeholder in the contact\'s values either.' )]
	public function test_quote_customer_placeholders_are_neutralised() {
		$contact = array(
			'id'    => 5,
			'fname' => '##ASSIGNED-TO-MOB##',
			'lname' => 'Smith',
		);

		$out = zeroBSCRM_replace_customer_placeholders( 'Dear ##CONTACT-FNAME##,', 5, $contact );

		$this->assertSame( 'Dear ##ASSIGNED-TO-MOB##,', $this->visible( $out ) );
		$this->assertStringNotContainsString( '##ASSIGNED-TO-MOB##', $out, 'The text still contains an intact placeholder.' );
	}

	/**
	 * @testdox Ordinary text, text with a single hash and arrays of values are handled.
	 */
	#[TestDox( 'Ordinary text, text with a single hash and arrays of values are handled.' )]
	public function test_neutralise_leaves_ordinary_text_alone() {
		$this->assertSame( 'Alice Smith', jpcrm_neutralise_placeholder_tokens( 'Alice Smith' ) );
		$this->assertSame( 'Flat #5, 10 High St', jpcrm_neutralise_placeholder_tokens( 'Flat #5, 10 High St' ) );
		$this->assertSame( 42, jpcrm_neutralise_placeholder_tokens( 42 ) );
		$this->assertNull( jpcrm_neutralise_placeholder_tokens( null ) );

		$this->assertSame(
			array(
				'a' => "#\u{200B}#x#\u{200B}#",
				'b' => array( 'plain', 7 ),
			),
			jpcrm_neutralise_placeholder_tokens(
				array(
					'a' => '##x##',
					'b' => array( 'plain', 7 ),
				)
			)
		);

		// A longer run of hashes is broken up too, so no pair is left to start or end a token.
		$this->assertStringNotContainsString( '##', jpcrm_neutralise_placeholder_tokens( '#####A#####' ) );
	}
}
