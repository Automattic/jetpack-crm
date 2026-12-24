<?php
/**
 * Fast CRM table resets for the test suite.
 *
 * @package automattic/jetpack-crm
 */

namespace Automattic\Jetpack\CRM\Tests;

/**
 * Resets the CRM tables between tests, skipping the ones nothing has written to.
 *
 * A full zeroBSCRM_database_reset() truncates about 30 tables. That is slow on InnoDB, even
 * for an empty table, and took most of the suite's run time when it ran in full
 * after every test. A test usually writes to a handful of them.
 */
class JPCRM_Test_Database {

	/**
	 * Tables that may have been written to since the last reset, as name => true.
	 * Null until the first reset, because installing the plugin adds rows too.
	 *
	 * @var array|null
	 */
	private static $written = null;

	/**
	 * Start watching queries. Call once, before the first test, so that the filter is
	 * part of the hooks WP_UnitTestCase restores after each test.
	 *
	 * @return void
	 */
	public static function watch() {
		add_filter( 'query', array( self::class, 'note_written_tables' ) );
	}

	/**
	 * Remember every CRM table named in a query that could add rows.
	 *
	 * This looks at queries rather than row counts because a rolled back insert leaves
	 * no rows, but still moves the auto-increment that tests expect to start from 1.
	 * It errs towards noting too much: a table reset needlessly only costs time.
	 *
	 * @param string $query The SQL about to run.
	 * @return string The same SQL.
	 */
	public static function note_written_tables( $query ) {
		global $ZBSCRM_t; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase

		if ( null !== self::$written && ! preg_match( '/^\s*(?:SELECT|SHOW|DESCRIBE|DELETE|TRUNCATE)\b/i', $query ) ) {
			foreach ( $ZBSCRM_t as $table ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase
				if ( false !== strpos( $query, $table ) ) {
					self::$written[ $table ] = true;
				}
			}
		}

		return $query;
	}

	/**
	 * Run zeroBSCRM_database_reset() on the tables that have been written to.
	 *
	 * @return void
	 */
	public static function reset() {
		global $ZBSCRM_t; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase

		// phpcs:disable WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase
		$all_tables = $ZBSCRM_t;
		if ( null !== self::$written ) {
			$ZBSCRM_t = array_intersect( $ZBSCRM_t, array_keys( self::$written ) );
		}

		try {
			zeroBSCRM_database_reset( false );
		} finally {
			$ZBSCRM_t = $all_tables;
		}
		// phpcs:enable WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase

		self::$written = array();
	}
}
