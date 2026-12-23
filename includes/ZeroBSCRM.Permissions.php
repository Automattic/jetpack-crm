<?php
/*
 * Jetpack CRM
 * https://jetpackcrm.com
 * V1.20
 *
 * Copyright 2020 Automattic
 *
 * Date: 01/11/16
 */

if ( ! defined( 'ZEROBSCRM_PATH' ) ) {
	exit( 0 );
}

/**
 * Remove user roles
 */
function zeroBSCRM_clearUserRoles() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid
	remove_role( 'zerobs_admin' );
	remove_role( 'zerobs_customermgr' );
	remove_role( 'zerobs_quotemgr' );
	remove_role( 'zerobs_invoicemgr' );
	remove_role( 'zerobs_transactionmgr' );
	remove_role( 'zerobs_customer' );
	remove_role( 'zerobs_mailmgr' );
}

/**
 * Build User Roles
 */
function zeroBSCRM_addUserRoles() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid

	// Jetpack CRM Admin
	add_role(
		'zerobs_admin',
		__( 'Jetpack CRM Admin (Full CRM Permissions)', 'zero-bs-crm' ),
		array(
			'read'              => true,  // true allows this capability
			'edit_posts'        => false, // Allows user to edit their own posts
			'edit_pages'        => false, // Allows user to edit pages
			'edit_others_posts' => false, // Allows user to edit others posts not just their own
			'create_posts'      => false, // Allows user to create new posts
			'manage_categories' => false, // Allows user to manage post categories
			'publish_posts'     => false, // Allows the user to publish, otherwise posts stays in draft mode
		)
	);

	// gets the role from WP
	$role = get_role( 'zerobs_admin' );

	$role->add_cap( 'read' );
	$role->remove_cap( 'edit_posts' );
	$role->add_cap( 'upload_files' ); // added 21/5/18 to ensure can upload media
	$role->add_cap( 'admin_zerobs_usr' ); #} For all zerobs users :)
	// NOTE. Adding this adds a random "Post categories / not posts" to menu
	// will have to remove programattically :(
	$role->add_cap( 'manage_categories' );
	$role->add_cap( 'manage_sales_dash' ); #mike added
	$role->add_cap( 'admin_zerobs_mailcampaigns' );
	$role->add_cap( 'zbs_dash' ); # WH added 1.2 - has rights to view ZBS Dash

	// give permission to edit settings
	$role->add_cap( 'admin_zerobs_manage_options' );

	// CRM object view capabilities
	$role->add_cap( 'admin_zerobs_view_customers' );
	$role->add_cap( 'admin_zerobs_view_quotes' );
	$role->add_cap( 'admin_zerobs_view_invoices' );
	$role->add_cap( 'admin_zerobs_view_events' );
	$role->add_cap( 'admin_zerobs_view_transactions' );

	// CRM object edit capabilities
	$role->add_cap( 'admin_zerobs_customers' );
	$role->add_cap( 'admin_zerobs_customers_tags' );
	$role->add_cap( 'admin_zerobs_quotes' );
	$role->add_cap( 'admin_zerobs_events' );
	$role->add_cap( 'admin_zerobs_invoices' );
	$role->add_cap( 'admin_zerobs_transactions' );
	$role->add_cap( 'admin_zerobs_forms' );

	// logs
	$role->add_cap( 'admin_zerobs_logs_addedit' );
	$role->add_cap( 'admin_zerobs_logs_delete' );

	// emails
	$role->add_cap( 'admin_zerobs_sendemails_contacts' );

	// paranoia
	unset( $role );

	// give WP admins extra capabilities
	$role = get_role( 'administrator' );

	// this is for users who've removed 'administrator' role type
	// WH temp catch anyhow, for Nimitz.
	if ( $role !== null ) {

		// Caps
		$role->add_cap( 'manage_sales_dash' );
		$role->add_cap( 'admin_zerobs_mailcampaigns' );
		$role->add_cap( 'admin_zerobs_forms' );
		$role->add_cap( 'zbs_dash' ); # WH added 1.2 - has rights to view ZBS Dash

		// give permission to edit settings
		$role->add_cap( 'admin_zerobs_manage_options' );

		// CRM object view capabilities
		$role->add_cap( 'admin_zerobs_view_customers' );
		$role->add_cap( 'admin_zerobs_view_quotes' );
		$role->add_cap( 'admin_zerobs_view_invoices' );
		$role->add_cap( 'admin_zerobs_view_events' );
		$role->add_cap( 'admin_zerobs_view_transactions' );

		// CRM object edit capabilities
		$role->add_cap( 'admin_zerobs_customers' );
		$role->add_cap( 'admin_zerobs_customers_tags' );
		$role->add_cap( 'admin_zerobs_quotes' );
		$role->add_cap( 'admin_zerobs_invoices' );
		$role->add_cap( 'admin_zerobs_events' );
		$role->add_cap( 'admin_zerobs_transactions' );

		// needed for notifications
		$role->add_cap( 'admin_zerobs_notifications' );

		// logs
		$role->add_cap( 'admin_zerobs_logs_addedit' );
		$role->add_cap( 'admin_zerobs_logs_delete' );

		// all users
		$role->add_cap( 'admin_zerobs_usr' );

		// emails
		$role->add_cap( 'admin_zerobs_sendemails_contacts' );

		// paranoia
		unset( $role );

	}

	// CRM Contact Manager
	add_role(
		'zerobs_customermgr',
		__( 'Jetpack CRM Contact Manager', 'zero-bs-crm' ),
		array(
			'read'              => true,  // true allows this capability
			'edit_posts'        => false, // Allows user to edit their own posts
			'edit_pages'        => false, // Allows user to edit pages
			'edit_others_posts' => false, // Allows user to edit others posts not just their own
			'create_posts'      => false, // Allows user to create new posts
			'manage_categories' => false, // Allows user to manage post categories
			'publish_posts'     => false, // Allows the user to publish, otherwise posts stays in draft mode
		)
	);

	// gets the role from WP
	$role = get_role( 'zerobs_customermgr' );

	// caps
	$role->add_cap( 'read' );
	$role->remove_cap( 'edit_posts' );
	$role->add_cap( 'upload_files' ); // added 21/5/18 to ensure can upload media
	$role->add_cap( 'admin_zerobs_usr' ); #} For all zerobs users :)
	$role->add_cap( 'manage_categories' );
	$role->add_cap( 'zbs_dash' ); # WH added 1.2 - has rights to view ZBS Dash

	// CRM object view capabilities
	$role->add_cap( 'admin_zerobs_view_customers' );
	$role->add_cap( 'admin_zerobs_view_quotes' );
	$role->add_cap( 'admin_zerobs_view_invoices' );
	$role->add_cap( 'admin_zerobs_view_events' );
	$role->add_cap( 'admin_zerobs_view_transactions' );

	// CRM object edit capabilities
	$role->add_cap( 'admin_zerobs_customers' );
	$role->add_cap( 'admin_zerobs_customers_tags' );
	$role->add_cap( 'admin_zerobs_quotes' );
	$role->add_cap( 'admin_zerobs_events' );
	$role->add_cap( 'admin_zerobs_invoices' );
	$role->add_cap( 'admin_zerobs_transactions' );

	// needed for notifications
	$role->add_cap( 'admin_zerobs_notifications' );

	// logs
	$role->add_cap( 'admin_zerobs_logs_addedit' );

	// emails
	$role->add_cap( 'admin_zerobs_sendemails_contacts' );

	unset( $role );

	// CRM Quote Manager
	add_role(
		'zerobs_quotemgr',
		__( 'Jetpack CRM Quote Manager', 'zero-bs-crm' ),
		array(
			'read'              => true,  // true allows this capability
			'edit_posts'        => false, // Allows user to edit their own posts
			'edit_pages'        => false, // Allows user to edit pages
			'edit_others_posts' => false, // Allows user to edit others posts not just their own
			'create_posts'      => false, // Allows user to create new posts
			'manage_categories' => false, // Allows user to manage post categories
			'publish_posts'     => false, // Allows the user to publish, otherwise posts stays in draft mode
		)
	);

	// gets the role from WP
	$role = get_role( 'zerobs_quotemgr' );

	// caps
	$role->add_cap( 'read' );
	$role->remove_cap( 'edit_posts' );
	$role->add_cap( 'upload_files' ); // added 21/5/18 to ensure can upload media
	$role->add_cap( 'admin_zerobs_usr' ); #} For all zerobs users :)
	$role->add_cap( 'manage_categories' );
	$role->add_cap( 'zbs_dash' ); # WH added 1.2 - has rights to view ZBS Dash

	// CRM object view capabilities
	$role->add_cap( 'admin_zerobs_view_customers' );
	$role->add_cap( 'admin_zerobs_view_quotes' );

	// CRM object edit capabilities
	$role->add_cap( 'admin_zerobs_customers' );
	$role->add_cap( 'admin_zerobs_quotes' );

	// needed for notifications
	$role->add_cap( 'admin_zerobs_notifications' );

	// logs
	$role->add_cap( 'admin_zerobs_logs_addedit' );

	// paranoia
	unset( $role );

	// CRM Invoice Manager
	add_role(
		'zerobs_invoicemgr',
		__( 'Jetpack CRM Invoice Manager', 'zero-bs-crm' ),
		array(
			'read'              => true,  // true allows this capability
			'edit_posts'        => false, // Allows user to edit their own posts
			'edit_pages'        => false, // Allows user to edit pages
			'edit_others_posts' => false, // Allows user to edit others posts not just their own
			'create_posts'      => false, // Allows user to create new posts
			'manage_categories' => false, // Allows user to manage post categories
			'publish_posts'     => false, // Allows the user to publish, otherwise posts stays in draft mode
		)
	);

	// gets the role from WP
	$role = get_role( 'zerobs_invoicemgr' );

	// caps
	$role->add_cap( 'read' );
	$role->remove_cap( 'edit_posts' );
	$role->add_cap( 'upload_files' ); // added 21/5/18 to ensure can upload media
	$role->add_cap( 'admin_zerobs_usr' ); #} For all zerobs users :)
	$role->add_cap( 'manage_categories' );
	$role->add_cap( 'zbs_dash' ); # WH added 1.2 - has rights to view ZBS Dash

	// CRM object view capabilities
	$role->add_cap( 'admin_zerobs_view_customers' );
	$role->add_cap( 'admin_zerobs_view_invoices' );
	$role->add_cap( 'admin_zerobs_view_transactions' );

	// CRM object edit capabilities
	$role->add_cap( 'admin_zerobs_customers' );
	$role->add_cap( 'admin_zerobs_invoices' );
	$role->add_cap( 'admin_zerobs_transactions' );

	// needed for notifications
	$role->add_cap( 'admin_zerobs_notifications' );

	// logs
	$role->add_cap( 'admin_zerobs_logs_addedit' );

	// paranoia
	unset( $role );

	// CRM Transaction Manager
	add_role(
		'zerobs_transactionmgr',
		__( 'Jetpack CRM Transaction Manager', 'zero-bs-crm' ),
		array(
			'read'              => false, // true allows this capability
			'edit_posts'        => false, // Allows user to edit their own posts
			'edit_pages'        => false, // Allows user to edit pages
			'edit_others_posts' => false, // Allows user to edit others posts not just their own
			'create_posts'      => false, // Allows user to create new posts
			'manage_categories' => false, // Allows user to manage post categories
			'publish_posts'     => false, // Allows the user to publish, otherwise posts stays in draft mode
		)
	);

	// gets the role from WP
	$role = get_role( 'zerobs_transactionmgr' );

	// caps
	$role->add_cap( 'read' );
	$role->remove_cap( 'edit_posts' );
	$role->add_cap( 'upload_files' ); // added 21/5/18 to ensure can upload media
	$role->add_cap( 'admin_zerobs_usr' ); #} For all zerobs users :)
	$role->add_cap( 'manage_categories' );
	$role->add_cap( 'zbs_dash' ); # WH added 1.2 - has rights to view ZBS Dash

	// CRM object view capabilities
	$role->add_cap( 'admin_zerobs_view_customers' );
	$role->add_cap( 'admin_zerobs_view_transactions' );

	// CRM object edit capabilities
	$role->add_cap( 'admin_zerobs_customers' );
	$role->add_cap( 'admin_zerobs_transactions' );

	// needed for notifications
	$role->add_cap( 'admin_zerobs_notifications' );

	// logs
	$role->add_cap( 'admin_zerobs_logs_addedit' );

	// paranoia
	unset( $role );

	// CRM Customer
	add_role(
		'zerobs_customer',
		__( 'Jetpack CRM Contact', 'zero-bs-crm' ),
		array(
			'read'              => true,  // true allows this capability
			'edit_posts'        => false, // Allows user to edit their own posts
			'edit_pages'        => false, // Allows user to edit pages
			'edit_others_posts' => false, // Allows user to edit others posts not just their own
			'create_posts'      => false, // Allows user to create new posts
			'manage_categories' => false, // Allows user to manage post categories
			'publish_posts'     => false, // Allows the user to publish, otherwise posts stays in draft mode
		)
	);

	// paranoia
	unset( $role );

	// CRM Mail Manager - Manages campaigns, customers / companies
	add_role(
		'zerobs_mailmgr',
		__( 'Jetpack CRM Mail Manager', 'zero-bs-crm' ),
		array(
			'read'              => false, // true allows this capability
			'edit_posts'        => false, // Allows user to edit their own posts
			'edit_pages'        => false, // Allows user to edit pages
			'edit_others_posts' => false, // Allows user to edit others posts not just their own
			'create_posts'      => false, // Allows user to create new posts
			'manage_categories' => false, // Allows user to manage post categories
			'publish_posts'     => false, // Allows the user to publish, otherwise posts stays in draft mode
		)
	);

	// gets the role from WP
	$role = get_role( 'zerobs_mailmgr' );

	// caps
	$role->add_cap( 'read' );
	$role->remove_cap( 'edit_posts' );
	$role->add_cap( 'upload_files' ); // added 21/5/18 to ensure can upload media
	$role->add_cap( 'admin_zerobs_usr' ); #} For all zerobs users :)
	$role->add_cap( 'admin_zerobs_mailcampaigns' );
	$role->add_cap( 'manage_categories' );
	$role->add_cap( 'zbs_dash' ); # WH added 1.2 - has rights to view ZBS Dash

	// CRM object view capabilities
	$role->add_cap( 'admin_zerobs_view_customers' );
	$role->add_cap( 'admin_zerobs_view_quotes' );
	$role->add_cap( 'admin_zerobs_view_invoices' );
	$role->add_cap( 'admin_zerobs_view_events' );
	$role->add_cap( 'admin_zerobs_view_transactions' );

	// CRM object edit capabilities
	$role->add_cap( 'admin_zerobs_customers' );
	$role->add_cap( 'admin_zerobs_customers_tags' );
	$role->add_cap( 'admin_zerobs_events' );

	// needed for notifications
	$role->add_cap( 'admin_zerobs_notifications' );

	// emails
	$role->add_cap( 'admin_zerobs_sendemails_contacts' );

	unset( $role );
}

