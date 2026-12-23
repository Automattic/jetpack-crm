<?php
/**
 * Tests for the filter segment conditions go through before they are saved.
 *
 * A condition's type and operator are stored as sent, and the segment editor writes
 * them into the page, so only ones the CRM knows (or a plain identifier) are kept.
 *
 * @package Automattic\Jetpack\CRM
 */

namespace Automattic\Jetpack\CRM\Tests;

use PHPUnit\Framework\Attributes\TestDox;

/**
 * Test zeroBSCRM_segments_filterConditions().
 */
class Segment_Condition_Filter_Test extends JPCRM_Base_TestCase {

	/**
	 * @testdox A type or operator carrying markup is dropped, and the rest are kept.
	 */
	#[TestDox( 'A type or operator carrying markup is dropped, and the rest are kept.' )]
	public function test_markup_in_a_type_or_operator_is_dropped() {
		$kept = zeroBSCRM_segments_filterConditions(
			array(
				array(
					'type'     => '"><img src=x onerror=alert(1)>',
					'operator' => 'equal',
					'value'    => '1',
				),
				array(
					'type'     => 'status',
					'operator' => '"><img src=x onerror=alert(1)>',
					'value'    => 'Lead',
				),
				array(
					'type'     => array( 'status' ),
					'operator' => 'equal',
					'value'    => 'Lead',
				),
				array(
					'type'     => 'status',
					'operator' => 'equal',
					'value'    => 'Lead',
				),
			)
		);

		$this->assertCount( 1, $kept, 'A condition with markup in its type or operator was kept.' );
		$this->assertSame( 'status', $kept[0]['type'] );
		$this->assertSame( 'equal', $kept[0]['operator'] );
	}

	/**
	 * @testdox Every available condition type and the zbsc_ form of a type are kept.
	 */
	#[TestDox( 'Every available condition type and the zbsc_ form of a type are kept.' )]
	public function test_available_types_are_kept() {
		$conditions = array();
		foreach ( array_keys( zeroBSCRM_segments_availableConditions() ) as $type ) {
			$conditions[] = array(
				'type'     => $type,
				'operator' => 'equal',
				'value'    => 'x',
			);
		}
		$conditions[] = array(
			'type'     => 'zbsc_status',
			'operator' => 'equal',
			'value'    => 'Lead',
		);

		$this->assertCount( count( $conditions ), zeroBSCRM_segments_filterConditions( $conditions ) );
	}

	/**
	 * A condition type from something no longer installed (Advanced Segments, say) is
	 * not available, but it is a plain identifier, so saving the segment keeps it.
	 *
	 * @testdox An unavailable type that is a plain identifier is kept.
	 */
	#[TestDox( 'An unavailable type that is a plain identifier is kept.' )]
	public function test_an_unavailable_plain_type_is_kept() {
		$kept = zeroBSCRM_segments_filterConditions(
			array(
				array(
					'type'     => 'adv_segment_tag_count',
					'operator' => 'larger',
					'value'    => '3',
				),
			)
		);

		$this->assertCount( 1, $kept );
		$this->assertSame( 'adv_segment_tag_count', $kept[0]['type'] );
	}

	/**
	 * The tag conditions post the operator `tag`, which only the condition's own list has.
	 *
	 * @testdox The tag conditions, and other operators a condition lists for itself, are kept.
	 */
	#[TestDox( 'The tag conditions, and other operators a condition lists for itself, are kept.' )]
	public function test_tag_conditions_are_kept() {
		$kept = zeroBSCRM_segments_filterConditions(
			array(
				array(
					'type'     => 'tagged',
					'operator' => 'tag',
					'value'    => '3',
				),
				array(
					'type'     => 'nottagged',
					'operator' => 'tag',
					'value'    => '4',
				),
				array(
					'type'     => 'adv_segment_thing',
					'operator' => 'tag_transaction',
					'value'    => '5',
				),
			)
		);

		$this->assertCount( 3, $kept, 'A tag condition or an extension\'s operator was dropped.' );
		$this->assertSame( 'tag', $kept[0]['operator'] );
	}
}
