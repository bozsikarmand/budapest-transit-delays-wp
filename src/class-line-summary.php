<?php
/**
 * Summary statistics of one route over a time window.
 *
 * @package BudapestTransitDelays
 */

namespace BudapestTransitDelays;

/**
 * Turns the hourly rows of /api/line/{route} into the figures a widget shows.
 *
 * All delays are in seconds. A vehicle observation counts as late at 300 s
 * (5 minutes) or more; this threshold is applied by the API, not here.
 */
class Line_Summary {

	/**
	 * The API publishes an hour a few minutes after it ends, and responses are
	 * cached; until then the window reaches back one hour further. Seconds.
	 */
	private const PUBLISH_DELAY = 1200;

	/**
	 * Observations in the window.
	 *
	 * @var int
	 */
	public $observations = 0;

	/**
	 * Late observations in the window.
	 *
	 * @var int
	 */
	public $late = 0;

	/**
	 * Observation-weighted mean delay, seconds.
	 *
	 * @var int|null
	 */
	public $mean_delay = null;

	/**
	 * Median of the most recent hour with data, seconds.
	 *
	 * @var int|null
	 */
	public $latest_median = null;

	/**
	 * 90th percentile of the most recent hour with data, seconds.
	 *
	 * @var int|null
	 */
	public $latest_p90 = null;

	/**
	 * "Y-m-d H" of the most recent hour with data, UTC as in the API.
	 *
	 * @var string|null
	 */
	public $latest_hour = null;

	/**
	 * Hourly medians, oldest first: list of array{hour: string, median: int}.
	 *
	 * @var array<int, array{hour: string, median: int}>
	 */
	public $series = array();

	/**
	 * Stops with the highest mean delay: list of array{name: string, mean: int, n: int}.
	 *
	 * @var array<int, array{name: string, mean: int, n: int}>
	 */
	public $worst_stops = array();

	/**
	 * Build from an API payload.
	 *
	 * @param array<string, mixed> $payload   Response of /api/line/{route}.
	 * @param int                  $now       Unix time the window ends at: when the payload was fetched.
	 * @param int                  $hours     Window length in hours (1–72).
	 * @param int                  $max_stops How many stops to keep.
	 * @param int                  $min_stop  Minimum observations for a stop to qualify.
	 */
	public static function from_payload( array $payload, int $now, int $hours = 24, int $max_stops = 5, int $min_stop = 10 ): self {
		$summary = new self();
		$hours   = max( 1, min( 72, $hours ) );
		$oldest  = gmdate( 'Y-m-d H', $now - self::PUBLISH_DELAY - $hours * 3600 );
		$rows    = array_values(
			array_filter(
				is_array( $payload['hours'] ?? null ) ? $payload['hours'] : array(),
				static function ( $row ) use ( $oldest ) {
					return is_array( $row ) && isset( $row['day'], $row['hour'], $row['n'] ) && (int) $row['n'] > 0
						&& strcmp( self::hour_key( $row ), $oldest ) >= 0;
				}
			)
		);

		// The API lists hours newest first; keep that order while choosing the window.
		usort(
			$rows,
			static function ( $a, $b ) {
				return strcmp( self::hour_key( $b ), self::hour_key( $a ) );
			}
		);
		$rows = array_slice( $rows, 0, $hours );
		if ( array() === $rows ) {
			return $summary;
		}

		$weighted = 0;
		$stops    = array();
		foreach ( $rows as $row ) {
			$n                      = (int) $row['n'];
			$summary->observations += $n;
			$summary->late         += (int) ( $row['late'] ?? 0 );
			$weighted              += (int) ( $row['avg'] ?? 0 ) * $n;

			foreach ( is_array( $row['stops'] ?? null ) ? $row['stops'] : array() as $stop ) {
				if ( ! isset( $stop['stop'], $stop['sum'], $stop['n'] ) ) {
					continue;
				}
				$id = (string) $stop['stop'];
				if ( ! isset( $stops[ $id ] ) ) {
					$stops[ $id ] = array(
						'name' => (string) ( $stop['name'] ?? $id ),
						'sum'  => 0,
						'n'    => 0,
					);
				}
				$stops[ $id ]['sum'] += (int) $stop['sum'];
				$stops[ $id ]['n']   += (int) $stop['n'];
			}
		}

		$summary->mean_delay    = (int) round( $weighted / $summary->observations );
		$summary->latest_hour   = self::hour_key( $rows[0] );
		$summary->latest_median = isset( $rows[0]['med'] ) ? (int) $rows[0]['med'] : null;
		$summary->latest_p90    = isset( $rows[0]['p90'] ) ? (int) $rows[0]['p90'] : null;

		foreach ( array_reverse( $rows ) as $row ) {
			if ( isset( $row['med'] ) ) {
				$summary->series[] = array(
					'hour'   => self::hour_key( $row ),
					'median' => (int) $row['med'],
				);
			}
		}

		$ranked = array();
		foreach ( $stops as $stop ) {
			if ( $stop['n'] >= $min_stop ) {
				$ranked[] = array(
					'name' => $stop['name'],
					'mean' => (int) round( $stop['sum'] / $stop['n'] ),
					'n'    => $stop['n'],
				);
			}
		}
		usort(
			$ranked,
			static function ( $a, $b ) {
				$by_mean = $b['mean'] <=> $a['mean'];
				return 0 !== $by_mean ? $by_mean : strcmp( $a['name'], $b['name'] );
			}
		);
		$summary->worst_stops = array_slice( $ranked, 0, max( 0, $max_stops ) );

		return $summary;
	}

	/**
	 * Share of late observations, 0–1, or null without data.
	 */
	public function late_share(): ?float {
		return $this->observations > 0 ? $this->late / $this->observations : null;
	}

	/**
	 * "Y-m-d H" key of an hourly row.
	 *
	 * @param array<string, mixed> $row Hourly row.
	 */
	private static function hour_key( array $row ): string {
		return sprintf( '%s %02d', (string) $row['day'], (int) $row['hour'] );
	}
}
