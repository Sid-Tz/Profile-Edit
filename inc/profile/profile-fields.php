<?php
/**
 * File: inc/profile/profile-fields.php
 * Description: All user profile custom fields (documentation, physical attributes, social links, bases, representation)
 */

defined('ABSPATH') || exit;

/**
 * ============================================
 * DOCUMENTATION FIELDS
 * ============================================
 */

// Add documentation fields to profile
function add_documentation_fields($user) { 
?>
    <h3>Documentation Details</h3>
    <table class="form-table">
        <tr>
            <th><label for="passport_issuer">Passport Issuer</label></th>
            <td>
                <input type="text" id="passport_issuer" name="passport_issuer" value="<?php echo esc_attr(get_the_author_meta('passport_issuer', $user->ID)); ?>" />
            </td>
        </tr>
        <tr>
            <th><label for="passport_expiration">Passport Expiration Date</label></th>
            <td>
                <input type="date" id="passport_expiration" name="passport_expiration" value="<?php echo esc_attr(get_the_author_meta('passport_expiration', $user->ID)); ?>" />
            </td>
        </tr>
        <tr>
            <th><label for="dbs_basic">DBS Basic Check Date</label></th>
            <td>
                <input type="date" id="dbs_basic" name="dbs_basic" value="<?php echo esc_attr(get_the_author_meta('dbs_basic', $user->ID)); ?>" />
            </td>
        </tr>
        <tr>
            <th><label for="dbs_standard">DBS Standard Check Date</label></th>
            <td>
                <input type="date" id="dbs_standard" name="dbs_standard" value="<?php echo esc_attr(get_the_author_meta('dbs_standard', $user->ID)); ?>" />
            </td>
        </tr>
        <tr>
            <th><label for="dbs_enhanced">DBS Enhanced Check Date</label></th>
            <td>
                <input type="date" id="dbs_enhanced" name="dbs_enhanced" value="<?php echo esc_attr(get_the_author_meta('dbs_enhanced', $user->ID)); ?>" />
            </td>
        </tr>
        <tr>
            <th><label for="uk_drivers_license">Valid UK Driver's License</label></th>
            <td>
                <input type="checkbox" id="uk_drivers_license" name="uk_drivers_license" value="1" <?php checked(get_the_author_meta('uk_drivers_license', $user->ID), 1); ?> />
                <span>Check if the user holds a valid UK driver's license</span>
            </td>
        </tr>
    </table>
<?php
}
add_action('show_user_profile', 'add_documentation_fields');
add_action('edit_user_profile', 'add_documentation_fields');

// Save documentation fields
function save_documentation_fields($user_id) {
    if (!current_user_can('edit_user', $user_id)) {
        return false;
    }

    // Save passport issuer
    $passport_issuer = sanitize_text_field($_POST['passport_issuer']);
    update_user_meta($user_id, 'passport_issuer', $passport_issuer);
    
    // Save passport expiration date and validate it
    $passport_expiration = sanitize_text_field($_POST['passport_expiration']);
    if ($passport_expiration && strtotime($passport_expiration) < time()) {
        // Expiration date should be in the future
        add_user_meta($user_id, 'passport_expiration_error', 'The passport expiration date must be in the future.', true);
        return;
    } else {
        delete_user_meta($user_id, 'passport_expiration_error'); // Clear any error
        update_user_meta($user_id, 'passport_expiration', $passport_expiration);
    }
    
    // Save DBS check dates and validate them
    $dbs_basic = sanitize_text_field($_POST['dbs_basic']);
    $dbs_standard = sanitize_text_field($_POST['dbs_standard']);
    $dbs_enhanced = sanitize_text_field($_POST['dbs_enhanced']);
    
    if ($dbs_basic && strtotime($dbs_basic) > time()) {
        add_user_meta($user_id, 'dbs_basic_error', 'DBS Basic Check date cannot be in the future.', true);
        return;
    } else {
        delete_user_meta($user_id, 'dbs_basic_error');
        update_user_meta($user_id, 'dbs_basic', $dbs_basic);
    }
    
    if ($dbs_standard && strtotime($dbs_standard) > time()) {
        add_user_meta($user_id, 'dbs_standard_error', 'DBS Standard Check date cannot be in the future.', true);
        return;
    } else {
        delete_user_meta($user_id, 'dbs_standard_error');
        update_user_meta($user_id, 'dbs_standard', $dbs_standard);
    }
    
    if ($dbs_enhanced && strtotime($dbs_enhanced) > time()) {
        add_user_meta($user_id, 'dbs_enhanced_error', 'DBS Enhanced Check date cannot be in the future.', true);
        return;
    } else {
        delete_user_meta($user_id, 'dbs_enhanced_error');
        update_user_meta($user_id, 'dbs_enhanced', $dbs_enhanced);
    }
    
    // Save UK driver's license status
    $uk_drivers_license = isset($_POST['uk_drivers_license']) ? 1 : 0;
    update_user_meta($user_id, 'uk_drivers_license', $uk_drivers_license);
}
add_action('personal_options_update', 'save_documentation_fields');
add_action('edit_user_profile_update', 'save_documentation_fields');

