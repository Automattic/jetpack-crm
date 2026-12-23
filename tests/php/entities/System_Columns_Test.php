<?php
/**
 * Tests for the columns an edit screen's save must not let a person set.
 *
 * The edit screens build what to save from the whole request, and every model column found
 * there is copied in, not only the ones the form shows. A quote's acceptance record, an
 * invoice's or quote's public-link hash and the WordPress user a contact is linked to are set
 * by the system, so a save has to keep them as stored.
 *
 * @package Automattic\Jetpack\CRM
 */

// phpcs:disable WordPress.Security.NonceVerification.Missing -- the tests simulate the edit screens' requests.

namespace Automattic\Jetpack\CRM\Entities\Tests;

use Automattic\Jetpack\CRM\Tests\JPCRM_Base_Integration_TestCase;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Test jpcrm_keep_system_columns() the way the edit screens use it.
 */
class System_Columns_Test extends JPCRM_Base_Integration_TestCase {

	/**
	 * Restore request state.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		$_POST = array();
		parent::tear_down();
	}

	/**
	 * @testdox A contact's save cannot set the WordPress user it is linked to.
	 */
	#[TestDox( 'A contact\'s save cannot set the WordPress user it is linked to.' )]
	public function test_a_contact_save_keeps_its_wordpress_link() {
		global $zbs;

		$user_id    = self::factory()->user->create();
		$contact_id = $this->add_contact();
		zeroBS_setCustomerWPID( $contact_id, $user_id );

		// The contact form, saved with an extra wpid field naming somebody else.
		$_POST = array(
			'zbsc_fname' => 'Renamed',
			'zbsc_email' => 'dev@domain.null',
			'zbsc_wpid'  => '999',
		);
		$data  = jpcrm_keep_system_columns( ZBS_TYPE_CONTACT, $contact_id, zeroBS_buildContactMeta( $_POST ) );
		$zbs->DAL->contacts->addUpdateContact(
			array(
				'id'   => $contact_id,
				'data' => $data,
			)
		);

		$contact = $zbs->DAL->contacts->getContact( $contact_id );
		$this->assertSame( 'Renamed', $contact['fname'], 'The ordinary edit was not saved.' );
		$this->assertSame( $user_id, (int) $contact['wpid'], 'The contact was linked to the user named in the request.' );
	}

	/**
	 * @testdox A quote's save cannot set its acceptance record, hash or view counters.
	 */
	#[TestDox( 'A quote\'s save cannot set its acceptance record, hash or view counters.' )]
	public function test_a_quote_save_keeps_its_system_columns() {
		global $zbs;

		$contact_id = $this->add_contact();
		$quote_id   = $zbs->DAL->quotes->addUpdateQuote(
			array(
				'data' => $this->generate_quote_data(
					array(
						'title'    => 'Redesign',
						'hash'     => 'storedhash12345',
						'contacts' => array( $contact_id ),
					)
				),
			)
		);
		$this->assertGreaterThan( 0, $quote_id, 'Failed to create the quote under test.' );

		$before = $zbs->DAL->quotes->getQuote( $quote_id );

		$_POST            = array(
			'zbscq_title'          => 'Redesign v2',
			'zbscq_value'          => '100',
			'zbscq_hash'           => 'forgedhash',
			'zbscq_accepted'       => '1700000000',
			'zbscq_acceptedsigned' => 'client@example.test',
			'zbscq_acceptedip'     => '203.0.113.7',
			'zbscq_viewed_count'   => '99',
		);
		$data             = jpcrm_keep_system_columns(
			ZBS_TYPE_QUOTE,
			$quote_id,
			zeroBS_buildObjArr( $_POST, array(), 'zbscq_', '', false, ZBS_TYPE_QUOTE, true )
		);
		$data['contacts'] = array( $contact_id );
		$zbs->DAL->quotes->addUpdateQuote(
			array(
				'id'   => $quote_id,
				'data' => $data,
			)
		);

		$after = $zbs->DAL->quotes->getQuote( $quote_id );
		$this->assertSame( 'Redesign v2', $after['title'], 'The ordinary edit was not saved.' );
		foreach ( array( 'hash', 'accepted', 'acceptedsigned', 'acceptedip', 'viewed_count', 'lastviewed' ) as $column ) {
			$this->assertEquals( $before[ $column ], $after[ $column ], 'The save changed ' . $column . '.' );
		}
		$this->assertSame( 'storedhash12345', $after['hash'] );
	}

