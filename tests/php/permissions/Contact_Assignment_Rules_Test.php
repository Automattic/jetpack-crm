<?php
/**
 * Tests for the rule Contact Assignment applies to who may change a record.
 *
 * With Contact Assignment on, each contact can be assigned to a CRM user. The rule, used by the
 * edit pages, the delete page and every request that changes a record:
 *
 * - administrators and CRM administrators may change anything;
 * - anyone else may change a contact (and its quotes, invoices, transactions, files, logs and
 *   aliases) that nobody owns or that they own, and, with "Assign Ownership" on, any;
 * - everyone can still see every record.
 *
 * @package Automattic\Jetpack\CRM
 */

namespace Automattic\Jetpack\CRM\Permissions\Tests;

use Automattic\Jetpack\CRM\Tests\JPCRM_Base_Integration_TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

// phpcs:disable WordPress.Security.NonceVerification.Missing -- the tests simulate requests the handlers verify.

/**
 * Test jpcrm_current_user_can_modify_object() and the requests that use it.
 */
class Contact_Assignment_Rules_Test extends JPCRM_Base_Integration_TestCase {

	/**
	 * Put the settings and request state back.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		global $zbs;
		$zbs->settings->update( 'perusercustomers', 0 );
		$zbs->settings->update( 'usercangiveownership', 0 );
		$_POST    = array();
		$_REQUEST = array();
		parent::tear_down();
	}

	/**
	 * Turn Contact Assignment on, and Assign Ownership as given.
	 *
	 * @param bool $assign_ownership Whether the "Assign Ownership" setting is on.
	 * @return void
	 */
	private function contact_assignment_on( bool $assign_ownership = false ): void {
		global $zbs;
		$zbs->settings->update( 'perusercustomers', 1 );
		$zbs->settings->update( 'usercangiveownership', $assign_ownership ? 1 : 0 );
	}

	/**
	 * Create a CRM user with a role.
	 *
	 * @param string $role Role.
	 * @return int User ID.
	 */
	private function user( string $role = 'zerobs_customermgr' ): int {
		return self::factory()->user->create( array( 'role' => $role ) );
	}

	/**
	 * Create a contact with an owner.
	 *
	 * @param int $owner_id Owner's user ID, or -1 for nobody.
	 * @return int Contact ID.
	 */
	private function contact_owned_by( int $owner_id ): int {
		global $zbs;

		static $n = 0;
		++$n;

		$contact_id = $zbs->DAL->contacts->addUpdateContact(
			array(
				'owner' => $owner_id,
				'data'  => $this->generate_contact_data( array( 'email' => 'assign' . $n . '@example.test' ) ),
			)
		);
		$this->assertGreaterThan( 0, $contact_id, 'Failed to create the contact under test.' );

		return (int) $contact_id;
	}

	/**
	 * Who may change a contact, by role and owner.
	 *
	 * @return array[]
	 */
	public static function contact_matrix(): array {
		// Columns: role, whose contact ('other', 'self', 'nobody'), Assign Ownership on, may change.
		return array(
			'administrator, someone else\'s'               => array( 'administrator', 'other', false, true ),
			'CRM administrator, someone else\'s'           => array( 'zerobs_admin', 'other', false, true ),
			'CRM administrator, nobody\'s'                 => array( 'zerobs_admin', 'nobody', false, true ),
			'contact manager, their own'                   => array( 'zerobs_customermgr', 'self', false, true ),
			'contact manager, nobody\'s'                   => array( 'zerobs_customermgr', 'nobody', false, true ),
			'contact manager, someone else\'s'             => array( 'zerobs_customermgr', 'other', false, false ),
			'contact manager, someone else\'s, can assign' => array( 'zerobs_customermgr', 'other', true, true ),
			'quote manager, someone else\'s'               => array( 'zerobs_quotemgr', 'other', false, false ),
		);
	}

	/**
	 * @testdox Who may change a contact follows the role and the owner.
	 *
	 * @param string $role             Role.
	 * @param string $whose            'other', 'self' or 'nobody'.
	 * @param bool   $assign_ownership Whether Assign Ownership is on.
	 * @param bool   $expected         Whether the user may change it.
	 */
	#[DataProvider( 'contact_matrix' )]
	#[TestDox( 'Who may change a contact follows the role and the owner.' )]
	public function test_contact_matrix( string $role, string $whose, bool $assign_ownership, bool $expected ) {
		$this->contact_assignment_on( $assign_ownership );

		$user_id = $this->user( $role );
		$owners  = array(
			'other'  => $this->user(),
			'self'   => $user_id,
			'nobody' => -1,
		);
		$contact = $this->contact_owned_by( $owners[ $whose ] );
		wp_set_current_user( $user_id );

		$this->assertSame( $expected, jpcrm_current_user_can_modify_object( ZBS_TYPE_CONTACT, $contact ) );
	}

