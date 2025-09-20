<?php
/**
 * Plugin Name: Top Ten Post Generator
 * Plugin URI: https://yourwebsite.com/top-ten-post-generator
 * Description: Generate individual posts from Top Ten Lists items with a user-friendly interface.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: top-ten-post-generator
 * Domain Path: /languages
 * Requires at least: 6.0
 * Tested up to: 6.4
 * Requires PHP: 8.0
 * Network: false
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define plugin constants
define( 'TTPG_VERSION', '1.0.0' );
define( 'TTPG_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'TTPG_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'TTPG_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

if ( ! class_exists( 'TopTenPostGenerator' ) ) {
    
    class TopTenPostGenerator {
        
        private static $instance = null;
        
        /**
         * Get singleton instance
         */
        public static function get_instance() {
            if ( null === self::$instance ) {
                self::$instance = new self();
            }
            return self::$instance;
        }
        
        /**
         * Constructor
         */
        private function __construct() {
            $this->init_hooks();
            $this->load_dependencies();
        }
        
        /**
         * Initialize WordPress hooks
         */
        private function init_hooks() {
            add_action( 'init', array( $this, 'init' ) );
            add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ) );
            add_action( 'add_meta_boxes_post', array( $this, 'add_meta_box' ) );
            
            // AJAX handlers
            add_action( 'wp_ajax_ttpg_get_list_items', array( $this, 'ajax_get_list_items' ) );
            add_action( 'wp_ajax_ttpg_generate_post', array( $this, 'ajax_generate_post' ) );
            add_action( 'wp_ajax_ttpg_generate_multiple_posts', array( $this, 'ajax_generate_multiple_posts' ) );
        }
        
        /**
         * Load plugin dependencies
         */
        private function load_dependencies() {
            require_once TTPG_PLUGIN_PATH . 'includes/class-post-generator.php';
        }
        
        /**
         * Plugin initialization
         */
        public function init() {
            // Check if Top Ten Lists plugin is active
            if ( ! $this->is_top_ten_lists_active() ) {
                add_action( 'admin_notices', array( $this, 'dependency_notice' ) );
                return;
            }
            
            // Load text domain for translations
            load_plugin_textdomain( 'top-ten-post-generator', false, dirname( TTPG_PLUGIN_BASENAME ) . '/languages' );
        }
        
        /**
         * Check if Top Ten Lists plugin is active
         */
        private function is_top_ten_lists_active() {
            return class_exists( 'TopTenListsPlugin' );
        }
        
        /**
         * Show admin notice if dependency is missing
         */
        public function dependency_notice() {
            echo '<div class="notice notice-error"><p>';
            _e( 'Top Ten Post Generator requires the Top Ten Lists plugin to be installed and activated.', 'top-ten-post-generator' );
            echo '</p></div>';
        }
        
        /**
         * Enqueue admin scripts and styles
         */
        public function admin_enqueue_scripts( $hook ) {
            $screen = get_current_screen();
            
            // Only load on post edit pages
            if ( ! in_array( $screen->id, array( 'post' ) ) ) {
                return;
            }
            
            wp_enqueue_style( 
                'ttpg-admin-css', 
                TTPG_PLUGIN_URL . 'assets/css/admin.css', 
                array(), 
                TTPG_VERSION 
            );
            
            wp_enqueue_script( 
                'ttpg-admin-js', 
                TTPG_PLUGIN_URL . 'assets/js/admin.js', 
                array( 'jquery' ), 
                TTPG_VERSION, 
                true 
            );
            
            // Localize script for AJAX
            wp_localize_script( 'ttpg-admin-js', 'ttpg_ajax', array(
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce' => wp_create_nonce( 'ttpg_nonce' ),
                'post_id' => get_the_ID(),
                'strings' => array(
                    'generating' => __( 'Generating...', 'top-ten-post-generator' ),
                    'error' => __( 'Error occurred while generating posts.', 'top-ten-post-generator' ),
                    'success' => __( 'Post generated successfully!', 'top-ten-post-generator' ),
                    'confirm_generate' => __( 'Are you sure you want to generate posts for the selected items?', 'top-ten-post-generator' ),
                    'no_items_selected' => __( 'Please select at least one item to generate posts.', 'top-ten-post-generator' ),
                    'view_post' => __( 'View Post', 'top-ten-post-generator' )
                )
            ) );
        }
        
        /**
         * Add meta box to post edit page
         */
        public function add_meta_box( $post ) {
            // Only add if Top Ten Lists plugin is active and post has list items
            if ( ! $this->is_top_ten_lists_active() ) {
                return;
            }
            
            $list_items = get_post_meta( $post->ID, 'top_ten_list', true );
            if ( empty( $list_items ) || ! is_array( $list_items ) ) {
                return;
            }
            
            add_meta_box(
                'ttpg-post-generator',
                __( 'Generate Posts from Top Ten List', 'top-ten-post-generator' ),
                array( $this, 'render_meta_box' ),
                'post',
                'advanced',
                'high'
            );
        }
        
        /**
         * Render the meta box content
         */
        public function render_meta_box( $post ) {
            include TTPG_PLUGIN_PATH . 'views/meta-box.php';
        }
        
        /**
         * AJAX handler to get list items with generation status
         */
        public function ajax_get_list_items() {
            check_ajax_referer( 'ttpg_nonce', 'nonce' );
            
            $post_id = intval( $_POST['post_id'] );
            if ( ! $post_id ) {
                wp_die( 'Invalid post ID' );
            }
            
            $list_items = get_post_meta( $post_id, 'top_ten_list', true );
            if ( empty( $list_items ) || ! is_array( $list_items ) ) {
                wp_send_json_error( 'No list items found' );
            }
            
            // Check which items have already been generated
            $generated_posts = get_post_meta( $post_id, 'ttpg_generated_posts', true );
            if ( ! is_array( $generated_posts ) ) {
                $generated_posts = array();
            }
            
            // Prepare items with generation status
            $items_with_status = array();
            foreach ( $list_items as $index => $item ) {
                $item_key = $this->get_item_key( $item );
                $generated_post_id = isset( $generated_posts[ $item_key ] ) ? $generated_posts[ $item_key ] : null;
                
                // Check if generated post still exists
                $is_generated = false;
                $post_url = '';
                if ( $generated_post_id && get_post( $generated_post_id ) ) {
                    $is_generated = true;
                    $post_url = get_edit_post_link( $generated_post_id );
                }
                
                $items_with_status[] = array(
                    'index' => $index,
                    'title' => $item['title'],
                    'content' => $item['content'],
                    'image_id' => $item['image_id'],
                    'image_url' => $item['image_url'],
                    'is_generated' => $is_generated,
                    'post_url' => $post_url,
                    'item_key' => $item_key
                );
            }
            
            wp_send_json_success( $items_with_status );
        }
        
        /**
         * AJAX handler to generate a single post
         */
        public function ajax_generate_post() {
            check_ajax_referer( 'ttpg_nonce', 'nonce' );
            
            $post_id = intval( $_POST['post_id'] );
            $item_index = intval( $_POST['item_index'] );
            
            if ( ! $post_id ) {
                wp_send_json_error( 'Invalid post ID' );
            }
            
            $list_items = get_post_meta( $post_id, 'top_ten_list', true );
            if ( empty( $list_items ) || ! isset( $list_items[ $item_index ] ) ) {
                wp_send_json_error( 'List item not found' );
            }
            
            $item = $list_items[ $item_index ];
            $generator = new TTPG_Post_Generator();
            
            $result = $generator->generate_post_from_item( $item, $post_id );
            
            if ( is_wp_error( $result ) ) {
                wp_send_json_error( $result->get_error_message() );
            }
            
            // Save the generated post ID to meta
            $this->save_generated_post_id( $post_id, $item, $result['post_id'] );
            
            wp_send_json_success( $result );
        }
        
        /**
         * AJAX handler to generate multiple posts
         */
        public function ajax_generate_multiple_posts() {
            check_ajax_referer( 'ttpg_nonce', 'nonce' );
            
            $post_id = intval( $_POST['post_id'] );
            $item_indices = array_map( 'intval', $_POST['item_indices'] );
            
            if ( ! $post_id || empty( $item_indices ) ) {
                wp_send_json_error( 'Invalid data provided' );
            }
            
            $list_items = get_post_meta( $post_id, 'top_ten_list', true );
            if ( empty( $list_items ) ) {
                wp_send_json_error( 'No list items found' );
            }
            
            $generator = new TTPG_Post_Generator();
            $results = array();
            $errors = array();
            
            foreach ( $item_indices as $index ) {
                if ( ! isset( $list_items[ $index ] ) ) {
                    continue;
                }
                
                $item = $list_items[ $index ];
                $result = $generator->generate_post_from_item( $item, $post_id );
                
                if ( is_wp_error( $result ) ) {
                    $errors[] = sprintf( 
                        __( 'Error generating post for "%s": %s', 'top-ten-post-generator' ),
                        $item['title'],
                        $result->get_error_message()
                    );
                } else {
                    $this->save_generated_post_id( $post_id, $item, $result['post_id'] );
                    $results[] = array(
                        'index' => $index,
                        'post_id' => $result['post_id'],
                        'post_url' => $result['post_url'],
                        'item_key' => $this->get_item_key( $item )
                    );
                }
            }
            
            if ( ! empty( $errors ) && empty( $results ) ) {
                wp_send_json_error( implode( '<br>', $errors ) );
            }
            
            $response = array( 'results' => $results );
            if ( ! empty( $errors ) ) {
                $response['errors'] = $errors;
            }
            
            wp_send_json_success( $response );
        }
        
        /**
         * Save generated post ID to meta
         */
        private function save_generated_post_id( $parent_post_id, $item, $generated_post_id ) {
            $generated_posts = get_post_meta( $parent_post_id, 'ttpg_generated_posts', true );
            if ( ! is_array( $generated_posts ) ) {
                $generated_posts = array();
            }
            
            $item_key = $this->get_item_key( $item );
            $generated_posts[ $item_key ] = $generated_post_id;
            
            update_post_meta( $parent_post_id, 'ttpg_generated_posts', $generated_posts );
        }
        
        /**
         * Generate a unique key for a list item
         */
        private function get_item_key( $item ) {
            return md5( $item['title'] . $item['content'] );
        }
    }
    
    // Initialize the plugin
    TopTenPostGenerator::get_instance();
}
