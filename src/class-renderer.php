<?php
/**
 * HTML output of the widgets.
 *
 * @package BudapestTransitDelays
 */

namespace BudapestTransitDelays;

/**
 * Renders escaped HTML. Holds no state and makes no requests.
 */
class Renderer {

	/**
	 * Line reliability widget.
	 *
	 * @param Line_Summary $summary Statistics.
	 * @param string       $label   Line label, e.g. "1".
	 * @param string|null  $color   Hex colour without '#'.
	 * @param int          $hours   Window length.
	 * @param bool         $stops   Whether to list the worst stops.
	 * @param int          $fetched Unix time the data was fetched.
	 * @param bool         $stale   Whether the data is a stale copy.
	 * @param string       $source  Site the data comes from.
	 */
	public static function line( Line_Summary $summary, string $label, ?string $color, int $hours, bool $stops, int $fetched, bool $stale, string $source = Api_Client::DEFAULT_BASE ): string {
		$title = sprintf(
			/* translators: %d: number of hours. */
			_n( 'Reliability over the last %d hour', 'Reliability over the last %d hours', $hours, 'budapest-transit-delays' ),
			$hours
		);

		$html  = '<div class="btd btd-line">';
		$html .= '<div class="btd-head">' . self::badge( $label, $color ) . '<span class="btd-title">' . esc_html( $title ) . '</span></div>';

		if ( 0 === $summary->observations ) {
			$html .= '<p class="btd-empty">' . esc_html__( 'No observations for this line in the selected period.', 'budapest-transit-delays' ) . '</p>';
			return $html . self::footer( $fetched, $stale, $source ) . '</div>';
		}

		$items = array(
			array(
				__( 'Late (5 min or more)', 'budapest-transit-delays' ),
				self::percent( (float) $summary->late_share() ),
			),
			array(
				__( 'Mean delay', 'budapest-transit-delays' ),
				self::delay( (int) $summary->mean_delay ),
			),
		);
		if ( null !== $summary->latest_median ) {
			$items[] = array(
				sprintf(
					/* translators: %d: hour of the day (0–23); the figure covers that full hour. */
					__( 'Median delay, %1$02d:00–%1$02d:59', 'budapest-transit-delays' ),
					(int) self::budapest_time( $summary->latest_hour . ':00', 'G' )
				),
				self::delay( $summary->latest_median ),
			);
		}
		if ( null !== $summary->latest_p90 ) {
			$items[] = array(
				__( '90th percentile, same hour', 'budapest-transit-delays' ),
				self::delay( $summary->latest_p90 ),
			);
		}
		$html .= self::kpis( $items );

		$medians = array_column( $summary->series, 'median' );
		if ( count( $medians ) >= 2 ) {
			$html .= self::sparkline(
				$medians,
				sprintf(
				/* translators: 1: number of hours, 2: lowest median, 3: highest median. */
					__( 'Hourly median delay over %1$d hours, between %2$s and %3$s.', 'budapest-transit-delays' ),
					count( $medians ),
					self::delay( (int) min( $medians ) ),
					self::delay( (int) max( $medians ) )
				)
			);
		}

		if ( $stops && array() !== $summary->worst_stops ) {
			$html .= '<p class="btd-sub">' . esc_html__( 'Stops with the highest mean delay', 'budapest-transit-delays' ) . '</p><ol class="btd-stops">';
			foreach ( $summary->worst_stops as $stop ) {
				$html .= '<li><span>' . esc_html( $stop['name'] ) . '</span> <span class="btd-num">' . esc_html( self::delay( $stop['mean'] ) ) . '</span></li>';
			}
			$html .= '</ol>';
		}

		return $html . self::footer( $fetched, $stale, $source ) . '</div>';
	}

