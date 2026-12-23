<?php
/**
 * Tests for who can add and change an activity log through the log box requests.
 *
 * Adding a log is open to anyone with contacts access; changing one needs the log-edit
 * permission. Adding must not be a way round that by naming a log to overwrite, and a
 * log can only be added to or changed on an object type the user has access to.
 *
 * @package Automattic\Jetpack\CRM
 */

namespace Automattic\Jetpack\CRM\Ajax\Tests;

use Automattic\Jetpack\CRM\Tests\JPCRM_Base_Integration_TestCase;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Test the add and update log requests.
 */
class Log_Permissions_Test extends JPCRM_Base_Integration_TestCase {

	/**
	 * Restore request state.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		$_POST    = array();
		$_REQUEST = array();
		parent::tear_down();
	}

	/**
	 * Send a request to a log handler as a user with the given role.
	 *
	 * @param string $handler Handler function name.
	 * @param string $role    Role of the acting user.
	 * @param array  $post    Request fields.
	 * @return array|null The decoded response.
	 */
	private function send( string $handler, string $role, array $post ) {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );

		$_POST    = array_merge( array( 'sec' => wp_create_nonce( 'zbscrmjs-ajax-nonce-logs' ) ), $post );
		$_REQUEST = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- simulating the request the handler verifies.

		return $this->capture_json_response( $handler );
	}

	/**
	 * Make a log on a contact.
	 *
	 * @param int    $contact_id Contact the log is on.
	 * @param string $short      Short description.
	 * @return int The log ID.
	 */
	private function make_log( int $contact_id, string $short = 'Original note' ): int {
		global $zbs;

		$log_id = $zbs->DAL->logs->addUpdateLog(
			array(
				'data' => array(
					'objtype'   => ZBS_TYPE_CONTACT,
					'objid'     => $contact_id,
					'type'      => 'note',
					'shortdesc' => $short,
					'longdesc'  => '',
				),
			)
		);
		$this->assertGreaterThan( 0, $log_id, 'Failed to create the log under test.' );

		return (int) $log_id;
	}

	/**
	 * @testdox Adding a log with an ID to overwrite adds a new log and leaves the old one alone.
	 */
	#[TestDox( 'Adding a log with an ID to overwrite adds a new log and leaves the old one alone.' )]
	public function test_adding_cannot_overwrite_a_log() {
		global $zbs;

		$contact_id = $this->add_contact();
		$log_id     = $this->make_log( $contact_id );

		$response = $this->send(
			'zeroBSCRM_AJAX_addLog',
			'zerobs_mailmgr',
			array(
				'zbsnagainstid'   => $contact_id,
				'zbsntype'        => 'Note',
				'zbsnshortdesc'   => 'OVERWRITTEN',
				'zbsnobjtype'     => 'zerobs_customer',
				'zbsnoverwriteid' => $log_id,
			)
		);

		$this->assertIsArray( $response );
		$this->assertNotSame( $log_id, (int) $response['processed'], 'The existing log was the one written to.' );
		$this->assertGreaterThan( 0, (int) $response['processed'], 'The new log was not added.' );
		$this->assertSame( 'Original note', $zbs->DAL->logs->getLog( array( 'id' => $log_id ) )['shortdesc'], 'The existing log was overwritten.' );
	}

	/**
	 * @testdox Adding a log to an object type the user has no access to is refused.
	 */
	#[TestDox( 'Adding a log to an object type the user has no access to is refused.' )]
	public function test_adding_to_an_inaccessible_object_type_is_refused() {
		global $wpdb, $ZBSCRM_t; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase

		$before = (int) $wpdb->get_var( 'SELECT COUNT(ID) FROM ' . $ZBSCRM_t['logs'] ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase,WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		// A mail manager has contacts access but cannot work on transactions.
		$response = $this->send(
			'zeroBSCRM_AJAX_addLog',
			'zerobs_mailmgr',
			array(
				'zbsnagainstid' => 1,
				'zbsntype'      => 'Note',
				'zbsnshortdesc' => 'Forged history',
				'zbsnobjtype'   => 'zerobs_transaction',
			)
		);

		$this->assertSame( -1, $response['processed'] ?? null );
		$this->assertSame( $before, (int) $wpdb->get_var( 'SELECT COUNT(ID) FROM ' . $ZBSCRM_t['logs'] ), 'A log was added.' ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase,WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * @testdox Adding a log to a contact still works.
	 */
	#[TestDox( 'Adding a log to a contact still works.' )]
	public function test_adding_to_a_contact_still_works() {
		$contact_id = $this->add_contact();

		$response = $this->send(
			'zeroBSCRM_AJAX_addLog',
			'zerobs_customermgr',
			array(
				'zbsnagainstid' => $contact_id,
				'zbsntype'      => 'Note',
				'zbsnshortdesc' => 'Called back',
				'zbsnobjtype'   => 'zerobs_customer',
			)
		);

		$this->assertGreaterThan( 0, (int) ( $response['processed'] ?? 0 ) );
	}

	/**
	 * @testdox Changing a log works for the object it is on, and not for a log on another object.
	 */
	#[TestDox( 'Changing a log works for the object it is on, and not for a log on another object.' )]
	public function test_updating_needs_the_log_to_be_on_the_named_object() {
		global $zbs;

		$contact_id = $this->add_contact();
		$other_id   = $this->add_contact(
			array(
				'fname' => 'Jane',
				'lname' => 'Roe',
				'email' => 'other@domain.null',
			)
		);
		$log_id     = $this->make_log( $contact_id );

		// Naming the other contact does not reach the log.
		$response = $this->send(
			'zeroBSCRM_AJAX_updateLog',
			'administrator',
			array(
				'zbsnprevid'    => $log_id,
				'zbsnagainstid' => $other_id,
				'zbsntype'      => 'Note',
				'zbsnshortdesc' => 'Moved',
				'zbsnobjtype'   => 'zerobs_customer',
			)
		);
		$this->assertSame( -1, $response['processed'] ?? null );
		$log = $zbs->DAL->logs->getLog( array( 'id' => $log_id ) );
		$this->assertSame( 'Original note', $log['shortdesc'] );
		$this->assertSame( $contact_id, (int) $log['objid'] );

		// Naming its own contact does.
		$response = $this->send(
			'zeroBSCRM_AJAX_updateLog',
			'administrator',
			array(
				'zbsnprevid'    => $log_id,
				'zbsnagainstid' => $contact_id,
				'zbsntype'      => 'Note',
				'zbsnshortdesc' => 'Edited',
				'zbsnobjtype'   => 'zerobs_customer',
			)
		);
		$this->assertSame( $log_id, (int) ( $response['processed'] ?? 0 ) );
		$this->assertSame( 'Edited', $zbs->DAL->logs->getLog( array( 'id' => $log_id ) )['shortdesc'] );
	}
}
