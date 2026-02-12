<?php
// inc/post-types.php
/**
 * Custom Post Type registrations
 * (No meta boxes, no comments control, no SEO here)
 */

// Canon CPT
function yourtheme_register_canon_cpt() {
	/**
	 * Register 'canon' custom post type
	 */
	register_post_type('canon', [
		'labels' => [
			'name'          => 'Canon',
			'singular_name' => 'Canon Entry',
		],
		'public'              => true,
		'exclude_from_search' => false,
		'publicly_queryable'  => true,
		'show_in_nav_menus'   => false,
		'show_in_rest'        => true,
		'has_archive'         => true,
		'taxonomies'		  => array('category', 'post_tag'),
		'rewrite'             => ['slug' => 'canon'],
		'supports'            => ['title', 'editor', 'thumbnail', 'author', 'page-attributes', 'custom-fields', 'revisions'], 
	]);
}
add_action('init', 'yourtheme_register_canon_cpt');

// Other CPTs...
