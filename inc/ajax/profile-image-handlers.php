<?php
/**
 * File: inc/ajax/profile-image-handlers.php
 * Version: 2.0 - Refactored & Optimized
 * Description: ALL AJAX handlers for profile media management (images, audio, video)
 */

defined('ABSPATH') || exit;

/**
 * ============================================
 * SECURITY & VALIDATION HELPERS
 * ============================================
 */

/**
 * Verify AJAX request security
 */
function yendis_verify_ajax_request($require_ownership = true) {
    $user_id = get_current_user_id();
    
    // Check user is logged in
    if (!$user_id) {
        wp_send_json_error('You must be logged in');
    }
    
    // Get nonce from multiple possible sources
    $nonce = $_POST['_ajax_nonce'] ?? $_POST['nonce'] ?? $_POST['security'] ?? '';
    
    // Verify nonce
    if (!wp_verify_nonce($nonce, 'update_profile_' . $user_id)) {
        wp_send_json_error('Security check failed. Please refresh the page.');
    }
    
    // Check user capabilities
    if (!current_user_can('edit_user', $user_id)) {
        wp_send_json_error('Permission denied');
    }
    
    return $user_id;
}

/**
 * Verify media ownership
 */
function yendis_verify_media_ownership($media_id, $user_id) {
    $media = get_post($media_id);
    if (!$media || $media->post_author != $user_id) {
        wp_send_json_error('You do not own this media');
    }
    return true;
}

/**
 * ============================================
 * CATEGORY HANDLERS (IMAGES)
 * ============================================
 */

/**
 * Update single media category
 */
function yendis_handle_update_media_category() {
    $user_id = yendis_verify_ajax_request();
    
    $media_id = intval($_POST['media_id'] ?? $_POST['image_id'] ?? 0);
    $category = sanitize_text_field($_POST['category'] ?? '');
    
    if (!$media_id || !$category) {
        wp_send_json_error('Missing media ID or category');
    }
    
    yendis_verify_media_ownership($media_id, $user_id);
    
    // Update WordPress category taxonomy
    if ($category === 'none') {
        wp_delete_object_term_relationships($media_id, 'category');
    } else {
        wp_set_object_terms($media_id, [$category], 'category', false);
    }
    
    // Update custom meta
    update_post_meta($media_id, 'profile_image_category', $category);
    
    // Update user's category data
    $categories_data = get_user_meta($user_id, 'profile_images_categories', true) ?: [];
    $categories_data[$media_id] = $category;
    update_user_meta($user_id, 'profile_images_categories', $categories_data);
    
    wp_send_json_success([
        'media_id' => $media_id,
        'category' => $category,
        'message' => 'Category updated',
        'timestamp' => time()
    ]);
}

/**
 * ============================================
 * ORDER HANDLERS
 * ============================================
 */

/**
 * Update image order (consolidated handler)
 */
function yendis_handle_update_image_order() {
    $user_id = yendis_verify_ajax_request();
    
    $order_json = stripslashes($_POST['order'] ?? '[]');
    $categories_json = stripslashes($_POST['categories'] ?? '{}');
    
    $order_data = json_decode($order_json, true) ?: [];
    $categories_data = json_decode($categories_json, true) ?: [];
    
    $processed_ids = [];
    $menu_order = 1;
    
    // Handle both formats: simple array OR nested by category
    if (isset($order_data[0]) && is_numeric($order_data[0])) {
        // Format 1: Simple array of IDs
        foreach ($order_data as $attachment_id) {
            $attachment_id = intval($attachment_id);
            if ($attachment_id) {
                yendis_update_media_order($attachment_id, $menu_order++, $user_id);
                $processed_ids[] = $attachment_id;
                
                if (isset($categories_data[$attachment_id])) {
                    yendis_update_media_category_only($attachment_id, $categories_data[$attachment_id], $user_id);
                }
            }
        }
    } else {
        // Format 2: Nested by category
        foreach ($order_data as $category => $images) {
            if (is_array($images)) {
                foreach ($images as $image) {
                    $attachment_id = isset($image['id']) ? intval($image['id']) : intval($image);
                    if ($attachment_id) {
                        yendis_update_media_order($attachment_id, $menu_order++, $user_id);
                        $processed_ids[] = $attachment_id;
                        
                        $category_slug = sanitize_text_field($category);
                        yendis_update_media_category_only($attachment_id, $category_slug, $user_id);
                        $categories_data[$attachment_id] = $category_slug;
                    }
                }
            }
        }
    }
    
    // Save to user meta
    update_user_meta($user_id, 'profile_images_order', $processed_ids);
    update_user_meta($user_id, 'profile_images_categories', $categories_data);
    
    wp_send_json_success([
        'message' => 'Order and categories updated',
        'updated' => count($processed_ids),
        'timestamp' => time()
    ]);
}

/**
 * Helper: Update media order
 */
function yendis_update_media_order($attachment_id, $order, $user_id) {
    wp_update_post([
        'ID' => $attachment_id,
        'menu_order' => $order
    ]);
}

/**
 * Helper: Update media category only (no user meta)
 */
function yendis_update_media_category_only($media_id, $category, $user_id) {
    if ($category === 'none') {
        wp_delete_object_term_relationships($media_id, 'category');
    } else {
        wp_set_object_terms($media_id, [$category], 'category', false);
    }
    update_post_meta($media_id, 'profile_image_category', $category);
}

/**
 * ============================================
 * DISPLAY NAME HANDLERS
 * ============================================
 */

/**
 * Get display name for a single attachment
 */
