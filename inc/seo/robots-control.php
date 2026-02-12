<?php
// inc/seo/robots-control.php
/**
 * Search engine robots controls
 */

// Noindex for canon singular pages
add_filter('wp_robots', 'yourtheme_noindex_canon_pages');
function yourtheme_noindex_canon_pages($robots) {
    if (is_singular('canon')) {
        $robots['noindex'] = true;
        $robots['nofollow'] = false; // Allow following links
        $robots['max-snippet'] = 'max-snippet:-1'; // Optional: don't show snippets
    }
    return $robots;
}

// Also add meta tag for older WordPress versions
add_action('wp_head', 'yourtheme_canon_noindex_meta');
function yourtheme_canon_noindex_meta() {
    if (is_singular('canon')) {
        echo '<meta name="robots" content="noindex, follow" />' . "\n";
    }
}

