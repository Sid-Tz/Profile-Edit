<?php
// inc/comments-control.php
/**
 * Comment controls and modifications
 */

// Disable comments for canon posts
add_filter('comments_open', 'yourtheme_disable_canon_comments', 10, 2);
function yourtheme_disable_canon_comments($open, $post_id) {
    if (get_post_type($post_id) === 'canon') {
        return false;
    }
    return $open;
}

// Also remove comments from admin menu for canon (optional)
add_action('admin_menu', 'yourtheme_remove_comments_for_canon');
function yourtheme_remove_comments_for_canon() {
    remove_meta_box('commentstatusdiv', 'canon', 'normal');
    remove_meta_box('commentsdiv', 'canon', 'normal');
}

// 1. Disable comments on posts older than 30 days
function asapc_disable_old_comments() {
    if (is_singular('post') && comments_open()) {
        $days_old = 30;
        $post_age = time() - get_the_time('U');
        if ($post_age > (60 * 60 * 24 * $days_old)) {
            add_filter('comments_open', '__return_false', 20, 2);
        }
    }
}
//add_action('template_redirect', 'asapc_disable_old_comments');

