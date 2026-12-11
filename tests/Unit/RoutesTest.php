<?php

use BudapestTransitDelays\Routes;
use PHPUnit\Framework\TestCase;

final class RoutesTest extends TestCase {

	private function routes(): Routes {
		return new Routes(
			array(
				'3010' => array( 'short' => '1', 'type' => 0, 'color' => 'FFD800' ),
				'0010' => array( 'short' => '1', 'type' => 3, 'color' => '009EE3' ),
				'5200' => array( 'short' => 'M2', 'type' => 1, 'color' => 'e41f18' ),
				'0070' => array( 'short' => '7', 'type' => 3, 'color' => 'bad' ),
				'0100' => array( 'short' => '10', 'type' => 3 ),
			)
		);
	}

	public function test_resolve(): void {
		$r = $this->routes();
		$this->assertSame( '0010', $r->resolve( '0010' ) );
		$this->assertSame( '3010', $r->resolve( '1' ) ); // Tram before bus.
		$this->assertSame( '5200', $r->resolve( ' m2 ' ) );
		$this->assertNull( $r->resolve( '999' ) );
		$this->assertNull( $r->resolve( '' ) );
	}

	public function test_label_and_color(): void {
		$r = $this->routes();
		$this->assertSame( 'M2', $r->label( '5200' ) );
		$this->assertSame( 'E41F18', $r->color( '5200' ) );
		$this->assertNull( $r->color( '0070' ) );
		$this->assertSame( 'x', $r->label( 'x' ) );
	}

	public function test_options_sorted_by_mode_then_natural_label(): void {
		$labels = array_column( $this->routes()->options(), 'label' );
		$this->assertSame( array( 'M2', '1', '1', '7', '10' ), $labels );
	}
}