	/**
	 * @testdox A save keeps an accepted quote accepted.
	 */
	#[TestDox( 'A save keeps an accepted quote accepted.' )]
	public function test_saving_an_accepted_quote_does_not_clear_its_acceptance() {
		global $zbs;

		$contact_id = $this->add_contact();
		$quote_id   = $zbs->DAL->quotes->addUpdateQuote(
			array(
				'data' => $this->generate_quote_data(
					array(
						'hash'           => 'acceptedhash123',
						'accepted'       => 1690000000,
						'acceptedsigned' => 1690000000,
						'acceptedip'     => '198.51.100.9',
						'contacts'       => array( $contact_id ),
					)
				),
			)
		);

		$before = $zbs->DAL->quotes->getQuote( $quote_id );
		$this->assertEquals( 1690000000, $before['accepted'], 'The quote under test was not created accepted.' );

		$_POST            = array(
			'zbscq_title' => 'Edited after acceptance',
			'zbscq_value' => '100',
		);
		$data             = jpcrm_keep_system_columns(
			ZBS_TYPE_QUOTE,
			$quote_id,
			zeroBS_buildObjArr( $_POST, array(), 'zbscq_', '', false, ZBS_TYPE_QUOTE, true )
		);
		$data['contacts'] = array( $contact_id );
		$zbs->DAL->quotes->addUpdateQuote(
			array(
				'id'   => $quote_id,
				'data' => $data,
			)
		);

		$after = $zbs->DAL->quotes->getQuote( $quote_id );
		foreach ( array( 'accepted', 'acceptedsigned', 'acceptedip', 'hash' ) as $column ) {
			$this->assertEquals( $before[ $column ], $after[ $column ], 'Saving changed ' . $column . ' on an accepted quote.' );
		}
		$this->assertSame( 'acceptedhash123', $after['hash'] );
	}

	/**
	 * @testdox An invoice's save cannot set its hash or view counters.
	 */
	#[TestDox( 'An invoice\'s save cannot set its hash or view counters.' )]
	public function test_an_invoice_save_keeps_its_system_columns() {
		global $zbs;

		$contact_id = $this->add_contact();
		$invoice_id = $this->add_invoice(
			array(
				'contacts' => array( $contact_id ),
				'hash'     => 'invoicehash12345',
			)
		);
		$before     = $zbs->DAL->invoices->getInvoice( $invoice_id );

		$_POST = array(
			'zbsi_status'            => 'Draft',
			'zbsi_hash'              => 'forgedhash',
			'zbsi_hash_viewed'       => '1700000000',
			'zbsi_hash_viewed_count' => '50',
			'zbsi_portal_viewed'     => '1700000000',
		);
		$data  = jpcrm_keep_system_columns(
			ZBS_TYPE_INVOICE,
			$invoice_id,
			zeroBS_buildObjArr( $_POST, array(), 'zbsi_', '', false, ZBS_TYPE_INVOICE, true )
		);

		foreach ( array( 'hash', 'hash_viewed', 'hash_viewed_count', 'portal_viewed' ) as $column ) {
			if ( array_key_exists( $column, $before ) ) {
				$this->assertEquals( $before[ $column ], $data[ $column ], 'The save would change ' . $column . '.' );
			}
		}
		$this->assertSame( 'invoicehash12345', $data['hash'] );
	}

	/**
	 * @testdox For a new object the system columns are left out, and other types are untouched.
	 */
	#[TestDox( 'For a new object the system columns are left out, and other types are untouched.' )]
	public function test_new_objects_and_other_types() {
		$data = jpcrm_keep_system_columns(
			ZBS_TYPE_QUOTE,
			-1,
			array(
				'title'    => 'x',
				'hash'     => 'forged',
				'accepted' => 5,
			)
		);
		$this->assertSame( array( 'title' => 'x' ), $data );

		$task = array(
			'title' => 'x',
			'hash'  => 'kept',
		);
		$this->assertSame( $task, jpcrm_keep_system_columns( ZBS_TYPE_TASK, 3, $task ) );
	}
}
