<?php
/**
 * Stale-while-error cache on top of transients.
 *
 * @package BudapestTransitDelays
 */

namespace BudapestTransitDelays;

/**
 * Keeps the last good response for a day and refreshes it after its TTL.
 *
 * If the refresh fails, the stale copy is served and the API is left alone for
 * a minute. A database lock lets only one page view refresh a key at a time.
 */
class Cache {

	public const PREFIX = 'btdelays_';

	/**
	 * How long a stale copy is kept.
	 */
	public const KEEP = 86400;

	/**
	 * Seconds without a new attempt after a failure.
	 */
	public const BACKOFF = 60;

	/**
	 * Seconds to wait for another request's refresh when there is no copy to
	 * serve. Slightly longer than the HTTP timeout.
	 */
	private const WAIT = 6;

	/**
	 * Clock, injectable for tests.
	 *
	 * @var callable
	 */
	private $now;

	/**
	 * Part of every key, so that data from another API is never served.
	 *
	 * @var string
	 */
	private $scope;

	/**
	 * Constructor.
	 *
	 * @param callable|null $now   Returns the current Unix time.
	 * @param string        $scope Where the data comes from: the API base URL.
	 */
	public function __construct( ?callable $now = null, string $scope = '' ) {
		$this->now   = $now ?? 'time';
		$this->scope = $scope;
	}

	/**
	 * Return cached data, refreshing it when older than $ttl.
	 *
	 * @param string   $key   Cache key, without prefix.
	 * @param int      $ttl   Freshness in seconds.
	 * @param callable $fetch Returns fresh data or throws.
	 * @param bool     $force Refresh even if fresh or if the last attempt has just failed.
	 * @return array{data: array<string, mixed>, fetched: int, stale: bool} The stale flag is true only when a refresh failed.
	 * @throws Api_Error When there is neither fresh nor stale data.
	 */
	public function remember( string $key, int $ttl, callable $fetch, bool $force = false ): array {
		$name  = $this->name( $key );
		$entry = self::entry( $name );
		$ready = $force ? null : $this->ready( $name, $entry, $ttl );
		if ( null !== $ready ) {
			return $ready;
		}

		$can_wait = $force || null === $entry;
		$locked   = self::lock( $name, $can_wait ? self::WAIT : 0 );
		if ( ! $locked && ! $can_wait ) {
			// Another request is refreshing this key: serve the previous copy meanwhile.
			return self::result( $entry, false );
		}

		try {
			// Another request may have finished while this one waited for the lock.
			self::forget_loaded( array( $name, $name . '_failed', $this->name( 'down' ) ) );
			$entry = self::entry( $name );
			$ready = $force ? null : $this->ready( $name, $entry, $ttl );
			return $ready ?? $this->refresh( $name, $entry, $fetch );
		} finally {
			if ( $locked ) {
				self::unlock( $name );
			}
		}
	}

	/**
	 * Transient name of a key.
	 *
	 * @param string $key Cache key.
	 */
	public function name( string $key ): string {
		return self::PREFIX . md5( $this->scope . '|' . $key );
	}

