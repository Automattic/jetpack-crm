<?php
/**
 * Tests for the names a linked WordPress user passes on to their contact.
 *
 * When a WordPress user's profile changes, their linked contact's first and last
 * name follow. The `profile_update` hook is handed the data as it was submitted:
 * core sanitises what it stores as user meta, but not what it passes to the hook,
 * and XML-RPC `wp.editProfile` lets the user choose that data. The names must be
 * plain text by the time they reach the contact.
 *
 * @package Automattic\Jetpack\CRM
 */

namespace Automattic\Jetpack\CRM\Entities\Tests;

use Automattic\Jetpack\CRM\Tests\JPCRM_Base_Integration_TestCase;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Test the first and last names synced from a WordPress profile to a contact.
 */
class Linked_User_Name_Test extends JPCRM_Base_Integration_TestCase {

	/**
	 * Create a user and the contact with the same email address, then run a profile update.
	 *
	 * @param array $profile_data Fields as `profile_update` receives them.
	 * @return array The contact after the update.
	 */
	private function update_profile( array $profile_data ): array {
		global $zbs;

		$email   = 'linked.user@example.test';
		$user_id = self::factory()->user->create(
			array(
				'user_email' => $email,
				'role'       => 'subscriber',
			)
		);

		$contact_id = $zbs->DAL->contacts->addUpdateContact(
			array(
				'data' => $this->generate_contact_data(
					array(
						'email' => $email,
						'fname' => 'Original',
						'lname' => 'Name',
					)
				),
			)
		);
		$this->assertGreaterThan( 0, $contact_id, 'Failed to create the contact under test.' );

		// From 6.8.7 a profile update only reaches the contact of a user who has confirmed their
		// address and is linked to it; before, the address alone found the contact.
		if ( function_exists( 'zeroBS_setCustomerWPID' ) ) {
			zeroBS_setCustomerWPID( $contact_id, $user_id );
		}
		if ( method_exists( $this, 'confirm_user_email' ) ) {
			$this->confirm_user_email( $user_id );
		}

		$old_user_data = get_userdata( $user_id );

		do_action( 'profile_update', $user_id, $old_user_data, array_merge( array( 'user_email' => $email ), $profile_data ) );

		return $zbs->DAL->contacts->getContact( $contact_id );
	}

	/**
	 * @testdox Markup in a profile name does not reach the contact.
	 */
	#[TestDox( 'Markup in a profile name does not reach the contact.' )]
	public function test_markup_is_not_copied_to_the_contact() {
		$contact = $this->update_profile(
			array(
				'first_name' => 'Ann<img src=x onerror=alert(1)>',
				'last_name'  => '<script>alert(1)</script>Lee',
			)
		);

		$this->assertSame( 'Ann', $contact['fname'], 'First name kept its markup.' );
		$this->assertSame( 'Lee', $contact['lname'], 'Last name kept its markup.' );
	}

	/**
	 * @testdox Ordinary profile names still reach the contact.
	 */
	#[TestDox( 'Ordinary profile names still reach the contact.' )]
	public function test_ordinary_names_are_still_synced() {
		$contact = $this->update_profile(
			array(
				'first_name' => 'Siobhán',
				'last_name'  => "O'Brien-Smith",
			)
		);

		$this->assertSame( 'Siobhán', $contact['fname'] );
		$this->assertSame( "O'Brien-Smith", $contact['lname'] );
	}
}
