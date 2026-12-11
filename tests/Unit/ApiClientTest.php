<?php

use BudapestTransitDelays\Api_Client;
use BudapestTransitDelays\Api_Error;
use PHPUnit\Framework\TestCase;

final class ApiClientTest extends TestCase {

	private function client( int $status, string $body, ?array &$urls = null ): Api_Client {
		$urls = array();
		return new Api_Client(
			'https://api.example/',
			static function ( string $url ) use ( $status, $body, &$urls ) {
				$urls[] = $url;
				return array( 'status' => $status, 'body' => $body );
			}
		);
	}

	public function test_rejects_non_https_base(): void {
		$this->expectException( Api_Error::class );
		new Api_Client( 'http://api.example', static fn() => array() );
	}

	public function test_base_validation(): void {
		$this->assertTrue( Api_Client::is_valid_base( 'https://kesesfigyelo.armands.dev' ) );
		$this->assertFalse( Api_Client::is_valid_base( 'https://x.example/?a=1' ) );
		$this->assertFalse( Api_Client::is_valid_base( 'ftp://x.example' ) );
		$this->assertFalse( Api_Client::is_valid_base( 'not a url' ) );
	}

	public function test_line_builds_url_and_decodes(): void {
		$client = $this->client( 200, (string) file_get_contents( __DIR__ . '/../fixtures/line-3010.json' ), $urls );
		$data   = $client->line( '3010' );
		$this->assertSame( array( 'https://api.example/api/line/3010' ), $urls );
		$this->assertNotEmpty( $data['hours'] );
	}

	public function test_line_rejects_bad_route_without_request(): void {
		$client = $this->client( 200, '{}', $urls );
		try {
			$client->line( '../status' );
			$this->fail( 'Expected Api_Error' );
		} catch ( Api_Error $e ) {
			$this->assertSame( array(), $urls );
		}
	}

	public function test_http_error(): void {
		$this->expectExceptionMessage( 'HTTP 503' );
		$this->client( 503, '' )->overview();
	}

	public function test_invalid_json(): void {
		$this->expectException( Api_Error::class );
		$this->client( 200, '<html>' )->routes();
	}

	public function test_unexpected_shape(): void {
		$this->expectExceptionMessage( 'Unexpected overview response' );
		$this->client( 200, '{"perc":"x"}' )->overview();
	}
}
