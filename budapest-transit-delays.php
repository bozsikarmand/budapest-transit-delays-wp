<?php
/**
 * Plugin Name:       Budapest Transit Delays
 * Plugin URI:        https://github.com/bozsikarmand/budapest-transit-delays-wp
 * Description:       Blocks and shortcodes that show how punctual Budapest public transport lines are, from the open Budapest Transit Delays API.
 * Version:           0.2.3
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            Armand Viktor Bozsik
 * Author URI:        https://armands.dev
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       budapest-transit-delays
 * Domain Path:       /languages
 *
 * @package BudapestTransitDelays
 */

defined( 'ABSPATH' ) || exit;

define( 'BTDELAYS_VERSION', '0.2.3' );
define( 'BTDELAYS_FILE', __FILE__ );
define( 'BTDELAYS_DIR', plugin_dir_path( __FILE__ ) );

require_once BTDELAYS_DIR . 'src/autoload.php';

BudapestTransitDelays\Plugin::boot();
