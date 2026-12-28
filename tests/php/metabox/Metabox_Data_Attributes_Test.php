<?php
/**
 * Metabox data attribute tests.
 *
 * @package Automattic\JetpackCRM\Tests
 */

namespace Automattic\JetpackCRM\Tests;

/**
 * Tests for the data attributes on a rendered metabox.
 */
class Metabox_Data_Attributes_Test extends JPCRM_Base_TestCase {

	/**
	 * Capability data attributes are real attributes, not one escaped string.
	 */
	public function test_capability_data_attributes_are_not_escaped_as_one_string() {
		$box = array(
			'id'           => 'zerobs-test-box',
			'title'        => 'Test Box',
			'icon'         => '',
			'callback'     => static function () {},
			'args'         => array(),
			'headless'     => false,
			'extraclasses' => '',
			'capabilities' => array(
				'can_hide'     => true,
				'areas'        => array( 'normal', 'side' ),
				'can_minimise' => false,
			),
		);

		ob_start();
		zeroBSCRM_do_meta_box_html( $box, 'test-page', array(), null, array() );
		$html = ob_get_clean();

		$this->assertStringContainsString( 'data-can-hide="1"', $html );
		$this->assertStringContainsString( 'data-areas="normal,side"', $html );
		$this->assertStringContainsString( 'data-can-minimise=""', $html );
		$this->assertStringNotContainsString( '&quot;', $html );
	}

	/**
	 * A tab pane's data-tab attribute is a real attribute too.
	 */
	public function test_tab_pane_data_tab_attribute_is_not_escaped_as_one_string() {
		$box = array(
			'id'           => 'zerobs-test-tab',
			'title'        => 'Test Tab',
			'icon'         => '',
			'callback'     => static function () {},
			'args'         => array(),
			'headless'     => true,
			'extraclasses' => '',
			'capabilities' => array( 'can_hide' => true ),
		);

		ob_start();
		zeroBSCRM_do_meta_box_html( $box, 'test-page', array(), null, array(), true, true );
		$html = ob_get_clean();

		$this->assertStringContainsString( 'data-tab="zerobs-test-tab"', $html );
		$this->assertStringContainsString( 'data-can-hide="1"', $html );
		$this->assertStringNotContainsString( '&quot;', $html );
	}
}
