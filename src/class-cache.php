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
 * If the refresh fails, the stale copy is served. A short lock stops many
 * concurrent page views from calling the API for the same key at once.
 */
class Cache {

	public const PREFIX = 'btdelays_';

	/**
	 * How long a stale copy is kept.
	 */
	public const KEEP = 86400;

	/**
	 * Lock lifetime in seconds.
	 */
	public const LOCK = 30;

	/**
	 * Clock, injectable for tests.
	 *
	 * @var callable
	 */
	private $now;

	/**
	 * Constructor.
	 *
	 * @param callable|null $now Returns the current Unix time.
	 */
	public function __construct( ?callable $now = null ) {
		$this->now = $now ?? 'time';
	}

	/**
	 * Return cached data, refreshing it when older than $ttl.
	 *
	 * @param string   $key   Cache key, without prefix.
	 * @param int      $ttl   Freshness in seconds.
	 * @param callable $fetch Returns fresh data or throws.
	 * @param bool     $force Refresh even if fresh.
	 * @return array{data: array<string, mixed>, fetched: int, stale: bool} The stale flag is true only when a refresh failed.
	 * @throws Api_Error When there is neither fresh nor stale data.
	 */
	public function remember( string $key, int $ttl, callable $fetch, bool $force = false ): array {
		$name  = self::PREFIX . md5( $key );
		$entry = get_transient( $name );
		$now   = (int) ( $this->now )();
		$valid = is_array( $entry ) && isset( $entry['data'], $entry['fetched'] );

		if ( $valid && ! $force && $now - (int) $entry['fetched'] < $ttl ) {
			return array(
				'data'    => $entry['data'],
				'fetched' => (int) $entry['fetched'],
				'stale'   => false,
			);
		}

		// Another request is refreshing this key: serve the previous copy meanwhile.
		$lock = $name . '_lock';
		if ( $valid && ! $force && get_transient( $lock ) ) {
			return array(
				'data'    => $entry['data'],
				'fetched' => (int) $entry['fetched'],
				'stale'   => false,
			);
		}

		set_transient( $lock, 1, self::LOCK );
		try {
			$data = $fetch();
		} catch ( Api_Error $e ) {
			delete_transient( $lock );
			if ( $valid ) {
				return array(
					'data'    => $entry['data'],
					'fetched' => (int) $entry['fetched'],
					'stale'   => true,
				);
			}
			throw $e;
		}

		set_transient(
			$name,
			array(
				'data'    => $data,
				'fetched' => $now,
			),
			self::KEEP
		);
		delete_transient( $lock );

		return array(
			'data'    => $data,
			'fetched' => $now,
			'stale'   => false,
		);
	}
}
