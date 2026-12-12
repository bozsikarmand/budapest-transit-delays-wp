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
				'API reachable. Data minute %s, %d lines with data, collector uptime today %s%%.',
				(string) ( $overview['perc'] ?? '?' ),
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
		$cache = Plugin::cache();
		try {
			$routes = Plugin::routes( true );
			$cache->remember(
				'overview',
				Plugin::TTL['overview'],
				static function () {
					return Plugin::client()->overview();
				},
				true
			);
		} catch ( Api_Error $e ) {
			\WP_CLI::error( $e->getMessage() );
			return;
		}
		\WP_CLI::log( 'Refreshed overview and route catalogue.' );

		$failed = 0;
		foreach ( $args as $line ) {
			$id = $routes->resolve( $line );
			if ( null === $id ) {
				\WP_CLI::warning( "Unknown line: $line" );
				++$failed;
				continue;
			}
			$entry = $cache->remember(
				'line:' . $id,
				Plugin::TTL['line'],
				static function () use ( $id ) {
					return Plugin::client()->line( $id );
				},
				true
			);
			if ( $entry['stale'] ) {
				\WP_CLI::warning( "Line $line ($id): refresh failed, stale copy kept." );
				++$failed;
				continue;
			}
			\WP_CLI::log( "Refreshed line $line ($id)." );
		}
		if ( $failed > 0 ) {
			\WP_CLI::error( "$failed line(s) not refreshed." );
		}
		\WP_CLI::success( 'Done.' );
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
			$summary = Line_Summary::from_payload( Plugin::client()->line( $id ), (int) ( $assoc_args['hours'] ?? 24 ) );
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
			'latest_hour'    => $summary->latest_hour,
			'latest_median'  => $summary->latest_median,
			'latest_p90'     => $summary->latest_p90,
		);
		\WP_CLI\Utils\format_items( $assoc_args['format'] ?? 'table', array( $row ), array_keys( $row ) );
	}
}
