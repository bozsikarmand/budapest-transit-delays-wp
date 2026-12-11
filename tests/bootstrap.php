<?php
/**
 * Minimal WordPress stand-ins so the pure classes can be tested without WordPress.
 */

define( 'ABSPATH', __DIR__ . '/' );

require __DIR__ . '/../src/autoload.php';

$GLOBALS['btd_transients'] = array();

function get_transient( $name ) {
	return $GLOBALS['btd_transients'][ $name ] ?? false;
}
function set_transient( $name, $value, $expiration = 0 ) {
	$GLOBALS['btd_transients'][ $name ] = $value;
	return true;
}
function delete_transient( $name ) {
	unset( $GLOBALS['btd_transients'][ $name ] );
	return true;
}
function __( $text, $domain = 'default' ) {
	return $text;
}
function esc_html__( $text, $domain = 'default' ) {
	return esc_html( $text );
}
function _n( $single, $plural, $number, $domain = 'default' ) {
	return 1 === (int) $number ? $single : $plural;
}
function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}
function esc_attr( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}
function esc_url( $url ) {
	return htmlspecialchars( (string) $url, ENT_QUOTES, 'UTF-8' );
}
function number_format_i18n( $number, $decimals = 0 ) {
	return number_format( (float) $number, $decimals, '.', ',' );
}
function wp_date( $format, $timestamp = null ) {
	return gmdate( $format, $timestamp ?? time() );
}
