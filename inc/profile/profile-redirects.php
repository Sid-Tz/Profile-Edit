<?php
/**
 * File: inc/profile/profile-redirects.php
 * Description: Frontend profile URLs and admin redirects
 */

defined('ABSPATH') || exit;

// Redirect admin profile.php to frontend
add_action('admin_init', function () {
    if (
        is_user_logged_in() &&
        !current_user_can('administrator') &&
        strpos($_SERVER['REQUEST_URI'], 'profile.php') !== false
    ) {
        wp_redirect(home_url('/edit-profile/'));
        exit;
    }
});

// Helper: Get frontend edit profile URL
function get_frontend_edit_profile_url($user_id = null) {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    return home_url('/edit-profile/');
}

// Override edit user link
add_filter('get_edit_user_link', function ($link, $user_id) {
    if (get_current_user_id() === (int) $user_id) {
        return get_frontend_edit_profile_url($user_id);
    }
    return $link;
}, 10, 2);

// Override admin bar edit profile link
add_action('admin_bar_menu', function ($wp_admin_bar) {
    if (!is_user_logged_in()) {
        return;
    }
    $user_id = get_current_user_id();
    $node = $wp_admin_bar->get_node('edit-profile');
    if ($node) {
        $node->href = get_frontend_edit_profile_url($user_id);
        $wp_admin_bar->add_node($node);
    }
}, 100);

// Override edit_profile_url filter
add_filter('edit_profile_url', function ($url, $user_id) {
    if (get_current_user_id() === (int) $user_id) {
        return get_frontend_edit_profile_url($user_id);
    }
    return $url;
}, 10, 2);

// Author link redirects
add_filter('author_link', 'custom_author_link_for_user', 10, 3);
function custom_author_link_for_user($link, $author_id, $author_nicename) {
    $sid_id = 2;
    $yendis_id = 1;

    if ($author_id == $sid_id) {
        return $link;
    } elseif ($author_id == $yendis_id) {
        return home_url('/yendis/');
    } else {
        return home_url('/registered/');
    }
}

// Redirect /author/sid to /sid
add_action('template_redirect', function () {
    if (is_author()) {
        $author = get_queried_object();
        if ($author && $author->user_nicename === 'sid') {
            wp_redirect(home_url('/sid'), 301);
            exit;
        }
    }
});