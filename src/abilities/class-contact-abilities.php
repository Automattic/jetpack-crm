<?php
/**
 * Contact abilities for the WordPress Abilities API.
 *
 * @package automattic/jetpack-crm
 */

namespace Automattic\Jetpack\CRM\Abilities;

use Automattic\Jetpack\WP_Abilities\Registrar;
use WP_Error;

defined( 'ABSPATH' ) || exit( 0 );

/**
 * Registers abilities to list, create, update and delete contacts.
 *
 * @since $$next-version$$
 */
class Contact_Abilities extends Registrar {

	const DEFAULT_PER_PAGE = 20;
	const MAX_PER_PAGE     = 100;

	/**
	 * Contact fields by ability name, with the name the CRM stores each one under.
	 */
	const FIELDS = array(
		'first_name'   => 'fname',
		'last_name'    => 'lname',
		'email'        => 'email',
		'status'       => 'status',
		'home_phone'   => 'hometel',
		'work_phone'   => 'worktel',
		'mobile_phone' => 'mobtel',
		'address_1'    => 'addr1',
		'address_2'    => 'addr2',
		'city'         => 'city',
		'county'       => 'county',
		'postcode'     => 'postcode',
		'country'      => 'country',
	);

	/**
	 * {@inheritDoc}
	 */
	protected static function enabled_by_default(): bool {
		return true;
	}

	/**
	 * {@inheritDoc}
	 */
	public static function get_category_slug(): string {
		return 'jetpack-crm';
	}