function yendis_handle_get_display_name() {
    $user_id = yendis_verify_ajax_request();
    
    $attachment_id = intval($_POST['attachment_id'] ?? 0);
    yendis_verify_media_ownership($attachment_id, $user_id);
    
    $value = get_post_meta($attachment_id, '_profile_display_name', true);
    
    wp_send_json_success([
        'attachment_id' => $attachment_id,
        'value' => $value ?: ''
    ]);
}

/**
 * Bulk update display names for images, audio, video
 */
function yendis_handle_update_display_names() {
    $user_id = yendis_verify_ajax_request();
    
    if (empty($_POST['display_names'])) {
        wp_send_json_success([
            'count' => 0,
            'message' => 'No display names to save'
        ]);
    }
    
    $display_names = json_decode(stripslashes($_POST['display_names']), true);
    
    if (!is_array($display_names)) {
        wp_send_json_error('Invalid data format');
    }
    
    $success_count = 0;
    $fail_count = 0;
    $breakdown = ['images' => 0, 'audio' => 0, 'video' => 0];
    
    foreach ($display_names as $attachment_id => $display_name) {
        $attachment_id = intval($attachment_id);
        $display_name = sanitize_text_field($display_name);
        
        $attachment = get_post($attachment_id);
        if (!$attachment || $attachment->post_author != $user_id) {
            $fail_count++;
            continue;
        }
        
        $current = get_post_meta($attachment_id, '_profile_display_name', true);
        
        if ($current !== $display_name) {
            update_post_meta($attachment_id, '_profile_display_name', $display_name);
            
            // Also update post title for better admin display
            if (!empty($display_name)) {
                wp_update_post([
                    'ID' => $attachment_id,
                    'post_title' => $display_name
                ]);
            }
        }
        
        $success_count++;
        
        // Track by type
        $mime = get_post_mime_type($attachment_id);
        if (strpos($mime, 'image/') === 0) $breakdown['images']++;
        elseif (strpos($mime, 'audio/') === 0) $breakdown['audio']++;
        elseif (strpos($mime, 'video/') === 0) $breakdown['video']++;
    }
    
    wp_send_json_success([
        'count' => $success_count,
        'failed' => $fail_count,
        'breakdown' => $breakdown,
        'message' => "Saved $success_count display names"
    ]);
}

/**
 * ============================================
 * IMAGE UPLOAD & DELETE
 * ============================================
 */

/**
 * Handle profile image upload
 */
function yendis_handle_profile_image_upload() {
    $user_id = yendis_verify_ajax_request();
    
    if (empty($_FILES['profile_images'])) {
        wp_send_json_error('No files uploaded');
    }
    
    $uploaded_count = 0;
    $errors = [];
    $attachments = [];
    $html_parts = [];
    
    $files = $_FILES['profile_images'];
    $file_count = count($files['name']);
    
    for ($i = 0; $i < $file_count; $i++) {
        if ($files['error'][$i] !== UPLOAD_ERR_OK) {
            $errors[] = "File '{$files['name'][$i]}' upload error: {$files['error'][$i]}";
            continue;
        }
        
        // Create single file array
        $file = [
            'name' => $files['name'][$i],
            'type' => $files['type'][$i],
            'tmp_name' => $files['tmp_name'][$i],
            'error' => $files['error'][$i],
            'size' => $files['size'][$i]
        ];
        
        $_FILES['profile_image'] = $file;
        $attach_id = media_handle_upload('profile_image', 0);
        
        if (is_wp_error($attach_id)) {
            $errors[] = $file['name'] . ': ' . $attach_id->get_error_message();
            continue;
        }
        
        // Set attachment properties
        wp_update_post([
            'ID' => $attach_id,
            'post_author' => $user_id
        ]);
        
        // Default to uncategorized
        update_post_meta($attach_id, 'profile_image_category', 'none');
        update_post_meta($attach_id, '_user_id', $user_id);
        
        $uploaded_count++;
        $attachments[] = $attach_id;
        $html_parts[] = yendis_generate_image_html($attach_id, $files['name'][$i]);
    }
    
    wp_send_json_success([
        'message' => "Uploaded $uploaded_count image(s)",
        'uploaded_count' => $uploaded_count,
        'errors' => $errors,
        'html' => implode('', $html_parts),
        'prepend' => true
    ]);
}

/**
 * Generate HTML for uploaded image
 */
function yendis_generate_image_html($attach_id, $original_name) {
    $thumbnail = wp_get_attachment_image_src($attach_id, 'thumbnail');
    $full = wp_get_attachment_image_src($attach_id, 'full');
    $meta = wp_get_attachment_metadata($attach_id);
    
    $width = $meta['width'] ?? 0;
    $height = $meta['height'] ?? 0;
    $dimensions = $width . ' x ' . $height;
    
    if ($width == $height) {
        $shape_class = 'shape-square';
        $shape_name = 'Square';
    } elseif ($width > $height) {
        $shape_class = 'shape-landscape';
        $shape_name = 'Landscape';
    } else {
        $shape_class = 'shape-portrait';
        $shape_name = 'Portrait';
    }
    
    $display_name = preg_replace('/\.[^.]+$/', '', $original_name);
    
    $category_options = '
        <option value="gallery">Gallery</option>
        <option value="profile_featured_image">Featured</option>
        <option value="hands">Hands</option>
        <option value="vehicle">Vehicle</option>
        <option value="other">Other</option>
        <option value="none" selected>Uncategorized</option>
    ';
    
    return sprintf('
        <div class="sortable-image-item uncategorized %s" data-id="%d" data-category="none">
            <div class="shape-info">%s (%s)</div>
            <div class="image-preview">
                <img src="%s" alt="%s">
            </div>
            <div class="image-controls">
                <input type="text" class="image-display-name" data-id="%d" placeholder="Display name..." value="%s">
                <select class="image-category" data-id="%d">%s</select>
                <div class="action-buttons">
                    <button type="button" class="button button-small set-profile-pic" data-id="%d" title="Set as profile picture">Set Profile</button>
                    <button type="button" class="button button-small view-image" data-full="%s">View</button>
                    <button type="button" class="button button-small delete-image" data-id="%d">Delete</button>
                </div>
                <small class="filename-display">%s</small>
            </div>
        </div>',
        $shape_class,
        $attach_id,
        esc_html($shape_name),
        esc_html($dimensions),
        esc_url($thumbnail[0]),
        esc_attr($display_name),
        $attach_id,
        esc_attr($display_name),
        $attach_id,
        $category_options,
        $attach_id,
        esc_url($full[0]),
        $attach_id,
        esc_html(basename($original_name))
    );
}

