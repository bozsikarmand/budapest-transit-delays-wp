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

// For the CLI tests: responses come from $GLOBALS['btd_http'], keyed by path; anything else is a 503.
define( 'BTDELAYS_VERSION', 'test' );

class WP_CLI {
	public static function log( $message ) {}
	public static function warning( $message ) {}
	public static function success( $message ) {}
	public static function error( $message ) {
		throw new RuntimeException( $message );
	}
}
function get_option( $name, $default_value = false ) {
	return $GLOBALS['btd_option'] ?? $default_value;
}
function home_url( $path = '' ) {
	return 'https://example.test' . $path;
}
function wp_safe_remote_get( $url, $args = array() ) {
	return $GLOBALS['btd_http'][ parse_url( $url, PHP_URL_PATH ) ] ?? null;
}
function is_wp_error( $thing ) {
	return false;
}
function wp_remote_retrieve_response_code( $response ) {
	return null === $response ? 503 : 200;
}
function wp_remote_retrieve_body( $response ) {
	return (string) $response;
}

// For the cache lock.
define( 'DB_NAME', 'test' );

class Fake_Wpdb {
	public $prefix        = 'wp_';
	public $held          = 0;
	public $busy          = false;
	public $while_waiting = null;

	public function suppress_errors( $suppress = true ) {
		return false;
	}
	public function prepare( $query, ...$args ) {
		return $query;
	}
	public function get_var( $query ) {
		if ( str_contains( $query, 'RELEASE_LOCK' ) ) {
			--$this->held;
			return '1';
		}
		if ( $this->busy ) {
			return '0';
		}
		if ( $this->while_waiting ) {
			( $this->while_waiting )();
		}
		++$this->held;
		return '1';
	}
}
$GLOBALS['wpdb'] = new Fake_Wpdb();

function wp_using_ext_object_cache() {
	return false;
}
function wp_cache_delete( $key, $group = '' ) {
	return true;
}

// For the settings tests.
function esc_url_raw( $url, $protocols = null ) {
	return in_array( parse_url( $url, PHP_URL_SCHEME ), $protocols, true ) ? $url : '';
}
function untrailingslashit( $value ) {
	return rtrim( $value, '/' );
}
function add_settings_error( $setting, $code, $message, $type = 'error' ) {
	$GLOBALS['btd_errors'] += 'error' === $type ? 1 : 0;
}
