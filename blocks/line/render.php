<?php
/**
 * Server-side render of the line block.
 *
 * @package BudapestTransitDelays
 *
 * @var array<string, mixed> $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$btdelays_html = BudapestTransitDelays\Plugin::render_line(
	(string) ( $attributes['line'] ?? '' ),
	(int) ( $attributes['hours'] ?? 24 ),
	! empty( $attributes['showStops'] )
);
if ( '' !== $btdelays_html ) {
	// The widget HTML is escaped by Renderer.
	echo '<div ' . get_block_wrapper_attributes() . '>' . $btdelays_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
