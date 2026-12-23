<?php
/**
 * Tests for the message built for a Google Mail send.
 *
 * @package automattic/jetpack-crm
 */

namespace Automattic\Jetpack\CRM\FormatHelpers\Tests;

use Automattic\Jetpack\CRM\Tests\JPCRM_Base_TestCase;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * A message sent through a Google Mail connection carries the same attachments
 * the other delivery methods send, such as an invoice PDF.
 */
class Gmail_Raw_Message_Test extends JPCRM_Base_TestCase {

	/**
	 * Files created by a test.
	 *
	 * @var string[]
	 */
	private $files = array();

	/**
	 * Remove the files a test created.
	 */
	public function tear_down(): void {
		foreach ( $this->files as $file ) {
			if ( file_exists( $file ) ) {
				unlink( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
			}
		}
		$this->files = array();

		parent::tear_down();
	}

	/**
	 * Write a file to attach.
	 *
	 * @param string $contents The file contents.
	 * @param string $suffix   The file name ending.
	 */
	private function make_file( string $contents, string $suffix = '.pdf' ): string {
		$path = wp_tempnam() . $suffix;
		file_put_contents( $path, $contents ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		$this->files[] = $path;

		return $path;
	}

	/**
	 * Build a message with the given attachments.
	 *
	 * @param array|false $attachments The attachments.
	 * @return string|false
	 */
	private function build( $attachments ) {
		return jpcrm_mail_delivery_build_gmail_raw_message(
			array(
				'send_from'      => 'sales@example.test',
				'send_from_name' => 'Sales',
				'send_to'        => 'client@example.test',
				'send_to_name'   => 'Client',
				'subject'        => 'Your invoice',
				'msg_text'       => 'Plain version',
				'msg_html'       => '<p>HTML version</p>',
				'attachments'    => $attachments,
			)
		);
	}

	/**
	 * @testdox A message without attachments has a text and an HTML version, and nothing else.
	 */
	#[TestDox( 'A message without attachments has a text and an HTML version, and nothing else.' )]
	public function test_message_without_attachments() {
		foreach ( array( false, array() ) as $attachments ) {
			$message = $this->build( $attachments );

			$this->assertStringContainsString( "From: Sales <sales@example.test>\r\n", $message );
			$this->assertStringContainsString( "To: Client <client@example.test>\r\n", $message );
			$this->assertStringContainsString( 'Subject: =?utf-8?B?' . base64_encode( 'Your invoice' ) . '?=', $message ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
			$this->assertStringContainsString( 'Content-Type: multipart/alternative; boundary="', $message );
			$this->assertStringContainsString( "Content-Type: text/plain; charset=UTF-8\r\n\r\nPlain version", $message );
			$this->assertStringContainsString( "Content-Type: text/html; charset=UTF-8\r\n\r\n<p>HTML version</p>", $message );
			$this->assertStringNotContainsString( 'multipart/mixed', $message );
			$this->assertStringNotContainsString( 'Content-Disposition', $message );
		}
	}

	/**
	 * @testdox An attached file is in the message, under its own file name.
	 */
	#[TestDox( 'An attached file is in the message, under its own file name.' )]
	public function test_attachment_is_included() {
		$contents = str_repeat( 'Invoice contents. ', 40 );
		$path     = $this->make_file( $contents );

		$message = $this->build( array( $path ) );

		$this->assertStringContainsString( 'Content-Type: multipart/mixed; boundary="', $message );
		$this->assertStringContainsString( 'Content-Type: multipart/alternative; boundary="', $message );
		$this->assertStringContainsString( '<p>HTML version</p>', $message );
		$this->assertStringContainsString( 'Content-Type: application/pdf; name="' . basename( $path ) . '"', $message );
		$this->assertStringContainsString( 'Content-Disposition: attachment; filename="' . basename( $path ) . '"', $message );
		$this->assertSame( $contents, $this->attached_contents( $message, basename( $path ) ) );
	}

	/**
	 * @testdox A file passed with a name to show is attached under that name.
	 */
	#[TestDox( 'A file passed with a name to show is attached under that name.' )]
	public function test_attachment_with_a_given_name() {
		$first  = $this->make_file( 'first file' );
		$second = $this->make_file( 'second file', '.txt' );

		$message = $this->build(
			array(
				array( $first, 'invoice-42.pdf' ),
				$second,
			)
		);

		$this->assertStringContainsString( 'Content-Disposition: attachment; filename="invoice-42.pdf"', $message );
		$this->assertStringNotContainsString( basename( $first ), $message );
		$this->assertSame( 'first file', $this->attached_contents( $message, 'invoice-42.pdf' ) );

		$this->assertStringContainsString( 'Content-Type: text/plain; name="' . basename( $second ) . '"', $message );
		$this->assertSame( 'second file', $this->attached_contents( $message, basename( $second ) ) );
	}

	/**
	 * @testdox A message is not built when one of its attachments cannot be read.
	 */
	#[TestDox( 'A message is not built when one of its attachments cannot be read.' )]
	public function test_missing_attachment_fails_the_message() {
		$path = $this->make_file( 'present' );

		$this->assertFalse( $this->build( array( $path, $path . '-missing.pdf' ) ) );
		$this->assertFalse( $this->build( array( array( $path . '-missing.pdf', 'invoice.pdf' ) ) ) );
	}

	/**
	 * Read back the contents of the attachment with the given name.
	 *
	 * @param string $message The message.
	 * @param string $name    The attachment's file name.
	 */
	private function attached_contents( string $message, string $name ): string {
		$marker = 'Content-Disposition: attachment; filename="' . $name . "\"\r\nContent-Transfer-Encoding: base64\r\n\r\n";
		$start  = strpos( $message, $marker );
		$this->assertNotFalse( $start, 'The attachment is in the message.' );

		$start += strlen( $marker );
		$end    = strpos( $message, "\r\n--", $start );

		return (string) base64_decode( str_replace( "\r\n", '', substr( $message, $start, $end - $start ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
	}
}
