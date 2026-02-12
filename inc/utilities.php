<?php //
/**
 * File: inc/enqueue.php
 * Description: All script and style enqueuing
 */

function cutString($str, $amount = 1, $dir = "right")
{
  if(($n = strlen($str)) > 0)
  {
    if($dir == "right")
    {
      $start = 0;
      $end = $n-$amount;
    } elseif( $dir == "left") {
      $start = $amount;
      $end = $n;
    }
   
    return substr($str, $start, $end);
  } else return false;
}

function the_slug_exists($post_name) {
    global $wpdb;
	$prefix = $wpdb->get_blog_prefix();
    if($wpdb->get_row("SELECT post_name FROM {$prefix}posts WHERE post_name = '" . $post_name . "'", 'ARRAY_A')) {
        return true;
    } else {
        return false;
    }
}

/**
 * Get category counts for a user's attachments
 */
function get_category_counts($user_id) {
    $categories = ['gallery', 'profile_featured_image', 'hands', 'vehicle', 'other'];
    $counts = [];
    
    foreach ($categories as $slug) {
        $args = [
            'post_type' => 'attachment',
            'author' => $user_id,
            'tax_query' => [['taxonomy' => 'category', 'field' => 'slug', 'terms' => $slug]],
            'posts_per_page' => -1,
            'fields' => 'ids'
        ];
        $counts[$slug] = (new WP_Query($args))->found_posts;
    }
    
    // Count uncategorized
    $uncat_args = [
        'post_type' => 'attachment',
        'author' => $user_id,
        'tax_query' => [['taxonomy' => 'category', 'operator' => 'NOT EXISTS']],
        'posts_per_page' => -1,
        'fields' => 'ids'
    ];
    $counts['none'] = (new WP_Query($uncat_args))->found_posts;
    
    return $counts;
}