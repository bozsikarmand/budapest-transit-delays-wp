<?php
/**
 * Server-side render of the line block.
 *
 * @package Kesesfigyelo
 *
 * @var array<string, mixed> $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$kesesfigyelo_html = Kesesfigyelo\Plugin::render_line(
	(string) ( $attributes['line'] ?? '' ),
	(int) ( $attributes['hours'] ?? 24 ),
	! empty( $attributes['showStops'] )
);
if ( '' !== $kesesfigyelo_html ) {
	// The widget HTML is escaped by Renderer.
	echo '<div ' . get_block_wrapper_attributes() . '>' . $kesesfigyelo_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
