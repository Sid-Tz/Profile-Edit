<?php
// Add to inc/hooks.php

// Navigation menu classes
add_filter('nav_menu_css_class', function ($classes) {
    $classes[] = 'wp-block-navigation-item';
    return $classes;
});

// Document title parts (duplicate - remove one!)
add_filter('document_title_parts', 'custom_profile_site_title');
function custom_profile_site_title($title) {
    if (is_author()) {
        $author = get_queried_object();
        if ($author) {
            $title['title'] = $author->display_name;
        }
    }
    return $title;
}

// Upload size limit (duplicate with admin-functions.php - keep one)
add_filter('wp_max_upload_size', 'increase_post_max_size');
function increase_post_max_size($bytes) {
    return current_user_can('administrator') ? 100 * 1024 * 1024 : $bytes;
}

// Social share URL (duplicate - remove the other!)
add_filter('heateor_sss_target_share_url_filter', 'heateor_sss_customize_shared_url', 10, 3);
function heateor_sss_customize_shared_url($postUrl, $sharingType, $standardWidget) {
    return esc_url_raw($_SERVER["HTTP_HOST"] . $_SERVER["REQUEST_URI"]);
}

//add_filter('the_content','append_this');
function append_this($content)
{
	if ( in_category( 'wording' ) || in_category( 'sounding' ) ) {
		$content = $content . '<script async src="//pagead2.googlesyndication.com/pagead/js/adsbygoogle.js"></script> <!-- Column --> <ins class="adsbygoogle" style="display: block;" data-ad-client="ca-pub-7604240402870701" data-ad-slot="1228721473" data-ad-format="auto"></ins> <script>
(adsbygoogle = window.adsbygoogle || []).push({});
</script>';
	}
return $content;
}

// Edit profile scripts
function edit_profile_shortcode_scripts() {
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.edit-profile-link').forEach(function(link) {
            link.addEventListener('click', function(e) {
                const tab = this.getAttribute('data-tab');
                const subtab = this.getAttribute('data-subtab');
                
                if (window.location.pathname.includes('edit-profile')) {
                    e.preventDefault();
                    const tabButton = document.querySelector('.tab-button[data-tab="' + tab + '"]');
                    if (tabButton) {
                        tabButton.click();
                        if (subtab && tab === 'media') {
                            setTimeout(function() {
                                const subtabButton = document.querySelector('.subtab-button[data-subtab="' + subtab + '"]');
                                if (subtabButton) subtabButton.click();
                            }, 100);
                        }
                    }
                }
            });
        });
    });
    </script>
    <?php
}
add_action('wp_footer', 'edit_profile_shortcode_scripts');

// Profile gallery modal
function add_profile_gallery_modal() {
	$post = get_post();
	if (is_author() || ($post && has_shortcode($post->post_content, 'author_profile_image_gallery'))) {
        ?>
        <div id="profileGalleryModal" class="profile-gallery-modal" style="display: none;">
            <span class="modal-close">&times;</span>
            <button class="modal-nav modal-prev">&#10094;</button>
            <div class="modal-content">
                <img id="modalImage" src="" alt="">
                <div id="modalTitle" class="image-title"></div>
            </div>
            <button class="modal-nav modal-next">&#10095;</button>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            // Single modal for all galleries
            const $modal = $('#profileGalleryModal');
            const $modalImg = $('#modalImage');
            const $modalTitle = $('#modalTitle');
            
            let currentImages = [];
            let currentIndex = 0;
            
            // Click handler for all gallery images
            $('.gallery-link').on('click', function(e) {
                e.preventDefault();
                
                // Get all images in this gallery
                const $gallery = $(this).closest('.profile-gallery');
                currentImages = [];
                
                $gallery.find('.gallery-link').each(function(index) {
                    currentImages.push({
                        full: $(this).data('full'),
                        title: $(this).data('title') || ''
                    });
                    
                    // Find which image was clicked
                    if ($(this).is(e.currentTarget)) {
                        currentIndex = index;
                    }
                });
                
                // Show clicked image
                showImage(currentIndex);
                $modal.fadeIn();
            });
            
            // Navigation
            $('.modal-prev').on('click', function() {
                currentIndex = (currentIndex - 1 + currentImages.length) % currentImages.length;
                showImage(currentIndex);
            });
            
            $('.modal-next').on('click', function() {
                currentIndex = (currentIndex + 1) % currentImages.length;
                showImage(currentIndex);
            });
            
            // Close modal
            $('.modal-close, .profile-gallery-modal').on('click', function(e) {
                if (e.target === this || $(e.target).hasClass('modal-close')) {
                    $modal.fadeOut();
                }
            });
            
            // Keyboard navigation
            $(document).on('keydown', function(e) {
                if (!$modal.is(':visible')) return;
                
                if (e.key === 'Escape') {
                    $modal.fadeOut();
                } else if (e.key === 'ArrowLeft') {
                    $('.modal-prev').trigger('click');
                } else if (e.key === 'ArrowRight') {
                    $('.modal-next').trigger('click');
                }
            });
            
            function showImage(index) {
                const image = currentImages[index];
                $modalImg.attr('src', image.full);
                $modalTitle.text(image.title);
            }
        });
        </script>
        
        <style>
        .profile-gallery-modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.9);
            justify-content: center;
            align-items: center;
        }
        
        .profile-gallery-modal .modal-content {
            max-width: 90%;
            max-height: 90%;
            text-align: center;
        }
        
        .profile-gallery-modal img {
            max-width: 100%;
            max-height: 70vh;
            object-fit: contain;
        }
        
        .modal-nav {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255,255,255,0.2);
            color: white;
            border: none;
            padding: 20px;
            font-size: 24px;
            cursor: pointer;
        }
        
        .modal-prev { left: 20px; }
        .modal-next { right: 20px; }
        
        .modal-close {
            position: absolute;
            top: 20px;
            right: 30px;
            color: white;
            font-size: 40px;
            cursor: pointer;
        }
        
        .image-title {
            color: white;
            margin-top: 20px;
            font-size: 18px;
        }
        
        .profile-gallery {
            margin: 20px 0;
        }
        
        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
        }
        
        .gallery-item img {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 8px;
        }
        
        .gallery-link {
            display: block;
            transition: transform 0.3s;
        }
        
        .gallery-link:hover {
            transform: scale(1.05);
        }
        </style>
        <?php
    }
}
add_action('wp_footer', 'add_profile_gallery_modal');