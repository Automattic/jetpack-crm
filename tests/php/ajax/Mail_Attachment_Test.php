<?php
/**
 * Tests for what the CRM will attach to an email.
 *
 * Objects keep a list of stored files, each with a path. A mailer attaches whatever
 * file it can read, so a path is only used when it is a real file inside the places
 * the CRM stores files.
 *
 * @package Automattic\Jetpack\CRM
 */

namespace Automattic\Jetpack\CRM\Tests;

use PHPUnit\Framework\Attributes\TestDox;

/**
 * The mail attachment check, and the test-invoice endpoint's use of it.
 */
class Mail_Attachment_Test extends JPCRM_Base_Integration_TestCase {

	/**
	 * Files created by a test, removed afterwards.
	 *
	 * @var string[]
	 */
	private $cleanup = array();

	/**
	 * Remove what the test created.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		foreach ( $this->cleanup as $path ) {
			if ( is_dir( $path ) ) {
				@rmdir( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
			} elseif ( file_exists( $path ) || is_link( $path ) ) {
				@unlink( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.unlink_unlink
			}
		}
		$this->cleanup = array();
		parent::tear_down();
	}

	/**
	 * Write a file and remember to remove it.
	 *
	 * @param string $path Absolute path.
	 * @return string The path.
	 */
	private function write_file( string $path ): string {
		if ( ! is_dir( dirname( $path ) ) ) {
			mkdir( dirname( $path ), 0777, true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir
			array_unshift( $this->cleanup, dirname( $path ) );
		}
		file_put_contents( $path, 'secret' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		array_unshift( $this->cleanup, $path );
		return $path;
	}

	/**
	 * The CRM's storage directory.
	 *
	 * @return string
	 */
	private function storage_dir(): string {
		$info = jpcrm_storage_dir_info();
		$this->assertIsArray( $info );
		return $info['path'];
	}

	/**
	 * @testdox A file the CRM stored is attached, with its stored name tidied.
	 */
	#[TestDox( 'A file the CRM stored is attached, with its stored name tidied.' )]
	public function test_a_stored_file_is_attached() {
		$path = $this->write_file( $this->storage_dir() . '/invoices/abc123-terms.pdf' );

		$this->assertSame(
			array( realpath( $path ), 'xterms.pdf' ),
			jpcrm_mail_attachment_for_file_entry(
				array(
					'file' => $path,
					'priv' => true,
				),
				'x'
			)
		);
	}

	/**
	 * @testdox A file in the older CRM folder of the uploads directory is attached, and one elsewhere in uploads is not.
	 */
	#[TestDox( 'A file in the older CRM folder of the uploads directory is attached, and one elsewhere in uploads is not.' )]
	public function test_the_legacy_folder_is_allowed_and_the_rest_of_uploads_is_not() {
		$upload = wp_upload_dir( null, false );

		$legacy = $this->write_file( $upload['basedir'] . '/zbscrm-store/jpcrm-test-terms.pdf' );
		$this->assertSame( array( realpath( $legacy ), 'jpcrm-test-terms.pdf' ), jpcrm_mail_attachment_for_file_entry( array( 'file' => $legacy ) ) );

		// Another plugin's private files sit in the same directory.
		$other = $this->write_file( $upload['basedir'] . '/woocommerce_uploads/paid-ebook.zip' );
		$this->assertFalse( jpcrm_mail_attachment_for_file_entry( array( 'file' => $other ) ), 'A file from another plugin\'s uploads folder was attached.' );
	}

	/**
	 * @testdox Files outside the places the CRM stores files are not attached.
	 */
	#[TestDox( 'Files outside the places the CRM stores files are not attached.' )]
	public function test_other_files_are_not_attached() {
		$storage = $this->storage_dir();

		// wp-config.php, where it lives, is the case that matters.
		$config = ABSPATH . 'wp-config.php';
		if ( ! file_exists( $config ) ) {
			$config = dirname( ABSPATH ) . '/wp-config.php';
		}
		$outside = $this->write_file( sys_get_temp_dir() . '/jpcrm-outside-' . wp_generate_password( 6, false ) . '.txt' );

		// A directory whose name starts with the storage directory's name.
		$sibling = $this->write_file( $storage . '-other/file.txt' );

		// A real file, reached through `..`.
		$this->write_file( $storage . '/inside.txt' );
		$traversal = $storage . '/../' . basename( $storage ) . '-other/file.txt';

		$candidates = array(
			'outside every store'                  => $outside,
			'sibling directory with a shared name' => $sibling,
			'path that climbs out'                 => $traversal,
			'a directory'                          => $storage,
			'a file that is not there'             => $storage . '/missing.pdf',
		);
		if ( file_exists( $config ) ) {
			$candidates['wp-config.php'] = $config;
		}

		foreach ( $candidates as $label => $path ) {
			$this->assertFalse( jpcrm_mail_attachment_for_file_entry( array( 'file' => $path ) ), 'Attached: ' . $label );
		}
	}

	/**
	 * @testdox A link inside the storage directory to a file outside it is not attached.
	 */
	#[TestDox( 'A link inside the storage directory to a file outside it is not attached.' )]
	public function test_a_symlink_out_of_the_store_is_not_attached() {
		$outside = $this->write_file( sys_get_temp_dir() . '/jpcrm-outside-' . wp_generate_password( 6, false ) . '.txt' );
		$link    = $this->storage_dir() . '/linked.txt';
		if ( ! is_dir( $this->storage_dir() ) ) {
			mkdir( $this->storage_dir(), 0777, true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir
			array_unshift( $this->cleanup, $this->storage_dir() );
		}
		if ( ! @symlink( $outside, $link ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			$this->markTestSkipped( 'Cannot create symlinks here.' );
		}
		array_unshift( $this->cleanup, $link );

		$this->assertFalse( jpcrm_mail_attachment_for_file_entry( array( 'file' => $link ) ) );
	}

	/**
	 * @testdox Entries that are not file records are ignored.
	 */
	#[TestDox( 'Entries that are not file records are ignored.' )]
	public function test_malformed_entries_are_ignored() {
		foreach ( array( '', 'string', array(), array( 'file' => '' ), array( 'file' => array( 'x' ) ), null ) as $entry ) {
			$this->assertFalse( jpcrm_mail_attachment_for_file_entry( $entry ) );
		}
	}

	/**
	 * @testdox The test-invoice email refuses an ID that is not an invoice, and attaches nothing named in post meta.
	 */
	#[TestDox( 'The test-invoice email refuses an ID that is not an invoice, and attaches nothing named in post meta.' )]
	public function test_the_test_invoice_email_ignores_post_meta_attachments() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'zerobs_invoicemgr' ) ) );

		// A post (any post, set up by anyone who can add a custom field) naming a file to send.
		$secret  = $this->write_file( sys_get_temp_dir() . '/jpcrm-secret-' . wp_generate_password( 6, false ) . '.txt' );
		$post_id = self::factory()->post->create();
		update_post_meta( $post_id, 'zbs_inv_sendattachments', '1' );
		update_post_meta(
			$post_id,
			'zbs_customer_invoices',
			array( array( 'file' => $secret ) )
		);

		$attached = array();
		$capture  = static function ( $short_circuit, $atts ) use ( &$attached ) {
			$attached = array_merge( $attached, (array) ( $atts['attachments'] ?? array() ) );
			return true;
		};
		add_filter( 'pre_wp_mail', $capture, 10, 2 );

		$nonce                = wp_create_nonce( 'inv-ajax-nonce' );
		$_REQUEST['security'] = $nonce;
		$_POST                = array(
			'security' => $nonce,
			'id'       => $post_id,
			'em'       => 'someone@example.test',
		);

		$response = $this->capture_json_response( 'zbs_invoice_send_test_invoice' );

		remove_filter( 'pre_wp_mail', $capture, 10 );

		$this->assertEmpty( $attached, 'A file named in post meta was attached to the email.' );
		$this->assertIsArray( $response );
		$this->assertFalse( $response['success'] ?? true, 'An ID that is not an invoice was accepted.' );
	}
}
