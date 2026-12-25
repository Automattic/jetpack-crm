<?php
/**
 * Contact abilities tests.
 *
 * @package automattic/jetpack-crm
 */

namespace Automattic\Jetpack\CRM\Tests;

use Automattic\Jetpack\CRM\Abilities\Contact_Abilities;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for the contact abilities. They run through the Abilities API, so they cover registration, schemas and permissions too.
 *
 * @covers \Automattic\Jetpack\CRM\Abilities\Contact_Abilities
 */
#[CoversClass( Contact_Abilities::class )]
class Contact_Abilities_Test extends JPCRM_Base_Integration_TestCase {

	/**
	 * Input that each ability's schema accepts.
	 */
	const VALID_INPUT = array(
		'list-contacts'  => array(),
		'create-contact' => array( 'first_name' => 'Ann' ),
		'update-contact' => array(
			'id'         => 1,
			'first_name' => 'Ann',
		),
		'delete-contact' => array( 'id' => 1 ),
	);

	/**
	 * Sign in a user who can manage contacts.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	/**
	 * Put back the CRM settings that tests change.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		global $zbs;

		$zbs->settings->update( 'perusercustomers', 0 );
		$zbs->settings->update( 'companylevelcustomers', 1 );

		parent::tear_down();
	}

	/**
	 * Run an ability.
	 *
	 * @param string $name  Ability name, without the namespace.
	 * @param array  $input Input.
	 * @return array|\WP_Error
	 */
	private function run_ability( string $name, array $input = array() ) {
		return wp_get_ability( "jetpack-crm/$name" )->execute( $input );
	}

	/**
	 * List the IDs of the contacts that match.
	 *
	 * @param array $input Input for list-contacts.
	 * @return int[]
	 */
	private function list_ids( array $input ): array {
		return array_column( $this->run_ability( 'list-contacts', $input )['contacts'], 'id' );
	}

	/**
	 * Get one contact as list-contacts returns it.
	 *
	 * @param int $id Contact ID.
	 * @return array
	 */
	private function read_contact( int $id ): array {
		return $this->run_ability( 'list-contacts', array( 'id' => $id ) )['contacts'][0];
	}

	/**
	 * Roles, and whether they can manage contacts.
	 *
	 * @return array
	 */
	public static function provide_roles(): array {
		return array(
			'administrator'       => array( 'administrator', true ),
			'CRM contact manager' => array( 'zerobs_customermgr', true ),
			'subscriber'          => array( 'subscriber', false ),
		);
	}

	/**
	 * Only users who can manage contacts can run the abilities.
	 *
	 * @dataProvider provide_roles
	 *
	 * @param string $role    Role.
	 * @param bool   $allowed Whether the role can manage contacts.
	 * @return void
	 */
	#[DataProvider( 'provide_roles' )]
	public function test_only_contact_managers_can_run_abilities( string $role, bool $allowed ) {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );

		foreach ( self::VALID_INPUT as $name => $input ) {
			$this->assertSame( $allowed, wp_get_ability( "jetpack-crm/$name" )->check_permissions( $input ), $name );
		}
	}

	/**
	 * The permission filter gets the contact ID, so sites can limit access to single contacts.
	 *
	 * @return void
	 */
	public function test_permission_filter_gets_the_contact_id() {
		$ids = array();
		add_filter(
			'jpcrm_can_user_manage_contacts',
			function ( $allowed, $user, $contact_id ) use ( &$ids ) {
				$ids[] = $contact_id;
				return $allowed;
			},
			10,
			3
		);

		wp_get_ability( 'jetpack-crm/delete-contact' )->check_permissions( array( 'id' => 7 ) );
		wp_get_ability( 'jetpack-crm/list-contacts' )->check_permissions( array() );

		$this->assertSame( array( 7, null ), $ids );
	}

	/**
	 * Clients ask for approval based on these annotations.
	 *
	 * @return void
	 */
	public function test_annotations_match_what_each_ability_does() {
		$expected = array(
			'list-contacts'  => array( true, false, true ),
			'create-contact' => array( false, false, false ),
			'update-contact' => array( false, true, false ),
			'delete-contact' => array( false, true, true ),
		);

		foreach ( $expected as $name => list( $readonly, $destructive, $idempotent ) ) {
			$annotations = wp_get_ability( "jetpack-crm/$name" )->get_meta()['annotations'];
			$this->assertSame( $readonly, $annotations['readonly'], $name );
			$this->assertSame( $destructive, $annotations['destructive'], $name );
			$this->assertSame( $idempotent, $annotations['idempotent'], $name );
		}
	}

	/**
	 * Contacts can be filtered and paged, newest first.
	 *
	 * @return void
	 */
	public function test_list_filters_and_pages() {
		$lead = $this->add_contact(
			array(
				'fname' => 'Ann',
				'email' => 'ann@example.com',
			)
		);
		$this->add_contact(
			array(
				'fname'  => 'Bob',
				'email'  => 'bob@example.com',
				'status' => 'Customer',
			)
		);

		$this->assertSame( array( $lead ), $this->list_ids( array( 'status' => 'lead' ) ) );
		$this->assertSame( array( $lead ), $this->list_ids( array( 'search' => 'Ann' ) ) );
		$this->assertSame( array( $lead ), $this->list_ids( array( 'id' => $lead ) ) );

		$this->assertSame( 2, $this->run_ability( 'list-contacts', array( 'per_page' => 1 ) )['total'] );

		$page_2 = $this->run_ability(
			'list-contacts',
			array(
				'page'     => 2,
				'per_page' => 1,
			)
		);
		$this->assertSame( 2, $page_2['total'] );
		$this->assertSame( array( $lead ), array_column( $page_2['contacts'], 'id' ) );
	}

	/**
	 * A contact comes back with the documented names and UTC dates.
	 *
	 * @return void
	 */
	public function test_list_returns_the_contact_fields() {
		global $zbs;

		$id = $this->add_contact( array( 'created' => 1700000000 ) );
		$zbs->DAL->contacts->setContactLastContactUTS( $id, 1710000000 ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase

		$this->assertSame(
			array(
				'id'             => $id,
				'first_name'     => 'John',
				'last_name'      => 'Doe',
				'email'          => 'dev@domain.null',
				'status'         => 'Lead',
				'home_phone'     => '11111111',
				'work_phone'     => '22222222',
				'mobile_phone'   => '33333333',
				'address_1'      => 'My Street 1',
				'address_2'      => 'First floor',
				'city'           => 'New York',
				'county'         => '',
				'postcode'       => '10001',
				'country'        => 'US',
				'created'        => '2023-11-14T22:13:20Z',
				'last_contacted' => '2024-03-09T16:00:00Z',
			),
			$this->read_contact( $id )
		);
	}

	/**
	 * Contacts nobody has contacted count as not contacted.
	 *
	 * @return void
	 */
	public function test_list_not_contacted_includes_never_contacted() {
		global $zbs;

		$never  = $this->add_contact( array( 'email' => 'never@example.com' ) );
		$old    = $this->add_contact( array( 'email' => 'old@example.com' ) );
		$recent = $this->add_contact( array( 'email' => 'recent@example.com' ) );
		// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		$zbs->DAL->contacts->setContactLastContactUTS( $old, time() - 100 * DAY_IN_SECONDS );
		$zbs->DAL->contacts->setContactLastContactUTS( $recent, time() - DAY_IN_SECONDS );
		// phpcs:enable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase

		$this->assertSame( array( $old, $never ), $this->list_ids( array( 'not_contacted_in_days' => 90 ) ) );
		$this->assertSame( array( $never ), $this->list_ids( array( 'not_contacted_in_days' => 99999 ) ) );
		$this->assertNull( $this->read_contact( $never )['last_contacted'] );
	}

	/**
	 * An ID with no contact is an empty list, not an error.
	 *
	 * @return void
	 */
	public function test_list_unknown_id_is_empty() {
		$this->add_contact();

		$this->assertSame(
			array(
				'contacts' => array(),
				'total'    => 0,
			),
			$this->run_ability( 'list-contacts', array( 'id' => 999999 ) )
		);
	}

	/**
	 * A new contact is saved with the site's spelling of the status, and its company is added.
	 *
	 * @return void
	 */
	public function test_create_saves_the_contact_and_adds_the_company() {
		$result = $this->run_ability(
			'create-contact',
			array(
				'first_name' => 'Maria',
				'last_name'  => "O'Lopez",
				'email'      => 'maria@acme.example',
				'status'     => 'customer',
				'company'    => 'Acme',
			)
		);

		$this->assertSame( 'Maria', $result['contact']['first_name'] );
		$this->assertSame( "O'Lopez", $result['contact']['last_name'] );
		$this->assertSame( 'Customer', $result['contact']['status'] );
		$this->assertSame( $result['contact'], $this->read_contact( $result['contact']['id'] ) );
		$this->assertSame( 'Acme', $result['company']['name'] );
		$this->assertTrue( $result['company']['created'] );
		$this->assertSame( array( $result['contact']['id'] ), $this->list_ids( array( 'search' => 'Acme' ) ) );
	}

	/**
	 * A contact needs only a name, and starts with the site's default status.
	 *
	 * @return void
	 */
	public function test_create_with_only_a_name() {
		$result = $this->run_ability( 'create-contact', array( 'first_name' => 'Maria' ) );

		$this->assertSame( 'Lead', $result['contact']['status'] );
		$this->assertNull( $result['company'] );
	}

	/**
	 * A company the CRM already has is linked, not added again.
	 *
	 * @return void
	 */
	public function test_create_links_an_existing_company() {
		$company = $this->add_company( array( 'name' => 'Acme' ) );
		$result  = $this->run_ability(
			'create-contact',
			array(
				'first_name' => 'Maria',
				'company'    => 'acme',
			)
		);

		$this->assertSame(
			array(
				'id'      => $company,
				'name'    => 'Acme',
				'created' => false,
			),
			$result['company']
		);
	}

	/**
	 * An email in use, as a main email or an alias, saves nothing.
	 *
	 * @return void
	 */
	public function test_create_refuses_an_email_in_use() {
		$id = $this->add_contact( array( 'email' => 'ann@example.com' ) );
		zeroBS_addObjAlias( ZBS_TYPE_CONTACT, $id, 'alias@example.com' );
		$before = $this->read_contact( $id );

		foreach ( array( 'ann@example.com', 'alias@example.com' ) as $email ) {
			$result = $this->run_ability(
				'create-contact',
				array(
					'first_name' => 'Eve',
					'email'      => $email,
					'company'    => 'New Co',
				)
			);
			$this->assertSame( 'jetpack_crm_email_in_use', $result->get_error_code() );
			$this->assertSame( $id, $result->get_error_data()['contact_id'] );
		}

		$this->assertSame( $before, $this->read_contact( $id ) );
		$this->assertSame( array( $id ), $this->list_ids( array() ) );
		$this->assertFalse( zeroBS_getCompanyIDWithName( 'New Co' ) );
	}

	/**
	 * A contact that takes the email while create-contact runs keeps its details, and the caller hears about it.
	 *
	 * @return void
	 */
	public function test_create_keeps_the_details_of_a_contact_added_meanwhile() {
		$details = array(
			'fname'   => 'Ann',
			'hometel' => '123',
			'email'   => 'ann@example.com',
			'status'  => 'Customer',
		);
		$id      = 0;
		add_action(
			'zbs_new_company',
			function () use ( $details, &$id ) {
				$id = $this->add_contact( $details );
			}
		);

		$result = $this->run_ability(
			'create-contact',
			array(
				'first_name' => 'Eve',
				'email'      => 'ann@example.com',
				'company'    => 'Acme',
			)
		);

		$this->assertWPError( $result );
		$this->assertSame( 'jetpack_crm_email_in_use', $result->get_error_code() );
		$this->assertSame( $id, $result->get_error_data()['contact_id'] );
		$this->assertSame( (int) zeroBS_getCompanyIDWithName( 'Acme' ), $result->get_error_data()['company_id'] );

		$contact = $this->read_contact( $id );
		$this->assertSame( array_values( $details ), array( $contact['first_name'], $contact['home_phone'], $contact['email'], $contact['status'] ) );
	}

	/**
	 * New contacts get the next number, and a contact that already has one keeps it.
	 *
	 * @return void
	 */
	public function test_create_numbers_only_new_contacts() {
		global $zbs, $zbsCustomerFields; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase

		// phpcs:disable WordPress.NamingConventions.ValidVariableName
		$this->register_custom_field( 'customer-number', 'autonumber', 'Customer number', array( 'customers' => ZBS_TYPE_CONTACT ) );
		$field = array( 'autonumber', 'Customer number', 'CUST-#101#', 'customer-number' );
		$zbs->DAL->updateActiveCustomFields(
			array(
				'objtypeid' => ZBS_TYPE_CONTACT,
				'fields'    => array( 'customer-number' => $field ),
			)
		);
		$zbsCustomerFields['customer-number'][2] = $field[2];

		foreach ( array( 'CUST-101', 'CUST-102' ) as $number ) {
			$id = $this->run_ability( 'create-contact', array( 'first_name' => 'Maria' ) )['contact']['id'];
			$this->assertSame( $number, $zbs->DAL->contacts->getContact( $id )['customer-number'] );
		}

		$ann = 0;
		add_action(
			'zbs_new_company',
			function () use ( &$ann ) {
				$ann = $this->add_contact(
					array(
						'email'           => 'ann@example.com',
						'customer-number' => 'CUST-7',
					)
				);
			}
		);
		$this->run_ability(
			'create-contact',
			array(
				'email'   => 'ann@example.com',
				'company' => 'Acme',
			)
		);
		$this->assertSame( 'CUST-7', $zbs->DAL->contacts->getContact( $ann )['customer-number'] );
		// phpcs:enable WordPress.NamingConventions.ValidVariableName
	}

	/**
	 * A company added with a contact gets the next company number.
	 *
	 * @return void
	 */
	public function test_create_numbers_the_added_company() {
		global $zbs, $zbsCompanyFields; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase

		// phpcs:disable WordPress.NamingConventions.ValidVariableName
		$this->register_custom_field( 'company-number', 'autonumber', 'Company number', array( 'companies' => ZBS_TYPE_COMPANY ) );
		$field = array( 'autonumber', 'Company number', 'CO-#101#', 'company-number' );
		$zbs->DAL->updateActiveCustomFields(
			array(
				'objtypeid' => ZBS_TYPE_COMPANY,
				'fields'    => array( 'company-number' => $field ),
			)
		);
		$zbsCompanyFields['company-number'][2] = $field[2];

		$result = $this->run_ability(
			'create-contact',
			array(
				'first_name' => 'Maria',
				'company'    => 'Acme',
			)
		);
		$this->assertSame( 'CO-101', $zbs->DAL->companies->getCompany( $result['company']['id'] )['company-number'] );
		// phpcs:enable WordPress.NamingConventions.ValidVariableName
	}

	/**
	 * Input that create-contact refuses, and the error code.
	 *
	 * @return array
	 */
	public static function provide_refused_contacts(): array {
		return array(
			'no name or email'   => array( array( 'status' => 'Lead' ), 'jetpack_crm_missing_name_or_email' ),
			'blank name'         => array( array( 'first_name' => ' ' ), 'jetpack_crm_missing_name_or_email' ),
			'email only a tag'   => array(
				array(
					'first_name' => 'Eve',
					'email'      => '<eve@example.com>',
				),
				'jetpack_crm_invalid_value',
			),
			'company only a tag' => array(
				array(
					'first_name' => 'Eve',
					'company'    => '<Acme>',
				),
				'jetpack_crm_invalid_value',
			),
			'not an email'       => array( array( 'email' => 'nope' ), 'jetpack_crm_invalid_email' ),
			'status not on site' => array(
				array(
					'first_name' => 'Eve',
					'status'     => 'Nope',
				),
				'jetpack_crm_invalid_status',
			),
			'unlisted country'   => array(
				array(
					'first_name' => 'Eve',
					'country'    => 'UK',
				),
				'jetpack_crm_invalid_country',
			),
		);
	}

	/**
	 * Refused contacts are not saved.
	 *
	 * @dataProvider provide_refused_contacts
	 *
	 * @param array  $input Input.
	 * @param string $code  Error code.
	 * @return void
	 */
	#[DataProvider( 'provide_refused_contacts' )]
	public function test_create_refuses_bad_input( array $input, string $code ) {
		$this->assertSame( $code, $this->run_ability( 'create-contact', $input )->get_error_code() );
		$this->assertSame( array(), $this->list_ids( array() ) );
	}

	/**
	 * With companies turned off, nobody could see an added company.
	 *
	 * @return void
	 */
	public function test_create_refuses_a_company_when_companies_are_off() {
		global $zbs;

		$zbs->settings->update( 'companylevelcustomers', 0 );
		$result = $this->run_ability(
			'create-contact',
			array(
				'first_name' => 'Maria',
				'company'    => 'Acme',
			)
		);

		$this->assertSame( 'jetpack_crm_companies_off', $result->get_error_code() );
		$this->assertSame( array(), $this->list_ids( array() ) );
	}

	/**
	 * Fields that are not sent stay as they are, and so does the company.
	 *
	 * @return void
	 */
	public function test_update_changes_only_the_fields_sent() {
		$company = $this->add_company( array( 'name' => 'Acme' ) );
		$id      = $this->add_contact( array( 'companies' => array( $company ) ) );
		$before  = $this->read_contact( $id );

		$result = $this->run_ability(
			'update-contact',
			array(
				'id'         => $id,
				'status'     => 'customer',
				'work_phone' => '',
			)
		);

		$expected = array_merge(
			$before,
			array(
				'status'     => 'Customer',
				'work_phone' => '',
			)
		);
		$this->assertSame( $expected, $result['contact'] );
		$this->assertSame( $expected, $this->read_contact( $id ) );
		$this->assertEqualsCanonicalizing( array( 'status', 'work_phone' ), $result['changed'] );
		$this->assertSame( array( $id ), $this->list_ids( array( 'search' => 'Acme' ) ) );
	}

	/**
	 * A country can be sent by name or code, in any case, or cleared.
	 *
	 * @return void
	 */
	public function test_update_accepts_a_listed_or_empty_country() {
		$id = $this->add_contact();

		foreach ( array( 'united kingdom', 'gb', '' ) as $country ) {
			$result = $this->run_ability(
				'update-contact',
				array(
					'id'      => $id,
					'country' => $country,
				)
			);
			$this->assertSame( $country, $result['contact']['country'] );
		}
	}

	/**
	 * A contact can be sent its own email.
	 *
	 * @return void
	 */
	public function test_update_with_same_values_changes_nothing() {
		$id     = $this->add_contact( array( 'email' => 'ann@example.com' ) );
		$result = $this->run_ability(
			'update-contact',
			array(
				'id'    => $id,
				'email' => 'ann@example.com',
			)
		);

		$this->assertSame( array(), $result['changed'] );
	}

	/**
	 * Text that the CRM would strip to nothing does not clear the field.
	 *
	 * @return void
	 */
	public function test_update_refuses_a_value_that_is_only_a_tag() {
		$id     = $this->add_contact( array( 'email' => 'ann@example.com' ) );
		$result = $this->run_ability(
			'update-contact',
			array(
				'id'    => $id,
				'email' => '<ann@example.com>',
			)
		);

		$this->assertWPError( $result );
		$this->assertSame( 'jetpack_crm_invalid_value', $result->get_error_code() );
		$this->assertSame( 'ann@example.com', $this->read_contact( $id )['email'] );
	}

	/**
	 * Two contacts cannot share an email.
	 *
	 * @return void
	 */
	public function test_update_refuses_another_contacts_email() {
		$ann = $this->add_contact( array( 'email' => 'ann@example.com' ) );
		$bob = $this->add_contact( array( 'email' => 'bob@example.com' ) );
		zeroBS_addObjAlias( ZBS_TYPE_CONTACT, $ann, 'alias@example.com' );

		foreach ( array( 'ann@example.com', 'alias@example.com' ) as $email ) {
			$result = $this->run_ability(
				'update-contact',
				array(
					'id'    => $bob,
					'email' => $email,
				)
			);
			$this->assertSame( 'jetpack_crm_email_in_use', $result->get_error_code() );
		}
		$this->assertSame( 'bob@example.com', $this->read_contact( $bob )['email'] );
	}

	/**
	 * A deleted contact is gone, and its invoices stay.
	 *
	 * @return void
	 */
	public function test_delete_removes_the_contact_and_keeps_invoices() {
		global $zbs;

		$id      = $this->add_contact();
		$invoice = $this->add_invoice( array( 'contacts' => array( $id ) ) );
		$contact = $this->read_contact( $id );

		$this->assertSame(
			array(
				'deleted' => true,
				'contact' => $contact,
			),
			$this->run_ability( 'delete-contact', array( 'id' => $id ) )
		);
		$this->assertSame( array(), $this->list_ids( array( 'id' => $id ) ) );
		$this->assertNotEmpty( $zbs->DAL->invoices->getInvoice( $invoice ) ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
	}

	/**
	 * Changing or deleting a contact that does not exist is an error.
	 *
	 * @return void
	 */
	public function test_unknown_contact_is_an_error() {
		foreach ( array( 'update-contact', 'delete-contact' ) as $name ) {
			$input = array_merge( self::VALID_INPUT[ $name ], array( 'id' => 999999 ) );
			$this->assertSame( 'jetpack_crm_contact_not_found', $this->run_ability( $name, $input )->get_error_code(), $name );
		}
	}

	/**
	 * With Contact Assignment on, only a contact's owner can change or delete it.
	 *
	 * @return void
	 */
	public function test_contact_assignment_limits_update_and_delete() {
		global $zbs;

		$owner = self::factory()->user->create( array( 'role' => 'zerobs_customermgr' ) );
		$other = self::factory()->user->create( array( 'role' => 'zerobs_customermgr' ) );
		$id    = $this->add_contact();
		$zbs->DAL->contacts->setContactOwner( $id, $owner ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		$zbs->settings->update( 'perusercustomers', 1 );

		foreach ( array( $owner, $other ) as $user ) {
			wp_set_current_user( $user );
			$expected = array(
				'list-contacts'  => true,
				'update-contact' => $user === $owner,
				'delete-contact' => $user === $owner,
			);
			foreach ( $expected as $name => $allowed ) {
				$input = array_merge( self::VALID_INPUT[ $name ], array( 'id' => $id ) );
				$this->assertSame( $allowed, wp_get_ability( "jetpack-crm/$name" )->check_permissions( $input ), $name );
			}
		}
	}

	/**
	 * Searches the CRM would treat as "match everything".
	 *
	 * @return array
	 */
	public static function provide_empty_searches(): array {
		return array(
			'empty'       => array( '' ),
			'spaces'      => array( '  ' ),
			'only a tag'  => array( '<b>' ),
			'punctuation' => array( ' (. ' ),
			'zero'        => array( '0' ),
		);
	}

	/**
	 * A search with nothing to look for is an error, not every contact.
	 *
	 * @dataProvider provide_empty_searches
	 *
	 * @param string $search Search text.
	 * @return void
	 */
	#[DataProvider( 'provide_empty_searches' )]
	public function test_list_refuses_an_empty_search( string $search ) {
		$this->add_contact();

		$result = $this->run_ability( 'list-contacts', array( 'search' => $search ) );
		$this->assertWPError( $result );
		$this->assertSame( 'jetpack_crm_invalid_search', $result->get_error_code() );
	}

	/**
	 * Values longer than the CRM can store. It counts bytes, so 40 Chinese characters are 120.
	 *
	 * @return array
	 */
	public static function provide_long_values(): array {
		return array(
			'name'    => array( 'first_name', str_repeat( '漢', 40 ) ),
			'company' => array( 'company', str_repeat( 'a', 101 ) ),
		);
	}

	/**
	 * The CRM cuts long values short without saying so.
	 *
	 * @dataProvider provide_long_values
	 *
	 * @param string $field Field.
	 * @param string $value Value.
	 * @return void
	 */
	#[DataProvider( 'provide_long_values' )]
	public function test_long_values_are_refused( string $field, string $value ) {
		$result = $this->run_ability( 'create-contact', array( $field => $value ) + array( 'last_name' => 'Lopez' ) );
		$this->assertWPError( $result );
		$this->assertSame( 'jetpack_crm_value_too_long', $result->get_error_code() );
		$this->assertStringContainsString( $field, $result->get_error_message() );
		$this->assertSame( array(), $this->list_ids( array() ) );
	}

	/**
	 * If the contact cannot be saved after its company was added, the error says so.
	 *
	 * @return void
	 */
	public function test_create_failure_reports_the_added_company() {
		global $wpdb, $ZBSCRM_t; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase

		$table = $ZBSCRM_t['contacts']; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase
		add_filter(
			'query',
			function ( $query ) use ( $table ) {
				return 0 === strpos( $query, "INSERT INTO `$table`" ) ? 'INVALID' : $query;
			}
		);
		$suppressed = $wpdb->suppress_errors();
		$result     = $this->run_ability(
			'create-contact',
			array(
				'first_name' => 'Maria',
				'company'    => 'Acme',
			)
		);
		$wpdb->suppress_errors( $suppressed );

		$this->assertWPError( $result );
		$this->assertSame( 'jetpack_crm_save_failed', $result->get_error_code() );
		$this->assertSame( (int) zeroBS_getCompanyIDWithName( 'Acme' ), $result->get_error_data()['company_id'] ?? null );
	}
}