/*
======================================================
	/ Add + Remove Roles
	====================================================== */

/*
======================================================
	Role Helpers
	====================================================== */

	// note this returns true if is any ZBS role, INCLUDING zbs customer
	// if need just 'backend' user, use zeroBSCRM_permsIsZBSBackendUser
function zeroBSCRM_permsIsZBSUser() {

	#} Set a global var for this load, (sometimes multi-called)
	global $zeroBSCRM_isZBSUser;

	if ( isset( $zeroBSCRM_isZBSUser ) ) {
		return $zeroBSCRM_isZBSUser;
	}

	#} ... else
	$zeroBSCRM_isZBSUser = false;
	$cu                  = wp_get_current_user();
	if ( $cu->has_cap( 'admin_zerobs_usr' ) ) {
		$zeroBSCRM_isZBSUser = true;
	}
	if ( $cu->has_cap( 'zerobs_customer' ) ) {
		$zeroBSCRM_isZBSUser = true;
	}

	return $zeroBSCRM_isZBSUser;
}
	// note this returns true if is any wp-admin based zbs user
	// if want zbs customer roles too, use zeroBSCRM_permsIsZBSUser
function zeroBSCRM_permsIsZBSBackendUser() {

	#} Set a global var for this load, (sometimes multi-called)
	global $zeroBSCRM_isZBSBackendUser;

	if ( isset( $zeroBSCRM_isZBSBackendUser ) ) {
		return $zeroBSCRM_isZBSBackendUser;
	}

	#} ... else
	$zeroBSCRM_isZBSBackendUser = false;
	$cu                         = wp_get_current_user();
	if ( $cu->has_cap( 'admin_zerobs_usr' ) ) {
		$zeroBSCRM_isZBSBackendUser = true;
	}

	return $zeroBSCRM_isZBSBackendUser;
}

	/*
	* Checks whether current user (or specified WP ID) is backend user, or wp admin
	*
	* @param $wordpress_users_id - bool|int; if passed, will check this WordPress user ID rather than current user
	*/