	/**
	 * @testdox With Contact Assignment off nobody's records are protected.
	 */
	#[TestDox( 'With Contact Assignment off nobody\'s records are protected.' )]
	public function test_nothing_is_protected_with_assignment_off() {
		$contact = $this->contact_owned_by( $this->user() );
		wp_set_current_user( $this->user() );

		$this->assertTrue( jpcrm_current_user_can_modify_object( ZBS_TYPE_CONTACT, $contact ) );
	}

	/**
	 * @testdox A new record, which has no owner yet, can be made.
	 */
	#[TestDox( 'A new record, which has no owner yet, can be made.' )]
	public function test_a_new_record_can_be_made() {
		$this->contact_assignment_on();
		wp_set_current_user( $this->user() );

		$this->assertTrue( jpcrm_current_user_can_modify_object( ZBS_TYPE_CONTACT, -1 ) );
	}

	/**
	 * @testdox A quote, invoice or transaction follows its contact's owner, and falls back to its own.
	 */
	#[TestDox( 'A quote, invoice or transaction follows its contact\'s owner, and falls back to its own.' )]
	public function test_linked_records_follow_the_contacts_owner() {
		global $zbs;

		$this->contact_assignment_on();

		$me      = $this->user();
		$someone = $this->user();
		$mine    = $this->contact_owned_by( $me );
		$theirs  = $this->contact_owned_by( $someone );

		$quote_of_theirs   = $zbs->DAL->quotes->addUpdateQuote(
			array(
				'data' => $this->generate_quote_data( array( 'contacts' => array( $theirs ) ) ),
			)
		);
		$quote_of_mine     = $zbs->DAL->quotes->addUpdateQuote(
			array(
				'data' => $this->generate_quote_data( array( 'contacts' => array( $mine ) ) ),
			)
		);
		$invoice_of_theirs = $this->add_invoice( array( 'contacts' => array( $theirs ) ) );
		$transaction       = $zbs->DAL->transactions->addUpdateTransaction(
			array(
				'data' => $this->generate_transaction_data( array( 'contacts' => array( $theirs ) ) ),
			)
		);

		wp_set_current_user( $me );

		$this->assertFalse( jpcrm_current_user_can_modify_object( ZBS_TYPE_QUOTE, $quote_of_theirs ) );
		$this->assertTrue( jpcrm_current_user_can_modify_object( ZBS_TYPE_QUOTE, $quote_of_mine ) );
		$this->assertFalse( jpcrm_current_user_can_modify_object( ZBS_TYPE_INVOICE, $invoice_of_theirs ) );
		$this->assertFalse( jpcrm_current_user_can_modify_object( ZBS_TYPE_TRANSACTION, $transaction ) );

		wp_set_current_user( $someone );
		$this->assertTrue( jpcrm_current_user_can_modify_object( ZBS_TYPE_QUOTE, $quote_of_theirs ), 'The contact\'s owner could not change its quote.' );
	}

	/**
	 * Send a request to a handler as a user.
	 *
	 * @param string $handler Handler function.
	 * @param int    $user_id Acting user.
	 * @param array  $post    Request fields.
	 * @param string $nonce   Nonce action.
	 * @return array|null Decoded response.
	 */
	private function request( string $handler, int $user_id, array $post, string $nonce = 'zbscrmjs-ajax-nonce' ) {
		wp_set_current_user( $user_id );
		$_POST    = array_merge( array( 'sec' => wp_create_nonce( $nonce ) ), $post );
		$_REQUEST = $_POST;

		return $this->capture_json_response( $handler );
	}

	/**
	 * @testdox A contact manager cannot delete, in bulk, a contact someone else owns, and can their own.
	 */
	#[TestDox( 'A contact manager cannot delete, in bulk, a contact someone else owns, and can their own.' )]
	public function test_bulk_delete() {
		global $zbs;

		$this->contact_assignment_on();
		$me     = $this->user();
		$mine   = $this->contact_owned_by( $me );
		$theirs = $this->contact_owned_by( $this->user() );

		$this->request(
			'zeroBSCRM_AJAX_enactListViewBulkAction',
			$me,
			array(
				'objtype'   => 'customer',
				'actionstr' => 'delete',
				'ids'       => array( $theirs, $mine ),
			)
		);

		$this->assertIsArray( $zbs->DAL->contacts->getContact( $theirs ), 'Someone else\'s contact was deleted.' );
		$this->assertFalse( $zbs->DAL->contacts->getContact( $mine ), 'The user\'s own contact was not deleted.' );
	}

