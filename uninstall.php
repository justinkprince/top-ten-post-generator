<?php
/**
 * Uninstall script for Top Ten Post Generator
 * 
 * This file is executed when the plugin is deleted via the WordPress admin.
 * It cleans up all data created by the plugin.
 */

// If uninstall not called from WordPress, exit
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Remove plugin options
delete_option( 'ttpg_version' );
delete_option( 'ttpg_settings' );

// Clean up post meta data
global $wpdb;

// Remove all ttpg_generated_posts meta from posts
$wpdb->delete(
    $wpdb->postmeta,
    array( 'meta_key' => 'ttpg_generated_posts' ),
    array( '%s' )
);

// Remove all ttpg_parent_post_id meta from generated posts
$wpdb->delete(
    $wpdb->postmeta,
    array( 'meta_key' => 'ttpg_parent_post_id' ),
    array( '%s' )
);

// Remove all ttpg_source_item meta from generated posts
$wpdb->delete(
    $wpdb->postmeta,
    array( 'meta_key' => 'ttpg_source_item' ),
    array( '%s' )
);

// Remove all ttpg_generated_date meta from generated posts
$wpdb->delete(
    $wpdb->postmeta,
    array( 'meta_key' => 'ttpg_generated_date' ),
    array( '%s' )
);

// Optional: Remove generated posts themselves
// Uncomment the following lines if you want to delete all generated posts on uninstall
/*
$generated_posts = get_posts( array(
    'post_type' => 'post',
    'meta_key' => 'ttpg_parent_post_id',
    'posts_per_page' => -1,
    'fields' => 'ids'
) );

foreach ( $generated_posts as $post_id ) {
    wp_delete_post( $post_id, true ); // Force delete
}
*/

// Clear any cached data
wp_cache_flush();
