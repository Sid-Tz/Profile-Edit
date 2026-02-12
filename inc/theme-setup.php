<?php
/**
 * Theme Setup & Configuration
 */

add_filter('excerpt_length', function() { return 20; });

function modify_author_archive_title($title) {
    if (is_author()) {
        $author = get_queried_object();
        $author_name = $author->display_name; // Or $author->nickname, $author->user_nicename
        $tagline = do_shortcode('[author_tagline]');
        
        return "<h1>{$author_name}<p>{$tagline}</p></h1>";
    }
    return $title;
}
add_filter('get_the_archive_title', 'modify_author_archive_title', 10, 1);

// Add custom image size for profile featured images
function custom_profile_image_sizes() {
    // Landscape size for featured images: 400x300 (uncropped)
    add_image_size('profile_featured', 400, 300, false);
    
    // Square size for gallery: 200x200 (cropped)
    add_image_size('profile_gallery', 200, 200, true);
}
add_action('after_setup_theme', 'custom_profile_image_sizes');

function register_custom_image_sizes() {
	if ( ! current_theme_supports( 'post-thumbnails' ) ) {
		add_theme_support( 'post-thumbnails' );
	}
	add_image_size( 'custom-small-square', 450, 450, true );
	add_image_size( 'custom-landscape', 540, 342 );
}
add_action( 'after_setup_theme', 'register_custom_image_sizes' );

// Post formats support
function childtheme_formats() {
    add_theme_support('post-formats', array('aside', 'gallery', 'link', 'video'));
}
add_action('after_setup_theme', 'childtheme_formats', 11);

add_action( 'wp_template_part_after', function ( $template_part ) {
    if ( $template_part->slug === 'header' ) {
        get_template_part( 'parts/header-login' );
    }
}, 10 );

add_action( 'after_setup_theme', function () {
    register_nav_menus( array(
        'primary' => __( 'Primary Navigation', 'twentytwentythree-child' ),
    ) );
} );

function disable_admin_bar_on_popup() {
    if ( isset($_GET['popup']) && $_GET['popup'] == 'true' ) {
        add_filter('show_admin_bar', '__return_false');
    }
}
add_action('after_setup_theme', 'disable_admin_bar_on_popup');

remove_theme_support( 'block-templates' );

// Theme body classes
function yourtheme_body_classes($classes) {
    global $current_user;
    
    // User role
    if (is_user_logged_in() && !empty($current_user->roles)) {
        $user_roles = (array) $current_user->roles;
        $primary_role = reset($user_roles);
        $classes[] = 'user-role-' . sanitize_html_class($primary_role);
    } else {
        $classes[] = 'user-role-guest';
    }
    
    // Theme identifier using stylesheet (folder name)
    $theme = wp_get_theme();
    $classes[] = 'theme-' . sanitize_html_class($theme->get_stylesheet());
    
    // Your custom identifier
    $classes[] = 'yendis';
    
    return $classes;
}
add_filter('body_class', 'yourtheme_body_classes');

function use_author_link_as_comment_author_url( $url, $id, $comment ) {
    if ( $comment->user_id ) {
        return get_author_posts_url( $comment->user_id );
    }
    return $url;
}
add_filter( 'get_comment_author_url', 'use_author_link_as_comment_author_url', 10, 3 );

add_action( 'init', function () {
    register_block_type( 'yendis/login-panel', [
        'render_callback' => function () {
            ob_start();
            get_template_part( 'parts/header-login' );
            return ob_get_clean();
        }
    ] );
} );

function custom_footer_css() {
    if ( isset($_GET['popup']) && $_GET['popup'] == 'true' ) {
        echo '<style>body { background: linear-gradient(180deg, var(--wp--preset--color--base) 0 min(24rem, 0%), var(--wp--preset--color--secondary) 0% 30%, var(--wp--preset--color--base) 100%); --wp--style--root--padding-top: 0; } footer { display: none !important; }.wp-block-template-part .wp-block-group.has-global-padding.is-layout-constrained.wp-block-group-is-layout-constrained { display: none; }</style>';
    }
}
add_action('wp_head', 'custom_footer_css');

