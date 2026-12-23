<?php
/**
 * Tests for what the CSV export request will export.
 *
 * The export page refuses an object type the user has no access to, and only offers the
 * fields that are fit to export. The request that makes the file has to ask for the same.
 *
 * @package Automattic\Jetpack\CRM
 */

namespace Automattic\Jetpack\CRM\Tests;

use PHPUnit\Framework\Attributes\TestDox;

/**
 * Test the export request's object type and field checks.
 */
class Export_Permissions_Test extends JPCRM_Base_Integration_TestCase {

	/**
	 * Restore request state.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		$_POST    = array();
		$_GET     = array();
		$_REQUEST = array();
		parent::tear_down();
	}

	/**
	 * Run the export request as a user with a role, and return what it printed.
	 *
	 * @param string $role        Role of the acting user.
	 * @param int    $obj_type_id Object type asked for.
	 * @return string The output.
	 */
	private function request_export( string $role, int $obj_type_id ): string {
		global $zbs;

		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
		set_current_screen( 'dashboard' );

		$_GET  = array( 'page' => $zbs->slugs['export-tools'] );
		$_POST = array(
			'jpcrm-export-request'         => '1',
			'jpcrm-export-request-nonce'   => wp_create_nonce( 'zbs_export_request' ),
			'jpcrm-export-request-objtype' => (string) $obj_type_id,
			'jpcrm-export-request-objids'  => 'all',
			'zbs-export-field-id'          => 'id',
			'zbs-export-field-status'      => 'status',
			'zbs-export-field-hash'        => 'hash',
		);

		ob_start();
		jpcrm_export_process_file_export();
		return (string) ob_get_clean();
	}

	/**
	 * @testdox An export of an object type the user has no access to produces nothing.
	 */
	#[TestDox( 'An export of an object type the user has no access to produces nothing.' )]
	public function test_an_inaccessible_type_is_not_exported() {
		$this->add_invoice();

		// A transaction manager has no invoice or quote access.
		$this->assertSame( '', $this->request_export( 'zerobs_transactionmgr', ZBS_TYPE_INVOICE ) );
		$this->assertSame( '', $this->request_export( 'zerobs_transactionmgr', ZBS_TYPE_QUOTE ) );
	}

	/**
	 * @testdox Only fields the export page offers are exported.
	 */
	#[TestDox( 'Only fields the export page offers are exported.' )]
	public function test_only_offered_fields_are_kept() {
		$kept = jpcrm_export_filter_requested_fields(
			array( 'id', 'zbs_owner', 'status', 'email', 'content', 'zbs_site', 'zbs_team', 'made_up', '<script>' ),
			ZBS_TYPE_CONTACT
		);
		$this->assertSame( array( 'id', 'zbs_owner', 'status', 'email' ), $kept );

		// Columns the page blocks, for an invoice.
		$kept = jpcrm_export_filter_requested_fields( array( 'id', 'status', 'pay_via', 'pdf_template', 'zbs_site' ), ZBS_TYPE_INVOICE );
		$this->assertSame( array( 'id', 'status' ), $kept );
	}

	/**
	 * The page offers an invoice or quote's hash, so it is still exported where the page
	 * offers it. Whether it should be offered is a separate question.
	 *
	 * @testdox A field the page offers is still exported, including a hash.
	 */
	#[TestDox( 'A field the page offers is still exported, including a hash.' )]
	public function test_offered_fields_are_still_exported() {
		$this->assertSame(
			array( 'id', 'hash' ),
			jpcrm_export_filter_requested_fields( array( 'id', 'hash', 'content' ), ZBS_TYPE_QUOTE )
		);
	}
}
