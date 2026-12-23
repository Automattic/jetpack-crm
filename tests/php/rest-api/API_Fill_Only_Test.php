<?php
/**
 * Tests for the contact create API's option to only fill in an existing contact.
 *
 * The endpoint looks a contact up by email and updates it. An integration whose details come
 * from somewhere that does not prove the address is the person's, such as a registration form,
 * can ask for the contact to be filled in rather than changed. Without the option nothing
 * changes: other integrations rely on the update.
 *
 * @package Automattic\Jetpack\CRM
 */

namespace Automattic\Jetpack\CRM\Tests;

use PHPUnit\Framework\Attributes\TestDox;

/**
 * Test the fill-only option the way api/create_customer.php uses it.
 */
class API_Fill_Only_Test extends JPCRM_Base_Integration_TestCase {

	/**
	 * Run a payload through the same calls api/create_customer.php makes.
	 *
	 * @param array $payload The JSON body.
	 * @return int|false The contact ID.
	 */
	private function create_customer( array $payload ) {
		$only_fill_blanks           = ! empty( $payload['only_fill_blanks'] );
		$update_args                = zeroBS_buildContactMeta( $payload, array(), '', 'zbsc_', false, true );
		$update_args['zbsc_status'] = empty( $update_args['zbsc_status'] ) ? 'Lead' : $update_args['zbsc_status'];

		return zeroBS_integrations_addOrUpdateCustomer(
			'api',
			$payload['email'],
			$update_args,
			'',
			'auto',
			false,
			false,
			'update',
			'zbsc_',
			$only_fill_blanks ? jpcrm_api_fields_to_protect_when_filling( $update_args ) : array(),
			$only_fill_blanks
		);
	}

	/**
	 * The registration an unconfirmed visitor can make against a client's address.
	 *
	 * @return array
	 */
	private function registration(): array {
		return array(
			'email'  => 'client@example.test',
			'fname'  => 'Mallory',
			'lname'  => 'Attacker',
			'status' => 'Lead',
		);
	}

	/**
	 * @testdox With the option, an existing contact keeps its name, status and email, and blanks are filled in.
	 */
	#[TestDox( 'With the option, an existing contact keeps its name, status and email, and blanks are filled in.' )]
	public function test_fill_only_keeps_an_existing_contact() {
		global $zbs;

		$contact_id = $this->add_contact(
			array(
				'email'   => 'client@example.test',
				'fname'   => 'Cora',
				'lname'   => 'Client',
				'status'  => 'Customer',
				'hometel' => '',
			)
		);

		$payload                     = $this->registration();
		$payload['hometel']          = '+353 1 000 0000';
		$payload['only_fill_blanks'] = true;

		$this->assertSame( $contact_id, (int) $this->create_customer( $payload ) );

		$contact = $zbs->DAL->contacts->getContact( $contact_id );
		$this->assertSame( 'Cora', $contact['fname'], 'The name was replaced.' );
		$this->assertSame( 'Client', $contact['lname'], 'The surname was replaced.' );
		$this->assertSame( 'Customer', $contact['status'], 'The status was reset.' );
		$this->assertSame( 'client@example.test', $contact['email'] );
		$this->assertSame( '+353 1 000 0000', $contact['hometel'], 'A blank field was not filled in.' );
	}

	/**
	 * @testdox Without the option an existing contact is updated, as before.
	 */
	#[TestDox( 'Without the option an existing contact is updated, as before.' )]
	public function test_default_still_updates() {
		global $zbs;

		$contact_id = $this->add_contact(
			array(
				'email'  => 'client@example.test',
				'fname'  => 'Cora',
				'lname'  => 'Client',
				'status' => 'Customer',
			)
		);

		$this->create_customer( $this->registration() );

		$contact = $zbs->DAL->contacts->getContact( $contact_id );
		$this->assertSame( 'Mallory', $contact['fname'], 'The default behaviour changed: the contact was not updated.' );
	}

	/**
	 * @testdox With the option, a new contact is created as usual.
	 */
	#[TestDox( 'With the option, a new contact is created as usual.' )]
	public function test_fill_only_still_creates_new_contacts() {
		global $zbs;

		$payload                     = $this->registration();
		$payload['email']            = 'brand.new@example.test';
		$payload['only_fill_blanks'] = true;

		$contact_id = (int) $this->create_customer( $payload );

		$this->assertGreaterThan( 0, $contact_id );
		$this->assertSame( 'Mallory', $zbs->DAL->contacts->getContact( $contact_id )['fname'] );
	}
}
