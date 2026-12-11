<?php

use BudapestTransitDelays\Line_Summary;
use PHPUnit\Framework\TestCase;

final class LineSummaryTest extends TestCase {

	private static function row( string $day, int $hour, int $n, int $avg, int $med, int $late, array $stops = array() ): array {
		return array(
			'day'   => $day,
			'hour'  => $hour,
			'n'     => $n,
			'avg'   => $avg,
			'med'   => $med,
			'p90'   => $med * 3,
			'late'  => $late,
			'stops' => $stops,
		);
	}

	public function test_window_takes_newest_hours_regardless_of_order(): void {
		$payload = array(
			'hours' => array(
				self::row( '2026-12-10', 23, 100, 10, 10, 1 ),
				self::row( '2026-12-11', 1, 300, 50, 40, 30 ),
				self::row( '2026-12-11', 0, 100, 30, 20, 5 ),
			),
		);
		$s = Line_Summary::from_payload( $payload, 2 );
		$this->assertSame( 400, $s->observations );
		$this->assertSame( 35, $s->late );
		$this->assertSame( 45, $s->mean_delay ); // (50*300 + 30*100) / 400.
		$this->assertSame( '2026-12-11 01', $s->latest_hour );
		$this->assertSame( 40, $s->latest_median );
		$this->assertSame( 120, $s->latest_p90 );
		$this->assertSame( array( '2026-12-11 00', '2026-12-11 01' ), array_column( $s->series, 'hour' ) );
		$this->assertEqualsWithDelta( 0.0875, $s->late_share(), 1e-9 );
	}

	public function test_hours_without_observations_are_skipped(): void {
		$payload = array(
			'hours' => array(
				self::row( '2026-12-11', 2, 0, 0, 0, 0 ),
				self::row( '2026-12-11', 1, 10, 5, 5, 0 ),
			),
		);
		$s = Line_Summary::from_payload( $payload, 1 );
		$this->assertSame( '2026-12-11 01', $s->latest_hour );
	}

	public function test_worst_stops_merge_hours_and_respect_minimum(): void {
		$payload = array(
			'hours' => array(
				self::row( '2026-12-11', 1, 10, 0, 0, 0, array(
					array( 'stop' => 'A', 'sum' => 600, 'n' => 6, 'name' => 'Alpha' ),
					array( 'stop' => 'B', 'sum' => 9000, 'n' => 3, 'name' => 'Beta' ),
					array( 'stop' => 'C', 'sum' => 100, 'n' => 20, 'name' => 'Gamma' ),
				) ),
				self::row( '2026-12-11', 0, 10, 0, 0, 0, array(
					array( 'stop' => 'A', 'sum' => 1800, 'n' => 6, 'name' => 'Alpha' ),
				) ),
			),
		);
		$s = Line_Summary::from_payload( $payload, 24, 5, 10 );
		$this->assertSame(
			array(
				array( 'name' => 'Alpha', 'mean' => 200, 'n' => 12 ),
				array( 'name' => 'Gamma', 'mean' => 5, 'n' => 20 ),
			),
			$s->worst_stops
		);
	}

	public function test_empty_payload(): void {
		$s = Line_Summary::from_payload( array( 'hours' => array() ) );
		$this->assertSame( 0, $s->observations );
		$this->assertNull( $s->late_share() );
		$this->assertNull( $s->mean_delay );
	}

	public function test_real_fixture(): void {
		$payload = json_decode( (string) file_get_contents( __DIR__ . '/../fixtures/line-3010.json' ), true );
		$s       = Line_Summary::from_payload( $payload, 24 );
		$this->assertGreaterThan( 0, $s->observations );
		$this->assertLessThanOrEqual( 24, count( $s->series ) );
		$this->assertLessThanOrEqual( 5, count( $s->worst_stops ) );
	}
}
