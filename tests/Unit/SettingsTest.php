<?php

use BudapestTransitDelays\Api_Client;
use BudapestTransitDelays\Settings;
use PHPUnit\Framework\TestCase;

final class SettingsTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['btd_option'] = array( 'api_base' => 'https://own.example' );
		$GLOBALS['btd_errors'] = 0;
	}

	protected function tearDown(): void {
		unset( $GLOBALS['btd_option'] );
	}

	public function test_invalid_address_keeps_the_saved_one(): void {
		$this->assertSame( array( 'api_base' => 'https://own.example' ), Settings::sanitize( array( 'api_base' => 'http://other.example' ) ) );
		$this->assertSame( 1, $GLOBALS['btd_errors'] );
	}

	public function test_valid_address_is_saved_and_empty_restores_the_default(): void {
		$this->assertSame( array( 'api_base' => 'https://new.example' ), Settings::sanitize( array( 'api_base' => ' https://new.example/ ' ) ) );
		$this->assertSame( array( 'api_base' => Api_Client::DEFAULT_BASE ), Settings::sanitize( array( 'api_base' => '' ) ) );
		$this->assertSame( 0, $GLOBALS['btd_errors'] );
	}
}
