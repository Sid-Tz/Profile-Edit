<?php
/**
 * File: inc/profile/profile-queries.php
 * Description: Helper functions for retrieving user media and metadata
 */

defined('ABSPATH') || exit;

// Get user videos
function get_user_videos($user_id) {
    $videos = [];
    $query = new WP_Query([
        'post_type'      => 'attachment',
        'author'         => $user_id,
        'post_mime_type' => 'video',
        'post_status'    => 'inherit',
        'tax_query' => [
            [
                'taxonomy' => 'profile_media_cat',
                'field'    => 'slug',
                'terms'    => 'gallery',
            ],
        ],
        'posts_per_page' => 2,
    ]);
    
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $videos[] = [
                'id' => get_the_ID(),
                'url' => wp_get_attachment_url(get_the_ID()),
                'title' => get_the_title(),
                'slot' => get_post_meta(get_the_ID(), 'video_slot', true) ?: 1
            ];
        }
        wp_reset_postdata();
    }
    
    return $videos;
}

// Get video poster URL
function get_video_poster_url($video_id) {
    $custom_poster = get_post_meta($video_id, '_video_poster_id', true);
    if ($custom_poster) {
        return wp_get_attachment_url($custom_poster);
    }
    
    $poster = get_post_meta($video_id, '_video_poster', true);
    if ($poster) {
        return $poster;
    }
    
    return 'https://www.yendis.co.uk/dj/wp-content/uploads/2025/03/landscape-placeholder.svg';
}

// Check if video has custom poster
function has_custom_poster($video_id) {
    return get_post_meta($video_id, '_video_poster_id', true) || get_post_meta($video_id, '_video_poster', true);
}

// Get user videos with metadata
function get_user_videos_with_metadata($user_id) {
    $videos = [];
    
    $query = new WP_Query([
        'post_type'      => 'attachment',
        'author'         => $user_id,
        'post_mime_type' => 'video',
        'post_status'    => 'inherit',
        'posts_per_page' => 2,
        'orderby'        => 'date',
        'order'          => 'ASC',
    ]);
    
    if ($query->have_posts()) {
        $slot = 1;
        while ($query->have_posts()) {
            $query->the_post();
            $video_id = get_the_ID();
            
            $videos[] = [
                'id' => $video_id,
                'url' => wp_get_attachment_url($video_id),
                'title' => get_the_title(),
                'date' => get_the_date('F j, Y'),
                'file_name' => basename(get_attached_file($video_id)),
                'file_size' => file_exists(get_attached_file($video_id)) ? size_format(filesize(get_attached_file($video_id))) : 'Unknown',
                'mime_type' => get_post_mime_type($video_id),
                'display_name' => get_post_meta($video_id, '_profile_display_name', true) ?: get_the_title(),
                'poster_url' => get_video_poster_url($video_id),
                'has_custom_poster' => has_custom_poster($video_id),
                'slot' => $slot++
            ];
        }
        wp_reset_postdata();
    }
    
    return $videos;
}

// Image usage data
function get_image_usage_data($image_id) {
    global $wpdb;
    
    $usage = [
        'is_used' => false,
        'as_featured_image' => 0,
        'as_video_poster' => 0,
        'in_post_content' => 0,
        'in_other_media' => 0,
        'video_titles' => [],
        'post_titles' => []
    ];
    
    // Featured images
    $featured_posts = get_posts([
        'post_type' => ['post', 'page', 'video'],
        'meta_key' => '_thumbnail_id',
        'meta_value' => $image_id,
        'posts_per_page' => -1,
        'fields' => 'ids'
    ]);
    
    if ($featured_posts) {
        $usage['as_featured_image'] = count($featured_posts);
        $usage['is_used'] = true;
        foreach ($featured_posts as $post_id) {
            $usage['post_titles'][] = get_the_title($post_id);
        }
    }
    
    // Video posters
    $video_posts = get_posts([
        'post_type' => 'video',
        'meta_key' => '_video_poster_id',
        'meta_value' => $image_id,
        'posts_per_page' => -1,
        'fields' => 'ids'
    ]);
    
    if ($video_posts) {
        $usage['as_video_poster'] = count($video_posts);
        $usage['is_used'] = true;
        foreach ($video_posts as $video_id) {
            $usage['video_titles'][] = get_the_title($video_id);
        }
    }
    
    // Content embedding
    $posts_with_image = $wpdb->get_col($wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts} 
        WHERE post_content LIKE %s 
        AND post_status = 'publish' 
        AND post_type IN ('post', 'page', 'video')",
        '%wp-image-' . $image_id . '%'
    ));
    
    if ($posts_with_image) {
        $usage['in_post_content'] = count($posts_with_image);
        $usage['is_used'] = true;
        foreach ($posts_with_image as $post_id) {
            if (!in_array(get_the_title($post_id), $usage['post_titles'])) {
                $usage['post_titles'][] = get_the_title($post_id);
            }
        }
    }
    
    return $usage;
}

// Display user meta (debug)
function display_user_meta($user_id) {
    $user_meta = get_user_meta($user_id);
    echo '<pre>';
    print_r($user_meta);
    echo '</pre>';
}