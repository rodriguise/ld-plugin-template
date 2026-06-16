<?php
/**
 * Plugin Name:       LD Plugin Template
 * Plugin URI:        https://github.com/rodriguise/ld-plugin-template
 * Description:       A starter template for building WordPress plugins that extend LearnDash LMS.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            Rob Rodriguez
 * License:           MIT
 * License URI:       https://opensource.org/licenses/MIT
 * Text Domain:       ld-plugin-template
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LDPT_VERSION', '0.1.0' );
define( 'LDPT_FILE', __FILE__ );
define( 'LDPT_PATH', plugin_dir_path( __FILE__ ) );
define( 'LDPT_URL', plugin_dir_url( __FILE__ ) );

require_once LDPT_PATH . 'includes/class-ldpt-post-type.php';
require_once LDPT_PATH . 'includes/class-ldpt-rest.php';

/**
 * Whether LearnDash is installed and active.
 */
function ldpt_learndash_active() {
	return defined( 'LEARNDASH_VERSION' );
}

/**
 * Boot the plugin once WordPress (and its plugins) are loaded.
 *
 * LearnDash-dependent features bail early when LearnDash is missing so the
 * site keeps working and the admin sees a notice (see ldpt_dependency_notice).
 */
function ldpt_init() {
	load_plugin_textdomain(
		'ld-plugin-template',
		false,
		dirname( plugin_basename( LDPT_FILE ) ) . '/languages'
	);

	if ( ! ldpt_learndash_active() ) {
		return;
	}

	LDPT_Post_Type::register();
	LDPT_REST::register();
}
add_action( 'init', 'ldpt_init' );

/**
 * Register block types and their shared frontend assets.
 */
function ldpt_register_blocks() {
	if ( ! ldpt_learndash_active() ) {
		return;
	}

	wp_register_style(
		'ldpt-frontend',
		LDPT_URL . 'assets/css/ldpt-frontend.css',
		array(),
		LDPT_VERSION
	);

	wp_register_script(
		'ldpt-frontend',
		LDPT_URL . 'assets/js/ldpt-frontend.js',
		array(),
		LDPT_VERSION,
		true
	);

	// Register every block folder under blocks/. Each must contain a block.json.
	register_block_type( LDPT_PATH . 'blocks/example' );
}
add_action( 'init', 'ldpt_register_blocks' );

/**
 * Add a shared "LearnDash LMS Blocks" category so the plugin's blocks group
 * with other LearnDash add-ons in the inserter. No-op if it already exists.
 */
function ldpt_block_category( $categories ) {
	foreach ( $categories as $cat ) {
		if ( $cat['slug'] === 'learndash-blocks' ) {
			return $categories;
		}
	}

	$categories[] = array(
		'slug'  => 'learndash-blocks',
		'title' => __( 'LearnDash LMS Blocks', 'ld-plugin-template' ),
	);

	return $categories;
}
add_filter( 'block_categories_all', 'ldpt_block_category' );

/**
 * Warn the admin when LearnDash is not active.
 */
function ldpt_dependency_notice() {
	if ( ldpt_learndash_active() ) {
		return;
	}

	$message = esc_html__(
		'LD Plugin Template requires LearnDash to be installed and active.',
		'ld-plugin-template'
	);

	printf( '<div class="notice notice-warning"><p>%s</p></div>', $message );
}
add_action( 'admin_notices', 'ldpt_dependency_notice' );

/**
 * Activation: create any custom tables and flush rewrite rules.
 *
 * Keep this idempotent — it can run on every reactivation.
 */
function ldpt_activate() {
	// If your plugin adds a custom table, create it here, e.g.:
	// require_once LDPT_PATH . 'includes/class-ldpt-db.php';
	// LDPT_DB::create_tables();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'ldpt_activate' );

/**
 * Deactivation: flush rewrite rules so any custom routes are removed.
 */
function ldpt_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'ldpt_deactivate' );
