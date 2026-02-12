<?php
/**
 * File: inc/cron/actor-list-generator.php
 * Description: Generate actors_list.json from TMDB user meta
 */

defined('ABSPATH') || exit;

function update_actor_list_json() {
    $users = get_users();
    $actor_list = [];

    foreach ($users as $user) {
        $tmdb_url = get_user_meta($user->ID, 'tmdb', true);

        if ($tmdb_url) {
            if (preg_match('/person\/(\d+)-(.*)/', $tmdb_url, $matches)) {
                $tmdb_id = $matches[1];
                $actor_name = ucwords(str_replace('-', ' ', $matches[2]));

                $actor_list[$user->ID] = [
                    "tmdb_id" => $tmdb_id,
                    "name"    => $actor_name
                ];
            }
        }
    }

    $upload_dir = wp_upload_dir();
    $file_path = $upload_dir['basedir'] . '/actors_list.json';
    
    if (!empty($actor_list)) {
        $json_data = json_encode($actor_list, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        file_put_contents($file_path, $json_data);
    }
}

// Trigger on user update
add_action('profile_update', 'update_actor_list_json');

// Optional: Run daily via wp-cron
if (!wp_next_scheduled('daily_actor_list_update')) {
    wp_schedule_event(time(), 'daily', 'daily_actor_list_update');
}
//add_action('daily_actor_list_update', 'update_actor_list_json');