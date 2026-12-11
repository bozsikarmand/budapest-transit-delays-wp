<?php
/**
 * Settings page.
 *
 * @package Kesesfigyelo
 */

namespace Kesesfigyelo;

/**
 * Settings → Késésfigyelő: the API base URL.
 */
class Settings {

	/**
	 * Register the setting and its field.
	 */
	public static function register(): void {
		register_setting(
			'kesesfigyelo',
			Plugin::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( self::class, 'sanitize' ),
				'default'           => array( 'api_base' => Api_Client::DEFAULT_BASE ),
			)
		);
		add_settings_section( 'kesesfigyelo_api', __( 'Data source', 'kesesfigyelo' ), '__return_false', 'kesesfigyelo' );
		add_settings_field(
			'kesesfigyelo_api_base',
			__( 'API base URL', 'kesesfigyelo' ),
			array( self::class, 'field' ),
			'kesesfigyelo',
			'kesesfigyelo_api',
			array( 'label_for' => 'kesesfigyelo_api_base' )
		);
	}

	/**
	 * Add the page under Settings.
	 */
	public static function menu(): void {
		add_options_page( 'Késésfigyelő', 'Késésfigyelő', 'manage_options', 'kesesfigyelo', array( self::class, 'page' ) );
	}

	/**
	 * Keep only a valid https URL; fall back to the default otherwise.
	 *
	 * @param mixed $input Submitted value.
	 * @return array{api_base: string}
	 */
	public static function sanitize( $input ): array {
		$base = is_array( $input ) && isset( $input['api_base'] ) ? esc_url_raw( trim( (string) $input['api_base'] ), array( 'https' ) ) : '';
		$base = untrailingslashit( $base );
		if ( '' === $base || ! Api_Client::is_valid_base( $base ) ) {
			add_settings_error( Plugin::OPTION, 'kesesfigyelo_api_base', __( 'The API base URL must be an https URL. The default was kept.', 'kesesfigyelo' ) );
			$base = Api_Client::DEFAULT_BASE;
		}
		return array( 'api_base' => $base );
	}

	/**
	 * URL input.
	 */
	public static function field(): void {
		printf(
			'<input type="url" class="regular-text code" id="kesesfigyelo_api_base" name="%1$s[api_base]" value="%2$s" /><p class="description">%3$s</p>',
			esc_attr( Plugin::OPTION ),
			esc_attr( Plugin::api_base() ),
			esc_html__( 'Any instance of the Késésfigyelő Workers API. Leave the default unless you run your own.', 'kesesfigyelo' )
		);
	}

	/**
	 * Page body.
	 */
	public static function page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div class="wrap"><h1>Késésfigyelő</h1><form method="post" action="options.php">';
		settings_fields( 'kesesfigyelo' );
		do_settings_sections( 'kesesfigyelo' );
		submit_button();
		echo '</form><p>';
		printf(
			/* translators: 1: shortcode example, 2: shortcode example. */
			esc_html__( 'Use the Késésfigyelő blocks in the editor, or the shortcodes %1$s and %2$s.', 'kesesfigyelo' ),
			'<code>[kesesfigyelo_line line="1"]</code>',
			'<code>[kesesfigyelo_overview]</code>'
		);
		echo '</p></div>';
	}
}
