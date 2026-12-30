<?php
/**
 * Tests for the legacy create API's opt-in `return=record` response.
 *
 * @package Automattic\Jetpack_CRM
 */

namespace Automattic\Jetpack_CRM\Tests;

use PHPUnit\Framework\Attributes\TestDox;

/**
 * The create endpoints echo the request payload by default; with
 * `return=record` they must return the persisted record instead, so
 * server-side normalization and pre-existing values are visible.
 */
class API_Return_Record_Test extends JPCRM_Base_Integration_TestCase {

	protected function tear_down() {
		unset( $_GET['return'] );
		parent::tear_down();
	}

	/**
	 * @testdox Without the option the legacy echo is returned unchanged.
	 */
	#[TestDox( 'Without the option the legacy echo is returned unchanged.' )]
	public function test_default_returns_legacy_echo() {
		$contact_id = (int) $this->add_contact(
			array(
				'email'  => 'echo@example.test',
				'fname'  => 'Echo',
				'status' => 'Customer',
			)
		);
		$legacy     = array(
			'success' => true,
			'id'      => $contact_id,
			'fname'   => 'Echo',
		);
		$this->assertSame( $legacy, jpcrm_api_create_response( 'contact', $contact_id, $legacy ) );

		$_GET['return'] = 'something-else';
		$this->assertSame( $legacy, jpcrm_api_create_response( 'contact', $contact_id, $legacy ) );
	}

	/**
	 * @testdox With return=record a contact response is the persisted record, including values absent from the payload.
	 */
	#[TestDox( 'With return=record a contact response is the persisted record.' )]
	public function test_contact_record_includes_preexisting_values() {
		$contact_id = (int) $this->add_contact(
			array(
				'email'  => 'record@example.test',
				'fname'  => 'Stored',
				'lname'  => 'Surname',
				'status' => 'Customer',
			)
		);

		$_GET['return'] = 'record';
		// The payload only carried the email; the record must still show the stored name.
		$response = jpcrm_api_create_response( 'contact', $contact_id, array( 'email' => 'record@example.test' ) );
		$this->assertSame( $contact_id, (int) $response['id'] );
		$this->assertSame( 'Stored', $response['fname'] );
		$this->assertSame( 'Surname', $response['lname'] );
	}

	/**
	 * @testdox With return=record a company response is the persisted record.
	 */
	#[TestDox( 'With return=record a company response is the persisted record.' )]
	public function test_company_record() {
		$company_id = (int) $this->add_company(
			array(
				'email'  => 'company@example.test',
				'name'   => 'Stored Co',
				'status' => 'Customer',
			)
		);

		$_GET['return'] = 'record';
		$response       = jpcrm_api_create_response( 'company', $company_id, array( 'email' => 'company@example.test' ) );
		$this->assertSame( $company_id, (int) $response['id'] );
		$this->assertSame( 'Stored Co', $response['name'] );
	}

	/**
	 * @testdox If the record cannot be re-read the legacy response is kept, so a successful write is not reported as a failure.
	 */
	#[TestDox( 'An unreadable record falls back to the legacy response.' )]
	public function test_unreadable_record_falls_back() {
		$_GET['return'] = 'record';
		$legacy         = array( 'success' => true );
		$this->assertSame( $legacy, jpcrm_api_create_response( 'contact', 999999999, $legacy ) );
		$this->assertSame( $legacy, jpcrm_api_create_response( 'contact', 0, $legacy ) );
	}
}
