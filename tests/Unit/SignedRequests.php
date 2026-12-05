<?php
/**
 * Tests for the signed requests (AWS Signature Version 4) in class ExternalFilesFromAwsS3\Protocol_Base.
 *
 * @package external-files-from-aws-s3
 */

namespace ExternalFilesFromAwsS3\Tests\Unit;

use Aws\Api\DateTimeResult;
use Aws\CommandInterface;
use ExternalFilesFromAwsS3\Platforms\AwsS3;
use ExternalFilesFromAwsS3\Platforms\S3Compatible;
use ExternalFilesFromAwsS3\Tests\externalFilesFromAwsS3Tests;
use ExternalFilesInMediaLibrary\Plugin\Helper;

/**
 * Object to test the signed requests for files, which are not saved privately.
 */
class SignedRequests extends externalFilesFromAwsS3Tests {
	/**
	 * The URL of the file we use in the tests.
	 *
	 * @var string
	 */
	private string $url = 'https://my-bucket.s3.eu-central-1.amazonaws.com/uploads/example.jpg';

	/**
	 * The values for the fields we use in the tests.
	 *
	 * @var array<string,string>
	 */
	private array $field_values = array(
		'access_key' => 'AKIAEXAMPLE',
		'secret'     => 'secret-example',
		'bucket'     => 'my-bucket',
		'region'     => 'eu-central-1',
	);

	/**
	 * Return the protocol object for AWS S3 with a mocked S3 client, which answers with the given responses.
	 *
	 * @param array<string,mixed> $responses List of responses per S3 command.
	 *
	 * @return AwsS3\Protocol
	 */
	private function get_protocol( array $responses ): AwsS3\Protocol {
		$s3 = $this->use_s3_mock( AwsS3::class, $responses );
		$this->set_platform_fields( $s3, $this->field_values );
		$protocol = new AwsS3\Protocol( $this->url );
		$protocol->set_fields( $s3->get_fields() );
		return $protocol;
	}

	/**
	 * Return the S3 commands with the given name, which has been sent during the actual test.
	 *
	 * @param string $name The name of the command.
	 *
	 * @return array<int,CommandInterface>
	 */
	private function get_commands( string $name ): array {
		return array_values(
			array_filter(
				$this->get_s3_commands(),
				static function ( CommandInterface $command ) use ( $name ): bool {
					return $name === $command->getName();
				}
			)
		);
	}

	/**
	 * Test that a file, which is not saved privately, is loaded via a signed request.
	 *
	 * @return void
	 */
	public function test_get_temp_file_via_signed_request(): void {
		$protocol = $this->get_protocol( array( 'GetObject' => array() ) );

		// get the temporary file.
		$tmp_file = $protocol->get_temp_file( $this->url, Helper::get_wp_filesystem() );
		$this->assertIsString( $tmp_file );

		// the file has been requested via the S3 client.
		$commands = $this->get_commands( 'GetObject' );
		$this->assertCount( 1, $commands );
		$this->assertEquals( 'my-bucket', $commands[0]['Bucket'] );
		$this->assertEquals( 'uploads/example.jpg', $commands[0]['Key'] );

		// no request without signature.
		$this->assertEmpty( $this->get_http_requests() );

		// cleanup.
		wp_delete_file( $tmp_file );
	}

	/**
	 * Test that a file is loaded via its URL without signature, if the signed request fails, and that the signed
	 * requests are paused for this connection then.
	 *
	 * @return void
	 */
	public function test_get_temp_file_falls_back_to_unsigned_request(): void {
		$protocol = $this->get_protocol( array( 'GetObject' => $this->get_s3_exception( 'GetObject', 403, 'AccessDenied' ) ) );
		$this->add_http_response( $this->url, 200, array( 'content-type' => 'image/jpeg' ), 'example' );

		// get the temporary file.
		$tmp_file = $protocol->get_temp_file( $this->url, Helper::get_wp_filesystem() );
		$this->assertIsString( $tmp_file );

		// the signed request has been tried before the request without signature.
		$this->assertCount( 1, $this->get_commands( 'GetObject' ) );
		$this->assertEquals( array( $this->url ), array_column( $this->get_http_requests(), 'url' ) );

		// the failed signed request is no error for the user.
		$log = $this->get_log_entries( $this->url );
		$this->assertNotContains( 'error', array_column( $log, 'state' ) );
		$this->assertStringContainsString( 'paused for 15 minutes', (string) wp_json_encode( $log ) );

		// the next file of this connection is loaded without a signed request.
		wp_delete_file( $tmp_file );
		$tmp_file = $protocol->get_temp_file( $this->url, Helper::get_wp_filesystem() );
		$this->assertIsString( $tmp_file );
		$this->assertCount( 1, $this->get_commands( 'GetObject' ) );

		// cleanup.
		wp_delete_file( $tmp_file );
	}

