<?php
/**
 * File: inc/profile/profile-avatar.php
 * Description: Avatar overrides and profile image handling
 */

defined('ABSPATH') || exit;

/**
 * MAIN AVATAR HANDLER - One function to rule them all
 */
add_filter('get_avatar_data', 'yendis_get_avatar_data', 10, 2);
function yendis_get_avatar_data($args, $id_or_email) {
    $user = yendis_get_user_from_id_or_email($id_or_email);
    
    if ($user && $user->ID) {
        $attachment_id = yendis_get_user_avatar_id($user->ID);
        
        if ($attachment_id) {
            $size = isset($args['size']) ? $args['size'] : 96;
            $image_url = wp_get_attachment_image_url($attachment_id, [$size, $size]);
            
            if ($image_url) {
                $args['url'] = $image_url;
                $args['found_avatar'] = true;
            }
        }
    }
    
    return $args;
}

/**
 * PRE_GET_AVATAR fallback
 */
add_filter('pre_get_avatar', 'yendis_pre_get_avatar', 10, 3);
function yendis_pre_get_avatar($avatar, $id_or_email, $args) {
    $user = yendis_get_user_from_id_or_email($id_or_email);
    
    if ($user && $user->ID) {
        $attachment_id = yendis_get_user_avatar_id($user->ID);
        
        if ($attachment_id) {
            $size = isset($args['size']) ? $args['size'] : 96;
            $image_url = wp_get_attachment_image_url($attachment_id, [$size, $size]);
            
            if ($image_url) {
                $class = isset($args['class']) ? $args['class'] : 'avatar';
                $alt = isset($args['alt']) ? $args['alt'] : sprintf(__('Avatar of %s'), $user->display_name);
                
                $avatar = sprintf(
                    '<img src="%s" class="%s" height="%d" width="%d" alt="%s" loading="lazy" />',
                    esc_url($image_url),
                    esc_attr($class),
                    (int) $size,
                    (int) $size,
                    esc_attr($alt)
                );
            }
        }
    }
    
    return $avatar;
}

/**
 * Helper: Get user from ID or email
 */
function yendis_get_user_from_id_or_email($id_or_email) {
    if (is_numeric($id_or_email)) {
        return get_user_by('id', (int) $id_or_email);
    } elseif (is_string($id_or_email) && is_email($id_or_email)) {
        return get_user_by('email', $id_or_email);
    } elseif ($id_or_email instanceof WP_User) {
        return $id_or_email;
    }
    return false;
}

/**
 * Helper: Get avatar attachment ID from all possible meta keys
 */
function yendis_get_user_avatar_id($user_id) {
    $meta_keys = [
        'simple_local_avatar',
        'wp_user_avatar', 
        '_custom_profile_picture',
        'profile_picture_id',
        'custom_profile_avatar',
        'dj_metronet_image_id' // Add any others you use
    ];
    
    foreach ($meta_keys as $key) {
        $value = get_user_meta($user_id, $key, true);
        if ($value) {
            return $value;
        }
    }
    
    return false;
}

/**
 * Test function (remove in production)
 */
function test_avatar_system() {
    $user_id = get_current_user_id();
    echo '<div style="background: #f0f0f0; padding: 15px; margin: 15px 0; border-radius: 5px;">';
    echo '<h4>Avatar System Test</h4>';
    
    $meta_keys = ['simple_local_avatar', 'wp_user_avatar', '_custom_profile_picture', 'profile_picture_id', 'custom_profile_avatar'];
    foreach ($meta_keys as $key) {
        $value = get_user_meta($user_id, $key, true);
        echo '<p><strong>' . $key . ':</strong> ' . ($value ? 'Set (' . $value . ')' : 'Not set') . '</p>';
    }
    
    echo '<p><strong>Current Avatar:</strong> ' . get_avatar($user_id, 96) . '</p>';
    echo '</div>';
}

// Override avatar with Metronet profile image
function use_metronet_profile_image_as_avatar($avatar, $id_or_email, $size, $default, $alt) {
    $user_id = 0;

    if (is_numeric($id_or_email)) {
        $user_id = (int) $id_or_email;
    } elseif (is_object($id_or_email) && isset($id_or_email->user_id)) {
        $user_id = (int) $id_or_email->user_id;
    } elseif (is_string($id_or_email) && ($user = get_user_by('email', $id_or_email))) {
        $user_id = $user->ID;
    }

    if ($user_id) {
        // Get the Metronet profile image attachment ID
        $image_id = get_user_meta($user_id, 'dj_metronet_image_id', true);
        
        if (!empty($image_id)) {
            // Get the actual image URL from the attachment ID
            $image_url = wp_get_attachment_url($image_id);

            if (!empty($image_url)) {
                return '<img src="' . esc_url($image_url) . '" width="' . esc_attr($size) . '" height="' . esc_attr($size) . '" alt="' . esc_attr($alt) . '" class="avatar avatar-' . esc_attr($size) . '">';
            }
        }
    }

    return $avatar; // Fallback to default avatar
}
add_filter('get_avatar', 'use_metronet_profile_image_as_avatar', 10, 5);

// Hide WordPress profile picture field for non-admins
function hide_profile_picture_row_for_non_admins() {
    if (!current_user_can('administrator')) {
        echo '<style>tr.user-profile-picture { display: none !important; }</style>';
    }
}
add_action('admin_head', 'hide_profile_picture_row_for_non_admins');