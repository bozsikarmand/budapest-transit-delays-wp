<?php
/**
 * Plugin Name:       Késésfigyelő – Budapest Transit Reliability
 * Plugin URI:        https://github.com/bozsikarmand/budapest-transit-delays-wp
 * Description:       Blocks and shortcodes that show how punctual Budapest public transport lines are, from the open Késésfigyelő API.
 * Version:           0.1.1
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            Armand Viktor Bozsik
 * Author URI:        https://armands.dev
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       kesesfigyelo
 * Domain Path:       /languages
 *
 * @package Kesesfigyelo
 */

defined( 'ABSPATH' ) || exit;

define( 'KESESFIGYELO_VERSION', '0.1.1' );
define( 'KESESFIGYELO_FILE', __FILE__ );
define( 'KESESFIGYELO_DIR', plugin_dir_path( __FILE__ ) );

require_once KESESFIGYELO_DIR . 'src/autoload.php';

Kesesfigyelo\Plugin::boot();