	/**
	 * Network overview widget.
	 *
	 * @param array<string, mixed> $overview Response of /api/overview.
	 * @param Routes|null          $routes   Catalogue for line labels.
	 * @param bool                 $trend    Whether to draw the 24-hour trend.
	 * @param int                  $fetched  Unix time the data was fetched.
	 * @param bool                 $stale    Whether the data is a stale copy.
	 * @param string               $source   Site the data comes from.
	 */
	public static function overview( array $overview, ?Routes $routes, bool $trend, int $fetched, bool $stale, string $source = Api_Client::DEFAULT_BASE ): string {
		$kpis = is_array( $overview['kpis'] ?? null ) ? $overview['kpis'] : array();

		$html  = '<div class="btd btd-overview">';
		$html .= '<div class="btd-head"><span class="btd-title">' . esc_html__( 'Budapest public transport right now', 'budapest-transit-delays' ) . '</span></div>';

		$items = array();
		if ( isset( $kpis['halozati_med'] ) ) {
			$items[] = array( __( 'Network median delay', 'budapest-transit-delays' ), self::delay( (int) $kpis['halozati_med'] ) );
		}
		if ( isset( $kpis['jaratok_szama'], $kpis['kesesben'] ) ) {
			$items[] = array(
				__( 'Lines running late', 'budapest-transit-delays' ),
				sprintf(
					/* translators: 1: lines with a median delay of 5 minutes or more, 2: lines with data. */
					__( '%1$s of %2$s', 'budapest-transit-delays' ),
					number_format_i18n( (int) $kpis['kesesben'] ),
					number_format_i18n( (int) $kpis['jaratok_szama'] )
				),
			);
		}
		if ( isset( $kpis['jarmuvek'] ) ) {
			$items[] = array( __( 'Vehicle positions this minute', 'budapest-transit-delays' ), number_format_i18n( (int) $kpis['jarmuvek'] ) );
		}
		if ( isset( $kpis['legrosszabb']['route'], $kpis['legrosszabb']['med'], $kpis['legrosszabb']['n'] ) ) {
			$id      = (string) $kpis['legrosszabb']['route'];
			$n       = (int) $kpis['legrosszabb']['n'];
			$items[] = array(
				__( 'Worst line now', 'budapest-transit-delays' ),
				sprintf(
					/* translators: 1: line label, 2: median delay, 3: number of vehicles the median is based on. */
					_n( '%1$s (median %2$s, %3$s vehicle)', '%1$s (median %2$s, %3$s vehicles)', $n, 'budapest-transit-delays' ),
					$routes ? $routes->label( $id ) : $id,
					self::delay( (int) $kpis['legrosszabb']['med'] ),
					number_format_i18n( $n )
				),
			);
		}
		if ( isset( $overview['uptime'] ) ) {
			$items[] = array( __( 'Collector uptime today', 'budapest-transit-delays' ), self::percent( (int) $overview['uptime'] / 100 ) );
		}
		$html .= self::kpis( $items );

		if ( $trend && is_array( $overview['trend'] ?? null ) ) {
			$rows = array_filter(
				$overview['trend'],
				static function ( $row ) {
					return is_array( $row ) && isset( $row['ora'], $row['med'] );
				}
			);
			usort(
				$rows,
				static function ( $a, $b ) {
					return strcmp( (string) $a['ora'], (string) $b['ora'] );
				}
			);
			$medians = array_map( 'intval', array_column( $rows, 'med' ) );
			if ( count( $medians ) >= 2 ) {
				$html .= self::sparkline(
					$medians,
					sprintf(
						/* translators: 1: number of hours, 2: lowest median, 3: highest median. */
						__( 'Hourly network median delay over %1$d hours, between %2$s and %3$s.', 'budapest-transit-delays' ),
						count( $medians ),
						self::delay( min( $medians ) ),
						self::delay( max( $medians ) )
					)
				);
			}
		}

		$as_of = isset( $overview['perc'] ) ? self::budapest_time( (string) $overview['perc'] ) : null;
		return $html . self::footer( $fetched, $stale, $source, $as_of ) . '</div>';
	}

	/**
	 * Error box, shown only to users who can edit posts.
	 *
	 * @param string $message Message.
	 */
	public static function error( string $message ): string {
		return '<div class="btd btd-error" role="alert">' . esc_html( $message ) . '</div>';
	}

	/**
	 * Human-readable delay, e.g. "2 min 05 s" or "−45 s" for early running.
	 *
	 * @param int $seconds Delay in seconds; negative means early.
	 */
	public static function delay( int $seconds ): string {
		$sign = $seconds < 0 ? '−' : '';
		$abs  = abs( $seconds );
		if ( $abs < 60 ) {
			/* translators: 1: sign, 2: seconds. */
			return sprintf( __( '%1$s%2$d s', 'budapest-transit-delays' ), $sign, $abs );
		}
		/* translators: 1: sign, 2: minutes, 3: seconds (two digits). */
		return sprintf( __( '%1$s%2$d min %3$02d s', 'budapest-transit-delays' ), $sign, intdiv( $abs, 60 ), $abs % 60 );
	}

