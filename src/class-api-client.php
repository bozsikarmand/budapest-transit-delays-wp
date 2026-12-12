<?php
/**
 * HTTP client for the Budapest Transit Delays public API.
 *
 * @package BudapestTransitDelays
 */

namespace BudapestTransitDelays;

/**
 * Fetches and validates JSON from the Budapest Transit Delays API.
 *
 * The transport is injected so that the class can be tested without WordPress.
 */
class Api_Client {

	public const DEFAULT_BASE = 'https://kesesfigyelo.armands.dev';

	/**
	 * Same rule as the API server uses for route ids.
	 */
	public const ROUTE_PATTERN = '/^[A-Za-z0-9_-]{1,20}$/';

	/**
	 * API base URL without a trailing slash.
	 *
	 * @var string
	 */
	private $base;

	/**
	 * Callable( string $url ): array{status: int, body: string}. Throws on network failure.
	 *
	 * @var callable
	 */
	private $transport;

	/**
	 * Constructor.
	 *
	 * @param string   $base      API base URL; must use https.
	 * @param callable $transport HTTP transport.
	 * @throws Api_Error When the base URL is not https.
	 */
	public function __construct( string $base, callable $transport ) {
		$base = rtrim( $base, '/' );
		if ( ! self::is_valid_base( $base ) ) {
			throw new Api_Error( 'The API base URL must be an https URL.' );
		}
		$this->base      = $base;
		$this->transport = $transport;
	}

	/**
	 * Whether a base URL is acceptable.
	 *
	 * @param string $base Candidate URL.
	 */
	public static function is_valid_base( string $base ): bool {
		$parts = parse_url( $base ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- pure class, no WP dependency.
		return is_array( $parts )
			&& isset( $parts['scheme'], $parts['host'] )
			&& 'https' === strtolower( $parts['scheme'] )
			&& ! isset( $parts['query'] )
			&& ! isset( $parts['fragment'] );
	}

	/**
	 * Network overview: KPIs and the hourly trend.
	 *
	 * @return array<string, mixed>
	 * @throws Api_Error On HTTP, JSON or shape errors.
	 */
	public function overview(): array {
		$data = $this->get( '/api/overview' );
		if ( ! isset( $data['kpis'] ) || ! is_array( $data['kpis'] ) ) {
			throw new Api_Error( 'Unexpected overview response.' );
		}
		return $data;
	}

	/**
	 * Route catalogue keyed by route id.
	 *
	 * @return array<string, array<string, mixed>>
	 * @throws Api_Error On HTTP, JSON or shape errors.
	 */
	public function routes(): array {
		$data = $this->get( '/api/routes' );
		if ( array() === $data ) {
			throw new Api_Error( 'Empty route catalogue.' );
		}
		return $data;
	}

	/**
	 * Hourly and daily statistics of one route.
	 *
	 * @param string $route Route id, e.g. "3010".
	 * @return array<string, mixed>
	 * @throws Api_Error On an invalid route id, HTTP, JSON or shape errors.
	 */
	public function line( string $route ): array {
		if ( ! preg_match( self::ROUTE_PATTERN, $route ) ) {
			throw new Api_Error( 'Invalid route id.' );
		}
		$data = $this->get( '/api/line/' . rawurlencode( $route ) );
		if ( ! isset( $data['hours'] ) || ! is_array( $data['hours'] ) ) {
			throw new Api_Error( 'Unexpected line response.' );
		}
		return $data;
	}

	/**
	 * GET a path and decode the JSON object.
	 *
	 * @param string $path Path starting with a slash.
	 * @return array<string, mixed>
	 * @throws Api_Error On HTTP or decoding errors.
	 */
	private function get( string $path ): array {
		$response = ( $this->transport )( $this->base . $path );
		$status   = (int) ( $response['status'] ?? 0 );
		if ( 200 !== $status ) {
			throw new Api_Error( sprintf( 'HTTP %d from %s', $status, $path ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- escaped where it is displayed.
		}
		$data = json_decode( (string) ( $response['body'] ?? '' ), true );
		if ( ! is_array( $data ) ) {
			throw new Api_Error( sprintf( 'Invalid JSON from %s', $path ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- escaped where it is displayed.
		}
		return $data;
	}
}