function zeroBSCRM_permsIsZBSUserOrAdmin( $wordpress_user_id = false ) {

	// param passed?
	if ( $wordpress_user_id == false ) {

		// if using current WordPress user:

		// Maintain a global var for this load, (sometimes called multiple times)
		// (Only for current user checks)
		global $zeroBSCRM_isZBSBackendUser;

		// check if already checked
		if ( isset( $zeroBSCRM_isZBSBackendUser ) ) {
			return $zeroBSCRM_isZBSBackendUser;
		}

		// else check:
		$zeroBSCRM_isZBSBackendUser = false;
		$user                       = wp_get_current_user();

	} else {

		// using passed user id

		$user = get_userdata( $wordpress_user_id );

	}

	// user isn't logged in, or the passed user ID no longer exists or is an invalid value
	if ( ! $user ) {
		return false;
	}

	// crm user check
	if ( $user->has_cap( 'admin_zerobs_usr' ) ) {
		$zeroBSCRM_isZBSBackendUser = true;
		return true;
	}

	// admin check
	if ( $user->has_cap( 'manage_options' ) ) {
		return true;
	}

	return false;
}

function zeroBSCRM_isZBSAdmin() {

	$cu = wp_get_current_user();
	// https://wordpress.stackexchange.com/questions/5047/how-to-check-if-a-user-is-in-a-specific-role
	if ( in_array( 'zerobs_admin', (array) $cu->roles ) ) {
		return true;
	}

	return false;
}

function zeroBSCRM_isWPAdmin() {

	$cu = wp_get_current_user();

	#} adm
	if ( $cu->has_cap( 'manage_options' ) ) {
		return true;
	}

	return false;
}

/**
 * Whether the current user may change who an object is assigned to.
 *
 * That is an administrator or CRM administrator, or anyone when the "Assign Ownership" setting
 * is on. With Contact Assignment off nothing is assigned, so a contact manager may as before.
 *
 * @return bool
 */
function jpcrm_current_user_can_change_owner() {
	global $zbs;

	if ( zeroBSCRM_isZBSAdminOrAdmin() ) {
		return true;
	}

	if ( 1 === (int) $zbs->settings->get( 'usercangiveownership' ) ) {
		return true;
	}

	return current_user_can( 'admin_zerobs_customers' ) && 0 === (int) $zbs->settings->get( 'perusercustomers' ); // phpcs:ignore WordPress.WP.Capabilities.Unknown -- capability defined in this file.
}