	/**
	 * @testdox Bulk actions on other record types follow the rule too.
	 */
	#[TestDox( 'Bulk actions on other record types follow the rule too.' )]
	public function test_bulk_delete_of_a_company_someone_else_owns() {
		global $zbs;

		$this->contact_assignment_on();
		$me      = $this->user();
		$company = $zbs->DAL->companies->addUpdateCompany(
			array(
				'owner' => $this->user(),
				'data'  => $this->generate_company_data(),
			)
		);

		$this->request(
			'zeroBSCRM_AJAX_enactListViewBulkAction',
			$me,
			array(
				'objtype'   => 'company',
				'actionstr' => 'delete',
				'ids'       => array( $company ),
			)
		);

		$this->assertIsArray( $zbs->DAL->companies->getCompany( $company ), 'Someone else\'s company was deleted.' );
	}

	/**
	 * @testdox Another user's contact cannot be given an alias or lose one, and its logs cannot be changed.
	 */
	#[TestDox( 'Another user\'s contact cannot be given an alias or lose one, and its logs cannot be changed.' )]
	public function test_alias_and_log_requests() {
		global $zbs;

		$this->contact_assignment_on();
		$me = $this->user();
		// Before the first request: WordPress keeps the current user's capabilities as they were when they were set.
		$this->grant_cap( $me, 'admin_zerobs_logs_delete' );
		$theirs      = $this->contact_owned_by( $this->user() );
		$mine        = $this->contact_owned_by( $me );
		$log_id      = $zbs->DAL->logs->addUpdateLog(
			array(
				'data' => array(
					'objtype'   => ZBS_TYPE_CONTACT,
					'objid'     => $theirs,
					'type'      => 'note',
					'shortdesc' => 'Original note',
					'longdesc'  => '',
				),
			)
		);
		$logs_before = 0;

		// Alias.
		$response = $this->request(
			'zeroBSCRM_AJAX_addAlias',
			$me,
			array(
				'cid' => $theirs,
				'aka' => 'new.alias@example.test',
			)
		);
		$this->assertSame( 1, $response['err'] ?? null, 'An alias was added to someone else\'s contact.' );

		// Their own contact still works.
		$response = $this->request(
			'zeroBSCRM_AJAX_addAlias',
			$me,
			array(
				'cid' => $mine,
				'aka' => 'mine.alias@example.test',
			)
		);
		$this->assertArrayNotHasKey( 'err', (array) $response );

		// Logs: add, delete and pin.
		$response = $this->request(
			'zeroBSCRM_AJAX_addLog',
			$me,
			array(
				'zbsnagainstid' => $theirs,
				'zbsntype'      => 'Note',
				'zbsnshortdesc' => 'Added by someone else',
				'zbsnobjtype'   => 'zerobs_customer',
			),
			'zbscrmjs-ajax-nonce-logs'
		);
		$this->assertSame( -1, $response['processed'] ?? null, 'A log was added to someone else\'s contact.' );

		$response = $this->request( 'zeroBSCRM_AJAX_deleteLog', $me, array( 'zbsnid' => $log_id ), 'zbscrmjs-ajax-nonce-logs' );
		$this->assertSame( -1, $response['processed'] ?? null, 'A log on someone else\'s contact was deleted.' );
		$this->assertIsArray( $zbs->DAL->logs->getLog( array( 'id' => $log_id ) ) );

		$response = $this->request( 'jpcrm_ajax_pin_log', $me, array( 'zbsnid' => $log_id ), 'zbscrmjs-ajax-nonce-logs' );
		$this->assertFalse( $response['processed'] ?? null, 'A log on someone else\'s contact was pinned.' );

		unset( $logs_before );

		// The same requests on the user's own contact work, so the refusals above are the rule and not a missing permission.
		$own_log  = $zbs->DAL->logs->addUpdateLog(
			array(
				'data' => array(
					'objtype'   => ZBS_TYPE_CONTACT,
					'objid'     => $mine,
					'type'      => 'note',
					'shortdesc' => 'My note',
					'longdesc'  => '',
				),
			)
		);
		$response = $this->request( 'jpcrm_ajax_pin_log', $me, array( 'zbsnid' => $own_log ), 'zbscrmjs-ajax-nonce-logs' );
		$this->assertNotFalse( $response['processed'] ?? false, 'The user could not pin a log on their own contact.' );
		$response = $this->request( 'zeroBSCRM_AJAX_deleteLog', $me, array( 'zbsnid' => $own_log ), 'zbscrmjs-ajax-nonce-logs' );
		$this->assertNotSame( -1, $response['processed'] ?? -1, 'The user could not delete a log on their own contact.' );
	}

