<?php
/**
 * Uninstall cleanup.
 *
 * Runs when the user deletes the plugin from the Plugins screen. Remove the
 * data your plugin created — custom tables, posts, options. Be thorough so a
 * clean reinstall starts fresh.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// If your plugin created a custom table, drop it here, e.g.:
// require_once plugin_dir_path( __FILE__ ) . 'includes/class-ldpt-db.php';
// LDPT_DB::drop_tables();

$items = get_posts( array(
	'post_type'      => 'ldpt_item',
	'post_status'    => 'any',
	'posts_per_page' => -1,
	'fields'         => 'ids',
) );

foreach ( $items as $item_id ) {
	wp_delete_post( $item_id, true );
}