/**
 * An owner ID as the ownership rule sees it: the user, or 0 when nobody (or nobody any more) owns it.
 *
 * An owner who has since been deleted can no longer act on the record, and a site that has lost the one
 * other user it had should not find the rest of its team locked out of what that user held, so such a
 * record counts as unowned. The same goes for -1 and 0.
 *
 * @param mixed $owner The stored owner.
 * @return int WordPress user ID, or 0.
 */
function jpcrm_existing_owner_or_none( $owner ) {
	$owner = (int) $owner;

	if ( $owner < 1 || ! get_userdata( $owner ) ) {
		return 0;
	}

	return $owner;
}

/**
 * The owner of the contact (or, failing that, the company) a record is linked to.
 *
 * @param int $obj_type_id Object type ID of the record (a quote, invoice, transaction or task).
 * @param int $obj_id      Object ID.
 * @return int|null The linked record's owner (0 where nobody owns it), or null where the record is not linked to a contact or company.
 */
function jpcrm_get_linked_owner_for_object( $obj_type_id, $obj_id ) {
	global $zbs;

	foreach ( array( ZBS_TYPE_CONTACT, ZBS_TYPE_COMPANY ) as $linked_type_id ) {
		$linked = $zbs->DAL->getObjsLinkedToObj( // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			array(
				'objtypefrom' => (int) $obj_type_id,
				'objtypeto'   => $linked_type_id,
				'objfromid'   => (int) $obj_id,
				'count'       => false,
			)
		);
		if ( is_array( $linked ) && ! empty( $linked[0]['id'] ) ) {
			return jpcrm_get_ownership_owner_for_object( $linked_type_id, (int) $linked[0]['id'] );
		}
	}

	return null;
}

/**
 * The user an object's ownership rule is decided by: 0 if it has none.
 *
 * For a contact, its owner. For a quote, invoice or transaction, the owner of the contact it is for
 * (or of its company, if it is for a company), as the edit page has always done; when it has
 * neither, its own owner. For anything else (a company, a task, ...), its own owner.
 *
 * @param int $obj_type_id Object type ID.
 * @param int $obj_id      Object ID.
 * @return int The owner's WordPress user ID, or 0 where nobody owns it (-1 and 0 alike).
 */
function jpcrm_get_ownership_owner_for_object( $obj_type_id, $obj_id ) {
	global $zbs;

	$obj_type_id = (int) $obj_type_id;
	$obj_id      = (int) $obj_id;

	if ( $obj_id < 1 ) {
		return 0;
	}

	if ( ZBS_TYPE_CONTACT === $obj_type_id ) {
		return jpcrm_existing_owner_or_none( $zbs->DAL->contacts->getContactOwner( $obj_id ) ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
	}

	if ( in_array( $obj_type_id, array( ZBS_TYPE_QUOTE, ZBS_TYPE_INVOICE, ZBS_TYPE_TRANSACTION ), true ) ) {

		$linked_owner = jpcrm_get_linked_owner_for_object( $obj_type_id, $obj_id );
		if ( null !== $linked_owner ) {
			return $linked_owner;
		}
	}

	return jpcrm_existing_owner_or_none(
		$zbs->DAL->getObjectOwner( // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			array(
				'objID'     => $obj_id,
				'objTypeID' => $obj_type_id,
			)
		)
	);
}

/**
 * Whether the current user may change, delete or otherwise act on an existing object.
 *
 * The one rule for Contact Assignment (the `perusercustomers` setting), used by the edit pages, the
 * delete page and every request that changes an object, so they cannot disagree:
 *
 * - With Contact Assignment off, nothing is owned, and anyone with access to the type may.
 * - An administrator or CRM administrator may act on anything.
 * - Anyone else may act on an object nobody owns, or that they own, or, when the "Assign Ownership"
 *   setting is on, on any (any contact manager may then assign it to themselves).
 * - Reading is never restricted: everyone with access to the type sees every record.
 *
 * Whose owner counts for a quote, invoice or transaction is the contact's: see
 * `jpcrm_get_ownership_owner_for_object()`. A task may be changed by whoever it is assigned to or by
 * the owner of the contact (or company) it is for.
 *
 * @param int $obj_type_id Object type ID.
 * @param int $obj_id      Object ID, or a value below 1 for one that does not exist yet.
 * @return bool
 */
function jpcrm_current_user_can_modify_object( $obj_type_id, $obj_id ) {
	global $zbs;

	if ( (int) $obj_id < 1 ) {
		return true;
	}

	if ( ! (int) $zbs->settings->get( 'perusercustomers' ) ) {
		return true;
	}

	if ( jpcrm_current_user_can_change_owner() ) {
		return true;
	}

	$owner = jpcrm_get_ownership_owner_for_object( $obj_type_id, $obj_id );

	if ( $owner < 1 || get_current_user_id() === $owner ) {
		return true;
	}

	// A task is the work of whoever it is assigned to, and also part of the contact it is for: the
	// contact's owner is in charge of its linked tasks too, so they may change it as well.
	if ( ZBS_TYPE_TASK === (int) $obj_type_id ) {
		$linked_owner = jpcrm_get_linked_owner_for_object( ZBS_TYPE_TASK, $obj_id );
		if ( null !== $linked_owner ) {
			return $linked_owner < 1 || get_current_user_id() === $linked_owner;
		}
	}

	return false;
}

/**
 * Whether the current user may change or remove a log, by the rule for the object it is on.
 *
 * @see jpcrm_current_user_can_modify_object()
 *
 * @param int $log_id Log ID.
 * @return bool True too where there is no such log, as there is nothing to protect.
 */