/**
 * Delete profile image
 */
function yendis_handle_delete_profile_image() {
    $user_id = yendis_verify_ajax_request();
    
    $image_id = intval($_POST['image_id'] ?? 0);
    $target_user_id = intval($_POST['user_id'] ?? $user_id);
    
    // Ensure user can only delete their own images
    if ($target_user_id !== $user_id) {
        wp_send_json_error('Permission denied');
    }
    
    yendis_verify_media_ownership($image_id, $user_id);
    
    if (wp_delete_attachment($image_id, true)) {
        wp_send_json_success('Image deleted successfully');
    } else {
        wp_send_json_error('Failed to delete image');
    }
}

/**
 * ============================================
 * AUDIO HANDLERS
 * ============================================
 */

/**
 * Handle audio upload
 */
function yendis_handle_audio_upload() {
    $user_id = yendis_verify_ajax_request();
    
    if (empty($_FILES['profile_audio']['name'][0])) {
        wp_send_json_error('No audio files uploaded');
    }
    
    $uploaded = 0;
    $errors = [];
    $html = '';
    
    $files = $_FILES['profile_audio'];
    $file_count = count($files['name']);
    
    require_once(ABSPATH . 'wp-admin/includes/image.php');
    require_once(ABSPATH . 'wp-admin/includes/file.php');
    require_once(ABSPATH . 'wp-admin/includes/media.php');
    
    for ($i = 0; $i < $file_count; $i++) {
        if ($files['error'][$i] !== UPLOAD_ERR_OK) {
            continue;
        }
        
        $file = [
            'name' => $files['name'][$i],
            'type' => $files['type'][$i],
            'tmp_name' => $files['tmp_name'][$i],
            'error' => $files['error'][$i],
            'size' => $files['size'][$i]
        ];
        
        // Validate audio MIME types
        $valid_types = ['audio/mpeg', 'audio/wav', 'audio/ogg', 'audio/mp4'];
        if (!in_array($file['type'], $valid_types)) {
            $errors[] = $file['name'] . ': Invalid audio format';
            continue;
        }
        
        // 10MB limit
        if ($file['size'] > 10 * 1024 * 1024) {
            $errors[] = $file['name'] . ': File too large (max 10MB)';
            continue;
        }
        
        $_FILES = ['profile_audio' => $file];
        $attachment_id = media_handle_upload('profile_audio', 0, [
            'post_author' => $user_id,
            'post_title' => preg_replace('/\.[^.]+$/', '', $file['name'])
        ]);
        
        if (is_wp_error($attachment_id)) {
            $errors[] = $file['name'] . ': ' . $attachment_id->get_error_message();
        } else {
            // Assign to audio_clip category if taxonomy exists
            if (taxonomy_exists('profile_media_cat')) {
                wp_set_object_terms($attachment_id, 'audio_clip', 'profile_media_cat');
            }
            $uploaded++;
        }
    }
    
    if ($uploaded > 0) {
        $html = yendis_get_audio_items_html($user_id, $uploaded);
    }
    
    wp_send_json_success([
        'uploaded_count' => $uploaded,
        'errors' => $errors,
        'html' => $html
    ]);
}

/**
 * Get audio items HTML
 */
function yendis_get_audio_items_html($user_id, $limit = 5) {
    $html = '';
    $audio_query = new WP_Query([
        'post_type' => 'attachment',
        'post_mime_type' => 'audio',
        'post_status' => 'inherit',
        'author' => $user_id,
        'posts_per_page' => $limit,
        'orderby' => 'date',
        'order' => 'DESC',
        'tax_query' => taxonomy_exists('profile_media_cat') ? [
            [
                'taxonomy' => 'profile_media_cat',
                'field' => 'slug',
                'terms' => ['audio_clip']
            ]
        ] : []
    ]);
    
    if ($audio_query->have_posts()) {
        while ($audio_query->have_posts()) {
            $audio_query->the_post();
            $audio_id = get_the_ID();
            $audio_url = wp_get_attachment_url($audio_id);
            $audio_title = get_the_title();
            $display_name = get_post_meta($audio_id, '_profile_display_name', true) ?: $audio_title;
            
            $html .= '
            <li class="sortable-audio-item" data-id="' . $audio_id . '">
                <small class="filename-display">File: ' . esc_html(basename($audio_url)) . '</small>
                <div class="audio-item-content">
                    <span class="drag-handle">⋮⋮</span>
                    <audio controls>
                        <source src="' . esc_url($audio_url) . '" type="audio/mpeg">
                    </audio>
                    <label class="audio-select-label">
                        <input type="radio" class="selected_audio" name="selected_audio" value="' . $audio_id . '">
                        Selected
                    </label>
                    <button type="button" class="button button-small delete-audio" data-id="' . $audio_id . '">Delete</button>
                </div>
                <input type="text" class="audio-display-name-input" data-id="' . $audio_id . '" 
                       placeholder="Audio display name..." value="' . esc_attr($display_name) . '">
            </li>';
        }
        wp_reset_postdata();
    }
    
    return $html;
}

