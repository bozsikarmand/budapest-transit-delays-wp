<?php

use BudapestTransitDelays\Api_Error;
use BudapestTransitDelays\Cache;
use PHPUnit\Framework\TestCase;

final class CacheTest extends TestCase {

	private int $now = 1000;

	protected function setUp(): void {
		$GLOBALS['btd_transients'] = array();
		$GLOBALS['wpdb']           = new Fake_Wpdb();
	}

	private static function failing( int $code = 0 ): callable {
		return static function () use ( $code ) {
			throw new Api_Error( 'down', $code );
		};
	}

	private static function must_not_fetch(): callable {
		return static function () {
			throw new LogicException( 'must not fetch' );
		};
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
		$this->assertSame( 0, $GLOBALS['wpdb']->held );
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
		$GLOBALS['wpdb']->busy = true;
		$entry = $this->cache()->remember( 'k', 60, self::must_not_fetch() );
		$this->assertSame( array( 'v' => 1 ), $entry['data'] );
		$this->assertFalse( $entry['stale'] );
	}

	public function test_empty_cache_uses_what_another_request_saved_while_waiting(): void {
		$GLOBALS['wpdb']->while_waiting = fn() => set_transient( $this->cache()->name( 'k' ), array( 'data' => array( 'v' => 7 ), 'fetched' => 1000 ) );
		$entry = $this->cache()->remember( 'k', 60, self::must_not_fetch() );
		$this->assertSame( array( 'v' => 7 ), $entry['data'] );
		$this->assertSame( 0, $GLOBALS['wpdb']->held );
	}

	public function test_no_new_attempt_right_after_a_failure(): void {
		$this->cache()->remember( 'k', 60, fn() => array( 'v' => 1 ) );
		$this->now += 120;
		$this->cache()->remember( 'k', 60, self::failing() );
		$this->assertTrue( $this->cache()->remember( 'k', 60, self::must_not_fetch() )['stale'] );
		// Another key is still tried, because the server did answer.
		$this->assertSame( array( 'v' => 2 ), $this->cache()->remember( 'other', 60, fn() => array( 'v' => 2 ) )['data'] );
		// A forced refresh ignores the pause and, when it succeeds, ends it.
		$this->cache()->remember( 'k', 60, fn() => array( 'v' => 3 ), true );
		$this->now += 120;
		$this->assertSame( array( 'v' => 4 ), $this->cache()->remember( 'k', 60, fn() => array( 'v' => 4 ) )['data'] );
		$this->assertSame( 0, $GLOBALS['wpdb']->held );
	}

	public function test_unreachable_api_pauses_every_key(): void {
		try {
			$this->cache()->remember( 'k', 60, self::failing( Api_Error::UNREACHABLE ) );
			$this->fail( 'Expected an Api_Error.' );
		} catch ( Api_Error $e ) {
			$this->assertSame( 'down', $e->getMessage() );
		}
		$this->expectException( Api_Error::class );
		$this->cache()->remember( 'other', 60, self::must_not_fetch() );
	}

	public function test_another_api_has_its_own_entries(): void {
		$a = new Cache( fn() => $this->now, 'https://a.example' );
		$b = new Cache( fn() => $this->now, 'https://b.example' );
		$a->remember( 'k', 60, fn() => array( 'v' => 'a' ) );
		$this->assertSame( array( 'v' => 'b' ), $b->remember( 'k', 60, fn() => array( 'v' => 'b' ) )['data'] );
	}

	public function test_force_bypasses_freshness(): void {
		$this->cache()->remember( 'k', 60, fn() => array( 'v' => 1 ) );
		$entry = $this->cache()->remember( 'k', 60, fn() => array( 'v' => 2 ), true );
		$this->assertSame( array( 'v' => 2 ), $entry['data'] );
	}
}
