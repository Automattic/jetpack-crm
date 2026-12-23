<?php
/**
 * Tests for how Woo Sync prints an order's number and reference.
 *
 * Orders imported from a connected store carry whatever number that store gave them.
 * It is printed in the Woo Sync hub and the external-source box on an imported
 * transaction, so it has to come out as text.
 *
 * @package Automattic\Jetpack\CRM
 */

namespace Automattic\Jetpack\CRM\Woo_Sync\Tests;

use Automattic\Jetpack\CRM\Tests\JPCRM_Base_Integration_TestCase;
use Automattic\JetpackCRM\Woo_Sync;
use PHPUnit\Framework\Attributes\TestDox;

require_once JPCRM_WOO_SYNC_ROOT_PATH . 'includes/class-woo-sync.php';

/**
 * Test the escaping of an imported order's number.
 */
class Order_Number_Output_Test extends JPCRM_Base_Integration_TestCase {

	/**
	 * What a hostile store might send as an order number.
	 */
	private const PAYLOAD = '<img src=x onerror=alert(1)>';

	/**
	 * A Woo Sync object, without the hooks its constructor adds.
	 *
	 * @return Woo_Sync
	 */
	private function woosync() {
		return ( new \ReflectionClass( Woo_Sync::class ) )->newInstanceWithoutConstructor();
	}

	/**
	 * A woo transaction in the CRM, named as an imported one is.
	 *
	 * @param string $ref Transaction reference (the order number).
	 * @return int The transaction ID.
	 */
	private function woo_transaction( string $ref ): int {
		global $zbs;

		$id = $zbs->DAL->transactions->addUpdateTransaction(
			array(
				'data' => array(
					'ref'             => $ref,
					'title'           => 'Order ' . self::PAYLOAD,
					'total'           => 10,
					'status'          => 'Completed',
					'date'            => time(),
					'externalSources' => array(
						array(
							'source' => 'woo',
							'origin' => 'd:shop.example.test',
							'uid'    => '123',
						),
					),
				),
			)
		);
		$this->assertGreaterThan( 0, $id, 'Failed to create the transaction under test.' );

		return $id;
	}

	/**
	 * @testdox The latest-import line in the hub shows an order number as text.
	 */
	#[TestDox( 'The latest-import line in the hub shows an order number as text.' )]
	public function test_latest_import_line_escapes_the_order_number() {

		$this->woo_transaction( self::PAYLOAD );

		$html = $this->woosync()->get_crm_woo_latest_woo_transaction_string();

		$this->assertStringNotContainsString( '<img', $html );
		$this->assertStringContainsString( '&lt;img src=x onerror=alert(1)&gt;', $html );
		// And still a link to the transaction.
		$this->assertStringContainsString( '<a href=', $html );
	}

	/**
	 * @testdox An ordinary order number is shown unchanged.
	 */
	#[TestDox( 'An ordinary order number is shown unchanged.' )]
	public function test_an_ordinary_order_number_is_unchanged() {

		$this->woo_transaction( 'SHOP-1234' );

		$this->assertStringContainsString( '>SHOP-1234</a>', $this->woosync()->get_crm_woo_latest_woo_transaction_string() );
	}

	/**
	 * @testdox The external-source box on an imported transaction shows the order number as text.
	 */
	#[TestDox( 'The external-source box on an imported transaction shows the order number as text.' )]
	public function test_external_source_box_escapes_the_order_number() {
		global $zbs;

		$id = $this->woo_transaction( 'SHOP-1' );
		$zbs->DAL->updateMeta( ZBS_TYPE_TRANSACTION, $id, 'extra_order_num', self::PAYLOAD );

		$html = $this->woosync()->override_crm_external_source_infobox(
			'',
			array(
				'source'    => 'woo',
				'origin'    => 'd:shop.example.test',
				'unique_id' => '123',
				'objtype'   => ZBS_TYPE_TRANSACTION,
				'objid'     => $id,
			)
		);

		$this->assertStringContainsString( 'jpcrm-ext-source-uid', $html );
		$this->assertStringNotContainsString( '<img', $html );
		$this->assertStringContainsString( '&lt;img', $html );
	}
}
