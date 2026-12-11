<?php

use BudapestTransitDelays\Api_Error;
use BudapestTransitDelays\Cache;
use PHPUnit\Framework\TestCase;

final class CacheTest extends TestCase {

	private int $now = 1000;

	protected function setUp(): void {
		$GLOBALS['btd_transients'] = array();
	}

	private function cache(): Cache {
		return new Cache( fn() => $this->now );
	}

	public function test_fresh_entry_is_reused(): void {
		$calls = 0;
		$fetch = function () use ( &$calls ) {
			++$calls;
			return array( 'v' => $calls );
		};
		$this->cache()->remember( 'k', 60, $fetch );
		$this->now += 59;
		$entry = $this->cache()->remember( 'k', 60, $fetch );
		$this->assertSame( 1, $calls );
		$this->assertSame( array( 'v' => 1 ), $entry['data'] );
		$this->assertFalse( $entry['stale'] );
	}

	public function test_expired_entry_is_refreshed(): void {
		$n     = 0;
		$fetch = function () use ( &$n ) {
			return array( 'v' => ++$n );
		};
		$this->cache()->remember( 'k', 60, $fetch );
		$this->now += 60;
		$entry = $this->cache()->remember( 'k', 60, $fetch );
		$this->assertSame( array( 'v' => 2 ), $entry['data'] );
		$this->assertSame( 1060, $entry['fetched'] );
	}

	public function test_failed_refresh_serves_stale_copy(): void {
		$this->cache()->remember( 'k', 60, fn() => array( 'v' => 1 ) );
		$this->now += 120;
		$entry = $this->cache()->remember(
			'k',
			60,
			function () {
				throw new Api_Error( 'down' );
			}
		);
		$this->assertTrue( $entry['stale'] );
		$this->assertSame( 1000, $entry['fetched'] );
		$this->assertArrayNotHasKey( Cache::PREFIX . md5( 'k' ) . '_lock', $GLOBALS['btd_transients'] );
	}

	public function test_failure_without_copy_throws(): void {
		$this->expectException( Api_Error::class );
		$this->cache()->remember(
			'k',
			60,
			function () {
				throw new Api_Error( 'down' );
			}
		);
	}

	public function test_lock_serves_previous_copy_without_fetching(): void {
		$this->cache()->remember( 'k', 60, fn() => array( 'v' => 1 ) );
		$this->now += 120;
		set_transient( Cache::PREFIX . md5( 'k' ) . '_lock', 1 );
		$entry = $this->cache()->remember(
			'k',
			60,
			function () {
				throw new LogicException( 'must not fetch' );
			}
		);
		$this->assertSame( array( 'v' => 1 ), $entry['data'] );
		$this->assertFalse( $entry['stale'] );
	}

	public function test_force_bypasses_freshness(): void {
		$this->cache()->remember( 'k', 60, fn() => array( 'v' => 1 ) );
		$entry = $this->cache()->remember( 'k', 60, fn() => array( 'v' => 2 ), true );
		$this->assertSame( array( 'v' => 2 ), $entry['data'] );
	}
}
