<?php
/**
 * Tests for the names invoice and quote PDFs are given on disk.
 *
 * A PDF is built in the CRM's working folder under the content URL, which only an
 * .htaccess file keeps private, and some servers ignore that. So the file's name must
 * not be guessable from the invoice or quote it holds. The name the PDF is known by to
 * the person who receives it is a separate thing.
 *
 * @package Automattic\Jetpack\CRM
 */

namespace Automattic\Jetpack\CRM\PDF\Tests;

use Automattic\Jetpack\CRM\Tests\JPCRM_Base_Integration_TestCase;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Test the on-disk names of generated PDFs.
 */
class PDF_Temp_File_Name_Test extends JPCRM_Base_Integration_TestCase {

	/**
	 * Sign in as an administrator.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	/**
	 * @testdox A PDF is not on disk under a name that can be worked out from the invoice or quote it holds.
	 */
	#[TestDox( 'A PDF is not on disk under a name that can be worked out from the invoice or quote it holds.' )]
	public function test_pdf_has_an_unguessable_name() {
		$work_dir = zeroBSCRM_privatisedDirCheckWorks();

		// The names the invoice and quote builders ask for.
		foreach ( array( sanitize_title( 'Invoice-12' ) . '.pdf', sanitize_title( 'Quote-7' ) . '.pdf' ) as $friendly_name ) {
			$path = jpcrm_generate_pdf( '<p>Customer details</p>', $friendly_name );

			$this->assertIsString( $path );
			$this->assertFileExists( $path );
			$this->assertFileDoesNotExist( trailingslashit( $work_dir['path'] ) . $friendly_name, 'The PDF is on disk under a name anyone could guess.' );
			$this->assertNotSame( $friendly_name, basename( $path ) );
			$this->assertSame( $friendly_name, jpcrm_pdf_display_name( $path ), 'The name the PDF is known by changed.' );

			wp_delete_file( $path );
		}
	}

	/**
	 * @testdox The same PDF made twice gets two different names.
	 */
	#[TestDox( 'The same PDF made twice gets two different names.' )]
	public function test_names_are_not_repeated() {
		$first  = jpcrm_generate_pdf( '<p>x</p>', 'invoice-12.pdf' );
		$second = jpcrm_generate_pdf( '<p>x</p>', 'invoice-12.pdf' );

		$this->assertNotSame( $first, $second );
		$this->assertSame( 'invoice-12.pdf', jpcrm_pdf_display_name( $first ) );
		$this->assertSame( 'invoice-12.pdf', jpcrm_pdf_display_name( $second ) );

		wp_delete_file( $first );
		wp_delete_file( $second );
	}

	/**
	 * @testdox The display name only loses the random prefix.
	 */
	#[TestDox( 'The display name only loses the random prefix.' )]
	public function test_display_name_only_strips_the_prefix() {
		$this->assertSame( 'invoice-12.pdf', jpcrm_pdf_display_name( '/x/y/AbCdEfGhIjKlMnOpQrSt-invoice-12.pdf' ) );
		$this->assertSame( 'invoice-12.pdf', jpcrm_pdf_display_name( 'invoice-12.pdf' ), 'A name without the prefix changed.' );
		$this->assertSame( 'statement-3.pdf', jpcrm_pdf_display_name( '/x/AbCdEfGhIjKlMnOpQrSt-statement-3.pdf' ) );
	}
}
