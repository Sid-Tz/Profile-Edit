<?php
/**
 * Main functions file - Now includes modular files
 * 
 * IMPORTANT: Original code remains below. We'll migrate gradually.
 */

// Prevent direct access
defined('ABSPATH') || exit;

// Define path constant
define('THEME_INC', get_stylesheet_directory() . '/inc/');
define('THEME_ADMIN', THEME_INC . 'admin/');
define('THEME_SEO', THEME_INC . 'seo/');
define('THEME_COMMENTS', THEME_INC . 'comments/');

// ========== CORE FUNCTIONALITY ==========
$core_files = [
    'theme-setup.php',
    'utilities.php',
    'hooks.php',
    'queries.php',
    'enqueue.php',
    'shortcodes.php'
];

foreach ($core_files as $file) {
    require_once THEME_INC . $file;
}

// ========== POST TYPES & TAXONOMIES ==========
    require_once THEME_INC . 'post-types.php';
    require_once THEME_INC . 'post-types/profile-media-tax.php';

// ========== PROFILE ==========
    require_once THEME_INC . 'profile/profile-fields.php';
    require_once THEME_INC . 'profile/profile-queries.php';
    require_once THEME_INC . 'profile/profile-avatar.php';
    require_once THEME_INC . 'profile/profile-redirects.php';
    require_once THEME_INC . 'profile/nationalities.php';

// ========== AJAX ==========
    require_once THEME_INC . 'ajax/profile-image-handlers.php';

// ========== ADMIN ==========
	if (is_admin()) {
		require_once THEME_INC . 'admin/admin-functions.php';
		require_once THEME_INC . 'admin/dashboard-modifications.php';
		require_once THEME_INC . 'admin/media-restrictions.php';
	}

// ========== SEO ==========
	if (!is_admin()) {
		require_once THEME_INC . 'seo/opengraph.php';
	}

// ========== CRON ==========
require_once THEME_INC . 'cron/actor-list-generator.php';

// ========== THE REST ==========
	require_once THEME_INC . 'taxonomies.php';


// ========== SECURITY ==========
    require_once THEME_INC . 'security/security-functions.php';
    require_once THEME_INC . 'security/login-security.php';

// ========== FRONT-END ONLY ==========
if (!is_admin()) {
    $frontend_files = [
        'seo/robots-control.php',
        'seo/feeds-control.php',
        'comments/comments-control.php'
    ];
    
    foreach ($frontend_files as $file) {
        require_once THEME_INC . $file;
    }
}

// ========== ADMIN ONLY ==========
if (is_admin()) {
    $admin_files = [
        'admin/media-restrictions.php',
        'admin/admin-functions.php',
        'admin/dashboard-modifications.php',
        'post-types/meta-boxes.php'  // Meta boxes are admin-only
    ];
    
    foreach ($admin_files as $file) {
        require_once THEME_INC . $file;
    }
}

// ========== AJAX HANDLERS ==========
require_once THEME_INC . 'ajax/profile-image-handlers.php';

