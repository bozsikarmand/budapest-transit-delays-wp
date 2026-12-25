<?php
/**
 * WordPress integration.
 *
 * @package BudapestTransitDelays
 */

namespace BudapestTransitDelays;

/**
 * Wires the API, cache and renderer into shortcodes, blocks, REST and settings.
 */
class Plugin {

	public const OPTION = 'btdelays_settings';

	/**
	 * Freshness per endpoint, seconds. Matches the API's own cache lifetimes.
	 */
	public const TTL = array(
		'overview' => 60,
		'routes'   => 3600,
		'line'     => 300,
	);

	/**
	 * Register hooks.
	 */
	public static function boot(): void {
		add_action( 'init', array( self::class, 'register' ) );
		add_action( 'rest_api_init', array( self::class, 'register_rest' ) );
		add_action( 'admin_init', array( Settings::class, 'register' ) );
		add_action( 'admin_menu', array( Settings::class, 'menu' ) );
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'transit-delays', Cli::class );
		}
	}

	/**
	 * Register blocks, shortcodes and the stylesheet.
	 */
	public static function register(): void {
		wp_register_style( 'budapest-transit-delays', plugins_url( 'assets/style.css', BTDELAYS_FILE ), array(), BTDELAYS_VERSION );
		$asset = require BTDELAYS_DIR . 'assets/editor.asset.php';
		wp_register_script( 'budapest-transit-delays-editor', plugins_url( 'assets/editor.js', BTDELAYS_FILE ), $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( 'budapest-transit-delays-editor', 'budapest-transit-delays', BTDELAYS_DIR . 'languages' );
		register_block_type( BTDELAYS_DIR . 'blocks/line' );
		register_block_type( BTDELAYS_DIR . 'blocks/overview' );
		add_shortcode( 'budapest_transit_line', array( self::class, 'shortcode_line' ) );
		add_shortcode( 'budapest_transit_overview', array( self::class, 'shortcode_overview' ) );
	}

	/**
	 * REST route for the block editor's line picker.
	 */
	public static function register_rest(): void {
		register_rest_route(
			'budapest-transit-delays/v1',
			'/routes',
			array(
				'methods'             => 'GET',
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
				'callback'            => static function () {
					try {
						return rest_ensure_response( self::routes()->options() );
					} catch ( Api_Error $e ) {
						return new \WP_Error( 'btdelays_api', $e->getMessage(), array( 'status' => 502 ) );
					}
				},
			)
		);
	}

	/**
	 * [budapest_transit_line line="1" hours="24" stops="yes"]
	 *
	 * @param array<string, string>|string $atts Shortcode attributes.
	 */
	public static function shortcode_line( $atts ): string {
		$atts = shortcode_atts(
			array(
				'line'  => '',
				'hours' => '24',
				'stops' => 'yes',
			),
			$atts,
			'budapest_transit_line'
		);
		return self::render_line( (string) $atts['line'], (int) $atts['hours'], ! in_array( strtolower( (string) $atts['stops'] ), array( 'no', 'false', '0' ), true ) );
	}

	/**
	 * [budapest_transit_overview trend="yes"]
	 *
	 * @param array<string, string>|string $atts Shortcode attributes.
	 */
	public static function shortcode_overview( $atts ): string {
		$atts = shortcode_atts( array( 'trend' => 'yes' ), $atts, 'budapest_transit_overview' );
		return self::render_overview( ! in_array( strtolower( (string) $atts['trend'] ), array( 'no', 'false', '0' ), true ) );
	}

	/**
	 * Line widget HTML.
	 *
	 * @param string $line  Route id or short name.
	 * @param int    $hours Window, 1–72.
	 * @param bool   $stops Show the worst stops.
	 */
	public static function render_line( string $line, int $hours, bool $stops ): string {
		wp_enqueue_style( 'budapest-transit-delays' );
		$hours = max( 1, min( 72, $hours ) );
		try {
			$routes = self::routes();
			$id     = $routes->resolve( $line );
			if ( null === $id ) {
				/* translators: %s: line entered by the editor. */
				return self::fail( sprintf( __( 'Budapest Transit Delays: unknown line "%s".', 'budapest-transit-delays' ), $line ) );
			}
			$entry   = self::cache()->remember(
				'line:' . $id,
				self::TTL['line'],
				static function () use ( $id ) {
					return self::client()->line( $id );
				}
			);
			$summary = Line_Summary::from_payload( $entry['data'], $entry['fetched'], $hours );
			return Renderer::line( $summary, $routes->label( $id ), $routes->color( $id ), $hours, $stops, $entry['fetched'], $entry['stale'], self::api_base() );
		} catch ( Api_Error $e ) {
			return self::fail( __( 'Budapest Transit Delays: the API is not available.', 'budapest-transit-delays' ) . ' ' . $e->getMessage() );
		}
	}

	/**
	 * Overview widget HTML.
	 *
	 * @param bool $trend Draw the 24-hour trend.
	 */
	public static function render_overview( bool $trend ): string {
		wp_enqueue_style( 'budapest-transit-delays' );
		try {
			$entry = self::cache()->remember(
				'overview',
				self::TTL['overview'],
				static function () {
					return self::client()->overview();
				}
			);
			try {
				$routes = self::routes();
			} catch ( Api_Error $e ) {
				$routes = null;
			}
			return Renderer::overview( $entry['data'], $routes, $trend, $entry['fetched'], $entry['stale'], self::api_base() );
		} catch ( Api_Error $e ) {
			return self::fail( __( 'Budapest Transit Delays: the API is not available.', 'budapest-transit-delays' ) . ' ' . $e->getMessage() );
		}
	}

	/**
	 * Cached route catalogue.
	 *
	 * @param bool $force Refresh even if fresh.
	 * @throws Api_Error Without any copy of the catalogue.
	 */
	public static function routes( bool $force = false ): Routes {
		$entry = self::cache()->remember(
			'routes',
			self::TTL['routes'],
			static function () {
				return self::client()->routes();
			},
			$force
		);
		return new Routes( $entry['data'] );
	}

	/**
	 * Configured API base URL.
	 */
	public static function api_base(): string {
		$settings = get_option( self::OPTION, array() );
		$base     = is_array( $settings ) && ! empty( $settings['api_base'] ) ? (string) $settings['api_base'] : Api_Client::DEFAULT_BASE;
		return Api_Client::is_valid_base( $base ) ? $base : Api_Client::DEFAULT_BASE;
	}

	/**
	 * API client using the WordPress HTTP API.
	 */
	public static function client(): Api_Client {
		return new Api_Client(
			self::api_base(),
			static function ( string $url ): array {
				$response = wp_safe_remote_get(
					$url,
					array(
						'timeout'    => 5,
						'headers'    => array( 'Accept' => 'application/json' ),
						'user-agent' => 'BudapestTransitDelays-WordPress/' . BTDELAYS_VERSION . '; ' . home_url( '/' ),
					)
				);
				if ( is_wp_error( $response ) ) {
					throw new Api_Error( $response->get_error_message(), Api_Error::UNREACHABLE ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- escaped where it is displayed.
				}
				return array(
					'status' => (int) wp_remote_retrieve_response_code( $response ),
					'body'   => (string) wp_remote_retrieve_body( $response ),
				);
			}
		);
	}

	/**
	 * Cache of the configured API's responses.
	 */
	public static function cache(): Cache {
		return new Cache( null, self::api_base() );
	}

	/**
	 * Visitors see nothing on failure; editors see why.
	 *
	 * @param string $message Error message.
	 */
	private static function fail( string $message ): string {
		return current_user_can( 'edit_posts' ) ? Renderer::error( $message ) : '';
	}
}
