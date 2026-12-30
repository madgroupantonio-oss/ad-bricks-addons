<?php
/**
 * Plugin Name: SupermegaYeah toolkit
 * Description: Tutto ciò che ho sempre desiderato dai plugin WordPress, racchiuso in un unico kit.
 * Version: 0.15.10
 * Author: Antonio Della Ragione
 * Text Domain: ad-bricks-addons
 * Update URI: https://github.com/madgroupantonio-oss/ad-bricks-addons
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AD_ADDONS_VERSION', '0.15.10' );
define( 'AD_ADDONS_DIR', plugin_dir_path( __FILE__ ) );
define( 'AD_ADDONS_URL', plugin_dir_url( __FILE__ ) );

require_once AD_ADDONS_DIR . 'includes/i18n.php';
require_once AD_ADDONS_DIR . 'includes/modules.php';
require_once AD_ADDONS_DIR . 'includes/settings.php';
require_once AD_ADDONS_DIR . 'includes/transfer.php';
require_once AD_ADDONS_DIR . 'includes/guide.php';
require_once AD_ADDONS_DIR . 'includes/updates.php';

add_action( 'plugins_loaded', 'ad_addons_load_modules' );
