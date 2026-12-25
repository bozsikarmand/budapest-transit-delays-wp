<?php
/**
 * Settings page.
 *
 * @package BudapestTransitDelays
 */

namespace BudapestTransitDelays;

/**
 * Settings → Budapest Transit Delays: the API base URL.
 */
class Settings {

	/**
	 * Register the setting and its field.
	 */
	public static function register(): void {
		register_setting(
			'budapest-transit-delays',
			Plugin::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( self::class, 'sanitize' ),
				'default'           => array( 'api_base' => Api_Client::DEFAULT_BASE ),
			)
		);
		add_settings_section( 'btdelays_api', __( 'Data source', 'budapest-transit-delays' ), '__return_false', 'budapest-transit-delays' );
		add_settings_field(
			'btdelays_api_base',
			__( 'API base URL', 'budapest-transit-delays' ),
			array( self::class, 'field' ),
			'budapest-transit-delays',
			'btdelays_api',
			array( 'label_for' => 'btdelays_api_base' )
		);
	}

	/**
	 * Add the page under Settings.
	 */
	public static function menu(): void {
		add_options_page( 'Budapest Transit Delays', 'Budapest Transit Delays', 'manage_options', 'budapest-transit-delays', array( self::class, 'page' ) );
	}

	/**
	 * Accept only a valid https URL and keep the saved one otherwise. An empty field restores the default.
	 *
	 * @param mixed $input Submitted value.
	 * @return array{api_base: string}
	 */
	public static function sanitize( $input ): array {
		$typed = is_array( $input ) && isset( $input['api_base'] ) ? trim( (string) $input['api_base'] ) : '';
		if ( '' === $typed ) {
			add_settings_error( Plugin::OPTION, 'btdelays_api_base', __( 'The default API base URL was restored.', 'budapest-transit-delays' ), 'success' );
			return array( 'api_base' => Api_Client::DEFAULT_BASE );
		}
		$base = untrailingslashit( esc_url_raw( $typed, array( 'https' ) ) );
		if ( '' === $base || ! Api_Client::is_valid_base( $base ) ) {
			add_settings_error( Plugin::OPTION, 'btdelays_api_base', __( 'The API base URL must be an https URL. The previous address was kept.', 'budapest-transit-delays' ) );
			$base = Plugin::api_base();
		}
		return array( 'api_base' => $base );
	}

	/**
	 * URL input.
	 */
	public static function field(): void {
		printf(
			'<input type="url" class="regular-text code" id="btdelays_api_base" name="%1$s[api_base]" value="%2$s" /><p class="description">%3$s</p>',
			esc_attr( Plugin::OPTION ),
			esc_attr( Plugin::api_base() ),
			esc_html__( 'Any instance of the Budapest Transit Delays Workers API. Leave the default unless you run your own.', 'budapest-transit-delays' )
		);
	}

	/**
	 * Page body.
	 */
	public static function page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div class="wrap"><h1>Budapest Transit Delays</h1><form method="post" action="options.php">';
		settings_fields( 'budapest-transit-delays' );
		do_settings_sections( 'budapest-transit-delays' );
		submit_button();
		echo '</form><p>';
		printf(
			/* translators: 1: shortcode example, 2: shortcode example. */
			esc_html__( 'Use the Budapest Transit Delays blocks in the editor, or the shortcodes %1$s and %2$s.', 'budapest-transit-delays' ),
			'<code>[budapest_transit_line line="1"]</code>',
			'<code>[budapest_transit_overview]</code>'
		);
		echo '</p></div>';
	}
}
