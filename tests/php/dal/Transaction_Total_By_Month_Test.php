<?php
/**
 * Tests for transaction totals grouped by month.
 *
 * @package Automattic\Jetpack\CRM
 */

namespace Automattic\Jetpack\CRM\DAL\Tests;

use Automattic\Jetpack\CRM\Tests\JPCRM_Base_Integration_TestCase;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Test the dashboard revenue chart's monthly totals query.
 */
class Transaction_Total_By_Month_Test extends JPCRM_Base_Integration_TestCase {

	/**
	 * Sum the totals returned for a window.
	 *
	 * @param array $args Window args for getTransactionTotalByMonth().
	 * @return float
	 */
	private function window_total( array $args ): float {
		global $zbs;

		$rows = $zbs->DAL->transactions->getTransactionTotalByMonth( $args ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase

		return array_sum( array_column( $rows, 'total' ) );
	}

	/**
	 * @testdox A transaction stamped exactly at the window start is included.
	 */
	#[TestDox( 'A transaction stamped exactly at the window start is included.' )]
	public function test_transaction_at_window_start_is_included() {
		$window_start = gmmktime( 0, 0, 0, 6, 1, 2020 );

		$this->assertGreaterThan( 0, $this->add_transaction(
			array(
				'status'    => 'Completed',
				'date'      => $window_start,
				'date_paid' => $window_start,
				'total'     => '150.00',
			)
		) );

		$total = $this->window_total(
			array(
				'dateAfter'  => $window_start,
				'dateBefore' => gmmktime( 0, 0, 0, 7, 1, 2020 ),
			)
		);

		$this->assertEquals( 150.00, $total );
	}

	/**
	 * @testdox The window filters the transaction date, not the date paid.
	 */
	#[TestDox( 'The window filters the transaction date, not the date paid.' )]
	public function test_window_uses_transaction_date_not_date_paid() {
		$window_start = gmmktime( 0, 0, 0, 6, 1, 2020 );

		// Dated inside the window, paid long after it.
		$this->assertGreaterThan( 0, $this->add_transaction(
			array(
				'status'    => 'Completed',
				'date'      => $window_start + DAY_IN_SECONDS,
				'date_paid' => $window_start + ( 90 * DAY_IN_SECONDS ),
				'total'     => '150.00',
			)
		) );

		// Dated before the window, paid inside it: must not count.
		$this->assertGreaterThan( 0, $this->add_transaction(
			array(
				'ref'       => 'TransactionReference_2',
				'status'    => 'Completed',
				'date'      => $window_start - DAY_IN_SECONDS,
				'date_paid' => $window_start + DAY_IN_SECONDS,
				'total'     => '999.00',
			)
		) );

		$total = $this->window_total(
			array(
				'dateAfter'  => $window_start,
				'dateBefore' => gmmktime( 0, 0, 0, 7, 1, 2020 ),
			)
		);

		$this->assertEquals( 150.00, $total );
	}

	/**
	 * @testdox The old paidAfter/paidBefore arg names still work as aliases.
	 */
	#[TestDox( 'The old paidAfter/paidBefore arg names still work as aliases.' )]
	public function test_legacy_arg_names_still_work() {
		$window_start = gmmktime( 0, 0, 0, 6, 1, 2020 );

		$this->assertGreaterThan( 0, $this->add_transaction(
			array(
				'status'    => 'Completed',
				'date'      => $window_start,
				'date_paid' => $window_start,
				'total'     => '150.00',
			)
		) );

		$total = $this->window_total(
			array(
				'paidAfter'  => $window_start,
				'paidBefore' => gmmktime( 0, 0, 0, 7, 1, 2020 ),
			)
		);

		$this->assertEquals( 150.00, $total );
	}
}