function add_public_profile_link_to_admin_bar($wp_admin_bar) {
    if (!is_user_logged_in()) {
        return;
    }

    $current_user = wp_get_current_user();
    $public_profile_url = home_url('/author/' . $current_user->user_nicename);

    $args = array(
        'id'     => 'public_profile',
        'title'  => 'Public Profile',
        'href'   => $public_profile_url,
        'parent' => 'my-account', // Adds it under 'My Account' dropdown
        'meta'   => array('target' => '_blank') // Open in new tab
    );

    $wp_admin_bar->add_node($args);
}
add_action('admin_bar_menu', 'add_public_profile_link_to_admin_bar', 999);

function custom_admin_bar_css() {
    echo '<style>
    #wp-admin-bar-public_profile a.ab-item {
        padding-left: 96px !important;
    }
    </style>';
}
add_action('admin_head', 'custom_admin_bar_css');

function yendis_insert_login_header() {
    get_template_part( 'parts/header-login' );
}

add_action( 'admin_bar_menu', 'customize_tuzongo_admin_bar', 20 );

function customize_tuzongo_admin_bar( $wp_admin_bar ) {
    // 1. Replace the logo
    $wp_admin_bar->remove_node( 'wp-logo' );
    $wp_admin_bar->add_node( array(
        'id'    => 'wp-logo',
        'title' => '<span style="height: 20px; width:24px; margin-top: 4px; display: inline-block;">' . 
                   '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1024 1024">
  <title>tz</title>
  <g id="a17363a6-c675-4f36-ac41-333ba217d7be" data-name="Layer 3">
    <g>
      <g style="isolation: isolate">
        <path d="M740.64,211.46l-120,116.14H431.9L430,810.32l-117.1,32.89,2.9-515.61h-270L158,211.46Z" style="fill: none;stroke: #5fc553;stroke-miterlimit: 10;stroke-width: 29.54863166809082px"/>
      </g>
      <g style="isolation: isolate">
        <path d="M976.07,744.76l-80.66,87.65H535.24L781.1,517.51H623.72q-15,0-46.4,3.76L549.73,525l80.76-82.64H935.38L688.71,757.29h201q15,0,50.71-6.26Z" style="fill: none;stroke: #5fc553;stroke-miterlimit: 10;stroke-width: 28.670455932617188px"/>
      </g>
    </g>
  </g>
</svg>' . 
                   '</span>',
        'href'  => admin_url(),
        'meta'  => array( 'title' => __( 'Go to Dashboard' ) )
    ) );
    
    // 2. Replace "About WordPress" with your link
    $wp_admin_bar->remove_node( 'about' );
    $wp_admin_bar->add_node( array(
        'id'     => 'about-tuzongo',
        'parent' => 'wp-logo',
        'title'  => __( 'About TUZONGO' ),
        'href'   => 'https://tuzongo.com/about',
        'meta'   => array( 'target' => '_blank' )
    ) );
    
    // 3. REMOVE unwanted items for non-administrators - SINGLE CONDITION
    if ( ! current_user_can( 'manage_options' ) ) {
        // First, try to remove the entire secondary submenu
        $wp_admin_bar->remove_node( 'wp-logo-external' );
        
        // Then remove any remaining individual items
        $items_to_remove = array(
            'wporg',           // "WordPress.org"
            'documentation',   // "Documentation"
            'contribute',      // "Get Involved"
            'learn',           // "Learn WordPress"
            'support-forums',  // "Support"
            'feedback'         // "Feedback"
        );
        
        foreach ( $items_to_remove as $item_id ) {
            $wp_admin_bar->remove_node( $item_id );
        }
    }
}
