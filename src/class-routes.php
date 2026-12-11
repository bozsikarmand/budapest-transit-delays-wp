<?php
/**
 * Route catalogue helpers.
 *
 * @package BudapestTransitDelays
 */

namespace BudapestTransitDelays;

/**
 * Resolves what a user types ("1", "M2", "3010") to a route id.
 */
class Routes {

	/**
	 * GTFS route types in the order used to break ties between equal short names.
	 */
	private const TYPE_ORDER = array( 1, 0, 11, 3, 2, 4 );

	/**
	 * Route catalogue keyed by route id.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private $routes;

	/**
	 * Constructor.
	 *
	 * @param array<string, array<string, mixed>> $routes Response of /api/routes.
	 */
	public function __construct( array $routes ) {
		$this->routes = $routes;
	}

	/**
	 * Route id for an id or a short name; null if unknown.
	 *
	 * A route id always wins. Short names can repeat across modes (a tram and a
	 * bus may both be "1"): then the order is metro, tram, trolleybus, bus, rail, ferry.
	 *
	 * @param string $input Route id or short name.
	 */
	public function resolve( string $input ): ?string {
		$input = trim( $input );
		if ( '' === $input ) {
			return null;
		}
		if ( isset( $this->routes[ $input ] ) ) {
			return $input;
		}
		$matches = array();
		foreach ( $this->routes as $id => $route ) {
			if ( isset( $route['short'] ) && 0 === strcasecmp( (string) $route['short'], $input ) ) {
				$matches[] = (string) $id;
			}
		}
		if ( array() === $matches ) {
			return null;
		}
		usort(
			$matches,
			function ( $a, $b ) {
				$by_type = $this->type_rank( $a ) <=> $this->type_rank( $b );
				return 0 !== $by_type ? $by_type : strcmp( $a, $b );
			}
		);
		return $matches[0];
	}

	/**
	 * Display label of a route, e.g. "1" or "M2".
	 *
	 * @param string $id Route id.
	 */
	public function label( string $id ): string {
		$short = $this->routes[ $id ]['short'] ?? '';
		return '' !== $short ? (string) $short : $id;
	}

	/**
	 * Background colour as a hex string without '#', or null.
	 *
	 * @param string $id Route id.
	 */
	public function color( string $id ): ?string {
		$color = (string) ( $this->routes[ $id ]['color'] ?? '' );
		return preg_match( '/^[0-9A-Fa-f]{6}$/', $color ) ? strtoupper( $color ) : null;
	}

	/**
	 * GTFS route type, or null.
	 *
	 * @param string $id Route id.
	 */
	public function type( string $id ): ?int {
		return isset( $this->routes[ $id ]['type'] ) ? (int) $this->routes[ $id ]['type'] : null;
	}

	/**
	 * Options for a select box, sorted by mode and then naturally by label.
	 *
	 * @return array<int, array{value: string, label: string, type: int|null}>
	 */
	public function options(): array {
		$ids = array_map( 'strval', array_keys( $this->routes ) );
		usort(
			$ids,
			function ( $a, $b ) {
				$by_type = $this->type_rank( $a ) <=> $this->type_rank( $b );
				return 0 !== $by_type ? $by_type : strnatcasecmp( $this->label( $a ), $this->label( $b ) );
			}
		);
		return array_map(
			function ( $id ) {
				return array(
					'value' => $id,
					'label' => $this->label( $id ),
					'type'  => $this->type( $id ),
				);
			},
			$ids
		);
	}

	/**
	 * Sort rank of a route's type.
	 *
	 * @param string $id Route id.
	 */
	private function type_rank( string $id ): int {
		$rank = array_search( $this->type( $id ), self::TYPE_ORDER, true );
		return false === $rank ? count( self::TYPE_ORDER ) : (int) $rank;
	}
}
