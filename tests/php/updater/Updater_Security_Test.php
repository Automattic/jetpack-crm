<?php
/**
 * Tests for how the plugin updater talks to the license/update API.
 *
 * The API's reply tells WordPress where to download extension and core packages
 * from, so the request must always verify the server's certificate, and a package
 * link is only used when it points at the vendor.
 *
 * @package Automattic\Jetpack\CRM
 */

namespace Automattic\Jetpack\CRM\Updater\Tests;

use Automattic\Jetpack\CRM\Tests\JPCRM_Base_Integration_TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Test the updater's TLS handling and package-link check.
 */
class Updater_Security_Test extends JPCRM_Base_Integration_TestCase {

	/**
	 * Build an updater pointed at the real API URL.
	 *
	 * @return \zeroBSCRM_Plugin_Updater
	 */
	private function make_updater() {
		global $zbs;
		return new \zeroBSCRM_Plugin_Updater( $zbs->urls['api'], $zbs->api_ver, 'zero-bs-crm' );
	}

	/**
	 * Call the updater's private link check.
	 *
	 * @param mixed $link The link to check.
	 * @return string|false
	 */
	private function trusted_link( $link ) {
		$method = new \ReflectionMethod( \zeroBSCRM_Plugin_Updater::class, 'get_trusted_download_link' );
		return $method->invoke( $this->make_updater(), $link );
	}

	/**
	 * @testdox Certificate checks stay on after earlier failed requests.
	 */
	#[TestDox( 'Certificate checks stay on after earlier failed requests.' )]
	public function test_tls_verification_is_never_switched_off() {
		global $zbs;

		// The state the old code needed before it turned verification off: earlier
		// attempts, and a recorded error (any WP_Error, including a bad certificate).
		$zbs->DAL->updateSetting( 'licensingcount', 3 );
		$zbs->DAL->updateSetting(
			'licensingerror',
			array(
				'time' => time(),
				'err'  => 'cURL error 60: SSL certificate problem',
			)
		);

		$verify_during_request = null;
		$capture               = function ( $pre, $args, $url ) use ( &$verify_during_request ) {
			$verify_during_request = apply_filters( 'https_ssl_verify', true, $url );
			return new \WP_Error( 'http_request_failed', 'cURL error 60: SSL certificate problem' );
		};
		add_filter( 'pre_http_request', $capture, 10, 3 );

		$this->make_updater()->api_request( 'ext_info', array() );

		remove_filter( 'pre_http_request', $capture, 10 );

		$this->assertTrue( $verify_during_request, 'Certificate verification was turned off for the request.' );
	}

	/**
	 * @return array[]
	 */
	public static function trusted_links(): array {
		return array(
			'vendor host'      => array( 'https://app.jetpackcrm.com/download/abc?key=1' ),
			'vendor root'      => array( 'https://jetpackcrm.com/files/x.zip' ),
			'vendor subdomain' => array( 'https://downloads.jetpackcrm.com/x.zip?k=1' ),
			'mixed case host'  => array( 'https://App.JetpackCRM.com/x.zip' ),
		);
	}

	/**
	 * @testdox A package link on the vendor's domain is used.
	 *
	 * @param string $link The link.
	 */
	#[DataProvider( 'trusted_links' )]
	#[TestDox( 'A package link on the vendor\'s domain is used.' )]
	public function test_vendor_links_are_kept( $link ) {
		$this->assertSame( $link, $this->trusted_link( $link ) );
	}

	/**
	 * @return array[]
	 */
	public static function untrusted_links(): array {
		return array(
			'other host'               => array( 'https://evil.example/x.zip' ),
			'plain http'               => array( 'http://app.jetpackcrm.com/x.zip' ),
			'vendor name as subdomain' => array( 'https://jetpackcrm.com.evil.example/x.zip' ),
			'vendor suffix only'       => array( 'https://notjetpackcrm.com/x.zip' ),
			'userinfo trick'           => array( 'https://app.jetpackcrm.com@evil.example/x.zip' ),
			'vendor name in the path'  => array( 'https://evil.example/app.jetpackcrm.com/x.zip' ),
			'vendor name in the query' => array( 'https://evil.example/x.zip?u=https://app.jetpackcrm.com/' ),
			'other scheme'             => array( 'ftp://app.jetpackcrm.com/x.zip' ),
			'no scheme'                => array( '//app.jetpackcrm.com/x.zip' ),
			'empty'                    => array( '' ),
			'the API\'s "no link"'     => array( 'false' ),
			'not a string'             => array( array( 'https://app.jetpackcrm.com/x.zip' ) ),
		);
	}

	/**
	 * @testdox A package link anywhere else is ignored.
	 *
	 * @param mixed $link The link.
	 */
	#[DataProvider( 'untrusted_links' )]
	#[TestDox( 'A package link anywhere else is ignored.' )]
	public function test_other_links_are_ignored( $link ) {
		$this->assertFalse( $this->trusted_link( $link ) );
	}

	/**
	 * @testdox The trusted hosts can be extended with a filter.
	 */
	#[TestDox( 'The trusted hosts can be extended with a filter.' )]
	public function test_trusted_hosts_filter() {
		$extend = function ( $hosts ) {
			$hosts[] = 'downloads.example.test';
			return $hosts;
		};
		add_filter( 'jpcrm_updater_trusted_download_hosts', $extend );

		$this->assertSame( 'https://downloads.example.test/x.zip', $this->trusted_link( 'https://downloads.example.test/x.zip' ) );

		remove_filter( 'jpcrm_updater_trusted_download_hosts', $extend );

		$this->assertFalse( $this->trusted_link( 'https://downloads.example.test/x.zip' ) );
	}
}