/**
 * Save selected audio
 */
function yendis_handle_save_selected_audio() {
    $user_id = yendis_verify_ajax_request();
    
    $audio_id = intval($_POST['audio_id'] ?? 0);
    
    if (!$audio_id) {
        wp_send_json_error('No audio selected');
    }
    
    yendis_verify_media_ownership($audio_id, $user_id);
    
    update_user_meta($user_id, 'selected_audio', $audio_id);
    
    // Ensure it's first in order
    wp_update_post([
        'ID' => $audio_id,
        'menu_order' => 0
    ]);
    
    wp_send_json_success('Selected audio saved');
}

/**
 * Delete audio
 */
function yendis_handle_delete_audio() {
    $user_id = yendis_verify_ajax_request();
    
    $audio_id = intval($_POST['audio_id'] ?? 0);
    
    if (!$audio_id) {
        wp_send_json_error('Missing audio ID');
    }
    
    yendis_verify_media_ownership($audio_id, $user_id);
    
    if (wp_delete_attachment($audio_id, true)) {
        // Clear selected audio if this was it
        $selected = get_user_meta($user_id, 'selected_audio', true);
        if ($selected == $audio_id) {
            delete_user_meta($user_id, 'selected_audio');
        }
        wp_send_json_success('Audio deleted');
    } else {
        wp_send_json_error('Failed to delete audio');
    }
}

/**
 * ============================================
 * VIDEO HANDLERS
 * ============================================
 */

/**
 * Handle video upload
 */
function yendis_handle_video_upload() {
    $user_id = yendis_verify_ajax_request();
    
    if (empty($_FILES['profile_videos'])) {
        wp_send_json_error('No video files uploaded');
    }
    
    // Check video limit (max 2)
    $existing = new WP_Query([
        'post_type' => 'attachment',
        'author' => $user_id,
        'post_mime_type' => 'video',
        'post_status' => 'inherit',
        'posts_per_page' => -1,
        'fields' => 'ids'
    ]);
    
    $uploaded_count = 0;
    $errors = [];
    $uploaded_ids = [];
    $html = '';
    
    $files = $_FILES['profile_videos'];
    $file_count = count($files['name']);
    
    require_once(ABSPATH . 'wp-admin/includes/file.php');
    require_once(ABSPATH . 'wp-admin/includes/media.php');
    require_once(ABSPATH . 'wp-admin/includes/image.php');
    
    for ($i = 0; $i < $file_count; $i++) {
        // Check limit
        if (($existing->found_posts + $uploaded_count) >= 2) {
            $errors[] = 'Video limit reached (max 2 videos)';
            break;
        }
        
        if ($files['error'][$i] !== UPLOAD_ERR_OK) {
            continue;
        }
        
        $file = [
            'name' => $files['name'][$i],
            'type' => $files['type'][$i],
            'tmp_name' => $files['tmp_name'][$i],
            'error' => $files['error'][$i],
            'size' => $files['size'][$i]
        ];
        
        // Validate video MIME types
        $valid_types = ['video/mp4', 'video/mpeg', 'video/quicktime', 'video/x-msvideo', 'video/x-ms-wmv'];
        if (!in_array($file['type'], $valid_types)) {
            $errors[] = $file['name'] . ': Invalid file type. Allowed: MP4, MPEG, MOV, AVI, WMV';
            continue;
        }
        
        // 100MB limit
        if ($file['size'] > 100 * 1024 * 1024) {
            $errors[] = $file['name'] . ': File too large. Max 100MB';
            continue;
        }
        
        $_FILES = ['profile_video' => $file];
        $attachment_id = media_handle_upload('profile_video', 0);
        
        if (is_wp_error($attachment_id)) {
            $errors[] = $file['name'] . ': ' . $attachment_id->get_error_message();
        } else {
            wp_update_post([
                'ID' => $attachment_id,
                'post_author' => $user_id
            ]);
            
            // Add to gallery taxonomy if exists
            if (taxonomy_exists('profile_media_cat')) {
                wp_set_object_terms($attachment_id, 'gallery', 'profile_media_cat');
            }
            
            $uploaded_count++;
            $uploaded_ids[] = $attachment_id;
        }
    }
    
    if ($uploaded_count > 0) {
        $html = yendis_get_video_items_html($uploaded_ids);
    }
    
    wp_send_json_success([
        'message' => "Uploaded $uploaded_count video(s)",
        'uploaded_count' => $uploaded_count,
        'html' => $html,
        'errors' => $errors,
        'remaining_slots' => max(0, 2 - ($existing->found_posts + $uploaded_count))
    ]);
}

/**
 * Get video items HTML
 */
function yendis_get_video_items_html($video_ids) {
    $html = '';
    foreach ($video_ids as $video_id) {
        $video_url = wp_get_attachment_url($video_id);
        $video_title = get_the_title($video_id);
        $display_name = get_post_meta($video_id, '_profile_display_name', true) ?: $video_title;
        
        $html .= '
        <li class="sortable-video-item" data-id="' . esc_attr($video_id) . '">
            <div class="video-preview">
                <video width="150" height="100" controls>
                    <source src="' . esc_url($video_url) . '" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
                <div class="video-info">
                    <input type="text" 
                           class="video-display-name" 
                           data-id="' . esc_attr($video_id) . '" 
                           value="' . esc_attr($display_name) . '"
                           placeholder="Video title">
                </div>
                <button type="button" class="delete-video" data-video-id="' . esc_attr($video_id) . '">
                    Delete Video
                </button>
            </div>
        </li>';
    }
    return $html;
}

