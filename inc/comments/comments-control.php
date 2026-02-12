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

// 5. Require JavaScript for comments
function asapc_add_js_token() {
    echo '<input type="hidden" id="js_token" name="js_token" value="">';
    echo '<script>document.getElementById("js_token").value = "human";</script>';
}
add_action('comment_form', 'asapc_add_js_token');

// 2. Add honeypot field
function asapc_add_honeypot_field() {
    echo '<p style="display:none"><input type="text" name="my_hp_field" value="" /></p>';
}
add_action('comment_form', 'asapc_add_honeypot_field');

function asapc_check_honeypot_field($commentdata) {
    if (!empty($_POST['my_hp_field'])) {
        wp_die('Spam detected.');
    }
    return $commentdata;
}
add_filter('preprocess_comment', 'asapc_check_honeypot_field');

// 3. Limit number of links in comments
function asapc_limit_comment_links($commentdata) {
    $max_links = 2;
    $content = $commentdata['comment_content'];
    $link_count = preg_match_all('/<a [^>]+>/i', $content);
    if ($link_count > $max_links) {
        wp_die('Too many links in your comment.');
    }
    return $commentdata;
}
add_filter('preprocess_comment', 'asapc_limit_comment_links');

// 4. Block blacklisted words
function asapc_block_blacklisted_words($commentdata) {
    $blacklist = ['viagra', 'casino', 'porn', 'sex', 'btc', 'crypto'];
    foreach ($blacklist as $word) {
        if (stripos($commentdata['comment_content'], $word) !== false) {
            wp_die('Your comment contains a blocked word.');
        }
    }
    return $commentdata;
}
add_filter('preprocess_comment', 'asapc_block_blacklisted_words');

function asapc_verify_js_token($commentdata) {
    if (!isset($_POST['js_token']) || $_POST['js_token'] !== 'human') {
        wp_die('JavaScript is required to post comments.');
    }
    return $commentdata;
}
add_filter('preprocess_comment', 'asapc_verify_js_token');