// Display documentation on frontend
function display_user_documentation($user) {
    $passport_issuer = get_user_meta($user->ID, 'passport_issuer', true);
    $passport_expiration = get_user_meta($user->ID, 'passport_expiration', true);
    $dbs_basic = get_user_meta($user->ID, 'dbs_basic', true);
    $dbs_standard = get_user_meta($user->ID, 'dbs_standard', true);
    $dbs_enhanced = get_user_meta($user->ID, 'dbs_enhanced', true);
    $uk_drivers_license = get_user_meta($user->ID, 'uk_drivers_license', true);

    // Passport expiration date
    $passport_expiration_text = '';
    if ($passport_expiration) {
        $passport_expiration_date = strtotime($passport_expiration);
        if ($passport_expiration_date < time()) {
            $passport_expiration_text = 'Passport expired on ' . date('F j, Y', $passport_expiration_date);
        } else {
            $time_left = $passport_expiration_date - time();
            $days_left = ceil($time_left / (60 * 60 * 24));
            $passport_expiration_text = 'Passport expires in ' . $days_left . ' days (' . date('F j, Y', $passport_expiration_date) . ')';
        }
    }

    // DBS check expiration dates
    $dbs_basic_text = '';
    if ($dbs_basic) {
        $dbs_basic_date = strtotime($dbs_basic);
        if ($dbs_basic_date < time()) {
            $dbs_basic_text = 'DBS Basic Check expired on ' . date('F j, Y', $dbs_basic_date);
        } else {
            $time_left = $dbs_basic_date - time();
            $days_left = ceil($time_left / (60 * 60 * 24));
            $dbs_basic_text = 'DBS Basic Check expires in ' . $days_left . ' days (' . date('F j, Y', $dbs_basic_date) . ')';
        }
    }

    $dbs_standard_text = '';
    if ($dbs_standard) {
        $dbs_standard_date = strtotime($dbs_standard);
        if ($dbs_standard_date < time()) {
            $dbs_standard_text = 'DBS Standard Check expired on ' . date('F j, Y', $dbs_standard_date);
        } else {
            $time_left = $dbs_standard_date - time();
            $days_left = ceil($time_left / (60 * 60 * 24));
            $dbs_standard_text = 'DBS Standard Check expires in ' . $days_left . ' days (' . date('F j, Y', $dbs_standard_date) . ')';
        }
    }

    $dbs_enhanced_text = '';
    if ($dbs_enhanced) {
        $dbs_enhanced_date = strtotime($dbs_enhanced);
        if ($dbs_enhanced_date < time()) {
            $dbs_enhanced_text = 'DBS Enhanced Check expired on ' . date('F j, Y', $dbs_enhanced_date);
        } else {
            $time_left = $dbs_enhanced_date - time();
            $days_left = ceil($time_left / (60 * 60 * 24));
            $dbs_enhanced_text = 'DBS Enhanced Check expires in ' . $days_left . ' days (' . date('F j, Y', $dbs_enhanced_date) . ')';
        }
    }

    // UK driver's license status
    $uk_drivers_license_text = $uk_drivers_license ? 'Valid UK Driver\'s License.' : 'No UK Driver\'s License.';

    // Output the information
    echo '<h3>Documentation Details</h3>';
    echo '<table class="form-table">';

    echo '<tr><th>Passport Issuer</th><td>' . esc_html($passport_issuer) . '</td></tr>';
    echo '<tr><th>Passport Expiration</th><td>' . esc_html($passport_expiration_text) . '</td></tr>';
    echo '<tr><th>DBS Basic Check</th><td>' . esc_html($dbs_basic_text) . '</td></tr>';
    echo '<tr><th>DBS Standard Check</th><td>' . esc_html($dbs_standard_text) . '</td></tr>';
    echo '<tr><th>DBS Enhanced Check</th><td>' . esc_html($dbs_enhanced_text) . '</td></tr>';
    echo '<tr><th>UK Driver\'s License</th><td>' . esc_html($uk_drivers_license_text) . '</td></tr>';

    echo '</table>';
}
// add_action('show_user_profile', 'display_user_documentation');

