<?php 
/**
 * File: security-functions.php
 * Description: All security hardening functions
 */

// Prevent direct access
defined('ABSPATH') || exit;

// Disable all xml-rpc endpoints
add_filter('xmlrpc_methods', function () {
    return [];
}, PHP_INT_MAX);

// Remove WordPress version number from head and feeds
remove_action('wp_head', 'wp_generator');
add_filter('the_generator', '__return_empty_string');

// Don't reveal whether username or password was wrong
add_filter('login_errors', 'yourtheme_login_errors');
function yourtheme_login_errors() {
    return __('Invalid credentials. Please try again.', 'yourtheme');
}

// Track failed login attempts
add_action('wp_login_failed', 'yourtheme_track_failed_logins');
function yourtheme_track_failed_logins($username) {
    $transient_name = 'failed_login_' . $_SERVER['REMOTE_ADDR'];
    $attempts = get_transient($transient_name) ?: 0;
    $attempts++;
    
    if ($attempts >= 5) {
        // Log or block the IP temporarily
        error_log('Possible brute force attack from: ' . $_SERVER['REMOTE_ADDR']);
    }
    
    set_transient($transient_name, $attempts, 300); // 5 minutes
}

// Remove unnecessary headers that reveal info
remove_action('wp_head', 'rsd_link');
remove_action('wp_head', 'wlwmanifest_link');
remove_action('wp_head', 'wp_shortlink_wp_head');

add_filter('wp_headers', 'yourtheme_remove_unnecessary_headers');
function yourtheme_remove_unnecessary_headers($headers) {
    unset($headers['X-Powered-By']);
    return $headers;
}

// Additional upload security
add_filter('wp_handle_upload_prefilter', 'yourtheme_validate_upload');
function yourtheme_validate_upload($file) {
    // Check file extension against allowed types
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx'];
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    
    if (!in_array(strtolower($ext), $allowed)) {
        $file['error'] = __('File type not allowed.', 'yourtheme');
    }
    
    return $file;
}

// Add security headers
add_action('send_headers', 'yourtheme_security_headers');
function yourtheme_security_headers() {
    if (!is_admin()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('X-XSS-Protection: 1; mode=block');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        // header('Content-Security-Policy: default-src \'self\''); // Use carefully
    }
}
// Create .htaccess in uploads folder via code
add_action('init', 'yourtheme_protect_uploads');
function yourtheme_protect_uploads() {
    if (is_admin()) {
        $upload_dir = wp_upload_dir();
        $htaccess_file = $upload_dir['basedir'] . '/.htaccess';
        
        if (!file_exists($htaccess_file)) {
            $rules = "Options -Indexes\n";
            $rules .= "<Files *.php>\n";
            $rules .= "deny from all\n";
            $rules .= "</Files>\n";
            
            @file_put_contents($htaccess_file, $rules);
        }
    }
}

// Custom escaping functions if needed
function yourtheme_esc_html($string) {
    return esc_html(wp_kses_post($string));
}

function yourtheme_esc_url($url) {
    return esc_url_raw(sanitize_url($url));
}

// Block common malicious user agents
add_action('init', 'yourtheme_block_bad_bots');
function yourtheme_block_bad_bots() {
    if (isset($_SERVER['HTTP_USER_AGENT'])) {
        $bad_agents = [
            'badbot', 'evilbot', 'hacker', 'scan', 'crawler', // Add more
        ];
        
        foreach ($bad_agents as $agent) {
            if (stripos($_SERVER['HTTP_USER_AGENT'], $agent) !== false) {
                wp_die('Access denied.', 403);
            }
        }
    }
}