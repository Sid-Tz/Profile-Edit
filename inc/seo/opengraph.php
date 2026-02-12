<?php
/**
 * File: inc/seo/opengraph.php
 * Description: Open Graph meta tags, document title filters
 */

defined('ABSPATH') || exit;

// Main Open Graph output
function fb_opengraph()
{
	global $post, $product, $wp, $user;
	include_once( ABSPATH . 'wp-admin/includes/plugin.php' );
	$first_img = $term = $coverdata = '';
	$share_url = get_permalink(); 
	if ( isset( wp_get_attachment_image_src( get_post_thumbnail_id(), 'share-image', false )[0] )) {
		$first_img = wp_get_attachment_image_src( get_post_thumbnail_id(), 'share-image', false )[0];
	}

	$excerpt = get_bloginfo('description') . ' &bull; .';
	$is_profile_page = '';
	$url = '';
	$is_profile = '';
	$pagename = '';
	if ( isset($wp->query_vars['pagename']) ) {
		if ( $wp->query_vars['pagename'] == 'profile' ) {
			$pagename = 'profile';
		}
	}
	if (is_author()) {
		$author_id = get_the_author_meta('ID');
		$image_id = get_user_meta($author_id, 'profile_featured_image', true);
		if ($image_id) {
			$first_img = wp_get_attachment_url($image_id);;
		}
		$share_url = esc_url( get_author_posts_url( $author_id ) ) .'?' . current_time('timestamp');
	}
	?>
<meta http-equiv="Permissions-Policy" content="interest-cohort=()">
<meta name="google-site-verification" content="MNtPYkFI08tihhvYtY98CbdNx2ei5TJzDciSMkAJtRk" />
<!--<link href="https://fonts.cdnfonts.com/css/calistoga-2" rel="stylesheet">-->
<link rel="stylesheet"
	  href="https://fonts.googleapis.com/css?family=Calistoga">
<meta property="fb:app_id" content="142961422420587"/>
	<?php
	$width = $height = '';
	if ( $first_img ) 
	{
		$img_src = $first_img;
		if (@getimagesize($img_src))
		list($width, $height, $type, $attr) = getimagesize($img_src);
	}
	else 
	{
		$img_src = 'https://www.yendis.co.uk/dj/wp-content/uploads/2023/10/yendis-fw-1.png';
		if (@getimagesize($img_src))
		list($width, $height, $type, $attr) = getimagesize($img_src);
	}

	if ( is_page() )
	{
		$excerpt = get_the_excerpt();
		$title = get_the_title() . ' &#x40; ' . get_bloginfo();
	}
	elseif (is_author()) {
		$title = get_the_author() . ' @ ' . get_bloginfo('site_name');			
		$excerpt = get_user_meta($author_id, 'description', true);
	}
	else
	{
		$excerpt = get_the_excerpt(); 
		$excerpt = substr( $excerpt, 0, 260 ); // Only display first 260 characters of excerpt
		$result = substr( $excerpt, 0, strrpos( $excerpt, ' ' ) );

		if ( !$result ) {
			$excerpt = !empty($post->post_content) ? substr(strip_tags(apply_filters('the_excerpt', $post->post_content)), 0, 200) : get_bloginfo ( 'description' );
		}
		//$excerpt = !empty($post->post_content) ? substr(strip_tags(apply_filters('the_excerpt', $post->post_content)), 0, 200) : get_bloginfo ( 'description' );
		$title = get_the_title();
	}
	$excerpt = $excerpt != '' ? $excerpt : 'Here And Now';
	?>
<link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
<link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
<link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
<link rel="manifest" href="/site.webmanifest">
<link rel="mask-icon" href="/safari-pinned-tab.svg" color="#5bbad5">
<meta name="msapplication-TileColor" content="#da532c">
<meta name="theme-color" content="#ffffff">
<meta property="og:title" content="<?php echo $title; ?>"/>
<meta property="og:description" content="<?php echo $excerpt; ?>"/>
<meta property="og:type" content="article"/>
<meta property="og:url" content="<?php echo $share_url; ?>"/>
<meta property="og:site_name" content="<?php echo get_bloginfo(); ?>"/>
<meta property="og:image" content="<?php echo $img_src; ?>"/>
<meta property="og:image:width" content="<?php echo $width; ?>" />
<meta property="og:image:height" content="<?php echo $height; ?>" />
<meta property="og:locale" content="en_GB" />
<meta name="twitter:site" content="@djyendis" />
<meta name='twitter:creator' content='@djyendis' />
<meta name="twitter:image" content="<?php echo $img_src; ?>" />
<meta name="twitter:card" content="summary_large_image" />
<meta name="twitter:title" content="<?php echo $title; ?>" />
<meta name="twitter:description" content="<?php echo $excerpt; ?>" />

<meta itemprop="name" content="<?php echo $title; ?>"/>
<meta itemprop="url" content="<?php echo $share_url; ?>"/>
<meta itemprop="description" content="<?php echo $excerpt; ?>"/>
<meta itemprop="thumbnailUrl" content="<?php echo $img_src; ?>"/>
<meta itemprop="image" content="<?php echo $img_src; ?>"/>
<meta itemprop="headline" content="<?php echo $title; ?>"/>
<meta itemprop="publisher" content="<?php echo get_bloginfo(); ?>"/>
<script type="application/ld+json">{"url":"<?php echo home_url(); ?>","name":"<?php echo get_bloginfo(); ?>","description":"<?php echo get_bloginfo( 'description'); ?> â€¢ ","image":"https://www.yendis.co.uk/dj/wp-content/uploads/2023/10/yendis-1.svg","@context":"http://schema.org","@type":"WebSite"}</script>
<script type="application/ld+json">{"address":"Birmingham, UK","name":"<?php echo get_bloginfo(); ?>","image":"https://www.yendis.co.uk/dj/wp-content/uploads/2023/10/yendis-1.svg","@context":"http://schema.org","@type":"LocalBusiness"}</script>

<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-8508580632576058"
 crossorigin="anonymous"></script>
<!--Global site tag (gtag.js) - Google Analytics-->
<!--<script async src="https://www.googletagmanager.com/gtag/js?id=G-4HVKVX0473"></script>-->
<!--<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());

gtag('config', 'G-4HVKVX0473');
</script> -->
<?php
}
add_action('wp_head', 'fb_opengraph', 7);

// Custom title separator
function custom_document_title_separator($sep) {
    return ' &#x40; ';
}
add_filter('document_title_separator', 'custom_document_title_separator');

function custom_author_page_title($title) {
//    if (is_author()) {
//        $author_name = get_the_author_meta('display_name');
//        return $author_name; // Removes "Author: " and returns just the name
//    }
//    return $title;
	$user_data = wp_update_user( array( 'ID' => 1, 'nationality' => '' ) );

	if ( is_wp_error( $user_data ) ) {
		// There was an error; possibly this user doesn't exist.
		echo 'Error.';
	} else {
		// Success!
		echo 'User profile updated.';
	}
}
//add_filter('pre_get_document_title', 'custom_author_page_title');
