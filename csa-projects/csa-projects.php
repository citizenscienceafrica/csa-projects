<?php
/**
 * Plugin Name:       CSA Projects
 * Plugin URI:        https://citizenscienceafrica.org/citizen-science-project-platform/
 * Description:       The Africa Citizen Science Project Platform, a directory of citizen-science projects people in Africa can join: public submission with moderation, filters, project pages, a one-off seed import from the European Citizen Science Platform, and a PPSR Core export.
 * Version:           1.1.2
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            CitizenScienceAfrica
 * License:           GPL-2.0-or-later
 * Text Domain:       csa-projects
 * Domain Path:       /languages
 */

defined( 'ABSPATH' ) || exit;

define( 'CSAP_VERSION', '1.1.2' );
define( 'CSAP_FILE', __FILE__ );
define( 'CSAP_DIR', plugin_dir_path( __FILE__ ) );
define( 'CSAP_URL', plugin_dir_url( __FILE__ ) );
define( 'CSAP_PT', 'csa_project' );
define( 'CSAP_PAGE_SLUG', 'citizen-science-project-platform' );

require_once CSAP_DIR . 'includes/vocab.php';
require_once CSAP_DIR . 'includes/i18n.php';
require_once CSAP_DIR . 'includes/post-type.php';
require_once CSAP_DIR . 'includes/fields.php';
require_once CSAP_DIR . 'includes/submit.php';
require_once CSAP_DIR . 'includes/directory.php';
require_once CSAP_DIR . 'includes/single.php';
require_once CSAP_DIR . 'includes/export.php';

if ( is_admin() ) {
	require_once CSAP_DIR . 'includes/admin.php';
	require_once CSAP_DIR . 'includes/import.php';
}

register_activation_hook( __FILE__, 'csap_activate' );
register_deactivation_hook( __FILE__, 'csap_deactivate' );

/**
 * Plugin settings with defaults.
 */
function csap_settings() {
	$defaults = array(
		'licence'          => 'CC BY 4.0',
		'licence_url'      => 'https://creativecommons.org/licenses/by/4.0/',
		'notify_emails'    => '',
		'rate_limit'       => 5,
		'per_page'         => 24,
		'submit_page_url'  => '',
		'directory_url'    => '',
		'image_in_content' => 0,
	);
	$saved = get_option( 'csap_settings', array() );
	$s     = wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
	// Pages created on activation, unless an address was set in Settings.
	$pages = get_option( 'csap_pages', array() );
	if ( '' === $s['directory_url'] && ! empty( $pages['directory'] ) && 'publish' === get_post_status( $pages['directory'] ) ) {
		$s['directory_url'] = get_permalink( $pages['directory'] );
	}
	if ( '' === $s['submit_page_url'] && ! empty( $pages['submit'] ) && 'publish' === get_post_status( $pages['submit'] ) ) {
		$s['submit_page_url'] = get_permalink( $pages['submit'] );
	}
	return $s;
}

/**
 * Enqueue front-end assets only where the plugin renders something.
 */
function csap_enqueue_front() {
	wp_enqueue_style( 'csa-projects', CSAP_URL . 'assets/csap.css', array(), CSAP_VERSION );
	wp_enqueue_script( 'csa-projects', CSAP_URL . 'assets/csap.js', array(), CSAP_VERSION, true );
}
