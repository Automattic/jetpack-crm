<?php
/**
 * Tests for what the list view requests return for each row.
 *
 * A list row starts as the whole object. A role that may only list an object type must not
 * get each record's public-link hash, its content, its internal notes or its acceptance record
 * from it, nor the same from the records nested in a contact's row.
 *
 * @package Automattic\Jetpack\CRM
 */

namespace Automattic\Jetpack\CRM\Ajax\Tests;

use Automattic\Jetpack\CRM\Tests\JPCRM_Base_Integration_TestCase;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Test the list view rows.
 */
class List_View_Rows_Test extends JPCRM_Base_Integration_TestCase {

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
	 * Ask the list view endpoint for a type's rows as a user with a role.
	 *
	 * @param string $role      Role of the acting user.
	 * @param string $list_type The list type.
	 * @param array  $columns   Column keys to ask for.
	 * @return array|null The decoded response.
	 */
	private function list_rows( string $role, string $list_type, array $columns ) {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );

		$cols = array();
		foreach ( $columns as $column ) {
			$cols[] = array(
				'namestr'  => $column,
				'fieldstr' => $column,
			);
		}

		$_POST    = array(
			'sec' => wp_create_nonce( 'zbscrmjs-ajax-nonce' ),
			'v'   => array(
				'listtype' => $list_type,
				'columns'  => $cols,
				'count'    => 20,
				'paged'    => 1,
			),
		);
		$_REQUEST = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- simulating the request the handler verifies.

		return $this->capture_json_response( 'zeroBSCRM_AJAX_listViewRetrieveData' );
	}

	/**
	 * @testdox The quote list gives a view-only role no hash, content, notes or acceptance record.
	 */
	#[TestDox( 'The quote list gives a view-only role no hash, content, notes or acceptance record.' )]
	public function test_quote_list_rows_are_trimmed() {
		global $zbs;

		$contact_id = $this->add_contact();
		$zbs->DAL->quotes->addUpdateQuote(
			array(
				'data' => $this->generate_quote_data(
					array(
						'title'          => 'Redesign',
						'hash'           => 'secrethash12345',
						'content'        => '<p>Full proposal text</p>',
						'notes'          => 'Internal: client is price sensitive',
						'accepted'       => 1690000000,
						'acceptedsigned' => 1690000000,
						'contacts'       => array( $contact_id ),
					)
				),
			)
		);

		// A mail manager may list quotes but not edit them.
		$response = $this->list_rows( 'zerobs_mailmgr', 'quote', array( 'id', 'title', 'customer', 'status', 'value', 'editlink' ) );

		$this->assertIsArray( $response );
		$this->assertNotEmpty( $response['objects'], 'The list returned no rows: ' . wp_json_encode( $response ) );
		$json = wp_json_encode( $response['objects'] );
		foreach ( array( 'secrethash12345', 'Full proposal text', 'price sensitive' ) as $secret ) {
			$this->assertStringNotContainsString( $secret, $json, 'The list leaked ' . $secret );
		}
		foreach ( array( 'hash', 'content', 'notes', 'accepted', 'acceptedsigned', 'acceptedip' ) as $key ) {
			$this->assertArrayNotHasKey( $key, $response['objects'][0], 'The row carries ' . $key );
		}
		// And the list still has what it shows.
		$this->assertSame( 'Redesign', $response['objects'][0]['title'] );
		$this->assertArrayHasKey( 'status', $response['objects'][0] );
		$this->assertArrayHasKey( 'value', $response['objects'][0] );
	}

	/**
	 * @testdox The invoice list gives a view-only role no hash.
	 */
	#[TestDox( 'The invoice list gives a view-only role no hash.' )]
	public function test_invoice_list_rows_are_trimmed() {
		$contact_id = $this->add_contact();
		$this->add_invoice(
			array(
				'contacts' => array( $contact_id ),
				'hash'     => 'invoicesecret12345',
			)
		);

		$response = $this->list_rows( 'zerobs_mailmgr', 'invoice', array( 'id', 'ref', 'customer', 'status', 'value', 'date', 'editlink' ) );

		$this->assertNotEmpty( $response['objects'] ?? array(), 'The list returned no rows: ' . wp_json_encode( $response ) );
		$this->assertStringNotContainsString( 'invoicesecret12345', wp_json_encode( $response['objects'] ) );
		$this->assertArrayNotHasKey( 'hash', $response['objects'][0] );
		$this->assertArrayHasKey( 'status', $response['objects'][0] );
	}

	/**
	 * @testdox The contact list does not carry other types' hashes and content in a row's records.
	 */
	#[TestDox( 'The contact list does not carry other types\' hashes and content in a row\'s records.' )]
	public function test_contact_list_nested_records_are_trimmed() {
		global $zbs;

		$contact_id = $this->add_contact();
		$zbs->DAL->quotes->addUpdateQuote(
			array(
				'data' => $this->generate_quote_data(
					array(
						'hash'     => 'nestedsecret12345',
						'content'  => '<p>Nested proposal text</p>',
						'contacts' => array( $contact_id ),
					)
				),
			)
		);

		// Any CRM role may list contacts; ask for the columns that load each contact's quotes.
		$response = $this->list_rows( 'zerobs_quotemgr', 'customer', array( 'id', 'fname', 'lname', 'hasquote', 'quotecount' ) );

		$this->assertNotEmpty( $response['objects'] ?? array(), 'The list returned no rows: ' . wp_json_encode( $response ) );
		$json = wp_json_encode( $response['objects'] );
		$this->assertStringNotContainsString( 'nestedsecret12345', $json );
		$this->assertStringNotContainsString( 'Nested proposal text', $json );
		// The list still knows the contact has a quote.
		$this->assertNotEmpty( $response['objects'][0]['quotes'] ?? array() );
	}

	/**
	 * @testdox A column the list was set to show is still shown, but a hash never is.
	 */
	#[TestDox( 'A column the list was set to show is still shown, but a hash never is.' )]
	public function test_a_shown_column_is_kept() {
		global $zbs;

		$contact_id = $this->add_contact();
		$zbs->DAL->quotes->addUpdateQuote(
			array(
				'data' => $this->generate_quote_data(
					array(
						'hash'     => 'secrethash12345',
						'content'  => '<p>Full proposal text</p>',
						'notes'    => 'Internal: client is price sensitive',
						'contacts' => array( $contact_id ),
					)
				),
			)
		);

		$response = $this->list_rows( 'zerobs_mailmgr', 'quote', array( 'id', 'title', 'notes', 'hash', 'content' ) );

		$this->assertNotEmpty( $response['objects'] ?? array(), 'The list returned no rows: ' . wp_json_encode( $response ) );
		$this->assertSame( 'Internal: client is price sensitive', $response['objects'][0]['notes'], 'The Notes column was emptied.' );
		$this->assertArrayNotHasKey( 'hash', $response['objects'][0], 'A hash was returned.' );
		$this->assertArrayNotHasKey( 'content', $response['objects'][0], 'A column the screen does not offer was returned because the request asked for it.' );
		$this->assertStringNotContainsString( 'secrethash12345', wp_json_encode( $response['objects'] ) );
		$this->assertStringNotContainsString( 'Full proposal text', wp_json_encode( $response['objects'] ) );
	}
}
