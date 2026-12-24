<?php
/**
 * WP-CLI commands.
 *
 * @package BudapestTransitDelays
 */

namespace BudapestTransitDelays;

/**
 * Inspect and refresh Budapest Transit Delays data.
 */
class Cli {

	/**
	 * Check the API and show the configured base URL.
	 *
	 * ## EXAMPLES
	 *
	 *     wp transit-delays status
	 *
	 * @param array<int, string>    $args       Positional arguments.
	 * @param array<string, string> $assoc_args Named arguments.
	 */
	public function status( $args, $assoc_args ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- WP-CLI passes both.
		\WP_CLI::log( 'API base: ' . Plugin::api_base() );
		try {
			$overview = Plugin::client()->overview();
		} catch ( Api_Error $e ) {
			\WP_CLI::error( 'API not reachable: ' . $e->getMessage() );
			return;
		}
		\WP_CLI::success(
			sprintf(
				'API reachable. Data minute %s (Budapest time), %d lines with data, collector uptime today %s%%.',
				isset( $overview['perc'] ) ? Renderer::budapest_time( (string) $overview['perc'] ) : '?',
				(int) ( $overview['kpis']['jaratok_szama'] ?? 0 ),
				isset( $overview['uptime'] ) ? (string) $overview['uptime'] : '?'
			)
		);
	}

	/**
	 * Refresh the cached overview, route catalogue and the given lines.
	 *
	 * ## OPTIONS
	 *
	 * [<line>...]
	 * : Route ids or short names to refresh as well.
	 *
	 * ## EXAMPLES
	 *
	 *     wp transit-delays refresh 1 M2 7
	 *
	 * @param array<int, string>    $args       Positional arguments.
	 * @param array<string, string> $assoc_args Named arguments.
	 */
	public function refresh( $args, $assoc_args ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- WP-CLI passes both.
		$failed = 0;
		foreach ( array( 'overview', 'routes' ) as $key ) {
			$failed += self::refresh_key( $key, $key, array( Plugin::client(), $key ) ) ? 0 : 1;
		}

		try {
			$routes = Plugin::routes();
		} catch ( Api_Error $e ) {
			\WP_CLI::error( $e->getMessage() );
			return;
		}
		foreach ( $args as $line ) {
			$id = $routes->resolve( $line );
			if ( null === $id ) {
				\WP_CLI::warning( "Unknown line: $line" );
				++$failed;
				continue;
			}
			$fetch   = static function () use ( $id ) {
				return Plugin::client()->line( $id );
			};
			$failed += self::refresh_key( 'line:' . $id, 'line', $fetch ) ? 0 : 1;
		}
		if ( $failed > 0 ) {
			\WP_CLI::error( "$failed item(s) not refreshed." );
		}
		\WP_CLI::success( 'Done.' );
	}

	/**
	 * Refresh one cache entry and report the outcome.
	 *
	 * @param string   $key   Cache key.
	 * @param string   $type  Key of Plugin::TTL.
	 * @param callable $fetch Returns fresh data or throws.
	 */
	private static function refresh_key( string $key, string $type, callable $fetch ): bool {
		try {
			$entry = Plugin::cache()->remember( $key, Plugin::TTL[ $type ], $fetch, true );
		} catch ( Api_Error $e ) {
			\WP_CLI::warning( "$key: refresh failed: " . $e->getMessage() );
			return false;
		}
		if ( $entry['stale'] ) {
			\WP_CLI::warning( "$key: refresh failed, stale copy kept." );
			return false;
		}
		\WP_CLI::log( "Refreshed $key." );
		return true;
	}

	/**
	 * Print the summary a line widget would show.
	 *
	 * ## OPTIONS
	 *
	 * <line>
	 * : Route id or short name.
	 *
	 * [--hours=<hours>]
	 * : Window length, 1–72.
	 * ---
	 * default: 24
	 * ---
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp transit-delays line 1 --hours=6
	 *
	 * @param array<int, string>    $args       Positional arguments.
	 * @param array<string, string> $assoc_args Named arguments.
	 */
	public function line( $args, $assoc_args ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- WP-CLI passes both.
		try {
			$routes = Plugin::routes();
			$id     = $routes->resolve( $args[0] );
			if ( null === $id ) {
				\WP_CLI::error( 'Unknown line: ' . $args[0] );
				return;
			}
			$summary = Line_Summary::from_payload( Plugin::client()->line( $id ), time(), (int) ( $assoc_args['hours'] ?? 24 ) );
		} catch ( Api_Error $e ) {
			\WP_CLI::error( $e->getMessage() );
			return;
		}
		$share = $summary->late_share();
		$row   = array(
			'line'           => $routes->label( $id ),
			'route_id'       => $id,
			'observations'   => $summary->observations,
			'late_share_pct' => null === $share ? null : round( $share * 100, 1 ),
			'mean_delay_s'   => $summary->mean_delay,
			'latest_hour'    => null === $summary->latest_hour ? null : Renderer::budapest_time( $summary->latest_hour . ':00', 'Y-m-d H' ),
			'latest_median'  => $summary->latest_median,
			'latest_p90'     => $summary->latest_p90,
		);
		\WP_CLI\Utils\format_items( $assoc_args['format'] ?? 'table', array( $row ), array_keys( $row ) );
	}
}