/**
 * ============================================
 * PHYSICAL ATTRIBUTES (Height, Nationality, Gender)
 * ============================================
 */

function custom_user_profile_fields($user) { 
	$gender = get_the_author_meta('gender', $user->ID);
    $nationality = get_the_author_meta('nationality', $user->ID) ?: ''; // Default to UK
	$gender = get_the_author_meta('gender', $user->ID);
    $gender_options = [
        'Male', 'Female', 'Non-binary', 'Transgender', 'Intersex', 'Two-Spirit', 'Genderqueer', 'Agender', 'Other', 'Prefer not to say'
    ];

	$countries_file = get_stylesheet_directory() . '/countries.php'; ?>
    <h3>Physical Attributes</h3>
    
    <table class="form-table">
		<tr>
			<th><label for="gender">Gender</label></th>
			<td>
				<select name="gender" id="gender">
					<option value="">Select Gender</option>
					<?php foreach ($gender_options as $option) : ?>
						<option value="<?php echo esc_attr($option); ?>" <?php selected($gender, $option); ?>><?php echo esc_html($option); ?></option>
					<?php endforeach; ?>
				</select>
			</td>
		</tr>
		<tr>
            <th><label for="height_ft">Height</label></th>
            <td>
                <input type="number" id="height_ft" name="height_ft" value="<?php echo esc_attr(get_the_author_meta('height_ft', $user->ID)); ?>" min="3" max="8" placeholder="Feet" style="width: 60px;"> ft 
                <input type="number" id="height_in" name="height_in" value="<?php echo esc_attr(get_the_author_meta('height_in', $user->ID)); ?>" min="0" max="11" placeholder="Inches" style="width: 60px;"> in 
                <span>- or -</span>
                <input type="number" id="height_cm" name="height_cm" value="<?php echo esc_attr(get_the_author_meta('height_cm', $user->ID)); ?>" min="100" max="250" placeholder="Centimeters" style="width: 80px;"> cm
            </td>
        </tr>
		<tr>
			<th><label for="nationality">Nationality</label></th>
			<td>
				<select name="nationality" id="nationality"> <?php
				if (file_exists($countries_file)) {
					$countries = include($countries_file);

					if (is_array($countries)) {
						$current_nationality = $nationality; ?>

					<option value="" <?php echo selected($current_nationality, '', false); ?>>-- Please select --</option>
					<?php foreach ($countries as $value => $label) { ?>
						<option value="<?php echo esc_attr($value); ?>" <?php echo selected($current_nationality, $value); ?>>
							<?php echo esc_html($label); ?>
						</option><?php 
					} ?>
					<!--Additional options at the end-->
					<option value="stateless" <?php echo selected($current_nationality, 'stateless', false); ?>>Stateless</option>
					<option value="decline" <?php echo selected($current_nationality, 'decline', false); ?>>Decline to state</option>
					<?php
					} 
					else { ?>
						<option value="">Error loading countries</option><?php
					}
				} 
				else { ?>
					<option value="">Countries file not found</option><?php
				}
					
					?>
				</select>
			</td>
		</tr>
	</table>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            function convertToCm(ft, inches) {
                return Math.round((ft * 30.48) + (inches * 2.54));
            }

            function convertToFtIn(cm) {
                let totalInches = Math.round(cm / 2.54);
                let feet = Math.floor(totalInches / 12);
                let inches = totalInches % 12;
                return { feet, inches };
            }

            let heightFt = document.getElementById("height_ft");
            let heightIn = document.getElementById("height_in");
            let heightCm = document.getElementById("height_cm");

            function updateHeightCm() {
                if (heightFt.value && heightIn.value) {
                    heightCm.value = convertToCm(parseInt(heightFt.value), parseInt(heightIn.value));
                }
            }

            function updateHeightFtIn() {
                if (heightCm.value) {
                    let { feet, inches } = convertToFtIn(parseInt(heightCm.value));
                    heightFt.value = feet;
                    heightIn.value = inches;
                }
            }

            heightFt.addEventListener("input", updateHeightCm);
            heightIn.addEventListener("input", updateHeightCm);
            heightCm.addEventListener("input", updateHeightFtIn);
        });
    </script>
