<?php
/**
 * File: inc/enqueue.php
 * Description: All script and style enqueuing
 */

defined('ABSPATH') || exit;

add_action( 'wp_enqueue_scripts', function() {
    if ( ! is_user_logged_in() ) {
        wp_enqueue_style( 'dashicons' );
    }
});
add_action('wp_enqueue_scripts', function () {
    wp_enqueue_script(
        'glance_reminder',
        get_stylesheet_directory_uri() . '/js/glance-reminder.js',
        [],
        '1.0',
        true
    );

    $inline_script = sprintf(
        'var glance_reminder = %s;',
        wp_json_encode([
            'ajaxurl' => admin_url('admin-ajax.php')
        ])
    );
    
    wp_add_inline_script('glance_reminder', $inline_script, 'before');
});

// Main styles
function thr_enqueue_styles() {
    wp_enqueue_style('twenty-twenty-three-style-child', get_stylesheet_directory_uri() . '/style.css');
		wp_add_inline_style('twenty-twenty-three-style-child', '
		.post-type-platform-voice .post-title a:hover {
			color: var(--wp--preset--color--primary) !important;
		}
		.post-type-pinned .post-title a:hover {
			color: var(--wp--preset--color--secondary) !important;
		}
		.post-type-featured .post-title a:hover {
			color: var(--wp--preset--color--tertiary) !important;
		}
		');
}
add_action('wp_enqueue_scripts', 'thr_enqueue_styles');

// Child theme JS
add_action('wp_enqueue_scripts', function() {
    wp_enqueue_script('chils-js', get_stylesheet_directory_uri() . '/child.js', ['jquery'], null, true);
    if (is_front_page()) {
        wp_enqueue_script('fullscreen-js', get_stylesheet_directory_uri() . '/js/fullscreen-slider.js', ['jquery'], null, true);
    }
});

// Author posts script
function enqueue_author_posts_script() {
    if (is_author() || is_page()) { // Add conditions as needed
        wp_enqueue_script('author-posts-js', get_stylesheet_directory_uri() . '/js/author-posts.js', ['jquery'], null, true);
        wp_localize_script('author-posts-js', 'ajax_params', ['ajax_url' => admin_url('admin-ajax.php')]);
    }
}
add_action('wp_enqueue_scripts', 'enqueue_author_posts_script');

// Profile gallery scripts
function profile_gallery_enqueue_scripts() {
    if (is_author()) {
        // First, gather all image data from your global variables
        $gallery_data = array();
        
        // Collect gallery images
        global $gallery_image_urls;
        if (!empty($gallery_image_urls)) {
            $gallery_data['gallery'] = $gallery_image_urls;
        }
        
        // Collect hands images
        global $hands_image_urls;
        if (!empty($hands_image_urls)) {
            $gallery_data['hands'] = $hands_image_urls;
        }
        
        // Collect vehicle images
        global $vehicle_image_urls;
        if (!empty($vehicle_image_urls)) {
            $gallery_data['vehicle'] = $vehicle_image_urls;
        }
        
        // Collect other images
        global $other_image_urls;
        if (!empty($other_image_urls)) {
            $gallery_data['other'] = $other_image_urls;
        }
        
        // Collect profile images (you might need to create this global variable)
        global $profile_image_urls;
        if (!empty($profile_image_urls)) {
            $gallery_data['profile'] = $profile_image_urls;
        }
        
        // Register and enqueue the unified script
        wp_register_script(
            'unified-gallery-script',
            get_stylesheet_directory_uri() . '/js/unified-gallery.js',
            array('jquery'),
            '1.0.0',
            true
        );
        
        // Enqueue the script FIRST
        wp_enqueue_script('unified-gallery-script');
        
        // THEN localize it with all the gallery data
        wp_localize_script(
            'unified-gallery-script',
            'unifiedGalleryData',
            array(
                'galleries' => $gallery_data,
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('gallery_nonce')
            )
        );
        
		// Optionally, dequeue old scripts to prevent conflicts
		wp_dequeue_script('profile-gallery-script');
		wp_dequeue_script('profile-hands-script');
		wp_dequeue_script('profile-vehicle-script');
		wp_dequeue_script('profile-other-script');
    }
}
add_action('wp_enqueue_scripts', 'profile_gallery_enqueue_scripts');

// Profile modal
function enqueue_profile_modal_script() {
    if (is_author()) {
        wp_enqueue_script('profile-modal', get_stylesheet_directory_uri() . '/js/profile-modal.js', [], false, true);
    }
}
add_action('wp_enqueue_scripts', 'enqueue_profile_modal_script');

// Category description script
function enqueue_category_description_script() {
    if (is_category(95)) {
        wp_enqueue_script('category-description-script', get_stylesheet_directory_uri() . '/category-description.js', [], null, true);
        wp_localize_script('category-description-script', 'categoryData', ['description' => category_description()]);
    }
}
add_action('wp_enqueue_scripts', 'enqueue_category_description_script');

add_action( 'wp_enqueue_scripts', function () {
    // Ensure block layout + spacing CSS is loaded on the frontend
    wp_enqueue_style( 'wp-block-library' );
    wp_enqueue_style( 'wp-block-library-theme' );
    wp_enqueue_style( 'global-styles' );
}, 5 );

add_action( 'wp_enqueue_scripts', function () {
    wp_enqueue_style( 'wp-block-navigation' );
} );
add_action( 'admin_enqueue_scripts', function( $hook ) {
    if ( $hook !== 'post.php' && $hook !== 'post-new.php' ) return;

    wp_enqueue_script(
        'post-flags-admin',
        get_stylesheet_directory_uri() . '/js/post-flags-admin.js',
        [ 'jquery' ],
        '1.0',
        true
    );
});

add_action( 'wp_enqueue_scripts', function() {
    if ( is_author() ) {
        wp_enqueue_script(
            'author-profile-toggle',
            get_stylesheet_directory_uri() . '/js/author-profile.js',
            [],
            null,
            true
        );
    }
});

function enqueue_profile_edit_scripts() {
    global $post;
    
    // [Your existing checks remain the same...]
    
	$is_profile_page = ( is_page('profile') || is_page('edit-profile') || ( is_author() && get_the_author_meta('ID') == get_current_user_id() ) );
	if ( ! $is_profile_page ) {
		return;
	}
	
    // FORCE new version every load
    $version = time(); // ← TIMESTAMP, not static version

	$user_id = get_current_user_id();
    if (!$user_id) {
        return;
    }
    
    // Version control
    if (defined('WP_DEBUG') && WP_DEBUG) {
        $version = time();
    } else {
        $version = filemtime(get_stylesheet_directory() . '/js/profile-edit/profile-edit-core.js');
    }
    
    // Enqueue dependencies
    wp_enqueue_script('jquery');
    wp_enqueue_script('jquery-ui-sortable');
    wp_enqueue_script('jquery-ui-draggable');
    wp_enqueue_script('jquery-ui-droppable');
    wp_enqueue_media();
    
    // Generate fresh nonce
    $nonce_action = 'update_profile_' . $user_id;
    $nonce = wp_create_nonce($nonce_action);
    
    // ========== CRITICAL FIX: REGISTER MODULES FIRST ==========
    
    // 1. Core & Config (must be first)
    wp_register_script('profile-edit-config', 
        get_stylesheet_directory_uri() . '/js/profile-edit/config.js',
        array('jquery'),
        $version,
        true
    );
    
    wp_register_script('profile-edit-core', 
        get_stylesheet_directory_uri() . '/js/profile-edit/profile-edit-core.js',
        array('jquery', 'profile-edit-config'),
        $version,
        true
    );
    
    // 2. Utilities (shared helper functions)
    wp_register_script('profile-edit-utils', 
        get_stylesheet_directory_uri() . '/js/profile-edit/modules/utilities.js',
        array('jquery', 'profile-edit-core'),
        $version,
        true
    );
    
    // 3. UI Components
    wp_register_script('profile-edit-modals', 
        get_stylesheet_directory_uri() . '/js/profile-edit/modules/modal-dialogs.js',
        array('jquery', 'profile-edit-utils'),
        $version,
        true
    );
    
    wp_register_script('profile-edit-styles', 
        get_stylesheet_directory_uri() . '/js/profile-edit/styles/profile-styles.js',
        array('jquery'),
        $version,
        true
    );
    
    // 4. Feature Modules (independent)
    wp_register_script('profile-edit-dragdrop-enhanced', 
        get_stylesheet_directory_uri() . '/js/profile-edit/modules/drag-drop-enhanced.js',
        array('jquery', 'jquery-ui-sortable', 'profile-edit-utils'),
        $version,
        true
    );
    
    wp_register_script('profile-edit-autosave', 
        get_stylesheet_directory_uri() . '/js/profile-edit/modules/auto-save.js',
        array('jquery', 'profile-edit-utils'),
        $version,
        true
    );
    
    wp_register_script('profile-edit-categories', 
        get_stylesheet_directory_uri() . '/js/profile-edit/modules/category-system.js',
        array('jquery', 'profile-edit-utils'),
        $version,
        true
    );
    
    wp_register_script('profile-edit-images', 
        get_stylesheet_directory_uri() . '/js/profile-edit/modules/image-manager.js',
        array('jquery', 'profile-edit-utils', 'profile-edit-dragdrop-enhanced'),
        $version,
        true
    );
    
    wp_register_script('profile-edit-audio', 
        get_stylesheet_directory_uri() . '/js/profile-edit/modules/audio-manager.js',
        array('jquery', 'profile-edit-utils'),
        $version,
        true
    );
    
    wp_register_script('profile-edit-video', 
        get_stylesheet_directory_uri() . '/js/profile-edit/modules/video-manager.js',
        array('jquery', 'profile-edit-utils'),
        $version,
        true
    );
    
	wp_register_script('profile-edit-unified-bridge', 
		get_stylesheet_directory_uri() . '/js/profile-edit/modules/unified-bridge.js',
		array('jquery', 'profile-edit-utils', 'profile-edit-categories'),
		$version,
		true
	);

    // 5. Debug tools (optional - load only in debug mode)
    if (defined('WP_DEBUG') && WP_DEBUG) {
        wp_register_script('profile-edit-debug', 
            get_stylesheet_directory_uri() . '/js/profile-edit/modules/debug.js',
            array('jquery', 'profile-edit-utils'),
            $version,
            true
        );
    }
    
    // 6. Build dependencies array for init script AFTER registering modules
    $init_deps = array(
        'jquery',
        'profile-edit-core',
        'profile-edit-utils',
        'profile-edit-modals',
        'profile-edit-styles',
        'profile-edit-dragdrop-enhanced',
        'profile-edit-autosave',
		'profile-edit-categories',
        'profile-edit-images',
        'profile-edit-audio',
		'profile-edit-unified-bridge',
        'profile-edit-video'
    );
    
    if (defined('WP_DEBUG') && WP_DEBUG) {
        $init_deps[] = 'profile-edit-debug';
    }
    
    // 7. Main initialization (loads LAST - register after all modules)
    wp_register_script('profile-edit-init', 
        get_stylesheet_directory_uri() . '/js/profile-edit/init.js',
        $init_deps, // All dependencies are now registered
        $version,
        true
    );
    
    // ========== ENQUEUE & LOCALIZE ==========
    
    // Enqueue all scripts (dependencies will auto-load)
    wp_enqueue_script('profile-edit-init');
    
    // Generate fresh nonce - SIMPLIFIED
    $nonce_action = 'update_profile_' . $user_id;
    $nonce = wp_create_nonce($nonce_action);
    
    // Pass data to core script - USE SAME NONCE EVERYWHERE
    $profile_data = [
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce' => $nonce, // Use this nonce for ALL category updates
        'userId' => $user_id,
    ];

	wp_localize_script('profile-edit-core', 'profileEdit', $profile_data);
    
    
    wp_enqueue_style('profile-edit-styles', 
        get_stylesheet_directory_uri() . '/css/profile-edit.css',
        array(),
        $version
    );
    
} // Hook to front-end
add_action('wp_enqueue_scripts', 'enqueue_profile_edit_scripts');

function enqueue_profile_auto_save_script($hook) {
    global $user_id;
    
    // Only load on profile pages
    $allowed_hooks = ['profile.php', 'user-edit.php'];
    $current_hook = $hook;
    
    // If front-end profile page, check differently
    if (!in_array($current_hook, $allowed_hooks) && !is_page('profile')) {
        return;
    }
    
    // Get user ID safely
    if (empty($user_id)) {
        $user_id = get_current_user_id();
    }
    
    // Enqueue the scripts
    wp_enqueue_script(
        'profile-auto-save',
        get_template_directory_uri() . '/js/profile-auto-save.js',
        ['jquery'],
        '1.0',
        true
    );
     
   $inline_script = "
// Just mark the system as loaded, don't re-initialize
window.addEventListener('load', function() {
    console.log('✅ Profile edit system loaded');
    // The init.js auto-initializer will handle everything
});
";
	wp_add_inline_script('profile-auto-save', $inline_script, 'before');
    
    // Add CSS for save indicators
    wp_add_inline_style('admin-bar', '
        .save-indicator {
            display: inline-block;
            margin-left: 10px;
            padding: 2px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: normal;
            line-height: 1.4;
        }
        .save-indicator.saving {
            background-color: #fff8e5;
            color: #dba617;
            border: 1px solid #ffb900;
        }
        .save-indicator.saved {
            background-color: #ecf7ed;
            color: #46b450;
            border: 1px solid #46b450;
        }
        .save-indicator.error {
            background-color: #fbeaea;
            color: #dc3232;
            border: 1px solid #dc3232;
        }
    ');
}
add_action('admin_enqueue_scripts', 'enqueue_profile_auto_save_script');
add_action('wp_enqueue_scripts', 'enqueue_profile_auto_save_script');

function fix_sfba_select2_dependency_chain() {
    wp_enqueue_style( 'wp-color-picker' );
    wp_enqueue_script(
        'iris',
        admin_url( 'js/iris.min.js' ),
        array( 'jquery-ui-draggable', 'jquery-ui-slider', 'jquery-touch-punch' ),
        false,
        1
    );
    wp_enqueue_script(
        'wp-color-picker',
        admin_url( 'js/color-picker.min.js' ),
        array( 'iris' ),
        false,
        1
    );

    // Localize script for translations
    $colorpicker_l10n = array(
        'clear'         => __( 'Clear' ),
        'defaultString' => __( 'Default' ),
        'pick'          => __( 'Select Color' ),
        'current'       => __( 'Current Color' ),
    );
    wp_localize_script( 'wp-color-picker', 'wpColorPickerL10n', $colorpicker_l10n );
}
add_action('wp_enqueue_scripts', 'fix_sfba_select2_dependency_chain', 100);
add_action('admin_enqueue_scripts', 'fix_sfba_select2_dependency_chain', 100);

/**
 * Conditionally load modules only when needed
 */
function enqueue_profile_edit_module($module) {
    static $modules_loaded = array();
    
    if (in_array($module, $modules_loaded)) {
        return;
    }
    
    $modules = array(
        'images' => 'profile-edit-images',
        'audio' => 'profile-edit-audio',
        'video' => 'profile-edit-video',
        'autosave' => 'profile-edit-autosave',
        'dragdrop' => 'profile-edit-dragdrop-enhanced',
    );
    
    if (isset($modules[$module])) {
        wp_enqueue_script($modules[$module]);
        $modules_loaded[] = $module;
    }
}

