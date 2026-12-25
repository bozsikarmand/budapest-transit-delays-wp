<?php

use BudapestTransitDelays\Line_Summary;
use BudapestTransitDelays\Renderer;
use BudapestTransitDelays\Routes;
use PHPUnit\Framework\TestCase;

final class RendererTest extends TestCase {

	public function test_delay_format(): void {
		$this->assertSame( '45 s', Renderer::delay( 45 ) );
		$this->assertSame( '2 min 05 s', Renderer::delay( 125 ) );
		$this->assertSame( '−1 min 30 s', Renderer::delay( -90 ) );
		$this->assertSame( '0 s', Renderer::delay( 0 ) );
	}

	public function test_sparkline_needs_two_points_and_escapes_label(): void {
		$this->assertSame( '', Renderer::sparkline( array( 5 ), 'x' ) );
		$svg = Renderer::sparkline( array( -10, 20, 40 ), '<b>"label"</b>' );
		$this->assertStringContainsString( 'role="img"', $svg );
		$this->assertStringNotContainsString( '<b>', $svg );
		$this->assertStringContainsString( '0.0,46.0', $svg ); // Lowest value at the bottom.
	}

	public function test_line_escapes_api_text(): void {
		$summary              = new Line_Summary();
		$summary->observations = 10;
		$summary->late         = 1;
		$summary->mean_delay   = 30;
		$summary->worst_stops  = array( array( 'name' => '<script>alert(1)</script>', 'mean' => 60, 'n' => 10 ) );
		$html                 = Renderer::line( $summary, '<i>1</i>', 'FFD800', 24, true, 0, false );
		$this->assertStringNotContainsString( '<script>', $html );
		$this->assertStringNotContainsString( '<i>', $html );
		$this->assertStringContainsString( 'color:#000', $html ); // Dark text on yellow.
		$this->assertStringContainsString( '10.0%', $html );
	}

	public function test_line_without_data(): void {
		$html = Renderer::line( new Line_Summary(), '1', null, 6, true, 0, false );
		$this->assertStringContainsString( 'No observations', $html );
		$this->assertStringContainsString( 'last 6 hours', $html );
	}

	public function test_stale_notice(): void {
		$html = Renderer::line( new Line_Summary(), '1', null, 1, false, 0, true );
		$this->assertStringContainsString( 'btd-stale', $html );
		$this->assertStringContainsString( 'last 1 hour', $html );
	}

	public function test_overview_fixture(): void {
		$overview = json_decode( (string) file_get_contents( __DIR__ . '/../fixtures/overview.json' ), true );
		$routes   = new Routes( array( (string) $overview['kpis']['legrosszabb']['route'] => array( 'short' => 'TEST' ) ) );
		$html     = Renderer::overview( $overview, $routes, true, 0, false );
		$this->assertStringContainsString( 'Network median delay', $html );
		$this->assertStringContainsString( 'TEST (median 30 min 49 s, 1 vehicle)', $html );
		$this->assertStringContainsString( 'href="https://kesesfigyelo.armands.dev/"', $html );
		$this->assertStringContainsString( '<svg', $html );
		$this->assertStringContainsString( '2026-12-11 17:10 (Budapest time)', $html ); // 16:10 UTC.
	}

	public function test_source_link_follows_the_configured_api(): void {
		$html = Renderer::line( new Line_Summary(), '1', null, 1, false, 0, false, 'https://own.example' );
		$this->assertStringContainsString( 'href="https://own.example/"', $html );
		$this->assertStringNotContainsString( 'kesesfigyelo.armands.dev', $html );
	}

	public function test_api_times_are_shown_in_budapest_time(): void {
		$this->assertSame( '2026-07-02 01:30', Renderer::budapest_time( '2026-07-01 23:30' ) );
		$this->assertSame( '2027-01-01 00:30', Renderer::budapest_time( '2026-12-31 23:30' ) );
		$summary                = new Line_Summary();
		$summary->observations  = 1;
		$summary->latest_hour   = '2026-07-01 23';
		$summary->latest_median = 60;
		$this->assertStringContainsString( '01:00–01:59', Renderer::line( $summary, '1', null, 1, false, 0, false ) );
	}
}