/**
 * Delete video
 */
function yendis_handle_delete_video() {
    $user_id = yendis_verify_ajax_request();
    
    $video_id = intval($_POST['video_id'] ?? $_POST['attachment_id'] ?? 0);
    
    if (!$video_id) {
        wp_send_json_error('Missing video ID');
    }
    
    yendis_verify_media_ownership($video_id, $user_id);
    
    if (wp_delete_attachment($video_id, true)) {
        wp_send_json_success('Video deleted successfully');
    } else {
        wp_send_json_error('Failed to delete video');
    }
}

/**
 * ============================================
 * VIDEO POSTER HANDLERS
 * ============================================
 */

/**
 * Upload video poster (featured image)
 */
function yendis_handle_upload_video_poster() {
    $user_id = yendis_verify_ajax_request();
    
    $video_id = intval($_POST['video_id'] ?? 0);
    
    if (!$video_id) {
        wp_send_json_error('Missing video ID');
    }
    
    // Verify video ownership
    $video = get_post($video_id);
    if (!$video || $video->post_author != $user_id) {
        wp_send_json_error('Invalid video or permissions');
    }
    
    if (empty($_FILES['poster_image'])) {
        wp_send_json_error('No file uploaded');
    }
    
    // Validate image MIME types
    $valid_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($_FILES['poster_image']['type'], $valid_types)) {
        wp_send_json_error('Invalid file type. Only JPG, PNG, GIF, WebP allowed.');
    }
    
    // 5MB limit
    if ($_FILES['poster_image']['size'] > 5 * 1024 * 1024) {
        wp_send_json_error('File too large. Maximum size is 5MB.');
    }
    
    require_once(ABSPATH . 'wp-admin/includes/image.php');
    require_once(ABSPATH . 'wp-admin/includes/file.php');
    require_once(ABSPATH . 'wp-admin/includes/media.php');
    
    $attachment_id = media_handle_upload('poster_image', $video_id);
    
    if (is_wp_error($attachment_id)) {
        wp_send_json_error($attachment_id->get_error_message());
    }
    
    // Set as featured image
    set_post_thumbnail($video_id, $attachment_id);
    
    $poster_url = wp_get_attachment_image_url($attachment_id, 'full');
    
    wp_send_json_success([
        'message' => 'Poster uploaded successfully',
        'poster_url' => $poster_url,
        'featured_image_id' => $attachment_id,
        'video_id' => $video_id
    ]);
}

/**
 * Delete video poster
 */
function yendis_handle_delete_video_poster() {
    $user_id = yendis_verify_ajax_request();
    
    $video_id = intval($_POST['video_id'] ?? 0);
    
    if (!$video_id) {
        wp_send_json_error('Missing video ID');
    }
    
    // Verify video ownership
    $video = get_post($video_id);
    if (!$video || $video->post_author != $user_id) {
        wp_send_json_error('Invalid video or permissions');
    }
    
    delete_post_thumbnail($video_id);
    
    wp_send_json_success('Poster removed successfully');
}

/**
 * ============================================
 * PROFILE PICTURE HANDLER
 * ============================================
 */

/**
 * Set profile picture
 */
function yendis_handle_set_profile_picture() {
    $user_id = yendis_verify_ajax_request();
    
    $attachment_id = intval($_POST['attachment_id'] ?? 0);
    
    if (!$attachment_id) {
        wp_send_json_error('Missing attachment ID');
    }
    
    yendis_verify_media_ownership($attachment_id, $user_id);
    
    if (!wp_attachment_is_image($attachment_id)) {
        wp_send_json_error('File is not an image');
    }
    
    // Support multiple avatar plugins
    if (function_exists('simple_local_avatars')) {
        update_user_meta($user_id, 'simple_local_avatar', $attachment_id);
        wp_send_json_success('Profile picture updated (Simple Local Avatars)');
    }
    
    if (class_exists('WP_User_Avatar')) {
        update_user_meta($user_id, 'wp_user_avatar', $attachment_id);
        wp_send_json_success('Profile picture updated (WP User Avatar)');
    }
    
    // Fallback to custom meta
    update_user_meta($user_id, '_custom_profile_picture', $attachment_id);
    update_user_meta($user_id, 'profile_picture_id', $attachment_id);
    
    clean_user_cache($user_id);
    
    wp_send_json_success('Profile picture updated');
}

/**
 * ============================================
 * PROFILE AUTO-SAVE
 * ============================================
 */

/**
 * Handle profile field auto-save
 */
function yendis_handle_profile_auto_save() {
    $user_id = yendis_verify_ajax_request();
    
    $field = sanitize_text_field($_POST['field'] ?? '');
    $value = $_POST['value'] ?? '';
    
    if (!$field) {
        wp_send_json_error('No field specified');
    }
    
    // Define which fields go in wp_users table
    $user_table_fields = [
        'first_name', 'last_name', 'nickname', 'user_email', 
        'user_url', 'description', 'display_name'
    ];
    
    // Get original value
    $original_value = '';
    if (in_array($field, $user_table_fields)) {
        $user = get_userdata($user_id);
        if ($user && isset($user->$field)) {
            $original_value = $user->$field;
        }
    } else {
        $original_value = get_user_meta($user_id, $field, true);
    }
    
    // Skip if no change
    if ($value === $original_value) {
        wp_send_json_success('No change needed');
    }
    
    // Sanitize based on field type
    $sanitized_value = yendis_sanitize_profile_field($field, $value, $user_id);
    
    // Save data
    if (in_array($field, $user_table_fields)) {
        $userdata = ['ID' => $user_id];
        
        if ($field === 'description') {
            $userdata['description'] = wp_kses_post($sanitized_value);
        } else {
            $userdata[$field] = $sanitized_value;
        }
        
        $result = wp_update_user($userdata);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }
        
        // Auto-update display name from first/last name
        if (in_array($field, ['first_name', 'last_name'])) {
            yendis_maybe_update_display_name($user_id);
        }
    } else {
        update_user_meta($user_id, $field, $sanitized_value);
    }
    
    wp_send_json_success([
        'message' => 'Saved successfully',
        'field' => $field,
        'value' => $sanitized_value,
        'timestamp' => current_time('mysql')
    ]);
}