<?php }
add_action('show_user_profile', 'custom_user_profile_fields');
add_action('edit_user_profile', 'custom_user_profile_fields');

function save_custom_user_profile_fields($user_id) {
    if (!current_user_can('edit_user', $user_id)) {
        return false;
    }

    update_user_meta($user_id, 'gender', sanitize_text_field($_POST['gender']));
    update_user_meta($user_id, 'nationality', sanitize_text_field($_POST['nationality']));

    // Validate Playing Age
    $playing_age_from = isset($_POST['playing_age_from']) ? intval($_POST['playing_age_from']) : 0;
    $playing_age_to = isset($_POST['playing_age_to']) ? intval($_POST['playing_age_to']) : 0;

    if ($playing_age_from < $playing_age_to && $playing_age_to <= 110) {
        update_user_meta($user_id, 'playing_age_from', $playing_age_from);
        update_user_meta($user_id, 'playing_age_to', $playing_age_to);
    }

    // Handle Height
    $height_ft = isset($_POST['height_ft']) && $_POST['height_ft'] !== '' ? intval($_POST['height_ft']) : null;
    $height_in = isset($_POST['height_in']) && $_POST['height_in'] !== '' ? intval($_POST['height_in']) : null;
    $height_cm = isset($_POST['height_cm']) && $_POST['height_cm'] !== '' ? intval($_POST['height_cm']) : null;

    if ($height_ft !== null && $height_in !== null) {
        $height_cm = round(($height_ft * 30.48) + ($height_in * 2.54));
    } elseif ($height_cm !== null) {
        $total_inches = round($height_cm / 2.54);
        $height_ft = floor($total_inches / 12);
        $height_in = $total_inches % 12;
    }

    if ($height_ft !== null) update_user_meta($user_id, 'height_ft', $height_ft);
    if ($height_in !== null) update_user_meta($user_id, 'height_in', $height_in);
    if ($height_cm !== null) update_user_meta($user_id, 'height_cm', $height_cm);
}
add_action('personal_options_update', 'save_custom_user_profile_fields');
add_action('edit_user_profile_update', 'save_custom_user_profile_fields');

/**
 * ============================================
 * BASES & REPRESENTATION
 * ============================================
 */

