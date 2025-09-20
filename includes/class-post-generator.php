<?php
/**
 * Post Generator Class
 * Handles the creation of individual posts from Top Ten List items
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class TTPG_Post_Generator {
    
    /**
     * Generate a post from a list item
     *
     * @param array $item The list item data
     * @param int $parent_post_id The ID of the parent post containing the list
     * @return array|WP_Error Success data or error
     */
    public function generate_post_from_item( $item, $parent_post_id ) {
        // Validate item data
        if ( empty( $item['title'] ) ) {
            return new WP_Error( 'missing_title', __( 'List item must have a title.', 'top-ten-post-generator' ) );
        }
        
        // Get parent post data for context
        $parent_post = get_post( $parent_post_id );
        if ( ! $parent_post ) {
            return new WP_Error( 'invalid_parent', __( 'Parent post not found.', 'top-ten-post-generator' ) );
        }
        
        // Prepare post content
        $post_content = $this->build_post_content( $item );
        
        // Prepare post data
        $post_data = array(
            'post_title'   => sanitize_text_field( $item['title'] ),
            'post_content' => $post_content,
            'post_status'  => 'draft', // Start as draft for review
            'post_type'    => 'post',
            'post_author'  => $parent_post->post_author,
            'meta_input'   => array(
                'ttpg_parent_post_id' => $parent_post_id,
                'ttpg_source_item' => $item,
                'ttpg_generated_date' => current_time( 'mysql' )
            )
        );
        
        // Inherit categories and tags from parent post
        $categories = wp_get_post_categories( $parent_post_id );
        $tags = wp_get_post_tags( $parent_post_id, array( 'fields' => 'ids' ) );
        
        if ( ! empty( $categories ) ) {
            $post_data['post_category'] = $categories;
        }
        
        if ( ! empty( $tags ) ) {
            $post_data['tags_input'] = $tags;
        }
        
        // Create the post
        $new_post_id = wp_insert_post( $post_data );
        
        if ( is_wp_error( $new_post_id ) ) {
            return $new_post_id;
        }
        
        // Set featured image if available
        if ( ! empty( $item['image_id'] ) && is_numeric( $item['image_id'] ) ) {
            $attachment_id = intval( $item['image_id'] );
            if ( wp_attachment_is_image( $attachment_id ) ) {
                set_post_thumbnail( $new_post_id, $attachment_id );
            }
        }
        
        // Add custom excerpt if content is long
        $excerpt = $this->generate_excerpt( $item['content'] );
        if ( $excerpt ) {
            wp_update_post( array(
                'ID' => $new_post_id,
                'post_excerpt' => $excerpt
            ) );
        }
        
        return array(
            'post_id' => $new_post_id,
            'post_url' => get_edit_post_link( $new_post_id ),
            'post_title' => $item['title'],
            'post_status' => 'draft'
        );
    }
    
    /**
     * Build the post content from the item data
     *
     * @param array $item The list item data
     * @return string The formatted post content
     */
    private function build_post_content( $item ) {
        $content = '';
        
        // Add the main content
        if ( ! empty( $item['content'] ) ) {
            $content .= wpautop( $item['content'] );
        }
        
        // Add a separator and attribution if there's an image
        if ( ! empty( $item['image_id'] ) ) {
            $content .= "\n\n<!-- wp:separator -->\n<hr class=\"wp-block-separator has-alpha-channel-opacity\"/>\n<!-- /wp:separator -->\n\n";
            
            // Add image caption if available
            $attachment = get_post( $item['image_id'] );
            if ( $attachment && ! empty( $attachment->post_excerpt ) ) {
                $content .= wpautop( sprintf( 
                    __( '<em>Image: %s</em>', 'top-ten-post-generator' ), 
                    esc_html( $attachment->post_excerpt ) 
                ) );
            }
        }
        
        return $content;
    }
    
    /**
     * Generate an excerpt from content
     *
     * @param string $content The content to excerpt
     * @param int $length Maximum length in characters
     * @return string The excerpt
     */
    private function generate_excerpt( $content, $length = 150 ) {
        if ( empty( $content ) ) {
            return '';
        }
        
        // Strip HTML and get plain text
        $plain_content = strip_tags( $content );
        $plain_content = trim( $plain_content );
        
        if ( strlen( $plain_content ) <= $length ) {
            return $plain_content;
        }
        
        // Truncate and add ellipsis
        $excerpt = substr( $plain_content, 0, $length );
        $last_space = strrpos( $excerpt, ' ' );
        
        if ( $last_space !== false ) {
            $excerpt = substr( $excerpt, 0, $last_space );
        }
        
        return $excerpt . '...';
    }
    
    /**
     * Check if a post was generated from a specific list item
     *
     * @param int $post_id The post ID to check
     * @param array $item The list item to compare against
     * @return bool True if the post was generated from this item
     */
    public function is_post_from_item( $post_id, $item ) {
        $source_item = get_post_meta( $post_id, 'ttpg_source_item', true );
        
        if ( empty( $source_item ) ) {
            return false;
        }
        
        // Compare key fields to determine if it's the same item
        return (
            $source_item['title'] === $item['title'] &&
            $source_item['content'] === $item['content'] &&
            $source_item['image_id'] === $item['image_id']
        );
    }
    
    /**
     * Get all posts generated from a specific parent post's list
     *
     * @param int $parent_post_id The parent post ID
     * @return array Array of generated post IDs
     */
    public function get_generated_posts( $parent_post_id ) {
        $query = new WP_Query( array(
            'post_type' => 'post',
            'post_status' => array( 'draft', 'publish', 'private', 'pending' ),
            'meta_key' => 'ttpg_parent_post_id',
            'meta_value' => $parent_post_id,
            'posts_per_page' => -1,
            'fields' => 'ids'
        ) );
        
        return $query->posts;
    }
    
    /**
     * Delete all posts generated from a specific parent post
     *
     * @param int $parent_post_id The parent post ID
     * @return array Results of deletion attempts
     */
    public function delete_generated_posts( $parent_post_id ) {
        $generated_posts = $this->get_generated_posts( $parent_post_id );
        $results = array();
        
        foreach ( $generated_posts as $post_id ) {
            $result = wp_delete_post( $post_id, true ); // Force delete
            $results[ $post_id ] = $result !== false;
        }
        
        // Clear the meta data
        delete_post_meta( $parent_post_id, 'ttpg_generated_posts' );
        
        return $results;
    }
}