/**
 * Sanitize profile field by type
 */
function yendis_sanitize_profile_field($field, $value, $user_id) {
    // Email
    if (strpos($field, 'email') !== false) {
        $sanitized = sanitize_email($value);
        if (!empty($value) && !is_email($sanitized)) {
            wp_send_json_error('Please enter a valid email address');
        }
        return $sanitized;
    }
    
    // URL
    if (strpos($field, 'url') !== false || in_array($field, ['rep_logo', 'imdb', 'facebook', 'twitter', 'instagram', 'tiktok', 'linkedin', 'youtube'])) {
        $sanitized = esc_url_raw($value);
        if (!empty($value) && !filter_var($sanitized, FILTER_VALIDATE_URL)) {
            wp_send_json_error('Please enter a valid URL');
        }
        return $sanitized;
    }
    
    // Date fields
    if (in_array($field, ['dbs_basic', 'dbs_standard', 'dbs_enhanced', 'passport_expiration'])) {
        $sanitized = sanitize_text_field($value);
        if (!empty($sanitized) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $sanitized)) {
            wp_send_json_error('Date must be in YYYY-MM-DD format');
        }
        
        // Expiration dates can't be in the past
        if (!empty($sanitized) && strpos($field, 'expiration') !== false) {
            $expiry = DateTime::createFromFormat('Y-m-d', $sanitized);
            $today = new DateTime();
            if ($expiry < $today) {
                wp_send_json_error('Expiration date cannot be in the past');
            }
        }
        return $sanitized;
    }
    
    // Height fields
    if (in_array($field, ['height_ft', 'height_in', 'height_cm'])) {
        $sanitized = intval($value);
        if ($field === 'height_ft' && $sanitized && ($sanitized < 3 || $sanitized > 8)) {
            wp_send_json_error('Height (feet) must be between 3 and 8');
        }
        if ($field === 'height_in' && $sanitized && ($sanitized < 0 || $sanitized > 11)) {
            wp_send_json_error('Height (inches) must be between 0 and 11');
        }
        if ($field === 'height_cm' && $sanitized && ($sanitized < 100 || $sanitized > 250)) {
            wp_send_json_error('Height (cm) must be between 100 and 250');
        }
        return $sanitized;
    }
    
    // Gender
    if ($field === 'gender') {
        $allowed = ['Male', 'Female', 'Non-binary', 'Transgender', 'Intersex', 'Two-Spirit', 'Genderqueer', 'Agender', 'Other', 'Prefer not to say'];
        if (!empty($value) && !in_array($value, $allowed, true)) {
            wp_send_json_error('Please select a valid gender option');
        }
        return sanitize_text_field($value);
    }
    
    // Boolean
    if ($field === 'uk_drivers_license') {
        return ($value === '1' || $value === true || $value === 'true') ? '1' : '0';
    }
    
    // Default
    $sanitized = sanitize_text_field($value);
    if (strlen($sanitized) > 255) {
        wp_send_json_error('Text is too long (max 255 characters)');
    }
    return $sanitized;
}

/**
 * Auto-update display name from first/last name
 */
function yendis_maybe_update_display_name($user_id) {
    $custom_display_name = get_user_meta($user_id, 'display_name', true);
    
    // Only auto-update if user hasn't manually set display name
    if (empty($custom_display_name)) {
        $first = get_user_meta($user_id, 'first_name', true);
        $last = get_user_meta($user_id, 'last_name', true);
        $full_name = trim("$first $last");
        
        if (!empty($full_name)) {
            wp_update_user([
                'ID' => $user_id,
                'display_name' => $full_name
            ]);
        }
    }
}

/**
 * ============================================
 * AUTHOR POSTS HANDLER
 * ============================================
 */

/**
 * Load author posts via AJAX (for frontend)
 */