function add_base_rep_to_user_profile($user) { 
?>
    <h3>Base(s)</h3>
    <table class="form-table">
        <tr>
            <th><label for="base1">Base</label></th>
            <td><input type="text" name="base1" id="base1" value="<?php echo esc_attr(get_the_author_meta('base1', $user->ID)); ?>" class="regular-text" /></td>
        </tr>
        <tr>
            <th><label for="base2">Base</label></th>
            <td><input type="text" name="base2" id="base2" value="<?php echo esc_attr(get_the_author_meta('base2', $user->ID)); ?>" class="regular-text" /></td>
        </tr>
        <tr>
            <th><label for="base3">Base</label></th>
            <td><input type="text" name="base3" id="base3" value="<?php echo esc_attr(get_the_author_meta('base3', $user->ID)); ?>" class="regular-text" /></td>
        </tr>
    </table>
    <h3>Representation</h3>
    <table class="form-table">
        <tr>
            <th><label for="rep_contact">Contact</label></th>
            <td><input type="text" name="rep_contact" id="rep_contact" value="<?php echo esc_attr(get_the_author_meta('rep_contact', $user->ID)); ?>" class="regular-text" /></td>
        </tr>
        <tr>
            <th><label for="rep_agency">Agency</label></th>
            <td><input type="text" name="rep_agency" id="rep_agency" value="<?php echo esc_attr(get_the_author_meta('rep_agency', $user->ID)); ?>" class="regular-text" /></td>
        </tr>
        <tr>
            <th><label for="rep_phone">Phone</label></th>
            <td><input type="text" name="rep_phone" id="rep_phone" value="<?php echo esc_attr(get_the_author_meta('rep_phone', $user->ID)); ?>" class="regular-text" /></td>
        </tr>
        <tr>
            <th><label for="rep_email">Email</label></th>
            <td><input type="text" name="rep_email" id="rep_email" value="<?php echo esc_attr(get_the_author_meta('rep_email', $user->ID)); ?>" class="regular-text" /></td>
        </tr>
        <tr>
            <th><label for="rep_logo">Logo</label></th>
            <td><input type="text" name="rep_logo" id="rep_logo" value="<?php echo esc_attr(get_the_author_meta('rep_logo', $user->ID)); ?>" class="regular-text" /></td>
        </tr>
    </table>
<?php }
add_action('show_user_profile', 'add_base_rep_to_user_profile');
add_action('edit_user_profile', 'add_base_rep_to_user_profile');

function save_base_rep($user_id) {
    if (!current_user_can('edit_user', $user_id)) return false;
    update_user_meta($user_id, 'base1', $_POST['base1']);
    update_user_meta($user_id, 'base2', $_POST['base2']);
    update_user_meta($user_id, 'base3', $_POST['base3']);
    update_user_meta($user_id, 'rep_contact', $_POST['rep_contact']);
    update_user_meta($user_id, 'rep_phone', $_POST['rep_phone']);
    update_user_meta($user_id, 'rep_agency', $_POST['rep_agency']);
    update_user_meta($user_id, 'rep_email', $_POST['rep_email']);
    update_user_meta($user_id, 'rep_logo', $_POST['rep_logo']);
}
add_action('personal_options_update', 'save_base_rep');
add_action('edit_user_profile_update', 'save_base_rep');

/**
 * ============================================
 * SOCIAL LINKS
 * ============================================
 */

function add_social_links_to_user_profile($user) {
    // ... your existing code
}
add_action('show_user_profile', 'add_social_links_to_user_profile');
add_action('edit_user_profile', 'add_social_links_to_user_profile');

function save_social_links($user_id) {
    // ... your existing code
}
add_action('personal_options_update', 'save_social_links');
add_action('edit_user_profile_update', 'save_social_links');

/**
 * ============================================
 * UTILITY FUNCTIONS
 * ============================================
 */

function time_left_in_years_months($expiration_date) {
    $current_time = time();
    
    if ($expiration_date <= $current_time) {
        // If already expired, calculate how long ago it expired
        $diff = $current_time - $expiration_date;
        $prefix = 'Expired ';
    } else {
        // If still valid, calculate remaining time
        $diff = $expiration_date - $current_time;
        $prefix = 'Expires in ';
    }

    $years = floor($diff / YEAR_IN_SECONDS);
    $remaining_seconds = $diff % YEAR_IN_SECONDS;
    $months = floor($remaining_seconds / (30 * 24 * 60 * 60)); // Approximate months

    if ($years >= 2) {
        return "$prefix <strong>$years years</strong>";
    } else {
        return "$prefix $months months (" . date('F j, Y', $expiration_date) . ")";
    }
}

// Show the field on the user's own profile and the edit user screen
add_action( 'show_user_profile', 'add_custom_user_tagline_field' );
add_action( 'edit_user_profile', 'add_custom_user_tagline_field' );

