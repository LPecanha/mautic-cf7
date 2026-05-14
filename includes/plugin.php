<?php
namespace MauticCF7;

if ( ! defined( 'ABSPATH' ) ) exit;


final class Plugin {
	/**
	 * Addon Version
	 */
	const VERSION = '1.0.0';

	/**
	 * Minimum Contact Form 7 Version
	 */
	const MINIMUM_CF7_VERSION = '5.0';

	/**
	 * Minimum PHP Version
	 */
	const MINIMUM_PHP_VERSION = '7.3';


	/**
	 * Single instance of the class.
	 *
	 * @var \MauticCF7\Plugin
	 */
	private static $_instance = null;


	/**
	 * Ensures only one instance of the class is loaded or can be loaded.
	 */
	public static function instance() {
		if ( is_null( self::$_instance ) ) {
			self::$_instance = new self();
		}
		return self::$_instance;
	}


	/**
	 * Constructor
	 *
	 * Perform compatibility checks. If they pass, boot the integration.
	 */
	public function __construct() {
		if ( $this->is_compatible() ) {
			$this->init();
		}
	}


	/**
	 * Compatibility Checks
	 */
	public function is_compatible() {

		// Check if Contact Form 7 is installed and activated
		if ( ! defined( 'WPCF7_VERSION' ) ) {
			add_action( 'admin_notices', [ $this, 'admin_notice_missing_main_plugin' ] );
			return false;
		}

		// Check for required CF7 version
		if ( ! version_compare( WPCF7_VERSION, self::MINIMUM_CF7_VERSION, '>=' ) ) {
			add_action( 'admin_notices', [ $this, 'admin_notice_minimum_cf7_version' ] );
			return false;
		}

		// Check for required PHP version
		if ( version_compare( PHP_VERSION, self::MINIMUM_PHP_VERSION, '<' ) ) {
			add_action( 'admin_notices', [ $this, 'admin_notice_minimum_php_version' ] );
			return false;
		}

		return true;
	}


	/**
	 * Warning when the site doesn't have Contact Form 7 installed or activated.
	 */
	public function admin_notice_missing_main_plugin() {
		if ( isset( $_GET['activate'] ) ) unset( $_GET['activate'] );

		$message = sprintf(
			/* translators: 1: Plugin name 2: Contact Form 7 */
			esc_html__( '"%1$s" requires "%2$s" to be installed and active.', 'mautic-cf7' ),
			'<strong>' . esc_html__( 'Mautic CF7', 'mautic-cf7' ) . '</strong>',
			'<strong>' . esc_html__( 'Contact Form 7', 'mautic-cf7' ) . '</strong>'
		);

		printf( '<div class="notice notice-warning is-dismissible"><p>%1$s</p></div>', $message );
	}


	/**
	 * Warning when CF7 is below the minimum required version.
	 */
	public function admin_notice_minimum_cf7_version() {
		if ( isset( $_GET['activate'] ) ) unset( $_GET['activate'] );

		$message = sprintf(
			/* translators: 1: Plugin name 2: Contact Form 7 3: Required CF7 version */
			esc_html__( '"%1$s" requires "%2$s" version %3$s or higher.', 'mautic-cf7' ),
			'<strong>' . esc_html__( 'Mautic CF7', 'mautic-cf7' ) . '</strong>',
			'<strong>' . esc_html__( 'Contact Form 7', 'mautic-cf7' ) . '</strong>',
			self::MINIMUM_CF7_VERSION
		);

		printf( '<div class="notice notice-warning is-dismissible"><p>%1$s</p></div>', $message );
	}


	/**
	 * Warning when PHP is below the minimum required version.
	 */
	public function admin_notice_minimum_php_version() {
		if ( isset( $_GET['activate'] ) ) unset( $_GET['activate'] );

		$message = sprintf(
			/* translators: 1: Plugin name 2: PHP 3: Required PHP version */
			esc_html__( '"%1$s" requires "%2$s" version %3$s or higher.', 'mautic-cf7' ),
			'<strong>' . esc_html__( 'Mautic CF7', 'mautic-cf7' ) . '</strong>',
			'<strong>' . esc_html__( 'PHP', 'mautic-cf7' ) . '</strong>',
			self::MINIMUM_PHP_VERSION
		);

		printf( '<div class="notice notice-warning is-dismissible"><p>%1$s</p></div>', $message );
	}


	/**
	 * Initialize
	 *
	 * Load the integration. CF7 doesn't expose a "register form actions" hook
	 * like Elementor Pro, so we wire everything up directly: add the editor
	 * panel, persist settings, and hook the submission.
	 */
	public function init() {
		require_once( __DIR__ . '/integrations/Mautic_CF7_Integration.php' );
		new \Mautic_CF7_Integration();
	}
}