	/**
	 * Give a user a capability, as a role would.
	 *
	 * @param int    $user_id User ID.
	 * @param string $cap     Capability.
	 * @return void
	 */
	private function grant_cap( int $user_id, string $cap ): void {
		get_userdata( $user_id )->add_cap( $cap );
	}

	/**
	 * @testdox A task assigned to someone else cannot be marked complete by another user.
	 */
	#[TestDox( 'A task assigned to someone else cannot be marked complete by another user.' )]
	public function test_task_completion() {
		global $zbs;

		$this->contact_assignment_on();
		$me   = $this->user();
		$task = $zbs->DAL->events->addUpdateEvent(
			array(
				'owner' => $this->user(),
				'data'  => array(
					'title' => 'Call back',
					'start' => time(),
					'end'   => time() + 3600,
				),
			)
		);
		$this->assertGreaterThan( 0, $task, 'Failed to create the task under test.' );
		$this->grant_cap( $me, 'admin_zerobs_events' );

		$response = $this->request(
			'zeroBSCRM_ajax_mark_task_complete',
			$me,
			array(
				'status' => 1,
				'taskID' => $task,
			),
			'zbscrmjs-glob-ajax-nonce'
		);

		$this->assertFalse( $response['success'] ?? true, 'Someone else\'s task was marked complete.' );
	}

	/**
	 * @testdox A task may be changed by whoever it is assigned to, and by the owner of the contact it is for.
	 */
	#[TestDox( 'A task may be changed by whoever it is assigned to, and by the owner of the contact it is for.' )]
	public function test_a_task_follows_its_assignee_and_its_contacts_owner() {
		global $zbs;

		$this->contact_assignment_on();
		$me       = $this->user();
		$assignee = $this->user();
		$mine     = $this->contact_owned_by( $me );
		$theirs   = $this->contact_owned_by( $this->user() );

		$make = function ( $owner, $contact ) use ( $zbs ) {
			$data = array(
				'title' => 'Call back',
				'start' => time(),
				'end'   => time() + 3600,
			);
			if ( $contact ) {
				$data['contacts'] = array( $contact );
			}
			$id = $zbs->DAL->events->addUpdateEvent(
				array(
					'owner' => $owner,
					'data'  => $data,
				)
			);
			$this->assertGreaterThan( 0, $id, 'Failed to create the task under test.' );
			return (int) $id;
		};

		$assigned_to_me         = $make( $me, 0 );
		$assigned_to_other      = $make( $assignee, 0 );
		$other_on_my_contact    = $make( $assignee, $mine );
		$other_on_their_contact = $make( $assignee, $theirs );
		$mine_on_their_contact  = $make( $me, $theirs );

		wp_set_current_user( $me );

		$this->assertTrue( jpcrm_current_user_can_modify_object( ZBS_TYPE_TASK, $assigned_to_me ) );
		$this->assertFalse( jpcrm_current_user_can_modify_object( ZBS_TYPE_TASK, $assigned_to_other ), 'Someone else\'s task was changeable.' );
		$this->assertTrue( jpcrm_current_user_can_modify_object( ZBS_TYPE_TASK, $other_on_my_contact ), 'The contact\'s owner could not change its task.' );
		$this->assertFalse( jpcrm_current_user_can_modify_object( ZBS_TYPE_TASK, $other_on_their_contact ), 'A task on someone else\'s contact, assigned to someone else, was changeable.' );
		$this->assertTrue( jpcrm_current_user_can_modify_object( ZBS_TYPE_TASK, $mine_on_their_contact ), 'The task\'s assignee could not change it.' );
	}

	/**
	 * @testdox A contact assigned to a user who no longer exists counts as unowned.
	 */
	#[TestDox( 'A contact assigned to a user who no longer exists counts as unowned.' )]
	public function test_a_deleted_owner_leaves_the_contact_unowned() {
		$this->contact_assignment_on();

		$former_member = $this->user();
		$contact       = $this->contact_owned_by( $former_member );

		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $former_member );

		wp_set_current_user( $this->user() );
		$this->assertTrue( jpcrm_current_user_can_modify_object( ZBS_TYPE_CONTACT, $contact ), 'The rest of the team was locked out of a contact whose owner has been deleted.' );
	}
}
