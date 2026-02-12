<?php
/**
 * File: inc/profile/nationalities.php
 * Description: Nationality options for user profiles
 */

defined('ABSPATH') || exit;

function get_allowed_nationalities() {
    return [
        'GB' => 'British',
        'IE' => 'Irish',
        'US' => 'American',
        'CA' => 'Canadian',
        'AU' => 'Australian',
        'NZ' => 'New Zealander',
        'ZA' => 'South African',
        'IN' => 'Indian',
        'PL' => 'Polish',
        'PK' => 'Pakistani',
        'NG' => 'Nigerian',
        'BD' => 'Bangladeshi',
        'RO' => 'Romanian',
        'IT' => 'Italian',
        'LT' => 'Lithuanian',
        'CN' => 'Chinese',
        'FR' => 'French',
        'PT' => 'Portuguese',
        'ES' => 'Spanish',
        'TR' => 'Turkish',
        'LK' => 'Sri Lankan',
        'GH' => 'Ghanaian',
        'JM' => 'Jamaican',
        'PH' => 'Filipino',
        'BR' => 'Brazilian',
        'DE' => 'German',
        'GR' => 'Greek',
        'NL' => 'Dutch',
        'RU' => 'Russian',
        'UA' => 'Ukrainian',
        'SO' => 'Somali',
        'AF' => 'Afghan',
        'CO' => 'Colombian',
        'BG' => 'Bulgarian',
        'HU' => 'Hungarian',
        'CZ' => 'Czech',
        'SK' => 'Slovak',
        'HR' => 'Croatian',
        'RS' => 'Serbian',
        'AL' => 'Albanian',
    ];
}