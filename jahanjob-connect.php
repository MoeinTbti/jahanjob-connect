<?php
/**
 * Plugin Name: JahanJob Connect
 * Plugin URI: https://jahanjob.com
 * Description: Connect JahanJob with external job providers such as Bundesagentur für Arbeit.
 * Version: 0.4.0
 * Author: Moein Tabatabaei
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: jahanjob-connect
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
|--------------------------------------------------------------------------
| Plugin Constants
|--------------------------------------------------------------------------
*/

define( 'JJC_VERSION', '0.4.0' );

define( 'JJC_PLUGIN_FILE', __FILE__ );

define( 'JJC_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );

define( 'JJC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

define( 'JJC_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/*
|--------------------------------------------------------------------------
| Core Classes
|--------------------------------------------------------------------------
*/

require_once JJC_PLUGIN_PATH . 'includes/class-loader.php';
require_once JJC_PLUGIN_PATH . 'includes/class-activator.php';
require_once JJC_PLUGIN_PATH . 'includes/class-deactivator.php';

/*
|--------------------------------------------------------------------------
| Activation / Deactivation
|--------------------------------------------------------------------------
*/

register_activation_hook(
	__FILE__,
	array( 'JJC_Activator', 'activate' )
);

register_deactivation_hook(
	__FILE__,
	array( 'JJC_Deactivator', 'deactivate' )
);

/*
|--------------------------------------------------------------------------
| Run Plugin
|--------------------------------------------------------------------------
*/

function jjc_run() {

	$loader = new JJC_Loader();

	$loader->run();

}

jjc_run();