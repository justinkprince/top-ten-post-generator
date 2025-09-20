<?php
/**
 * Meta box view for the Top Ten Post Generator
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

wp_nonce_field( 'ttpg_meta_box_nonce', 'ttpg_meta_box_nonce' );
?>

<div id="ttpg-container">
    <div id="ttpg-intro" style="margin-bottom: 15px;">
        <p><?php _e( 'Generate individual posts from the items in your Top Ten List. Each generated post will be created as a draft for your review.', 'top-ten-post-generator' ); ?></p>
        
        <div id="ttpg-initial-actions" style="margin-bottom: 15px;">
            <button type="button" id="ttpg-load-items" class="button button-primary">
                <?php _e( 'Load Top Ten List Items', 'top-ten-post-generator' ); ?>
            </button>
            <span id="ttpg-loading" style="display: none; margin-left: 10px;">
                <span class="spinner is-active" style="float: none; margin: 0;"></span>
                <?php _e( 'Loading...', 'top-ten-post-generator' ); ?>
            </span>
        </div>
    </div>
    
    <div id="ttpg-items-container" style="display: none;">
        <div id="ttpg-bulk-controls" style="margin-bottom: 15px; padding: 10px; background: #f9f9f9; border: 1px solid #ddd; border-radius: 4px;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <label>
                        <input type="checkbox" id="ttpg-select-all" />
                        <strong><?php _e( 'Select All', 'top-ten-post-generator' ); ?></strong>
                    </label>
                    <span id="ttpg-selected-count" style="margin-left: 15px; color: #666;">
                        <?php _e( '0 items selected', 'top-ten-post-generator' ); ?>
                    </span>
                </div>
                <div>
                    <button type="button" id="ttpg-generate-selected" class="button button-primary" disabled>
                        <?php _e( 'Generate Selected Posts', 'top-ten-post-generator' ); ?>
                    </button>
                </div>
            </div>
        </div>
        
        <div id="ttpg-items-table-container">
            <table class="wp-list-table widefat fixed striped" id="ttpg-items-table">
                <thead>
                    <tr>
                        <th scope="col" style="width: 50px;"><?php _e( 'Select', 'top-ten-post-generator' ); ?></th>
                        <th scope="col" style="width: 60px;"><?php _e( '#', 'top-ten-post-generator' ); ?></th>
                        <th scope="col" style="width: 80px;"><?php _e( 'Image', 'top-ten-post-generator' ); ?></th>
                        <th scope="col"><?php _e( 'Title', 'top-ten-post-generator' ); ?></th>
                        <th scope="col"><?php _e( 'Description', 'top-ten-post-generator' ); ?></th>
                        <th scope="col" style="width: 150px;"><?php _e( 'Action', 'top-ten-post-generator' ); ?></th>
                    </tr>
                </thead>
                <tbody id="ttpg-items-tbody">
                    <!-- Items will be loaded here via AJAX -->
                </tbody>
            </table>
        </div>
        
        <div id="ttpg-messages" style="margin-top: 15px;"></div>
    </div>
    
    <div id="ttpg-no-items" style="display: none;">
        <div class="notice notice-info inline">
            <p><?php _e( 'No Top Ten List items found in this post. Please add some list items using the Top Ten Lists plugin first.', 'top-ten-post-generator' ); ?></p>
        </div>
    </div>
    
    <div id="ttpg-error" style="display: none;">
        <div class="notice notice-error inline">
            <p id="ttpg-error-message"></p>
        </div>
    </div>
</div>