function yendis_handle_load_author_posts() {
    $author_id = intval($_GET['authorId'] ?? 1);
    $paged = intval($_GET['page'] ?? 1);
    $posts_per_page = intval($_GET['posts_per_page'] ?? 6);
    $mode = sanitize_text_field($_GET['mode'] ?? 'b');
    
    $args = [
        'post_type' => 'post',
        'posts_per_page' => $posts_per_page,
        'post_status' => 'publish',
        'author' => $author_id,
        'paged' => $paged,
        'category__not_in' => [1] // Uncategorized
    ];
    
    // Add meta query based on mode
    if ($mode === 'b') {
        $args['meta_query'] = [
            'relation' => 'OR',
            ['key' => '_is_pinned', 'value' => '1', 'compare' => '!='],
            ['key' => '_is_pinned', 'compare' => 'NOT EXISTS']
        ];
    } elseif ($mode === 'a') {
        $args['meta_query'] = [
            ['key' => '_is_pinned', 'value' => '1', 'compare' => '=']
        ];
    }
    
    $query = new WP_Query($args);
    
    // Generate HTML
    ob_start();
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $descriptor = get_post_meta(get_the_ID(), '_pinned_tagline', true);
            $image = get_the_post_thumbnail_url(get_the_ID(), 'medium') ?: 'https://www.yendis.co.uk/dj/wp-content/uploads/2025/03/landscape-placeholder.svg';
            ?>
            <div class="post-item fade-in">
                <a href="<?php the_permalink(); ?>">
                    <img src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr(get_the_title()); ?>">
                    <div class="post-content">
                        <h3><?php the_title(); ?></h3>
                    </div>
                </a>
                <?php if ($descriptor): ?>
                    <div class="work-descriptor"><?php echo esc_html($descriptor); ?></div>
                <?php endif; ?>
            </div>
            <?php
        }
    } else {
        echo '<p>No posts found.</p>';
    }
    $grid_html = ob_get_clean();
    
    // Pagination HTML
    $max_pages = $query->max_num_pages;
    ob_start(); ?>
    <button class="prev-page pagination-btn" data-page="<?php echo max(1, $paged - 1); ?>" <?php echo $paged <= 1 ? 'disabled' : ''; ?>>&larr; Previous</button>
    <span id="pagno" class="page_no" data-page="<?php echo $paged; ?>">Page <?php echo $paged; ?> of <?php echo $max_pages; ?></span>
    <button class="next-page pagination-btn" data-page="<?php echo $paged + 1; ?>" <?php echo $paged >= $max_pages ? 'disabled' : ''; ?>>Next &rarr;</button>
    <?php
    $pagination_html = ob_get_clean();
    
    wp_reset_postdata();
    
    wp_send_json([
        'html' => $grid_html,
        'pagination' => $pagination_html,
        'max_pages' => $max_pages,
        'title' => 'Works<span id="page_no_top" class="page_no page_no_top">Page ' . $paged . '</span>',
        'paged' => $paged
    ]);
}

/**
 * ============================================
 * DEBUG HANDLERS (WP_DEBUG only)
 * ============================================
 */

if (defined('WP_DEBUG') && WP_DEBUG) {
    
    function yendis_handle_debug_nonce() {
        $user_id = get_current_user_id();
        
        error_log('=== DEBUG NONCE ISSUE ===');
        error_log('POST: ' . print_r($_POST, true));
        
        $params = ['nonce', '_ajax_nonce', '_wpnonce', 'security'];
        foreach ($params as $param) {
            if (!empty($_POST[$param])) {
                $valid = wp_verify_nonce($_POST[$param], 'update_profile_' . $user_id);
                error_log("Nonce $param valid: " . ($valid ? 'YES' : 'NO'));
            }
        }
        
        wp_send_json_success(['message' => 'Debug complete']);
    }
    
    function yendis_handle_debug_specific() {
        $user_id = yendis_verify_ajax_request();
        
        $success_id = 2737;
        $fail_ids = [2690, 2691, 2712, 2713];
        
        $results = [];
        
        foreach (array_merge([$success_id], $fail_ids) as $id) {
            $post = get_post($id);
            $results[$id] = [
                'type' => $post ? $post->post_type : 'none',
                'author' => $post ? $post->post_author : 0,
                'user_is_owner' => $post && ($post->post_author == $user_id),
                'exists' => !empty($post)
            ];
        }
        
        error_log('Debug results: ' . json_encode($results));
        wp_send_json_success($results);
    }
    
    function yendis_handle_test_attachment_exists() {
        $user_id = yendis_verify_ajax_request();
        
        $attachment_id = intval($_POST['attachment_id'] ?? 0);
        $post = get_post($attachment_id);
        
        wp_send_json_success([
            'exists' => !empty($post),
            'post_type' => $post ? $post->post_type : 'none',
            'post_author' => $post ? $post->post_author : 0,
            'current_user' => $user_id,
            'is_attachment' => $post && $post->post_type === 'attachment'
        ]);
    }
    
    function yendis_handle_test_ajax_connection() {
        wp_send_json_success([
            'message' => 'AJAX connection working',
            'timestamp' => time(),
            'user_id' => get_current_user_id()
        ]);
    }
    
    function yendis_handle_check_upload_limits() {
        yendis_verify_ajax_request();
        
        wp_send_json_success([
            'max_file_size' => ini_get('upload_max_filesize'),
            'max_post_size' => ini_get('post_max_size'),
            'max_execution_time' => ini_get('max_execution_time') . ' seconds',
            'server' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'
        ]);
    }
}

/**
 * ============================================
 * NONCE HANDLER
 * ============================================
 */

/**
 * Get fresh nonce
 */
function yendis_handle_get_fresh_nonce() {
    $target_user_id = intval($_POST['user_id'] ?? 0);
    $current_user_id = get_current_user_id();
    
    // Can only get nonce for yourself unless admin
    if ($target_user_id !== $current_user_id && !current_user_can('manage_options')) {
        wp_send_json_error('Permission denied');
    }
    
    $user_id = $target_user_id ?: $current_user_id;
    
    $nonce = wp_create_nonce('update_profile_' . $user_id);
    
    wp_send_json_success(['nonce' => $nonce]);
}

/**
 * ============================================
 * REGISTER ALL AJAX HANDLERS
 * ============================================
 */

