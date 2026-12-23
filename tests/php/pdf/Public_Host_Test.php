<?php
/**
 * Tests for which addresses a PDF may fetch images from.
 *
 * A quote or invoice PDF can include a remote image, and the server fetches it. Only
 * public addresses are allowed, so a staff user cannot point the server at an internal
 * service. The ranges that are not public include shared address space (where cloud
 * metadata services live) and the IPv6 forms that carry an IPv4 address.
 *
 * @package Automattic\Jetpack\CRM
 */

namespace Automattic\Jetpack\CRM\PDF\Tests;

use Automattic\Jetpack\CRM\Tests\JPCRM_Base_TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Test jpcrm_ip_is_public() and jpcrm_url_resolves_to_public_host().
 */
class Public_Host_Test extends JPCRM_Base_TestCase {

	/**
	 * Addresses that are not public.
	 *
	 * @return array[]
	 */
	public static function non_public_addresses(): array {
		return array(
			'private 10/8'                  => array( '10.0.0.1' ),
			'private 172.16/12'             => array( '172.16.5.4' ),
			'private 192.168/16'            => array( '192.168.1.1' ),
			'loopback'                      => array( '127.0.0.1' ),
			'link-local metadata'           => array( '169.254.169.254' ),
			'this network'                  => array( '0.0.0.0' ),
			'shared address space'          => array( '100.64.0.1' ),
			'alibaba metadata'              => array( '100.100.100.200' ),
			'shared address space, top'     => array( '100.127.255.254' ),
			'benchmark'                     => array( '198.18.0.1' ),
			'benchmark, top'                => array( '198.19.255.254' ),
			'protocol assignments'          => array( '192.0.0.170' ),
			'documentation'                 => array( '192.0.2.1' ),
			'multicast'                     => array( '224.0.0.1' ),
			'reserved'                      => array( '240.0.0.1' ),
			'broadcast'                     => array( '255.255.255.255' ),
			'ipv6 unspecified'              => array( '::' ),
			'ipv6 loopback'                 => array( '::1' ),
			'ipv6 unique local'             => array( 'fd00::1' ),
			'ipv6 link-local'               => array( 'fe80::1' ),
			'ipv6 multicast'                => array( 'ff02::1' ),
			'ipv6 documentation'            => array( '2001:db8::1' ),
			'ipv6 discard-only'             => array( '100::1' ),
			'ipv6 teredo'                   => array( '2001:0:4136:e378:8000:63bf:3fff:fdd2' ),
			'nat64 to metadata'             => array( '64:ff9b::a9fe:a9fe' ),
			'nat64 to private'              => array( '64:ff9b::a00:1' ),
			'nat64 to shared address space' => array( '64:ff9b::6464:64c8' ),
			'local-use nat64'               => array( '64:ff9b:1::1' ),
			'ipv4-mapped private'           => array( '::ffff:10.0.0.1' ),
			'ipv4-mapped loopback'          => array( '::ffff:127.0.0.1' ),
			'ipv4-mapped shared'            => array( '::ffff:100.100.100.200' ),
			'ipv4-compatible loopback'      => array( '::7f00:1' ),
			'6to4 of metadata'              => array( '2002:a9fe:a9fe::1' ),
			'6to4 of private'               => array( '2002:0a00:0001::1' ),
			'not an address'                => array( 'example' ),
			'empty'                         => array( '' ),
		);
	}

	/**
	 * @testdox An address that is not public is refused.
	 *
	 * @param string $ip The address.
	 */
	#[DataProvider( 'non_public_addresses' )]
	#[TestDox( 'An address that is not public is refused.' )]
	public function test_non_public_addresses_are_refused( $ip ) {
		$this->assertFalse( jpcrm_ip_is_public( $ip ), $ip . ' was treated as public.' );
	}

	/**
	 * Public addresses.
	 *
	 * @return array[]
	 */
	public static function public_addresses(): array {
		return array(
			'google dns'             => array( '8.8.8.8' ),
			'cloudflare'             => array( '1.1.1.1' ),
			'just outside 100.64/10' => array( '100.128.0.1' ),
			'just below 100.64/10'   => array( '100.63.255.254' ),
			'just outside 198.18/15' => array( '198.20.0.1' ),
			'just outside 172.16/12' => array( '172.32.0.1' ),
			'ipv6 public'            => array( '2606:4700:4700::1111' ),
			'nat64 to public'        => array( '64:ff9b::808:808' ),
			'ipv4-mapped public'     => array( '::ffff:8.8.8.8' ),
			'6to4 of public'         => array( '2002:0808:0808::1' ),
		);
	}

	/**
	 * @testdox A public address is allowed.
	 *
	 * @param string $ip The address.
	 */
	#[DataProvider( 'public_addresses' )]
	#[TestDox( 'A public address is allowed.' )]
	public function test_public_addresses_are_allowed( $ip ) {
		$this->assertTrue( jpcrm_ip_is_public( $ip ), $ip . ' was refused.' );
	}

	/**
	 * @testdox A URL with an address that is not public as its host is refused, and a public one allowed.
	 */
	#[TestDox( 'A URL with an address that is not public as its host is refused, and a public one allowed.' )]
	public function test_urls_by_literal_address() {
		foreach ( array(
			'http://100.100.100.200/latest/meta-data/x.png',
			'http://[64:ff9b::a9fe:a9fe]/x.png',
			'https://198.18.0.1/x.png',
			'http://[::ffff:10.0.0.1]/x.png',
			'http://169.254.169.254/x.png',
			'ftp://8.8.8.8/x.png',
		) as $url ) {
			$this->assertFalse( jpcrm_url_resolves_to_public_host( $url ), $url . ' was allowed.' );
		}

		foreach ( array( 'http://8.8.8.8/x.png', 'https://[2606:4700:4700::1111]/x.png' ) as $url ) {
			$this->assertTrue( jpcrm_url_resolves_to_public_host( $url ), $url . ' was refused.' );
		}
	}
}
