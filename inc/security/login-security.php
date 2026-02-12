<?php
// inc/security/login-security.php
/**
 * Login, logout, and user access control functions
 */

defined('ABSPATH') || exit;

/**
 * Custom login redirect logic
 */
add_filter('login_redirect', 'yourtheme_custom_login_redirect', 10, 3);
function yourtheme_custom_login_redirect($redirect_to, $requested_redirect, $user) {
    // If login happened from the Account page, send elsewhere
    if (!empty($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], '/account') !== false) {
        return home_url('/');
    }
    return $redirect_to;
}

/**
 * Custom logout redirect
 */
add_action('wp_logout', 'yourtheme_custom_logout_redirect');
function yourtheme_custom_logout_redirect() {
    wp_safe_redirect(home_url('/account/'));
    exit;
}

/**
 * Restrict access to login page
 */
add_action('login_init', 'yourtheme_restrict_login_page');
function yourtheme_restrict_login_page() {
    // Allow admins through
    if (current_user_can('administrator')) {
        return;
    }

    // Allow legitimate login-related actions
    $allowed_actions = ['login', 'logout', 'lostpassword', 'resetpass', 'rp'];
    $action = $_REQUEST['action'] ?? 'login';

    if (in_array($action, $allowed_actions, true)) {
        return;
    }

    // Otherwise redirect
    wp_safe_redirect(home_url('/account/'));
    exit;
}

/**
 * Restrict author/profile pages
 */
add_action('template_redirect', 'yourtheme_restrict_author_pages');
function yourtheme_restrict_author_pages() {
    if (is_author()) {
        $allowed_ids = [2, 1]; // Sid (2) and Yendis (1) user IDs
        
        $author = get_queried_object();
        if ($author && !in_array($author->ID, $allowed_ids)) {
            // Redirect all other profiles to registered page
            wp_safe_redirect(home_url('/registered/'));
            exit;
        }
    }
}

