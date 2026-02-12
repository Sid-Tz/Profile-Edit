<?php
/**
 * File: inc/post-types/profile-media-tax.php
 * Description: Custom taxonomy for profile media (images, audio, video)
 */

defined('ABSPATH') || exit;

// Register taxonomy
function register_profile_media_category_taxonomy() {
    $labels = [
        'name'              => 'Profile Media Categories',
        'singular_name'     => 'Profile Media Category',
        'search_items'      => 'Search Profile Media Categories',
        'all_items'         => 'All Profile Media Categories',
        'edit_item'         => 'Edit Profile Media Category',
        'update_item'       => 'Update Profile Media Category',
        'add_new_item'      => 'Add New Profile Media Category',
        'new_item_name'     => 'New Profile Media Category Name',
        'menu_name'         => 'Profile Media Categories',
    ];

    $args = [
        'labels'            => $labels,
        'public'            => true,
        'hierarchical'      => true,
        'show_admin_column' => true,
        'show_ui'           => true,
        'query_var'         => true,
        'rewrite'           => false,
        'show_in_rest'      => true,
    ];

    register_taxonomy('profile_media_cat', 'attachment', $args);
}
add_action('init', 'register_profile_media_category_taxonomy', 0);

// Update categories on theme activation
function update_profile_media_categories() {
    $new_categories = ['Gallery', 'Hands', 'Vehicle', 'Other'];
    
    // Remove old categories
    $existing = get_terms([
        'taxonomy'   => 'profile_media_cat',
        'hide_empty' => false,
        'fields'     => 'names',
    ]);
    
    foreach ($existing as $name) {
        if (!in_array($name, $new_categories)) {
            $term = get_term_by('name', $name, 'profile_media_cat');
            if ($term) wp_delete_term($term->term_id, 'profile_media_cat');
        }
    }
    
    // Add new categories
    foreach ($new_categories as $category) {
        if (!term_exists($category, 'profile_media_cat')) {
            wp_insert_term($category, 'profile_media_cat');
        }
    }
}
add_action('after_switch_theme', 'update_profile_media_categories');

// Meta box for taxonomy
function profile_media_cat_meta_callback($post) {
    $terms = get_terms(['taxonomy' => 'profile_media_cat', 'hide_empty' => false]);
    $selected = wp_get_object_terms($post->ID, 'profile_media_cat', ['fields' => 'ids']);
    
    echo '<select name="profile_media_cat[]" multiple="multiple" style="width:100%;">';
    foreach ($terms as $term) {
        echo '<option value="' . esc_attr($term->term_id) . '" ' . selected(in_array($term->term_id, $selected), true, false) . '>' . esc_html($term->name) . '</option>';
    }
    echo '</select>';
}

// Save taxonomy
function save_profile_media_category($post_id) {
    if (get_post_type($post_id) !== 'attachment') return;
    if (isset($_POST['profile_media_cat'])) {
        wp_set_object_terms($post_id, array_map('intval', $_POST['profile_media_cat']), 'profile_media_cat', false);
    }
}
add_action('edit_attachment', 'save_profile_media_category');

// Force single selection
function profile_media_cat_single_selection_script() {
    global $pagenow;
    if ($pagenow === 'post.php' || $pagenow === 'upload.php') {
        echo '<script>
            document.addEventListener("DOMContentLoaded", function() {
                let checkboxes = document.querySelectorAll("#profile_media_catdiv input[type=checkbox]");
                checkboxes.forEach(function(checkbox) {
                    checkbox.addEventListener("change", function() {
                        if (this.checked) {
                            checkboxes.forEach(cb => { if (cb !== this) cb.checked = false; });
                        }
                    });
                });
            });
        </script>';
    }
}
add_action('admin_footer', 'profile_media_cat_single_selection_script');