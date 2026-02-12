<?php
/**
 * RSS/Atom feed controls
 */

// Disable feeds for canon content
add_action('do_feed', 'yourtheme_disable_canon_feeds', 1);
function yourtheme_disable_canon_feeds() {
    if (is_post_type_archive('canon') || is_singular('canon')) {
        wp_die(
            __('No feed available for this content.', 'yourtheme'),
            __('Feed Disabled', 'yourtheme'),
            ['response' => 404]
        );
    }
}