function yendis_register_ajax_handlers() {
    // Category handlers
    add_action('wp_ajax_update_media_category', 'yendis_handle_update_media_category');
    add_action('wp_ajax_update_image_category', 'yendis_handle_update_media_category'); // Legacy
    
    // Order handlers
    add_action('wp_ajax_update_image_order', 'yendis_handle_update_image_order');
    
    // Display name handlers
    add_action('wp_ajax_get_display_name', 'yendis_handle_get_display_name');
    add_action('wp_ajax_update_display_names', 'yendis_handle_update_display_names');
    
    // Image handlers
    add_action('wp_ajax_upload_profile_images', 'yendis_handle_profile_image_upload');
    add_action('wp_ajax_delete_profile_image', 'yendis_handle_delete_profile_image');
    
    // Audio handlers
    add_action('wp_ajax_upload_profile_audio', 'yendis_handle_audio_upload');
    add_action('wp_ajax_delete_profile_audio', 'yendis_handle_delete_audio');
    add_action('wp_ajax_save_audio_display_name', 'yendis_handle_update_display_names'); // Reuse
    add_action('wp_ajax_save_selected_audio', 'yendis_handle_save_selected_audio');
    
    // Video handlers
    add_action('wp_ajax_upload_profile_videos', 'yendis_handle_video_upload');
    add_action('wp_ajax_delete_profile_video', 'yendis_handle_delete_video');
    
    // Video poster handlers
    add_action('wp_ajax_upload_video_poster', 'yendis_handle_upload_video_poster');
    add_action('wp_ajax_delete_video_poster', 'yendis_handle_delete_video_poster');
    
    // Profile handlers
    add_action('wp_ajax_set_profile_picture', 'yendis_handle_set_profile_picture');
    add_action('wp_ajax_save_profile_field', 'yendis_handle_profile_auto_save');
    
    // Nonce handler
    add_action('wp_ajax_get_fresh_nonce', 'yendis_handle_get_fresh_nonce');
    
    // Frontend author posts
    add_action('wp_ajax_load_author_posts', 'yendis_handle_load_author_posts');
    add_action('wp_ajax_nopriv_load_author_posts', 'yendis_handle_load_author_posts');
    
    // Debug handlers (WP_DEBUG only)
    if (defined('WP_DEBUG') && WP_DEBUG) {
        add_action('wp_ajax_debug_nonce_issue', 'yendis_handle_debug_nonce');
        add_action('wp_ajax_debug_specific', 'yendis_handle_debug_specific');
        add_action('wp_ajax_test_attachment_exists', 'yendis_handle_test_attachment_exists');
        add_action('wp_ajax_test_ajax_connection', 'yendis_handle_test_ajax_connection');
        add_action('wp_ajax_check_upload_limits', 'yendis_handle_check_upload_limits');
        add_action('wp_ajax_nopriv_check_upload_limits', 'yendis_handle_check_upload_limits');
        add_action('wp_ajax_nopriv_test_ajax_connection', 'yendis_handle_test_ajax_connection');
    }
    
    // Clean up legacy handlers (comment out originals)
    // add_action('wp_ajax_update_image_order', 'handle_consolidated_order_update');
    // add_action('wp_ajax_update_media_category', 'handle_consolidated_category_update');
    // etc.
}
add_action('init', 'yendis_register_ajax_handlers');

// Function to get ordered images by category
function get_ordered_profile_images($user_id, $category, $limit = 0) {
    $args = array(
        'post_type' => 'attachment',
        'posts_per_page' => $limit > 0 ? $limit : -1,
        'author' => $user_id,
        'post_status' => 'inherit',
        'post_mime_type' => 'image',
        'orderby' => 'menu_order',
        'order' => 'ASC',
        'tax_query' => array(
            array(
                'taxonomy' => 'profile_media_cat',
                'field' => 'slug',
                'terms' => $category,
            ),
        ),
    );
    
    $query = new WP_Query($args);
    $images = array();
    
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $images[] = array(
                'id' => get_the_ID(),
                'url' => wp_get_attachment_url(get_the_ID()),
                'thumb' => wp_get_attachment_image_src(get_the_ID(), 'medium'),
                'title' => get_the_title(),
                'menu_order' => get_post_field('menu_order', get_the_ID())
            );
        }
        wp_reset_postdata();
    }
    
    return $images;
}

// Function to ensure all attachments have menu_order set
function init_attachment_menu_orders() {
    // Run this once to initialize menu_order for existing attachments
    if (get_option('attachment_menu_orders_initialized') !== '1') {
        $attachments = get_posts(array(
            'post_type' => 'attachment',
            'posts_per_page' => -1,
            'post_status' => 'inherit'
        ));
        
        foreach ($attachments as $index => $attachment) {
            if ($attachment->menu_order == 0) {
                wp_update_post(array(
                    'ID' => $attachment->ID,
                    'menu_order' => $index + 1
                ));
            }
        }
        
        update_option('attachment_menu_orders_initialized', '1');
    }
}
add_action('init', 'init_attachment_menu_orders');

// Debug function (wrap in WP_DEBUG)
if (defined('WP_DEBUG') && WP_DEBUG) {
    function debug_attachment_exists_logic() {
        error_log('====== DEBUG ATTACHMENT EXISTS LOGIC ======');
        $test_ids = [18, 2690, 2628, 773];
        $user_id = get_current_user_id();
        
        error_log("Current user ID: $user_id");
        
        foreach ($test_ids as $id) {
            error_log("--- Testing ID: $id ---");
            $post = get_post($id);
            $exists = !empty($post) && $post->post_type === 'attachment';
            
            error_log("get_post result: " . ($post ? 'object' : 'false/null'));
            error_log("post_type: " . ($post ? $post->post_type : 'N/A'));
            error_log("attachment_exists result: " . ($exists ? 'true' : 'false'));
            
            if ($post) {
                error_log("post_author: " . $post->post_author);
                error_log("post_status: " . $post->post_status);
                $can_edit = $user_id && $user_id == $post->post_author;
                error_log("User can edit: " . ($can_edit ? 'yes' : 'no'));
            }
            error_log('');
        }
    }
    add_action('wp_ajax_debug_attachment_logic', 'debug_attachment_exists_logic');
}
