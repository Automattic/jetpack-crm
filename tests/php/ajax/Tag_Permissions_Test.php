<?php
/**
 * Tests for who can create and delete tags through the tag requests.
 *
 * The Tag Manager page needs access to the object type the tags are for. The requests
 * the edit pages use for adding and deleting a tag have to ask for the same.
 *
 * @package Automattic\Jetpack\CRM
 */

namespace Automattic\Jetpack\CRM\Ajax\Tests;

use Automattic\Jetpack\CRM\Tests\JPCRM_Base_Integration_TestCase;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Test the add and delete tag requests.
 */
class Tag_Permissions_Test extends JPCRM_Base_Integration_TestCase {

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
	 * Send a request to a tag handler as a user with the given role.
	 *
	 * @param string $handler Handler function name.
	 * @param string $role    Role of the acting user.
	 * @param array  $post    Request fields.
	 * @return array|null The decoded response.
	 */
	private function send( string $handler, string $role, array $post ) {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );

		$_POST    = array_merge( array( 'sec' => wp_create_nonce( 'zbscrmjs-ajax-nonce' ) ), $post );
		$_REQUEST = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- simulating the request the handler verifies.

		return $this->capture_json_response( $handler );
	}

	/**
	 * Create a tag for an object type.
	 *
	 * @param int    $type_id Object type ID.
	 * @param string $name    Tag name.
	 * @return int The tag ID.
	 */
	private function make_tag( int $type_id, string $name ): int {
		global $zbs;

		$tag_id = $zbs->DAL->addUpdateTag(
			array(
				'data' => array(
					'objtype' => $type_id,
					'name'    => $name,
				),
			)
		);
		$this->assertGreaterThan( 0, $tag_id, 'Failed to create the tag under test.' );

		return (int) $tag_id;
	}

	/**
	 * @testdox A role without access to an object type cannot delete that type's tags.
	 */
	#[TestDox( 'A role without access to an object type cannot delete that type\'s tags.' )]
	public function test_a_tag_on_an_inaccessible_type_cannot_be_deleted() {
		global $zbs;

		$tag_id = $this->make_tag( ZBS_TYPE_TRANSACTION, 'vip transactions' );

		// A quote manager has no transaction access.
		$response = $this->send( 'zeroBSCRM_AJAX_deleteTag', 'zerobs_quotemgr', array( 'tagid' => $tag_id ) );

		$this->assertFalse( $response['success'] ?? true );
		$this->assertIsArray( $zbs->DAL->getTag( $tag_id ), 'The tag was deleted.' );
	}

	/**
	 * @testdox A role can delete tags of an object type it has access to, and so can an administrator.
	 */
	#[TestDox( 'A role can delete tags of an object type it has access to, and so can an administrator.' )]
	public function test_tags_on_an_accessible_type_can_be_deleted() {
		global $zbs;

		$quote_tag = $this->make_tag( ZBS_TYPE_QUOTE, 'hot quotes' );
		$this->send( 'zeroBSCRM_AJAX_deleteTag', 'zerobs_quotemgr', array( 'tagid' => $quote_tag ) );
		$this->assertFalse( $zbs->DAL->getTag( $quote_tag ), 'A quote manager could not delete a quote tag.' );

		$transaction_tag = $this->make_tag( ZBS_TYPE_TRANSACTION, 'big orders' );
		$this->send( 'zeroBSCRM_AJAX_deleteTag', 'administrator', array( 'tagid' => $transaction_tag ) );
		$this->assertFalse( $zbs->DAL->getTag( $transaction_tag ), 'An administrator could not delete a transaction tag.' );
	}

	/**
	 * @testdox A role without access to an object type cannot create tags for it.
	 */
	#[TestDox( 'A role without access to an object type cannot create tags for it.' )]
	public function test_a_tag_on_an_inaccessible_type_cannot_be_created() {
		global $zbs;

		$response = $this->send(
			'zeroBSCRM_AJAX_addTag',
			'zerobs_quotemgr',
			array(
				'objtype' => 'transaction',
				'tag'     => 'injected',
			)
		);

		$this->assertFalse( $response['success'] ?? true );
		$lookup = array(
			'objtype' => ZBS_TYPE_TRANSACTION,
			'name'    => 'injected',
		);
		$this->assertFalse( $zbs->DAL->getTag( -1, $lookup ), 'The tag was created.' );
	}

	/**
	 * @testdox A role can create tags for an object type it has access to.
	 */
	#[TestDox( 'A role can create tags for an object type it has access to.' )]
	public function test_a_tag_on_an_accessible_type_can_be_created() {
		$response = $this->send(
			'zeroBSCRM_AJAX_addTag',
			'zerobs_quotemgr',
			array(
				'objtype' => 'quote',
				'tag'     => 'follow up',
			)
		);

		$this->assertGreaterThan( 0, (int) ( $response['id'] ?? 0 ), 'The tag was not created: ' . wp_json_encode( $response ) );
	}
}
