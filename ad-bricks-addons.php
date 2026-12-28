<?php
/**
 * Plugin Name: AD Bricks Addons
 * Description: Un unico plugin con gli add-on per Bricks e SNN Child. Ogni funzione è un modulo che si accende e si spegne.
 * Version: 0.6.0
 * Author: Antonio Della Ragione
 * Text Domain: ad-bricks-addons
 * Update URI: https://github.com/madgroupantonio-oss/ad-bricks-addons
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AD_ADDONS_VERSION', '0.6.0' );
define( 'AD_ADDONS_DIR', plugin_dir_path( __FILE__ ) );
define( 'AD_ADDONS_URL', plugin_dir_url( __FILE__ ) );

require_once AD_ADDONS_DIR . 'includes/modules.php';
require_once AD_ADDONS_DIR . 'includes/settings.php';
require_once AD_ADDONS_DIR . 'includes/transfer.php';
require_once AD_ADDONS_DIR . 'includes/updates.php';

add_action( 'plugins_loaded', 'ad_addons_load_modules' );
