<?php

use BudapestTransitDelays\Cli;
use BudapestTransitDelays\Plugin;
use PHPUnit\Framework\TestCase;

final class CliTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['btd_transients'] = array();
		$GLOBALS['btd_http']       = array();
	}

	public function test_refresh_succeeds(): void {
		$GLOBALS['btd_http'] = array(
			'/api/overview'  => '{"kpis":{}}',
			'/api/routes'    => '{"3010":{"short":"1","type":0}}',
			'/api/line/3010' => '{"hours":[]}',
		);
		( new Cli() )->refresh( array( '1' ), array() );
		$this->assertNotFalse( get_transient( Plugin::cache()->name( 'line:3010' ) ) );
	}

	public function test_refresh_fails_when_only_stale_copies_remain(): void {
		foreach ( array( 'overview' => array( 'kpis' => array() ), 'routes' => array( '3010' => array( 'short' => '1' ) ) ) as $key => $data ) {
			set_transient( Plugin::cache()->name( $key ), array( 'data' => $data, 'fetched' => time() ) );
		}
		// The line has no copy at all: it must be counted, not end in an uncaught exception.
		$this->expectExceptionMessage( '3 item(s) not refreshed.' );
		( new Cli() )->refresh( array( '1' ), array() );
	}
}
