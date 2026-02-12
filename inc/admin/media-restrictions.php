<?php
// inc/admin/media-restrictions.php
/**
 * Complete media library restrictions for WordPress admin
 */

defined('ABSPATH') || exit;

/**
 * Get roles that should have media restrictions
 */
function yourtheme_get_restricted_media_roles() {
    return apply_filters('yourtheme_restricted_media_roles', [
        'subscriber',
        'contributor',
        // 'author', // Uncomment if authors should also be restricted
    ]);
}

/**
 * Check if current user should have restricted media access
 */
function yourtheme_should_restrict_media_access() {
    $current_user = wp_get_current_user();
    $restricted_roles = yourtheme_get_restricted_media_roles();
    $user_roles = (array) $current_user->roles;
    
    return !empty(array_intersect($user_roles, $restricted_roles));
}

/**
 * RESTRICTION 1: Media Library (List View)
 * Hook: pre_get_posts - Affects the main media library list
 */
add_action('pre_get_posts', 'yourtheme_restrict_media_library_list');
function yourtheme_restrict_media_library_list($query) {
    // Only affect admin media library queries
    if (!is_admin() || !$query->is_main_query()) {
        return;
    }
    
    // Target attachment post type
    if ($query->get('post_type') !== 'attachment') {
        return;
    }
    
    // Check if user should be restricted
    if (yourtheme_should_restrict_media_access()) {
        $current_user = wp_get_current_user();
        $query->set('author', $current_user->ID);
    }
}

/**
 * RESTRICTION 2: Media Library (Grid View) & Media Modal
 * Hook: ajax_query_attachments_args - Affects grid view and "Add Media" modal
 */
add_filter('ajax_query_attachments_args', 'yourtheme_restrict_media_library_grid');
function yourtheme_restrict_media_library_grid($query) {
    // Check if user should be restricted
    if (yourtheme_should_restrict_media_access()) {
        $current_user = wp_get_current_user();
        $query['author'] = $current_user->ID;
    }
    
    return $query;
}

/**
 * RESTRICTION 3: Media Counts in Admin Menu
 * Ensure counts reflect only user's own media
 */
add_filter('wp_count_attachments', 'yourtheme_restrict_media_counts', 10, 2);
function yourtheme_restrict_media_counts($counts, $mime_type) {
    // Only modify in admin area for restricted users
    if (!is_admin() || !yourtheme_should_restrict_media_access()) {
        return $counts;
    }
    
    $current_user = wp_get_current_user();
    
    // Recalculate counts based only on user's own attachments
    global $wpdb;
    
    $and = wp_post_mime_type_where($mime_type);
    $query = "SELECT post_status, COUNT(*) AS num_posts 
              FROM {$wpdb->posts} 
              WHERE post_type = 'attachment' 
              AND post_author = %d 
              {$and}
              GROUP BY post_status";
    
    $results = (array) $wpdb->get_results(
        $wpdb->prepare($query, $current_user->ID), 
        ARRAY_A
    );
    
    // Rebuild counts object
    $counts = array_fill_keys(get_post_stati(), 0);
    foreach ($results as $row) {
        $counts[$row['post_status']] = $row['num_posts'];
    }
    
    $counts = (object) $counts;
    
    return $counts;
}

/**
 * RESTRICTION 4: Post editor media library (classic editor)
 * Some older interfaces might need this
 */
add_action('admin_init', 'yourtheme_restrict_media_in_editor');
function yourtheme_restrict_media_in_editor() {
    if (yourtheme_should_restrict_media_access()) {
        add_filter('posts_where', 'yourtheme_filter_media_where');
    }
}

function yourtheme_filter_media_where($where) {
    global $current_user, $wpdb;
    
    if (is_admin() && strpos($where, "post_type = 'attachment'") !== false) {
        $where .= " AND {$wpdb->posts}.post_author = " . $current_user->ID;
    }
    
    return $where;
}

/**
 * RESTRICTION 5: Remove "Unattached" filter for restricted users
 * Since they can't see others' media, unattached filter is confusing
 */
add_filter('media_view_settings', 'yourtheme_remove_unattached_filter');
function yourtheme_remove_unattached_filter($settings) {
    if (yourtheme_should_restrict_media_access()) {
        $settings['nonce']['sendToEditor'] = wp_create_nonce('media-send-to-editor');
        // Ensure unattached filter is removed
        if (isset($settings['attachment']['unattached'])) {
            unset($settings['attachment']['unattached']);
        }
    }
    
    return $settings;
}

/**
 * Restrict Media Library (List View)
 */
add_action('pre_get_posts', 'restrict_media_library_for_users');
function restrict_media_library_for_users($query) {
    if (is_admin() && $query->is_main_query() && $query->get('post_type') === 'attachment') {
        $current_user = wp_get_current_user();
        if (in_array('subscriber', $current_user->roles) || in_array('contributor', $current_user->roles)) {
            $query->set('author', $current_user->ID);
        }
    }
}

/**
 * Restrict Media Library (Grid Mode)
 */
add_filter('ajax_query_attachments_args', 'restrict_media_library_ajax');
function restrict_media_library_ajax($query) {
    $current_user = wp_get_current_user();
    if (in_array('subscriber', $current_user->roles) || in_array('contributor', $current_user->roles)) {
        $query['author'] = $current_user->ID;
    }
    return $query;
}

// Allow contributors to upload files (required for featured images)
function allow_contributor_uploads() {
    $contributor = get_role('contributor');
    $contributor->add_cap('upload_files');
}
add_action('admin_init', 'allow_contributor_uploads');
