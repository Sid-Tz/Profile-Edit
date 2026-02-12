<?php 
function hide_profile_picture_for_non_admins($buffer) {
    if (!current_user_can('manage_options')) { // Check if user is NOT an admin
        $buffer = preg_replace('/<tr class="user-profile-picture">.*?<\/tr>/s', '', $buffer);
    }
    return $buffer;
}

function start_buffering_profile_edit_page() {
    ob_start('hide_profile_picture_for_non_admins');
}

function end_buffering_profile_edit_page() {
    ob_end_flush();
}
add_action('admin_head', 'start_buffering_profile_edit_page');
add_action('admin_footer', 'end_buffering_profile_edit_page');