	/**
	 * Test that a missing file does not pause the signed requests of the connection.
	 *
	 * @return void
	 */
	public function test_missing_file_does_not_pause_signed_requests(): void {
		$protocol = $this->get_protocol( array( 'GetObject' => $this->get_s3_exception( 'GetObject', 404, 'NoSuchKey' ) ) );
		$this->add_http_response( $this->url, 404 );

		// request the file two times.
		$this->assertFalse( $protocol->get_temp_file( $this->url, Helper::get_wp_filesystem() ) );
		$this->assertFalse( $protocol->get_temp_file( $this->url, Helper::get_wp_filesystem() ) );

		// both used a signed request first.
		$this->assertCount( 2, $this->get_commands( 'GetObject' ) );
	}

	/**
	 * Test that the signed requests could be disabled via hook.
	 *
	 * @return void
	 */
	public function test_signed_requests_could_be_disabled(): void {
		$protocol = $this->get_protocol( array() );
		$this->add_http_response( $this->url, 200, array( 'content-type' => 'image/jpeg' ), 'example' );

		// disable the signed requests.
		add_filter( 'efmlawss3_sign_requests', '__return_false' );
		$tmp_file = $protocol->get_temp_file( $this->url, Helper::get_wp_filesystem() );
		remove_filter( 'efmlawss3_sign_requests', '__return_false' );

		// the file has been loaded without signature only.
		$this->assertIsString( $tmp_file );
		$this->assertEmpty( $this->get_s3_commands() );
		$this->assertCount( 1, $this->get_http_requests() );

		// cleanup.
		wp_delete_file( $tmp_file );
	}

	/**
	 * Test that URLs, which are not in the bucket of the connection, are not loaded via signed requests.
	 *
	 * @return void
	 */
	public function test_foreign_url_is_not_signed(): void {
		$url      = 'https://cdn.example.com/uploads/example.jpg';
		$protocol = $this->get_protocol( array() );
		$this->add_http_response( $url, 200, array( 'content-type' => 'image/jpeg' ), 'example' );

		// get the temporary file.
		$tmp_file = $protocol->get_temp_file( $url, Helper::get_wp_filesystem() );
		$this->assertIsString( $tmp_file );
		$this->assertEmpty( $this->get_s3_commands() );

		// cleanup.
		wp_delete_file( $tmp_file );
	}

	/**
	 * Test the infos about a file via a signed request.
	 *
	 * @return void
	 */
	public function test_get_url_info_via_signed_request(): void {
		$s3     = $this->use_s3_mock(
			S3Compatible::class,
			array(
				'HeadObject' => array(
					'ContentType'   => 'image/jpeg',
					'ContentLength' => 1234,
					'LastModified'  => new DateTimeResult( '2026-01-01T00:00:00Z' ),
				),
			)
		);
		$fields = $this->set_platform_fields(
			$s3,
			array(
				'endpoint'   => 'https://s3.example.com',
				'access_key' => 'key',
				'secret'     => 'secret',
				'bucket'     => 'my-bucket',
				'region'     => 'us-east-1',
				'path_style' => 1,
			)
		);
		$url    = 'https://s3.example.com/my-bucket/uploads/example.jpg';
		$this->add_http_response( $url, 200 );
		$protocol = new S3Compatible\Protocol( $url );
		$protocol->set_fields( $fields );

		// get the infos.
		$info = $protocol->get_url_info( $url );
		$this->assertEquals( 'example.jpg', $info['title'] );
		$this->assertEquals( 'image/jpeg', $info['mime-type'] );
		$this->assertEquals( 1234, $info['filesize'] );
		$this->assertEquals( 1767225600, $info['last-modified'] );
		$this->assertEquals( ( new \ExternalFilesInMediaLibrary\ExternalFiles\Protocols\Http( $url ) )->url_should_be_saved_local( $url, 'image/jpeg' ), $info['local'] );

		// the infos have been requested via the S3 client.
		$commands = $this->get_commands( 'HeadObject' );
		$this->assertCount( 1, $commands );
		$this->assertEquals( 'uploads/example.jpg', $commands[0]['Key'] );

		// only the public availability has been checked without signature.
		$this->assertEquals( array( 'HEAD' ), array_column( $this->get_http_requests(), 'method' ) );
	}
}