	/**
	 * What can be served without calling the API, or null if a refresh is due.
	 *
	 * @param string                                               $name  Transient name.
	 * @param array{data: array<string, mixed>, fetched: int}|null $entry Saved copy.
	 * @param int                                                  $ttl   Freshness in seconds.
	 * @return array{data: array<string, mixed>, fetched: int, stale: bool}|null
	 * @throws Api_Error When the last attempt has just failed and there is no copy.
	 */
	private function ready( string $name, ?array $entry, int $ttl ): ?array {
		if ( null !== $entry && (int) ( $this->now )() - $entry['fetched'] < $ttl ) {
			return self::result( $entry, false );
		}
		$failure = get_transient( $name . '_failed' );
		if ( ! $failure ) {
			$failure = get_transient( $this->name( 'down' ) );
		}
		if ( ! $failure ) {
			return null;
		}
		if ( null === $entry ) {
			throw new Api_Error( (string) $failure ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- escaped where it is displayed.
		}
		return self::result( $entry, true );
	}

	/**
	 * Call the API and save the outcome, good or bad.
	 *
	 * @param string                                               $name  Transient name.
	 * @param array{data: array<string, mixed>, fetched: int}|null $entry Saved copy.
	 * @param callable                                             $fetch Returns fresh data or throws.
	 * @return array{data: array<string, mixed>, fetched: int, stale: bool}
	 * @throws Api_Error When the call fails and there is no copy.
	 */
	private function refresh( string $name, ?array $entry, callable $fetch ): array {
		// If the API cannot be reached at all, no other key is worth trying either.
		$down = $this->name( 'down' );
		try {
			$data = $fetch();
		} catch ( Api_Error $e ) {
			$marker = Api_Error::UNREACHABLE === $e->getCode() ? $down : $name . '_failed';
			set_transient( $marker, '' !== $e->getMessage() ? $e->getMessage() : 'API error', self::BACKOFF );
			if ( null === $entry ) {
				throw $e;
			}
			return self::result( $entry, true );
		}

		$entry = array(
			'data'    => $data,
			'fetched' => (int) ( $this->now )(),
		);
		set_transient( $name, $entry, self::KEEP );
		// Only a forced refresh gets here with a marker set.
		foreach ( array( $name . '_failed', $down ) as $marker ) {
			if ( get_transient( $marker ) ) {
				delete_transient( $marker );
			}
		}
		return self::result( $entry, false );
	}

	/**
	 * Saved copy, or null.
	 *
	 * @param string $name Transient name.
	 * @return array{data: array<string, mixed>, fetched: int}|null
	 */
	private static function entry( string $name ): ?array {
		$entry = get_transient( $name );
		return is_array( $entry ) && isset( $entry['data'], $entry['fetched'] ) ? $entry : null;
	}

	/**
	 * Return value of remember().
	 *
	 * @param array{data: array<string, mixed>, fetched: int} $entry Saved copy.
	 * @param bool                                            $stale Whether a refresh failed.
	 * @return array{data: array<string, mixed>, fetched: int, stale: bool}
	 */
	private static function result( array $entry, bool $stale ): array {
		return array(
			'data'    => $entry['data'],
			'fetched' => (int) $entry['fetched'],
			'stale'   => $stale,
		);
	}

	/**
	 * Drop what this request has already loaded, so that the next read sees
	 * what other requests have saved since.
	 *
	 * @param array<int, string> $names Transient names.
	 */
	private static function forget_loaded( array $names ): void {
		if ( wp_using_ext_object_cache() ) {
			foreach ( $names as $name ) {
				wp_cache_get( $name, 'transient', true );
			}
			return;
		}
		foreach ( $names as $name ) {
			wp_cache_delete( '_transient_' . $name, 'options' );
			wp_cache_delete( '_transient_timeout_' . $name, 'options' );
		}
		wp_cache_delete( 'notoptions', 'options' );
	}

	/**
	 * Take the refresh lock of a key. The database frees it if PHP dies.
	 *
	 * @param string $name Transient name.
	 * @param int    $wait Seconds to wait for it.
	 * @return bool False only if another request holds it; true also where the database has no such locks.
	 */
	private static function lock( string $name, int $wait ): bool {
		global $wpdb;
		$suppress = $wpdb->suppress_errors();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$got = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, %d)', self::lock_name( $name ), $wait ) );
		$wpdb->suppress_errors( $suppress );
		return null === $got || '0' !== (string) $got;
	}

	/**
	 * Release the refresh lock of a key.
	 *
	 * @param string $name Transient name.
	 */
	private static function unlock( string $name ): void {
		global $wpdb;
		$suppress = $wpdb->suppress_errors();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', self::lock_name( $name ) ) );
		$wpdb->suppress_errors( $suppress );
	}

	/**
	 * Lock name: unique per site, because locks are shared by the whole database server.
	 *
	 * @param string $name Transient name.
	 */
	private static function lock_name( string $name ): string {
		global $wpdb;
		return self::PREFIX . md5( DB_NAME . '|' . $wpdb->prefix . '|' . $name );
	}
}