	/**
	 * {@inheritDoc}
	 */
	public static function get_category_definition(): array {
		return array(
			'label'       => __( 'Jetpack CRM', 'zero-bs-crm' ),
			'description' => 'Abilities for the site\'s Jetpack CRM contacts.',
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public static function get_abilities(): array {
		$contact_id = array(
			'type'        => 'integer',
			'minimum'     => 1,
			'description' => 'Contact ID, from jetpack-crm/list-contacts.',
		);

		$fields = array_fill_keys( array_keys( self::FIELDS ), array( 'type' => 'string' ) );

		$contact = array(
			'type'       => 'object',
			'properties' => array( 'id' => array( 'type' => 'integer' ) ) + $fields + array(
				'created'        => array(
					'type'        => array( 'string', 'null' ),
					'description' => 'ISO 8601 date in UTC.',
				),
				'last_contacted' => array(
					'type'        => array( 'string', 'null' ),
					'description' => 'ISO 8601 date in UTC. Null when the CRM has no record of any contact.',
				),
			),
		);

		$field_inputs            = $fields;
		$field_inputs['status'] += array(
			'minLength'   => 1,
			'description' => 'One of the site\'s contact statuses, such as Lead or Customer. An unknown status returns an error that lists them.',
		);

		$field_inputs['country']['description'] = 'Full English name or two-letter ISO code, such as United Kingdom or GB.';

		return array(
			'jetpack-crm/list-contacts'  => array(
				'label'               => __( 'List contacts', 'zero-bs-crm' ),
				'description'         => 'List or search Jetpack CRM contacts, newest first. Pass `id` for one contact. `total` counts every match; use `page` and `per_page` for the rest. Returns an empty list when nothing matches.',
				'input_schema'        => array(
					'type'                 => 'object',
					'default'              => array(),
					'properties'           => array(
						'id'                    => array( 'description' => 'Return only this contact.' ) + $contact_id,
						'search'                => array(
							'type'        => 'string',
							'description' => 'Text to find in names, emails, phones, addresses and company names.',
						),
						'status'                => $field_inputs['status'],
						'not_contacted_in_days' => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'description' => 'Only contacts with no logged contact in this many days, including those never contacted.',
						),
						'page'                  => array(
							'type'    => 'integer',
							'default' => 1,
							'minimum' => 1,
						),
						'per_page'              => array(
							'type'    => 'integer',
							'default' => self::DEFAULT_PER_PAGE,
							'minimum' => 1,
							'maximum' => self::MAX_PER_PAGE,
						),
					),
					'additionalProperties' => false,
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'contacts' => array(
							'type'  => 'array',
							'items' => $contact,
						),
						'total'    => array( 'type' => 'integer' ),
					),
				),
				'execute_callback'    => array( __CLASS__, 'list_contacts' ),
				'permission_callback' => array( __CLASS__, 'can_manage_contacts' ),
				'meta'                => self::meta( true, false, true ),
			),
			'jetpack-crm/create-contact' => array(
				'label'               => __( 'Create a contact', 'zero-bs-crm' ),
				'description'         => 'Add one contact to Jetpack CRM. Needs a name or an email. If a contact already uses the email, nothing is saved and the error gives that contact\'s ID, so ask the user whether to change that contact with jetpack-crm/update-contact. Without `status`, the site\'s default status applies. A new contact can start the site\'s CRM automations, and some sites also email them a Client Portal login.',
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => $field_inputs + array(
						'company' => array(
							'type'        => 'string',
							'minLength'   => 1,
							'description' => 'Name of the contact\'s company. Send it only when the user clearly says the contact works for or belongs to that company, not as a guess from an email address. Links the company with this name, or adds it when the CRM has none.',
						),
					),
					'additionalProperties' => false,
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'contact' => $contact,
						'company' => array(
							'type'        => array( 'object', 'null' ),
							'description' => 'The linked company. Null when none was sent.',
							'properties'  => array(
								'id'      => array( 'type' => 'integer' ),
								'name'    => array( 'type' => 'string' ),
								'created' => array(
									'type'        => 'boolean',
									'description' => 'True when the company was not in the CRM and was added. Tell the user.',
								),
							),
						),
					),
				),
				'execute_callback'    => array( __CLASS__, 'create_contact' ),
				'permission_callback' => array( __CLASS__, 'can_manage_contacts' ),
				'meta'                => self::meta( false, false, false ),
			),
			'jetpack-crm/update-contact' => array(
				'label'               => __( 'Update a contact', 'zero-bs-crm' ),
				'description'         => 'Change one Jetpack CRM contact\'s name, email, status, phones or address. Only the fields sent change, and an empty string clears a field. The old values are not kept. A new email also moves access to the contact\'s Client Portal, with their invoices and quotes, to whoever has that email, so check it with the user. A change can start the site\'s CRM automations, and on some sites a new status emails the contact a Client Portal login. Find the ID with jetpack-crm/list-contacts.',
				'input_schema'        => array(
					'type'                 => 'object',
					'required'             => array( 'id' ),
					'properties'           => array( 'id' => $contact_id ) + $field_inputs,
					'additionalProperties' => false,
					'minProperties'        => 2,
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'contact' => $contact,
						'changed' => array(
							'type'        => 'array',
							'items'       => array( 'type' => 'string' ),
							'description' => 'Fields whose value changed. Empty when nothing changed.',
						),
					),
				),
				'execute_callback'    => array( __CLASS__, 'update_contact' ),
				'permission_callback' => array( __CLASS__, 'can_modify_contact' ),
				// Not marked idempotent: with destructive, REST would then take the contact's details in the URL.
				'meta'                => self::meta( false, true, false ),
			),
			'jetpack-crm/delete-contact' => array(
				'label'               => __( 'Delete a contact', 'zero-bs-crm' ),
				'description'         => 'Delete one Jetpack CRM contact for good. Nothing can restore it. Their invoices, quotes and transactions stay in the CRM. First find the contact with jetpack-crm/list-contacts and tell the user the name and email. If more than one contact matches, ask which one.',
				'input_schema'        => array(
					'type'                 => 'object',
					'required'             => array( 'id' ),
					'properties'           => array( 'id' => $contact_id ),
					'additionalProperties' => false,
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'deleted' => array( 'type' => 'boolean' ),
						'contact' => $contact,
					),
				),
				'execute_callback'    => array( __CLASS__, 'delete_contact' ),
				'permission_callback' => array( __CLASS__, 'can_modify_contact' ),
				'meta'                => self::meta( false, true, true ),
			),
		);
	}

	/**
	 * Build an ability's meta.
	 *
	 * @param bool $is_readonly    Whether it only reads.
	 * @param bool $is_destructive Whether it overwrites or deletes data.
	 * @param bool $is_idempotent  Whether a repeat call changes nothing more.
	 * @return array
	 */
	private static function meta( bool $is_readonly, bool $is_destructive, bool $is_idempotent ): array {
		return array(
			'annotations'  => array(
				'readonly'    => $is_readonly,
				'destructive' => $is_destructive,
				'idempotent'  => $is_idempotent,
			),
			'public'       => true,
			'show_in_rest' => true,
			'mcp'          => array(
				'public' => true,
				'type'   => 'tool',
			),
		);
	}

	/**
	 * Permission: the check the CRM's contact screens and REST routes use.
	 *
	 * @param array|null $input Input, with the contact ID if there is one.
	 * @return bool
	 */
	public static function can_manage_contacts( $input = null ): bool {
		$id = is_array( $input ) && isset( $input['id'] ) ? (int) $input['id'] : null;

		return jpcrm_can_user_manage_contacts( wp_get_current_user(), $id );
	}

	/**
	 * Permission: also apply the site's Contact Assignment setting, which limits who can change a contact.
	 *
	 * @param array|null $input Input, with the contact ID.
	 * @return bool
	 */
	public static function can_modify_contact( $input = null ): bool {
		$id = is_array( $input ) ? (int) ( $input['id'] ?? 0 ) : 0;

		return self::can_manage_contacts( $input ) && jpcrm_current_user_can_modify_object( ZBS_TYPE_CONTACT, $id );
	}

	/**
	 * Execute: list-contacts.
	 *
	 * @param array|null $input Filters.
	 * @return array|WP_Error
	 */
	public static function list_contacts( $input = null ) {
		$input = is_array( $input ) ? $input : array();
		$args  = array( 'withCustomFields' => false );

		if ( isset( $input['id'] ) ) {
			$args['inArr'] = array( (int) $input['id'] );
		}
		if ( isset( $input['search'] ) ) {
			$args['searchPhrase'] = sanitize_text_field( $input['search'] );

			// The CRM returns every contact for these.
			if ( '0' === $args['searchPhrase'] || ! preg_match( '/[\p{L}\p{N}]/u', $args['searchPhrase'] ) ) {
				return new WP_Error(
					'jetpack_crm_invalid_search',
					__( 'Search for at least one letter or number, other than 0 on its own. To list every contact, leave out the search.', 'zero-bs-crm' ),
					array( 'status' => 400 )
				);
			}
		}
		if ( isset( $input['status'] ) ) {
			$status = self::find_status( $input['status'] );
			if ( is_wp_error( $status ) ) {
				return $status;
			}
			$args['hasStatus'] = $status;
		}
		if ( isset( $input['not_contacted_in_days'] ) ) {
			// The CRM ignores a cutoff below 1, which would list every contact.
			$args['contactedBefore'] = max( 1, time() - (int) $input['not_contacted_in_days'] * DAY_IN_SECONDS );
		}

		$page     = max( 1, (int) ( $input['page'] ?? 1 ) );
		$per_page = min( self::MAX_PER_PAGE, max( 1, (int) ( $input['per_page'] ?? self::DEFAULT_PER_PAGE ) ) );
		$contacts = self::contacts()->getContacts(
			$args + array(
				'sortByField' => 'ID',
				'sortOrder'   => 'DESC',
				'page'        => $page,
				'perPage'     => $per_page,
			)
		);

		// A first page that is not full holds every match, so skip the slow count.
		$total = count( $contacts );
		if ( $page > 1 || $total >= $per_page ) {
			$total = (int) self::contacts()->getContacts( $args + array( 'count' => true ) );
		}

		return array(
			'contacts' => array_map( array( __CLASS__, 'format_contact' ), $contacts ),
			'total'    => $total,
		);
	}

	/**
	 * Execute: create-contact.
	 *
	 * @param array|null $input Contact fields and company name.
	 * @return array|WP_Error
	 */
	public static function create_contact( $input = null ) {
		$input  = is_array( $input ) ? $input : array();
		$fields = self::prepare_fields( $input );
		if ( is_wp_error( $fields ) ) {
			return $fields;
		}

		if ( '' === ( $fields['fname'] ?? '' ) . ( $fields['lname'] ?? '' ) . ( $fields['email'] ?? '' ) ) {
			return new WP_Error(
				'jetpack_crm_missing_name_or_email',
				__( 'Send a first name, a last name or an email.', 'zero-bs-crm' ),
				array( 'status' => 400 )
			);
		}

		$company      = null;
		$company_name = self::clean_text( 'company', $input['company'] ?? '' );
		if ( is_wp_error( $company_name ) ) {
			return $company_name;
		}
		if ( '' !== $company_name ) {
			$company = self::find_or_add_company( $company_name );
			if ( is_wp_error( $company ) ) {
				return $company;
			}
			$fields['companies'] = array( $company['id'] );
		}

		$fields += self::next_autonumbers( ZBS_TYPE_CONTACT );

		$added_before = did_action( 'jpcrm_contact_created' );
		$id           = self::contacts()->addUpdateContact(
			array(
				'data'                       => $fields,
				// If another request has just added a contact with this email, the CRM updates that one.
				'do_not_overwrite_populated' => array_keys( $fields ),
				'do_not_update_blanks'       => true,
			)
		);
		if ( ! $id ) {
			if ( empty( $company['created'] ) ) {
				return self::save_failed_error();
			}

			return new WP_Error(
				'jetpack_crm_save_failed',
				/* translators: %s: company name. */
				sprintf( __( 'The CRM added the company %s but could not save the contact.', 'zero-bs-crm' ), $company['name'] ),
				array(
					'status'     => 500,
					'company_id' => $company['id'],
				)
			);
		}

		if ( did_action( 'jpcrm_contact_created' ) === $added_before ) {
			return new WP_Error(
				'jetpack_crm_email_in_use',
				/* translators: %d: contact ID. */
				sprintf( __( 'Contact %d was added with this email at the same time, so no new contact was made. Its empty fields may now hold the values you sent.', 'zero-bs-crm' ), $id ),
				array(
					'status'     => 409,
					'contact_id' => (int) $id,
					'company_id' => $company['id'] ?? null,
				)
			);
		}

		$contact = self::find_contact( (int) $id );
		if ( is_wp_error( $contact ) ) {
			return $contact;
		}

		return array(
			'contact' => self::format_contact( $contact ),
			'company' => $company,
		);
	}

	/**
	 * Execute: update-contact.
	 *
	 * @param array|null $input Contact ID and the fields to change.
	 * @return array|WP_Error
	 */
	public static function update_contact( $input = null ) {
		$input   = is_array( $input ) ? $input : array();
		$id      = (int) ( $input['id'] ?? 0 );
		$contact = self::find_contact( $id );
		if ( is_wp_error( $contact ) ) {
			return $contact;
		}

		$fields = self::prepare_fields( $input, $id );
		if ( is_wp_error( $fields ) ) {
			return $fields;
		}

		$changes = array();
		foreach ( $fields as $name => $value ) {
			if ( (string) $contact[ $name ] !== $value ) {
				$changes[] = array(
					'key'  => 'zbsc_' . $name,
					'val'  => $value,
					'type' => '%s',
				);
			}
		}

		$before = self::format_contact( $contact );
		if ( $changes ) {
			$saved = self::contacts()->addUpdateContact(
				array(
					'id'            => $id,
					'limitedFields' => $changes,
				)
			);
			if ( ! $saved ) {
				return self::save_failed_error();
			}

			$contact = self::find_contact( $id );
			if ( is_wp_error( $contact ) ) {
				return $contact;
			}
		}

		$after = self::format_contact( $contact );

		return array(
			'contact' => $after,
			'changed' => array_keys( array_diff_assoc( $after, $before ) ),
		);
	}

	/**
	 * Execute: delete-contact.
	 *
	 * @param array|null $input Contact ID.
	 * @return array|WP_Error
	 */
	public static function delete_contact( $input = null ) {
		$id      = (int) ( $input['id'] ?? 0 );
		$contact = self::find_contact( $id );
		if ( is_wp_error( $contact ) ) {
			return $contact;
		}

		$deleted = self::contacts()->deleteContact(
			array(
				'id'          => $id,
				'saveOrphans' => true,
			)
		);
		if ( ! $deleted ) {
			return new WP_Error(
				'jetpack_crm_delete_failed',
				__( 'The CRM could not delete the contact.', 'zero-bs-crm' ),
				array( 'status' => 500 )
			);
		}

		return array(
			'deleted' => true,
			'contact' => self::format_contact( $contact ),
		);
	}

	/**
	 * Get the CRM's contacts data layer.
	 *
	 * @return \zbsDAL_contacts
	 */
	private static function contacts() {
		global $zbs;

		return $zbs->DAL->contacts; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
	}

	/**
	 * Find a contact.
	 *
	 * @param int $id Contact ID.
	 * @return array|WP_Error The contact as the CRM returns it.
	 */
	private static function find_contact( int $id ) {
		$contact = $id > 0 ? self::contacts()->getContact( $id, array( 'withCustomFields' => false ) ) : false;

		if ( ! is_array( $contact ) ) {
			return new WP_Error(
				'jetpack_crm_contact_not_found',
				__( 'No contact has this ID. Find the ID with jetpack-crm/list-contacts.', 'zero-bs-crm' ),
				array( 'status' => 404 )
			);
		}

		return $contact;
	}

	/**
	 * Shape a CRM contact for output.
	 *
	 * @param array $contact The contact as the CRM returns it.
	 * @return array
	 */
	private static function format_contact( array $contact ): array {
		$formatted = array( 'id' => (int) $contact['id'] );
		foreach ( self::FIELDS as $name => $crm_name ) {
			$formatted[ $name ] = (string) $contact[ $crm_name ];
		}

		$formatted['created']        = self::format_date( (int) $contact['createduts'] );
		$formatted['last_contacted'] = self::format_date( (int) $contact['lastcontacteduts'] );

		return $formatted;
	}

	/**
	 * Format a timestamp.
	 *
	 * @param int $timestamp Timestamp. The CRM stores -1 for none.
	 * @return string|null
	 */
	private static function format_date( int $timestamp ): ?string {
		return $timestamp > 0 ? gmdate( 'Y-m-d\TH:i:s\Z', $timestamp ) : null;
	}

	/**
	 * Clean and check the contact fields that were sent.
	 *
	 * @param array $input Input.
	 * @param int   $id    ID of the contact to change, or 0 for a new one.
	 * @return array|WP_Error Values by CRM name.
	 */
	private static function prepare_fields( array $input, int $id = 0 ) {
		$fields = array();
		foreach ( self::FIELDS as $name => $crm_name ) {
			if ( isset( $input[ $name ] ) ) {
				$fields[ $crm_name ] = self::clean_text( $name, $input[ $name ] );
				if ( is_wp_error( $fields[ $crm_name ] ) ) {
					return $fields[ $crm_name ];
				}

				$too_long = self::check_length( $name, $fields[ $crm_name ], self::contacts()->objModel()[ $crm_name ]['max_len'] );
				if ( $too_long ) {
					return $too_long;
				}
			}
		}

		if ( isset( $fields['status'] ) ) {
			$fields['status'] = self::find_status( $fields['status'] );
			if ( is_wp_error( $fields['status'] ) ) {
				return $fields['status'];
			}
		}

		// The edit screen can't show a country that isn't on the CRM's list, and clears it on the next save.
		$country   = strtolower( $fields['country'] ?? '' );
		$countries = zeroBSCRM_loadCountryList();
		if ( '' !== $country && ! in_array( $country, array_map( 'strtolower', array_merge( array_keys( $countries ), $countries ) ), true ) ) {
			return new WP_Error(
				'jetpack_crm_invalid_country',
				__( 'Unknown country. Use its full English name or two-letter ISO code, such as United Kingdom or GB.', 'zero-bs-crm' ),
				array( 'status' => 400 )
			);
		}

		$email = $fields['email'] ?? '';
		if ( '' === $email ) {
			return $fields;
		}

		if ( ! zeroBSCRM_validateEmail( $email ) ) {
			return new WP_Error(
				'jetpack_crm_invalid_email',
				__( 'This is not a valid email address.', 'zero-bs-crm' ),
				array( 'status' => 400 )
			);
		}

		// The CRM would overwrite the contact that has this email, or let two contacts share it.
		$owner_id = (int) zeroBS_getCustomerIDWithEmail( $email );
		if ( $owner_id > 0 && $owner_id !== $id ) {
			return new WP_Error(
				'jetpack_crm_email_in_use',
				/* translators: %d: contact ID. */
				sprintf( __( 'Contact %d already uses this email. Nothing was saved.', 'zero-bs-crm' ), $owner_id ),
				array(
					'status'     => 409,
					'contact_id' => $owner_id,
				)
			);
		}

		return $fields;
	}

	/**
	 * Clean a value, and refuse one that cleaning empties, since an empty value clears the field.
	 *
	 * @param string $name  Input name.
	 * @param string $value Value.
	 * @return string|WP_Error
	 */
	private static function clean_text( string $name, string $value ) {
		$clean = sanitize_text_field( $value );
		if ( '' !== $clean || '' === trim( $value ) ) {
			return $clean;
		}

		return new WP_Error(
			'jetpack_crm_invalid_value',
			/* translators: %s: field name. */
			sprintf( __( 'The value for %s has no text left once HTML tags are removed. Send it without angle brackets.', 'zero-bs-crm' ), $name ),
			array( 'status' => 400 )
		);
	}

	/**
	 * Get the next number for each of the site's autonumber fields. The CRM does not add them when it saves.
	 *
	 * @param int $type Object type, such as ZBS_TYPE_CONTACT.
	 * @return array Values by custom field name.
	 */
	private static function next_autonumbers( int $type ): array {
		global $zbs;

		// The CRM keeps the counter in these settings, so a cached copy would give two records the same number.
		$custom_fields = $zbs->DAL->getActiveCustomFields( // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			array(
				'objtypeid'     => $type,
				'accept_cached' => false,
			)
		);
		$autonumbers   = wp_list_filter( (array) $custom_fields, array( 'autonumber' ) );

		return $autonumbers ? array_intersect_key( zeroBS_buildObjArr( array(), array(), '', '', false, $type, true ), $autonumbers ) : array();
	}

	/**
	 * Check that a value fits, since the CRM cuts long ones short without saying so.
	 *
	 * @param string $name  Input name.
	 * @param string $value Value.
	 * @param int    $limit Most bytes the CRM stores.
	 * @return WP_Error|null
	 */
	private static function check_length( string $name, string $value, int $limit ): ?WP_Error {
		if ( strlen( $value ) <= $limit ) {
			return null;
		}

		return new WP_Error(
			'jetpack_crm_value_too_long',
			/* translators: 1: field name, 2: number of bytes. */
			sprintf( __( 'The value for %1$s is too long. The limit is %2$d bytes, and accented or non-Latin letters use more than one each.', 'zero-bs-crm' ), $name, $limit ),
			array( 'status' => 400 )
		);
	}

	/**
	 * Find the site's spelling of a status.
	 *
	 * @param string $status Status, in any case.
	 * @return string|WP_Error
	 */
	private static function find_status( string $status ) {
		$statuses = (array) zeroBSCRM_getCustomerStatuses( true );
		foreach ( $statuses as $site_status ) {
			if ( 0 === strcasecmp( $site_status, trim( $status ) ) ) {
				return $site_status;
			}
		}

		return new WP_Error(
			'jetpack_crm_invalid_status',
			/* translators: %s: list of statuses. */
			sprintf( __( 'Unknown status. Use one of: %s.', 'zero-bs-crm' ), implode( ', ', $statuses ) ),
			array( 'status' => 400 )
		);
	}

	/**
	 * Find a company by name, or add it.
	 *
	 * @param string $name Company name.
	 * @return array|WP_Error Its ID and name, and whether it was added.
	 */
	private static function find_or_add_company( string $name ) {
		global $zbs;

		if ( 1 !== (int) zeroBSCRM_getSetting( 'companylevelcustomers' ) ) {
			return new WP_Error(
				'jetpack_crm_companies_off',
				__( 'Companies are turned off in the CRM settings. Send the contact without a company.', 'zero-bs-crm' ),
				array( 'status' => 400 )
			);
		}

		$companies = $zbs->DAL->companies; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase

		$too_long = self::check_length( 'company', $name, $companies->objModel()['name']['max_len'] );
		if ( $too_long ) {
			return $too_long;
		}

		$company = $companies->getCompany(
			-1,
			array(
				'name'             => $name,
				'withCustomFields' => false,
				'withContacts'     => false,
			)
		);
		$created = ! is_array( $company );
		$id      = (int) ( $created ? $companies->addUpdateCompany( array( 'data' => array( 'name' => $name ) + self::next_autonumbers( ZBS_TYPE_COMPANY ) ) ) : $company['id'] );
		if ( $id < 1 ) {
			return self::save_failed_error();
		}

		return array(
			'id'      => $id,
			'name'    => $created ? $name : (string) $company['name'],
			'created' => $created,
		);
	}

	/**
	 * Error for a save that the CRM refused.
	 *
	 * @return WP_Error
	 */
	private static function save_failed_error(): WP_Error {
		return new WP_Error(
			'jetpack_crm_save_failed',
			__( 'The CRM could not save the contact.', 'zero-bs-crm' ),
			array( 'status' => 500 )
		);
	}
}
