<?php
/**
 * Tests for the quote, invoice and transaction lists on a contact's or company's view page.
 *
 * The page lists a record's quotes, invoices and transactions with their references,
 * dates, amounts and totals. A role may only see those for the types it may view.
 *
 * @package Automattic\Jetpack\CRM
 */

namespace Automattic\Jetpack\CRM\Permissions\Tests;

use Automattic\Jetpack\CRM\Tests\JPCRM_Base_Integration_TestCase;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Test the contact view page's tabs and values by role.
 */
class View_Page_Record_Lists_Test extends JPCRM_Base_Integration_TestCase {

	/**
	 * Render a contact's view page as a user with a role.
	 *
	 * @param string $role       Role of the acting user.
	 * @param int    $contact_id Contact to view.
	 * @return string The page's HTML.
	 */
	private function render_contact_view( string $role, int $contact_id ): string {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );

		jpcrm_load_admin_page( 'contact/view' );

		ob_start();
		jpcrm_render_contact_view_page( $contact_id );
		return (string) ob_get_clean();
	}

	/**
	 * Make a contact with a quote, an invoice and a transaction, each with a recognisable value.
	 *
	 * @return int The contact ID.
	 */
	private function contact_with_records(): int {
		global $zbs;

		$contact_id = $this->add_contact();

		$zbs->DAL->quotes->addUpdateQuote(
			array(
				'data' => $this->generate_quote_data(
					array(
						'title'    => 'Quote-Marker-Alpha',
						'value'    => 111.11,
						'contacts' => array( $contact_id ),
					)
				),
			)
		);
		$this->add_invoice(
			array(
				'id_override' => 'Invoice-Marker-Beta',
				'contacts'    => array( $contact_id ),
			)
		);
		$zbs->DAL->transactions->addUpdateTransaction(
			array(
				'data' => $this->generate_transaction_data(
					array(
						'ref'      => 'Transaction-Marker-Gamma',
						'total'    => '333.33',
						'contacts' => array( $contact_id ),
					)
				),
			)
		);

		return $contact_id;
	}

	/**
	 * @testdox A quote manager sees a contact's quotes, and not its invoices or transactions.
	 */
	#[TestDox( 'A quote manager sees a contact\'s quotes, and not its invoices or transactions.' )]
	public function test_quote_manager_sees_quotes_only() {
		$html = $this->render_contact_view( 'zerobs_quotemgr', $this->contact_with_records() );

		$this->assertStringContainsString( 'Quote-Marker-Alpha', $html, 'The quotes the role may view were not listed.' );
		$this->assertStringNotContainsString( 'Invoice-Marker-Beta', $html, 'An invoice was listed to a role that cannot view invoices.' );
		$this->assertStringNotContainsString( 'Transaction-Marker-Gamma', $html, 'A transaction was listed to a role that cannot view transactions.' );
		$this->assertStringNotContainsString( 'zbs-view-vital-totalvalue', $html, 'The total value (invoices and transactions) was shown.' );
	}

	/**
	 * @testdox A transaction manager sees a contact's transactions, and not its quotes or invoices.
	 */
	#[TestDox( 'A transaction manager sees a contact\'s transactions, and not its quotes or invoices.' )]
	public function test_transaction_manager_sees_transactions_only() {
		$html = $this->render_contact_view( 'zerobs_transactionmgr', $this->contact_with_records() );

		$this->assertStringContainsString( 'Transaction-Marker-Gamma', $html );
		$this->assertStringNotContainsString( 'Quote-Marker-Alpha', $html );
		$this->assertStringNotContainsString( 'Invoice-Marker-Beta', $html );
	}

	/**
	 * @testdox An administrator still sees every tab and the total value.
	 */
	#[TestDox( 'An administrator still sees every tab and the total value.' )]
	public function test_administrator_sees_everything() {
		$html = $this->render_contact_view( 'administrator', $this->contact_with_records() );

		$this->assertStringContainsString( 'Quote-Marker-Alpha', $html );
		$this->assertStringContainsString( 'Invoice-Marker-Beta', $html );
		$this->assertStringContainsString( 'Transaction-Marker-Gamma', $html );
		$this->assertStringContainsString( 'zbs-view-vital-totalvalue', $html );
	}

	/**
	 * @testdox A company's view page renders for a role without transaction access, and does not list them.
	 */
	#[TestDox( 'A company\'s view page renders for a role without transaction access, and does not list them.' )]
	public function test_company_view_page_for_a_role_without_transaction_access() {
		global $zbs;

		$company_id = $this->add_company();
		$this->add_invoice(
			array(
				'id_override' => 'Invoice-Marker-Beta',
				'contacts'    => array(),
				'companies'   => array( $company_id ),
			)
		);
		$zbs->DAL->transactions->addUpdateTransaction(
			array(
				'data' => $this->generate_transaction_data(
					array(
						'ref'       => 'Transaction-Marker-Gamma',
						'total'     => '333.33',
						'companies' => array( $company_id ),
					)
				),
			)
		);

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'zerobs_quotemgr' ) ) );
		jpcrm_load_admin_page( 'company/view' );

		ob_start();
		jpcrm_render_company_view_page( $company_id );
		$html = (string) ob_get_clean();

		$this->assertNotSame( '', $html, 'The page did not render.' );
		$this->assertStringNotContainsString( 'Invoice-Marker-Beta', $html );
		$this->assertStringNotContainsString( 'Transaction-Marker-Gamma', $html );
		$this->assertStringNotContainsString( 'data-tab="transactions"', $html, 'The transactions tab is still on the page.' );

		// An administrator still gets both.
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		ob_start();
		jpcrm_render_company_view_page( $company_id );
		$admin_html = (string) ob_get_clean();
		$this->assertStringContainsString( 'Invoice-Marker-Beta', $admin_html );
		$this->assertStringContainsString( 'Transaction-Marker-Gamma', $admin_html );
	}
}
