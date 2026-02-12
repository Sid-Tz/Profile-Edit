<?php
/**
 * File: post-types/canon.php
 * Description: Canon post type functions
 */

function register_profile_media_taxonomy() {
    register_taxonomy(
        'profile_media_cat',
        'attachment',
        array(
            'labels' => array(
                'name' => 'Profile Media Categories',
                'singular_name' => 'Category'
            ),
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'hierarchical' => true,
            'capabilities' => array(
                'manage_terms' => 'upload_files',
                'edit_terms' => 'upload_files',
                'delete_terms' => 'upload_files',
                'assign_terms' => 'upload_files'
            )
        )
    );
}
add_action('init', 'register_profile_media_taxonomy');

function register_profile_media_category_taxonomy() {
    $labels = array(
        'name'              => 'Profile Media Categories',
        'singular_name'     => 'Profile Media Category',
        'search_items'      => 'Search Profile Media Categories',
        'all_items'         => 'All Profile Media Categories',
        'edit_item'         => 'Edit Profile Media Category',
        'update_item'       => 'Update Profile Media Category',
        'add_new_item'      => 'Add New Profile Media Category',
        'new_item_name'     => 'New Profile Media Category Name',
        'menu_name'         => 'Profile Media Categories',
    );

    $args = array(
        'labels'            => $labels,
        'public'            => true,
        'hierarchical'      => true, 
        'show_admin_column' => true,
        'show_ui'           => true,
        'query_var'         => true,
        'rewrite'           => false, // No frontend URLs needed
        'show_in_rest'      => true, // No frontend URLs needed
    );

    register_taxonomy('profile_media_cat', 'attachment', $args);
}
add_action('init', 'register_profile_media_category_taxonomy', 0);


/**
 * Include 'canon' CPT in main queries
 * - Homepage
 * - Category archives  
 * - Tag archives
 * - Date archives
 */
function yourtheme_include_canon_in_main_query($query) {
    // Only affect front-end main query
    if (is_admin() || !$query->is_main_query()) {
        return;
    }

    // Include 'canon' in these archive types
    if ($query->is_home() || $query->is_category() || $query->is_tag() || $query->is_date() || $query->is_author()) {
        $current_post_types = $query->get('post_type');
        
        // If post_type is not set or is default, set to array
        if (empty($current_post_types) || $current_post_types === 'post') {
            $query->set('post_type', ['post', 'canon']);
        }
        // If already an array, add 'canon' if not present
        elseif (is_array($current_post_types) && !in_array('canon', $current_post_types)) {
            $current_post_types[] = 'canon';
            $query->set('post_type', $current_post_types);
        }
    }
}
add_action('pre_get_posts', 'yourtheme_include_canon_in_main_query');
