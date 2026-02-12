<?php
/**
 * Canon CPT meta boxes and custom fields
 */

// 1. Create the combined Meta Box
add_action( 'add_meta_boxes', function() {
    add_meta_box( 'post_flags_meta', 'Editorial Flags', 'render_post_flags_meta', 'post', 'side', 'high' );
});

// 2. Render the UI
function render_post_flags_meta( $post ) {
    $pinned = get_post_meta( $post->ID, '_is_pinned', true );
    $featured = get_post_meta( $post->ID, '_is_featured', true );
    $pinned_tagline = get_post_meta( $post->ID, '_pinned_tagline', true );
    $featured_tagline = get_post_meta( $post->ID, '_featured_tagline', true );

    wp_nonce_field( 'save_flags_nonce', 'flags_nonce' );

    // Display Pinned Option (Visible to everyone who can edit)
    echo '<p><label><input type="checkbox" id="pinned_flag" name="pinned_flag" value="1" ' . checked( $pinned, 1, false ) . ' /> ðŸ“Œ Pin this post</label></p>';

    // Pinned Tagline (hidden unless pinned)
    echo '<div id="pinned_tagline_wrap" style="margin-top:8px; display:none;">
        <label style="font-size:12px; display:block; margin-bottom:4px;">
            Pinned descriptor
        </label>
        <input type="text"
            name="pinned_tagline"
            value="' . esc_attr( $pinned_tagline ) . '"
            style="width:100%;"
            maxlength="60"
            placeholder="e.g. A quiet short about perception" />
        <p style="font-size:11px; color:#666; margin:4px 0 0;">
            Appears under the title when shown as a selected work.
        </p>
    </div>';
    
    // Display Featured Option (ONLY for Editors and Admins)
    if ( current_user_can( 'edit_others_posts' ) ) {
        echo '<p style="border-top: 1px solid #eee; padding-top:10px; margin-top:10px;"><label><input type="checkbox" id="featured_flag" name="featured_flag" value="1" ' . checked( $featured, 1, false ) . ' />â­Mark as Featured</label></p>';
        
        // Featured Tagline (hidden unless featured)
        echo '<div id="featured_tagline_wrap" style="margin-top:8px; display:none;">
            <label style="font-size:12px; display:block; margin-bottom:4px;">
                Featured descriptor
            </label>
            <input type="text"
                name="featured_tagline"
                value="' . esc_attr( $featured_tagline ) . '"
                style="width:100%;"
                maxlength="60"
                placeholder="e.g. This week\'s editor\'s pick" />
            <p style="font-size:11px; color:#666; margin:4px 0 0;">
                Appears under the title when shown as a featured post.
            </p>
        </div>';
    }
}

// 3. Save the data
add_action( 'save_post', function( $post_id ) {
    if ( ! isset( $_POST['flags_nonce'] ) || ! wp_verify_nonce( $_POST['flags_nonce'], 'save_flags_nonce' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;

    // Save Pinned
    $is_pinned = isset( $_POST['pinned_flag'] ) ? 1 : 0;
    update_post_meta( $post_id, '_is_pinned', $is_pinned );

    if ( $is_pinned && isset( $_POST['pinned_tagline'] ) ) {
        update_post_meta(
            $post_id,
            '_pinned_tagline',
            sanitize_text_field( $_POST['pinned_tagline'] )
        );
    } else {
        delete_post_meta( $post_id, '_pinned_tagline' );
    }

    // Save Featured (Check permissions again during save for security)
    if ( current_user_can( 'edit_others_posts' ) ) {
        $is_featured = isset( $_POST['featured_flag'] ) ? 1 : 0;
        update_post_meta( $post_id, '_is_featured', $is_featured );
        
        if ( $is_featured && isset( $_POST['featured_tagline'] ) ) {
            update_post_meta(
                $post_id,
                '_featured_tagline',
                sanitize_text_field( $_POST['featured_tagline'] )
            );
        } else {
            delete_post_meta( $post_id, '_featured_tagline' );
        }
    }
});

// Pin meta box for canon posts
add_action('add_meta_boxes', 'yourtheme_add_canon_pin_meta_box');
function yourtheme_add_canon_pin_meta_box() {
    add_meta_box(
        'canon_pin_meta',
        'Pin for Mode A',
        'yourtheme_canon_pin_meta_box_callback',
        'canon',
        'side',
        'high'
    );
}

function yourtheme_canon_pin_meta_box_callback($post) {
    wp_nonce_field('canon_pin_meta_box', 'canon_pin_meta_box_nonce');
    $value = get_post_meta($post->ID, '_canon_pinned', true);
    ?>
    <label>
        <input type="checkbox" name="canon_pinned" value="1" <?php checked($value, 1); ?> />
        Pin this canon entry for Mode A
    </label>
    <p class="description">Pinned entries will appear first in Mode A displays.</p>
    <?php
}

// Save meta box data
add_action('save_post', 'yourtheme_save_canon_pin_meta');
function yourtheme_save_canon_pin_meta($post_id) {
    // Check nonce
    if (!isset($_POST['canon_pin_meta_box_nonce']) || 
        !wp_verify_nonce($_POST['canon_pin_meta_box_nonce'], 'canon_pin_meta_box')) {
        return;
    }
    
    // Check autosave
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    
    // Check permissions
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    
    // Check post type
    if (get_post_type($post_id) !== 'canon') {
        return;
    }
    
    // Save or delete meta
    if (isset($_POST['canon_pinned'])) {
        update_post_meta($post_id, '_canon_pinned', 1);
    } else {
        delete_post_meta($post_id, '_canon_pinned');
    }
}