function jpcrm_current_user_can_modify_log( $log_id ) {
	global $zbs;

	$log = $zbs->DAL->logs->getLog( array( 'id' => (int) $log_id ) ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase

	if ( ! is_array( $log ) || empty( $log['objtype'] ) || empty( $log['objid'] ) ) {
		return true;
	}

	return jpcrm_current_user_can_modify_object( (int) $log['objtype'], (int) $log['objid'] );
}

function zeroBSCRM_isZBSAdminOrAdmin() {

	$cu = wp_get_current_user();
	// https://wordpress.stackexchange.com/questions/5047/how-to-check-if-a-user-is-in-a-specific-role
	if ( in_array( 'zerobs_admin', (array) $cu->roles ) ) {
		return true;
	}

	#} or adm
	if ( $cu->has_cap( 'manage_options' ) ) {
		return true;
	}

	return false;
}

function zeroBSCRM_wooCommerceRemoveBlock() {
	#} Add Filter for WooCommerce
	$cu = wp_get_current_user();
	if ( $cu->has_cap( 'admin_zerobs_usr' ) ) {
		add_filter( 'woocommerce_prevent_admin_access', '__return_false' );
	}
}

function zeroBSCRM_getWordPressRoles() {

	global $wp_roles;

	$all_roles = $wp_roles->roles;

	return $all_roles;
}

/**
 * Whether a role may be given to the WordPress users CRM creates for client portal access.
 *
 * The "extra role" setting lets a site add a role those users need for another plugin,
 * such as a membership role. Anything that grants staff access is refused: CRM's own
 * roles, administrator, and any role that can manage the site, its users, plugins or
 * themes, or edit other people's content.
 *
 * @param string $role_key Role slug.
 * @return bool
 */
function jpcrm_portal_extra_role_is_allowed( $role_key ) {
	if ( ! is_string( $role_key ) || $role_key === '' ) {
		return false;
	}

	if ( $role_key === 'administrator' || str_starts_with( $role_key, 'zerobs_' ) ) {
		return false;
	}

	$role = get_role( $role_key );
	if ( ! $role ) {
		return false;
	}

	$staff_capability = '/^(?:admin_zerobs_|manage_|edit_others_|delete_others_|publish_|promote_|install_|activate_|update_|unfiltered_|edit_(?:users|plugins|themes|files|theme_options|dashboard)$|(?:create|delete|list|remove)_users$|delete_(?:plugins|themes)$|switch_themes$|customize$|import$|export$|moderate_comments$)/';

	foreach ( (array) $role->capabilities as $capability => $granted ) {
		if ( $granted && preg_match( $staff_capability, $capability ) ) {
			return false;
		}
	}

	return true;
}

	// return current user capabilities
function zeroBSCRM_getCurrentUserCaps() {

	$data = get_userdata( get_current_user_id() );

	if ( is_object( $data ) ) {
		return array_keys( $data->allcaps );
	}

	return array();
}

/**
 * Determine if the current user is allowed to manage contacts.
 *
 * @param int $obj_type_id Object type ID.
 *
 * @return bool
 */
function zeroBSCRM_permsObjType( $obj_type_id = -1 ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid

	switch ( $obj_type_id ) {
		case ZBS_TYPE_CONTACT:
		case ZBS_TYPE_COMPANY:
		case ZBS_TYPE_SEGMENT:
			return zeroBSCRM_permsCustomers();

		case ZBS_TYPE_QUOTE:
		case ZBS_TYPE_QUOTETEMPLATE:
			return zeroBSCRM_permsQuotes();

		case ZBS_TYPE_INVOICE:
			return zeroBSCRM_permsInvoices();

		case ZBS_TYPE_TRANSACTION:
			return zeroBSCRM_permsTransactions();

		case ZBS_TYPE_FORM:
			return zeroBSCRM_permsForms();

		case ZBS_TYPE_TASK:
			return zeroBSCRM_perms_tasks();

	}

	return false;
}

/**
 * Determine if the current user is allowed to view a given list view type.
 *
 * The list view type is supplied by the client, so every type we serve needs an
 * explicit view capability here. The capabilities are kept in step with what the
 * matching admin page registers in ZeroBSCRM.Core.Menus.WP.php, which is the
 * source of truth for who can reach each list.
 *
 * Types we do not serve ourselves are handled by extensions, which hook
 * `zerobs_ajax_list_view_{$list_type}` in the list view handler. Those reach the
 * extension if a CRM backend user asked for them, and the extension is
 * responsible for the capability check for the list views it serves, either in
 * its hook callback or through the `jpcrm_perms_view_list_type` filter below.
 * Anything with no listener is denied, as is anything asked for by someone with
 * no CRM access at all.
 *
 * @since 6.8.3
 *
 * @param string $list_type List view type, as used by zeroBSCRM_list (e.g. 'customer', 'event').
 *
 * @return bool
 */
function jpcrm_perms_view_list_type( $list_type ) {

	switch ( $list_type ) {

		case 'customer':
		case 'company':
		case 'segment':
			$allowed = zeroBSCRM_permsViewCustomers();
			break;

		case 'quote':
			$allowed = zeroBSCRM_permsViewQuotes();
			break;

		case 'quotetemplate':
			// The Quote Templates page asks for the quote edit capability, so its list does too.
			$allowed = zeroBSCRM_permsQuotes();
			break;

		case 'invoice':
			$allowed = zeroBSCRM_permsViewInvoices();
			break;

		case 'transaction':
			$allowed = zeroBSCRM_permsViewTransactions();
			break;

		case 'event':
			$allowed = jpcrm_perms_view_tasks();
			break;

		case 'form':
			$allowed = zeroBSCRM_permsForms();
			break;

		default:
			// Not one of ours. Only let it through if an extension is listening for
			// it, and then only for a user with CRM access.
			$allowed = ! empty( $list_type )
				&& has_action( 'zerobs_ajax_list_view_' . $list_type )
				&& zeroBSCRM_permsIsZBSBackendUser();
			break;

	}

	/**
	 * Filters whether the current user may view a given list view type.
	 *
	 * Fires for every list type, ours and those supplied by extensions, so a site
	 * can widen or narrow access to any list view. An extension registering
	 * `zerobs_ajax_list_view_{$list_type}` is responsible for the capability check
	 * for that list view, and can apply it here instead of in its hook callback.
	 * Note that an extension type only reaches this filter as `true` for a user
	 * who already has CRM backend access.
	 *
	 * @since 6.8.3
	 *
	 * @param bool   $allowed   Whether the user may view this list type.
	 * @param string $list_type The list view type requested.
	 */
	return (bool) apply_filters( 'jpcrm_perms_view_list_type', $allowed, $list_type );
}

/**
 * Determine if a user is allowed to manage contacts.
 *
 * @since 6.1.0
 *
 * @param WP_User $user The WP User to check permission access for.
 * @param int     $contact_id (Optional) The ID of the CRM contact.
 * @return bool Returns a bool representing a user permission state.
 */
function jpcrm_can_user_manage_contacts( WP_User $user, $contact_id = null ) {
	/**
	 * Allow third party plugins to modify the permission conditions for contacts.
	 *
	 * @since 6.1.0
	 *
	 * @param boolean  $allowed A boolean that represents the permission state.
	 * @param WP_User  $user The WP User to check permission access for.
	 * @param int|null $contact_id (Optional) The ID of the CRM contact.
	 */
	return (bool) apply_filters(
		'jpcrm_can_user_manage_contacts',
		$user->has_cap( 'admin_zerobs_customers' ),
		$user,
		$contact_id
	);
}

/**
 * Determine if current user can manage settings.
 *
 * @return bool
 */
function jpcrm_perms_manage_options() {
	$cu = wp_get_current_user();
	return $cu->has_cap( 'admin_zerobs_manage_options' );
}

/**
 * Determine if the current user is allowed to manage contacts.
 *
 * @deprecated 6.1.0 Use jpcrm_can_user_manage_contacts()
 *
 * @return bool
 *
 * @phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
 */
function zeroBSCRM_permsCustomers() {
	$current_user = wp_get_current_user();

	if ( ! $current_user instanceof WP_User ) {
		return false;
	}

	return jpcrm_can_user_manage_contacts( $current_user ) === true;
}

function zeroBSCRM_permsSendEmailContacts() {

	$cu = wp_get_current_user();
	if ( $cu->has_cap( 'admin_zerobs_sendemails_contacts' ) ) {
		return true;
	}
	return false;
}

function zeroBSCRM_permsViewCustomers() {

	$cu = wp_get_current_user();
	if ( $cu->has_cap( 'admin_zerobs_view_customers' ) ) {
		return true;
	}
	return false;
}
function zeroBSCRM_permsCustomersTags() {

	$cu = wp_get_current_user();
	if ( $cu->has_cap( 'admin_zerobs_customers_tags' ) ) {
		return true;
	}
	return false;
}
function zeroBSCRM_permsQuotes() {

	$cu = wp_get_current_user();
	if ( $cu->has_cap( 'admin_zerobs_quotes' ) ) {
		return true;
	}
	return false;
}
function zeroBSCRM_permsViewQuotes() {

	$cu = wp_get_current_user();
	if ( $cu->has_cap( 'admin_zerobs_view_quotes' ) ) {
		return true;
	}
	return false;
}
function zeroBSCRM_permsInvoices() {

	$cu = wp_get_current_user();
	if ( $cu->has_cap( 'admin_zerobs_invoices' ) ) {
		return true;
	}
	return false;
}
function zeroBSCRM_permsViewInvoices() {

	$cu = wp_get_current_user();
	if ( $cu->has_cap( 'admin_zerobs_view_invoices' ) ) {
		return true;
	}
	return false;
}
function zeroBSCRM_permsTransactions() {

	$cu = wp_get_current_user();
	if ( $cu->has_cap( 'admin_zerobs_transactions' ) ) {
		return true;
	}
	return false;
}
function zeroBSCRM_permsViewTransactions() {

	$cu = wp_get_current_user();
	if ( $cu->has_cap( 'admin_zerobs_view_transactions' ) ) {
		return true;
	}
	return false;
}
function zeroBSCRM_permsMailCampaigns() {

	$cu = wp_get_current_user();
	if ( $cu->has_cap( 'admin_zerobs_mailcampaigns' ) ) {
		return true;
	}
	return false;
}
function zeroBSCRM_permsForms() {

	$cu = wp_get_current_user();
	if ( $cu->has_cap( 'admin_zerobs_forms' ) ) {
		return true;
	}
	return false;
}

/**
 * Determine if the current user is allowed to edit tasks (events).
 *
 * This is the edit capability. For the task list views, use
 * jpcrm_perms_view_tasks() below, which matches what the pages register.
 *
 * @return bool
 */
function zeroBSCRM_perms_tasks() {

	$cu = wp_get_current_user();
	if ( $cu->has_cap( 'admin_zerobs_events' ) ) {
		return true;
	}
	return false;
}

/**
 * Determine if the current user is allowed to view tasks (events).
 *
 * This mirrors the capability used by the Task Scheduler and Task List admin
 * pages, which is separate from the task edit capability.
 *
 * @since 6.8.3
 *
 * @return bool
 */
function jpcrm_perms_view_tasks() {

	$cu = wp_get_current_user();
	return $cu->has_cap( 'admin_zerobs_view_events' );
}

function zeroBSCRM_permsNotify() {

	$cu = wp_get_current_user();
	if ( $cu->has_cap( 'admin_zerobs_notifications' ) ) {
		return true;
	}
	return false;
}
	// NEEDS it's own cap when we get granular.
function zeroBSCRM_permsExport() {

	$cu = wp_get_current_user();
	if ( $cu->has_cap( 'admin_zerobs_customers' ) ) {
		return true;
	}
	return false;
}

	// LOGS

		// can add/edit logs
function zeroBSCRM_permsLogsAddEdit() {

	$cu = wp_get_current_user();
	if ( $cu->has_cap( 'admin_zerobs_logs_addedit' ) ) {
		return true;
	}
	return false;
}

		// can delete logs
function zeroBSCRM_permsLogsDelete() {

	$cu = wp_get_current_user();
	if ( $cu->has_cap( 'admin_zerobs_logs_delete' ) ) {
		return true;
	}
	return false;
}

function zeroBSCRM_permsClient() {
	// using Client to not confuse with Customer and Customer Manager

	$cu = wp_get_current_user();
	if ( $cu->has_cap( 'zerobs_customer' ) ) {
		return true;
	}
	return false;
}

/**
 * Whether a contact may change one of their own contact fields from the front end
 * (Client Portal "Your details", WooCommerce My Account).
 *
 * Follows the same settings the front-end forms use to decide what to show:
 * - the client portal's hidden and read-only fields (portal_hidefields, which
 *   replaces the built-in front-end hide list, and portal_readonlyfields), each of
 *   which may name a field or a whole address group;
 * - fields hidden for contacts everywhere (fieldhides).
 *
 * @param string $field_key Contact field key, as in $zbsCustomerFields.
 * @return bool
 */
function jpcrm_contact_field_is_self_editable( $field_key ) {
	global $zbs, $zbsCustomerFields; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase

	if ( ! isset( $zbsCustomerFields[ $field_key ] ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase
		return false;
	}

	$hidden_setting = $zbs->settings->get( 'portal_hidefields' );
	if ( $hidden_setting === null || $hidden_setting === false ) {
		$hidden = $zbs->DAL->fields_to_hide_on_frontend( ZBS_TYPE_CONTACT ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
	} else {
		$hidden = $hidden_setting !== '' ? explode( ',', $hidden_setting ) : array();
	}

	$read_only_setting = $zbs->settings->get( 'portal_readonlyfields' );
	$read_only         = ! empty( $read_only_setting ) ? explode( ',', $read_only_setting ) : array();

	$field_hides = $zbs->settings->get( 'fieldhides' );
	if ( isset( $field_hides['customer'] ) && is_array( $field_hides['customer'] ) ) {
		$hidden = array_merge( $hidden, $field_hides['customer'] );
	}

	$blocked = array_merge( $hidden, $read_only );
	if ( in_array( $field_key, $blocked, true ) ) {
		return false;
	}

	$address_groups = array(
		'Main Address'   => 'jpcrm-main-address',
		'Second Address' => 'jpcrm-second-address',
	);
	$area           = $zbsCustomerFields[ $field_key ]['area'] ?? ''; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase
	if ( isset( $address_groups[ $area ] ) && in_array( $address_groups[ $area ], $blocked, true ) ) {
		return false;
	}

	return true;
}

function zeroBSCRM_permsWPEditPosts() {

	$cu = wp_get_current_user();
	if ( $cu->has_cap( 'edit_posts' ) ) {
		return true;
	}
	return false;
}

function zeroBS_getPossibleCustomerOwners() {
	return zeroBS_getPossibleOwners( array( 'zerobs_admin', 'zerobs_customermgr' ) ); }
function zeroBS_getPossibleCompanyOwners() {
	return zeroBS_getPossibleOwners( array( 'zerobs_admin', 'zerobs_customermgr' ) ); }
function zeroBS_getPossibleQuoteOwners() {
	return zeroBS_getPossibleOwners( array( 'zerobs_admin', 'zerobs_customermgr' ) ); }
function zeroBS_getPossibleInvoiceOwners() {
	return zeroBS_getPossibleOwners( array( 'zerobs_admin', 'zerobs_customermgr' ) ); }
function zeroBS_getPossibleTransactionOwners() {
	return zeroBS_getPossibleOwners( array( 'zerobs_admin', 'zerobs_customermgr' ) ); }
function zeroBS_getPossibleTaskOwners() {
	return zeroBS_getPossibleOwners( array( 'zerobs_admin', 'admin_zerobs_events' ) ); }

	// added this because Multi-site doesn't reliably
	// return on current_user_can('zerobs_customer')
	// https://wordpress.stackexchange.com/questions/5047/how-to-check-if-a-user-is-in-a-specific-role
function zeroBSCRM_isRole( $role = '' ) {

	$user = wp_get_current_user();
	if ( in_array( $role, (array) $user->roles ) ) {
		return true;
	}

	return false;
}

	/**
	 * Checks a user object (or current user if false passed)
	 * has roles in first array, and none of the roles in second array
	 **/
function jpcrm_role_check( $user_object = false, $has_roles = array(), $hasnt_roles = array(), $only_these_roles = array() ) {

	// load current user if not passed
	if ( ! $user_object ) {

		$user_object = wp_get_current_user();

	}

	// got object?
	if ( ! $user_object ) {

			return false;

	}

	// verify has_roles
	if ( count( $has_roles ) > 0 ) {

		foreach ( $has_roles as $role ) {

			if ( ! in_array( $role, $user_object->roles ) ) {

				return false;

			}
		}
	}

	// verify hasnt_roles
	if ( count( $hasnt_roles ) > 0 ) {

		foreach ( $hasnt_roles as $role ) {

			if ( in_array( $role, $user_object->roles ) ) {

				return false;

			}
		}
	}

	// verify only_roles
	if ( count( $only_these_roles ) > 0 ) {

			$role_match_count = 0;

		foreach ( $user_object->roles as $role ) {

			if ( ! in_array( $role, $only_these_roles ) ) {

				return false;

			} else {

					++$role_match_count;

			}
		}

		if ( $role_match_count != count( $only_these_roles ) ) {

				return false;

		}
	}

	return true;
}

function zeroBS_getPossibleOwners( $permsReq = '', $simplify = false ) {

	// https://codex.wordpress.org/Function_Reference/get_users
	/*
		possible args..
	$args = array(
		'blog_id'      => $GLOBALS['blog_id'],
		'role'         => '',
		'role__in'     => array('administrator','zerobs_admin','zerobs_customermgr','zerobs_quotemgr','zerobs_invoicemgr','zerobs_transactionmgr',''),
		'role__not_in' => array(),
		'meta_key'     => '',
		'meta_value'   => '',
		'meta_compare' => '',
		'meta_query'   => array(),
		'date_query'   => array(),
		'include'      => array(),
		'exclude'      => array(),
		'orderby'      => 'login',
		'order'        => 'ASC',
		'offset'       => '',
		'search'       => '',
		'number'       => '',
		'count_total'  => false,
		'fields'       => 'all',
		'who'          => '',
	);

	 */

	if ( empty( $permsReq ) || ! in_array( $permsReq, array( 'zerobs_admin', 'zerobs_customermgr', 'zerobs_quotemgr', 'zerobs_invoicemgr', 'zerobs_transactionmgr' ) ) ) {

		// all zbs users + admin
		$args = array( 'role__in' => array( 'administrator', 'zerobs_admin', 'zerobs_customermgr', 'zerobs_quotemgr', 'zerobs_invoicemgr', 'zerobs_transactionmgr' ) );

	} else {

		// specific roles :) (+- admin?)
		$args = array( 'role__in' => array( 'administrator', $permsReq ) );

	}

	$users = get_users( $args );

	// this is used by inline editing on list view, be careful if editing
	if ( $simplify ) {

		if ( is_array( $users ) ) {

			$ret = array();

			foreach ( $users as $u ) {

				$ret[] = array(

					'id'    => $u->ID,
					'name'  => $u->data->display_name,
					'email' => $u->data->user_email,

				);
			}

			$users = $ret;
		}
	}

	return $users;
}
/*
======================================================
	/ Role Helpers
	====================================================== */

/**
 * Checks whether a WP user has permissions to view an object
 *
 * @param \WP_User $wp_user - WP user object.
 * @param int      $obj_id - Object ID.
 * @param int      $obj_type_id - Object type ID.
 *
 * @return  bool indicating whether the WP user can view the current object
 */
function jpcrm_can_wp_user_view_object( $wp_user, $obj_id, $obj_type_id ) {

	// unsupported object type
	if ( ! in_array( $obj_type_id, array( ZBS_TYPE_QUOTE, ZBS_TYPE_INVOICE ), true ) ) {
		return false;
	}

	// Not logged in. wp_get_current_user() hands back a WP_User with ID 0 for an
	// anonymous visitor, which is a truthy object, so this has to test the ID.
	// It also has to run before the object retrieval below, which calls
	// $wp_user->has_cap() and would fatal on a non-user.
	if ( ! $wp_user || empty( $wp_user->ID ) ) {
		return false;
	}

	global $zbs;

	// retrieve object
	switch ( $obj_type_id ) {
		case ZBS_TYPE_QUOTE:
			$is_quote_admin = $wp_user->has_cap( 'admin_zerobs_quotes' );
			$obj_data       = zeroBS_getQuote( $obj_id );
			// Draft quote: no template yet (-1, or 0 for one saved with "Blank Template").
			if ( is_array( $obj_data ) && (int) $obj_data['template'] <= 0 && ! $is_quote_admin ) {
				return false;
			}
			$assigned_contact_id = $zbs->DAL->quotes->getQuoteContactID( $obj_id ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			break;
		case ZBS_TYPE_INVOICE:
			$is_invoice_admin = $wp_user->has_cap( 'admin_zerobs_invoices' );
			$obj_data         = zeroBS_getInvoice( $obj_id );
			// draft invoice
			if ( is_array( $obj_data ) && $obj_data['status'] === 'Draft' && ! $is_invoice_admin ) {
				return false;
			}
			$assigned_contact_id = $zbs->DAL->invoices->getInvoiceContactID( $obj_id ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			break;
	}

	// no such object!
	if ( ! $obj_data ) {
		return false;
	}

	// grant access if user has full permissions to view object type
	if (
	$obj_type_id == ZBS_TYPE_QUOTE && $is_quote_admin
	|| $obj_type_id == ZBS_TYPE_INVOICE && $is_invoice_admin
	) {
		return true;
	}

	// object is not assigned
	if ( ! $assigned_contact_id ) {
		return false;
	}

	// verify current user is assigned user
	$contact_id = jpcrm_portal_contact_id_for_user( $wp_user->ID );
	if ( $assigned_contact_id != $contact_id ) {
		return false;
	}

	// passed all checks, so go for liftoff
	return true;
}

/**
 * Pass-thru helper function to get current user for use with jpcrm_can_wp_user_view_object()
 * Particularly useful for client portal functions.
 *
 * @param   int $obj_id
 * @param   int $obj_type_id
 *
 * @return  bool indicating whether the current user can view the current object
 */
function jpcrm_can_current_wp_user_view_object( $obj_id, $obj_type_id ) {
	$current_wp_user = wp_get_current_user();
	return jpcrm_can_wp_user_view_object( $current_wp_user, $obj_id, $obj_type_id );
}

/**
 * Determines if client portal access is allowed via easy-access hashes.
 *
 * @param   int $obj_type_id
 *
 * @return  bool
 */
function jpcrm_can_access_portal_via_hash( $obj_type_id ) {

	// easy access is disabled
	if ( zeroBSCRM_getSetting( 'easyaccesslinks' ) != 1 ) {
		return false;
	}

	$security_request_name = jpcrm_get_easy_access_security_request_name_by_obj_type( $obj_type_id );

	// unsupported object type
	if ( ! $security_request_name ) {
		return false;
	}

	// fail if already blocked (this is a nefarious user or bot)
	if ( zeroBSCRM_security_blockRequest( $security_request_name ) ) {
		return false;
	}
	// access via hash is allowed
	return true;
}

/**
 * Whether an object is an unpublished draft that must not be reachable through
 * its easy-access hash link.
 *
 * A quote's published state is derived from its template: zeroBS_getQuote()
 * reports 'not yet published' unless the quote has a template ( > 0 ). Returning
 * a quote to Draft clears that, so a draft is a quote with no template. Invoices
 * carry an explicit 'Draft' status. Both should stop resolving through a
 * previously issued hash link.
 *
 * @param int $obj_id       Object ID.
 * @param int $obj_type_id  Object type ID.
 *
 * @return bool True if the object is a draft that should not be served by hash.
 */
function jpcrm_portal_hash_object_is_draft( $obj_id, $obj_type_id ) {

	switch ( $obj_type_id ) {
		case ZBS_TYPE_QUOTE:
			$quote = zeroBS_getQuote( $obj_id );
			return ! is_array( $quote ) || (int) ( $quote['template'] ?? -1 ) <= 0;
		case ZBS_TYPE_INVOICE:
			$invoice = zeroBS_getInvoice( $obj_id );
			return is_array( $invoice ) && isset( $invoice['status'] ) && $invoice['status'] === 'Draft';
	}

	return false;
}

/**
 * Returns security request name by object type.
 *
 * @param   int $obj_type_id
 *
 * @return  string|bool request name or false if no match
 */
function jpcrm_get_easy_access_security_request_name_by_obj_type( $obj_type_id ) {

	switch ( $obj_type_id ) {
		case ZBS_TYPE_INVOICE:
			$security_request_name = 'inveasy';
			break;
		case ZBS_TYPE_QUOTE:
			$security_request_name = 'quoeasy';
			break;
		default:
			$security_request_name = false;
	}

	return $security_request_name;
}

// show an error if bad permissions
function jpcrm_perms_error() {
	echo zeroBSCRM_UI2_messageHTML(
		'warning',
		__( 'Access Denied', 'zero-bs-crm' ),
		__( 'You do not have permission to access this page.', 'zero-bs-crm' ),
		'disabled warning sign',
		'bad_perms'
	);
	die( 0 );
}

/**
 * Verifies a given path is within allowed base paths.
 *
 * @param string       $path Path to check.
 * @param array|string $allowed_base_paths Paths to check.
 *
 * @return bool True if it's an allowed path, false if not.
 */
function jpcrm_is_allowed_path( $path, $allowed_base_paths ) {

	// Convert to array if not already one.
	if ( ! is_array( $allowed_base_paths ) ) {
		$allowed_base_paths = array( $allowed_base_paths );
	}

	$real_path = realpath( $path );

	// Invalid path.
	if ( ! $real_path ) {
		return false;
	}

	foreach ( $allowed_base_paths as $base_path ) {
		$real_base_path = realpath( $base_path );

		// If file belongs to a valid base_path, all is well.
		// This base path is sometimes a non-existent path, so we test for its existence as well.
		if ( $real_base_path && strpos( $real_path, $real_base_path ) === 0 ) {
			return true;
		}
	}

	// doesn't match an allowed base path
	return false;
}