	/**
	 * Convert an API time from UTC to Budapest time.
	 *
	 * @param string $utc    "Y-m-d H:i" in UTC.
	 * @param string $format Output date format.
	 */
	public static function budapest_time( string $utc, string $format = 'Y-m-d H:i' ): string {
		$time = \DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $utc, new \DateTimeZone( 'UTC' ) );
		return $time ? $time->setTimezone( new \DateTimeZone( 'Europe/Budapest' ) )->format( $format ) : $utc;
	}

	/**
	 * Percentage with one decimal.
	 *
	 * @param float $share Share between 0 and 1.
	 */
	public static function percent( float $share ): string {
		return number_format_i18n( $share * 100, 1 ) . '%';
	}

	/**
	 * Inline SVG line chart of a series.
	 *
	 * @param array<int, int> $values Values, oldest first.
	 * @param string          $label  Accessible description.
	 */
	public static function sparkline( array $values, string $label ): string {
		$values = array_values( $values );
		$count  = count( $values );
		if ( $count < 2 ) {
			return '';
		}
		$width  = 240;
		$height = 48;
		$low    = min( 0, min( $values ) );
		$high   = max( $values );
		$span   = max( 1, $high - $low );
		$points = array();
		foreach ( $values as $i => $value ) {
			$x        = $i * $width / ( $count - 1 );
			$y        = $height - 2 - ( $value - $low ) * ( $height - 4 ) / $span;
			$points[] = sprintf( '%.1f,%.1f', $x, $y );
		}
		$zero = $height - 2 - ( 0 - $low ) * ( $height - 4 ) / $span;

		return sprintf(
			'<svg class="btd-spark" viewBox="0 0 %1$d %2$d" preserveAspectRatio="none" role="img" aria-label="%3$s"><title>%3$s</title><line x1="0" x2="%1$d" y1="%4$.1f" y2="%4$.1f" class="btd-zero"/><polyline points="%5$s" fill="none" vector-effect="non-scaling-stroke"/></svg>',
			$width,
			$height,
			esc_attr( $label ),
			$zero,
			esc_attr( implode( ' ', $points ) )
		);
	}

	/**
	 * Coloured line badge with readable text colour.
	 *
	 * @param string      $label Line label.
	 * @param string|null $color Hex colour without '#'.
	 */
	private static function badge( string $label, ?string $color ): string {
		if ( null === $color ) {
			return '<span class="btd-badge">' . esc_html( $label ) . '</span>';
		}
		$r    = hexdec( substr( $color, 0, 2 ) );
		$g    = hexdec( substr( $color, 2, 2 ) );
		$b    = hexdec( substr( $color, 4, 2 ) );
		$text = ( 0.299 * $r + 0.587 * $g + 0.114 * $b ) > 150 ? '#000' : '#fff';
		return sprintf(
			'<span class="btd-badge" style="background:#%s;color:%s">%s</span>',
			esc_attr( $color ),
			esc_attr( $text ),
			esc_html( $label )
		);
	}

	/**
	 * Definition list of figures.
	 *
	 * @param array<int, array{0: string, 1: string}> $items Label and value pairs.
	 */
	private static function kpis( array $items ): string {
		$html = '<dl class="btd-kpis">';
		foreach ( $items as $item ) {
			$html .= '<div><dt>' . esc_html( $item[0] ) . '</dt><dd class="btd-num">' . esc_html( $item[1] ) . '</dd></div>';
		}
		return $html . '</dl>';
	}

	/**
	 * Source and freshness line.
	 *
	 * @param int         $fetched Unix time the data was fetched.
	 * @param bool        $stale   Whether the data is a stale copy.
	 * @param string      $source  Site the data comes from.
	 * @param string|null $as_of   Data minute in Budapest time.
	 */
	private static function footer( int $fetched, bool $stale, string $source, ?string $as_of = null ): string {
		if ( null !== $as_of ) {
			/* translators: %s: date and time in Budapest. */
			$when = sprintf( __( 'Data as of %s (Budapest time).', 'budapest-transit-delays' ), $as_of );
		} else {
			/* translators: %s: date and time. */
			$when = sprintf( __( 'Fetched %s.', 'budapest-transit-delays' ), wp_date( 'Y-m-d H:i', $fetched ) );
		}

		$html  = '<p class="btd-foot">' . esc_html( $when ) . ' ';
		$html .= sprintf(
			/* translators: %s: link to the Budapest Transit Delays website. */
			esc_html__( 'Source: BKK GTFS Realtime, processed by %s.', 'budapest-transit-delays' ),
			'<a href="' . esc_url( rtrim( $source, '/' ) . '/' ) . '">Budapest Transit Delays</a>'
		);
		if ( $stale ) {
			$html .= ' <span class="btd-stale">' . esc_html__( 'The API is not responding; showing the last saved data.', 'budapest-transit-delays' ) . '</span>';
		}
		return $html . '</p>';
	}
}
