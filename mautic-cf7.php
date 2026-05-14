<?php
/**
 * Plugin Name: Mautic CF7
 * Plugin URI: https://github.com/LPecanha/mautic-cf7
 * Description: Integre o seu Contact Form 7 com o Mautic DE GRAÇA.
 * Version: 1.0.0
 * Author: Lucas Peçanha
 * Author URI: https://github.com/LPecanha
 * Text Domain: mautic-cf7
 */

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly.


function mautic_cf7_addon() {
	require_once( __DIR__ . '/includes/plugin.php' );

	// Run the plugin
	\MauticCF7\Plugin::instance();
}

add_action( 'plugins_loaded', 'mautic_cf7_addon' );