function add_custom_user_tagline_field( $user ) {
    ?>
    <h3>Extra Profile Information</h3>
    <table class="form-table">
        <tr>
            <th><label for="user_tagline">Personal Tagline</label></th>
            <td>
                <input type="text" name="user_tagline" id="user_tagline" value="<?php echo esc_attr( get_the_author_meta( 'user_tagline', $user->ID ) ); ?>" class="regular-text" /><br />
                <span class="description">Enter a short storyboard-style tagline for your profile.</span>
            </td>
        </tr>
    </table>
    <?php
}

// Save the field when the profile is updated
add_action( 'personal_options_update', 'save_custom_user_tagline_field' );
add_action( 'edit_user_profile_update', 'save_custom_user_tagline_field' );


function save_custom_user_tagline_field( $user_id ) {
    if ( ! current_user_can( 'edit_user', $user_id ) ) { 
        return false; 
    }
    update_user_meta( $user_id, 'user_tagline', sanitize_text_field( $_POST['user_tagline'] ) );
}

// Add user meta field for profile featured image
function add_profile_featured_image_field($user) {
    if (current_user_can('contributor') || current_user_can('edit_users')) {
        ?>
        <h3><?php _e('Profile Featured Image', 'textdomain'); ?></h3>
        <table class="form-table">
            <tr>
                <th><label for="profile_featured_image"><?php _e('Featured Image', 'textdomain'); ?></label></th>
                <td>
                    <?php
                    $image_id = get_user_meta($user->ID, 'profile_featured_image', true);
                    $image_url = wp_get_attachment_url($image_id);
                    ?>
                    <input type="hidden" name="profile_featured_image" id="profile_featured_image" value="<?php echo esc_attr($image_id); ?>" />
                    <div id="profile-featured-image-container">
                        <?php if ($image_id): ?>
                            <img src="<?php echo esc_url($image_url); ?>" style="max-width: 200px;" />
                        <?php endif; ?>
                    </div>
                    <input type="button" class="button" value="<?php _e('Upload Image', 'textdomain'); ?>" id="upload-profile-featured-image" />
                    <input type="button" class="button <?php if (!$image_id) echo 'hidden'; ?>" value="<?php _e('Remove Image', 'textdomain'); ?>" id="remove-profile-featured-image" />
                </td>
            </tr>
        </table>
        <script>
            jQuery(document).ready(function($) {
                // Uploading files
                var file_frame;
                
                $('#upload-profile-featured-image').on('click', function(event) {
                    event.preventDefault();
                    
                    if (file_frame) {
                        file_frame.open();
                        return;
                    }
                    
                    file_frame = wp.media.frames.file_frame = wp.media({
                        title: '<?php _e('Select Featured Image', 'textdomain'); ?>',
                        button: {
                            text: '<?php _e('Use as Featured Image', 'textdomain'); ?>',
                        },
                        multiple: false
                    });
                    
                    file_frame.on('select', function() {
                        var attachment = file_frame.state().get('selection').first().toJSON();
                        $('#profile_featured_image').val(attachment.id);
                        $('#profile-featured-image-container').html('<img src="' + attachment.url + '" style="max-width: 200px;" />');
                        $('#remove-profile-featured-image').removeClass('hidden');
                    });
                    
                    file_frame.open();
                });
                
                $('#remove-profile-featured-image').on('click', function(event) {
                    event.preventDefault();
                    $('#profile_featured_image').val('');
                    $('#profile-featured-image-container').html('');
                    $(this).addClass('hidden');
                });
            });
        </script>
        <?php
    }
}
add_action('show_user_profile', 'add_profile_featured_image_field');
add_action('edit_user_profile', 'add_profile_featured_image_field');

// Save the user meta
function save_profile_featured_image_field($user_id) {
    if (current_user_can('edit_user', $user_id)) {
        update_user_meta($user_id, 'profile_featured_image', sanitize_text_field($_POST['profile_featured_image']));
    }
}
add_action('personal_options_update', 'save_profile_featured_image_field');
add_action('edit_user_profile_update', 'save_profile_featured_image_field');


