<?php
/**
 * Server-side render of the overview block.
 *
 * @package Kesesfigyelo
 *
 * @var array<string, mixed> $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$kesesfigyelo_html = Kesesfigyelo\Plugin::render_overview( ! empty( $attributes['showTrend'] ) );
if ( '' !== $kesesfigyelo_html ) {
	// The widget HTML is escaped by Renderer.
	echo '<div ' . get_block_wrapper_attributes() . '>' . $kesesfigyelo_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
