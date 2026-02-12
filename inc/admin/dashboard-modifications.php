<?php
/**
 * File: inc/admin/dashboard-modifications.php
 * Description: Admin dashboard customizations, menu removals, capability adjustments
 */

defined('ABSPATH') || exit;

/**
 * ============================================
 * DASHBOARD WIDGETS
 * ============================================
 */

// Remove comments from dashboard activity for non-admins
add_action('load-index.php', function() {
    if (!current_user_can('administrator')) {
        add_filter('dashboard_recent_posts_query_args', function($args) {
            add_action('pre_get_comments', function(\WP_Comment_Query $q) {
                if (1 === did_action('pre_get_comments')) {
                    $q->set('count', true);
                }
                add_filter('query', function($query) {
                    static $instance = 0;
                    if (1 === ++$instance) $query = false;
                    return $query;
                }, PHP_INT_MAX);
            });
            return $args;
        });
    }
});

// Remove WordPress Events & News widget
function remove_wp_events_news_dashboard_widget() {
    if (!current_user_can('administrator')) {
        remove_meta_box('dashboard_primary', 'dashboard', 'side');
    }
}
add_action('wp_dashboard_setup', 'remove_wp_events_news_dashboard_widget');

/**
 * ============================================
 * ADMIN MENU RESTRICTIONS
 * ============================================
 */

// Restrict menu items for non-admins
function restrict_admin_menus() {
    if (!current_user_can('administrator')) {
        remove_menu_page('edit.php?post_type=sfba_subscribe_form');
        remove_menu_page('edit-comments.php');
        remove_menu_page('wpcf7');
        remove_menu_page('tools.php');
    }
}
add_action('admin_menu', 'restrict_admin_menus', 99);

// Remove admin bar items for non-admins
function remove_admin_bar_items($wp_admin_bar) {
    if (!current_user_can('administrator')) {
        $wp_admin_bar->remove_node('new-sfba_subscribe_form');
    }
}
add_action('admin_bar_menu', 'remove_admin_bar_items', 999);

/**
 * ============================================
 * USER CAPABILITIES
 * ============================================
 */

// Contributor capabilities
function custom_contributor_capabilities() {
    $contributor = get_role('contributor');
    $contributor->add_cap('edit_posts');
    $contributor->add_cap('edit_published_posts');
    $contributor->add_cap('delete_posts');
    $contributor->add_cap('upload_files');
    $contributor->remove_cap('publish_posts');
    $contributor->remove_cap('delete_published_posts');
    $contributor->remove_cap('edit_others_posts');
}
add_action('init', 'custom_contributor_capabilities');

// Allow contributors to upload files (redundant with above - remove one)
function allow_contributors_uploads() {
    $role = get_role('contributor');
    if ($role && !$role->has_cap('upload_files')) {
        $role->add_cap('upload_files');
    }
}
add_action('init', 'allow_contributors_uploads'); // Consider removing this - duplicate

/**
 * ============================================
 * UPLOAD SIZE LIMITS
 * ============================================
 */

function increase_upload_size_for_admin($size) {
    return current_user_can('administrator') ? 100 * 1024 * 1024 : $size;
}
add_filter('upload_size_limit', 'increase_upload_size_for_admin');
add_filter('wp_max_upload_size', 'increase_upload_size_for_admin');

function restrict_subscribe_forms_capabilities() {
    if (!current_user_can('administrator')) {
        remove_menu_page('edit.php?post_type=sfba_subscribe_form'); // Hides menu for non-admins
        remove_menu_page('edit-comments.php'); 
        remove_menu_page('wpcf7'); 
        remove_menu_page('tools.php'); 
    }
}
add_action('admin_menu', 'restrict_subscribe_forms_capabilities', 99);

function remove_new_subscribe_form_link_from_admin_bar($wp_admin_bar) {
    if (!current_user_can('administrator')) {
        $wp_admin_bar->remove_node('new-sfba_subscribe_form'); // Remove "New Subscribe Form" link
    }
}
add_action('admin_bar_menu', 'remove_new_subscribe_form_link_from_admin_bar', 999);

