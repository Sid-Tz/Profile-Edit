<?php
/**
 * File: inc/queries.php
 * Description: All query modifications and post filters
 */

defined('ABSPATH') || exit;

/**
 * Canon and featured posts filter
 */
add_filter('posts_clauses', function ($clauses, $query) {
    global $wpdb;

    if (is_admin() || !$query->is_main_query()) {
        return $clauses;
    }

    if ($query->is_home() || $query->is_category() || $query->is_tag() || $query->is_archive()) {
        
        $featured_sq = "SELECT 1 FROM {$wpdb->postmeta} 
                        WHERE {$wpdb->postmeta}.post_id = {$wpdb->posts}.ID 
                        AND {$wpdb->postmeta}.meta_key = '_is_featured' 
                        AND {$wpdb->postmeta}.meta_value = '1'";
        
        $pinned_canon_sq = "SELECT 1 FROM {$wpdb->postmeta} 
                           WHERE {$wpdb->postmeta}.post_id = {$wpdb->posts}.ID 
                           AND {$wpdb->postmeta}.meta_key = '_canon_pinned'";

        $clauses['where'] .= " AND (
            (
                {$wpdb->posts}.post_type = 'canon'
                AND NOT EXISTS ({$pinned_canon_sq})
            )
            OR (
                {$wpdb->posts}.post_type = 'post' 
                AND (
                    {$wpdb->posts}.post_author = 1 
                    OR EXISTS ($featured_sq)
                )
            )
        )";
    }

    return $clauses;
}, 10, 2);

/**
 * Block single templates (?? This seems odd)
 */
add_filter('block_template', function ($template, $id, $type) {
    if ($type === 'single') {
        return null;
    }
    return $template;
}, 10, 3);

/**
 * Original pre_get_posts (commented out)
 */
add_action('pre_get_posts', function ($query) {
    if (is_admin() || !$query->is_main_query()) {
        return;
    }
    if ($query->is_front_page() || $query->is_page()) {
        return;
    }
    // if ($query->is_home() || $query->is_archive() || $query->is_search()) {
    //     $query->set('post_type', ['post']);
    // }
});