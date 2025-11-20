<?php
/*
Plugin Name: Background Slider
Description: Displays a background image slider in an absolutely positioned div with z-index -1. Use shortcode [background_slider images="url1,url2,url3"]
Version: 1.0
Author: Gary Angelone Jr.
*/

// Display slider at the beginning of body tag
function bg_slider_body_open() {
    if (is_page()) {
        $post_id = get_the_ID();
        $images = get_post_meta($post_id, '_bg_slider_images', true);
        
        if ($images) {
            $duration = get_post_meta($post_id, '_bg_slider_duration', true);
            if (!$duration) $duration = get_option('bg_slider_duration', 4000);
            
            $img_arr = explode(',', $images);
            
            // try to get background color from theme
            $bg_color = get_theme_mod('background_color');
            $bg_color = $bg_color ? '#' . $bg_color : '#fff';
            
            $fade = get_post_meta($post_id, '_bg_slider_fade', true);
            if ($fade === '' || $fade === null) $fade = 60;
            
            $fade_start = get_post_meta($post_id, '_bg_slider_fade_start', true);
            if ($fade_start === '') $fade_start = 0;
            
            $crossfade_duration = get_post_meta($post_id, '_bg_slider_crossfade_duration', true);
            if (!$crossfade_duration) $crossfade_duration = 1000;
            
            $crossfade_type = get_post_meta($post_id, '_bg_slider_crossfade_type', true);
            if (!$crossfade_type) $crossfade_type = 'linear';
            
            $z_index = get_post_meta($post_id, '_bg_slider_z_index', true);
            if ($z_index === '') $z_index = 0;
            
            echo '<div id="bg-slider-container" data-duration="' . esc_attr($duration) . '" data-fade="' . esc_attr($fade) . '" data-fade-start="' . esc_attr($fade_start) . '" data-crossfade-duration="' . esc_attr($crossfade_duration) . '" data-crossfade-type="' . esc_attr($crossfade_type) . '" style="z-index: ' . esc_attr($z_index) . ';">';
            
            foreach ($img_arr as $img) {
                echo '<img class="bg-slider-image" src="' . esc_url(trim($img)) . '" style="display:none;" />';
            }
            
            echo '<div id="bg-slider-gradient" style="--bg-color:' . esc_attr($bg_color) . ';"></div>';
            echo '</div>';
        }
    }
}
add_action('wp_body_open', 'bg_slider_body_open');

// settings page
function bg_slider_settings_menu() {
    add_options_page('Background Slider Settings', 'Background Slider', 'manage_options', 'bg-slider-settings', 'bg_slider_settings_page');
}
add_action('admin_menu', 'bg_slider_settings_menu');

function bg_slider_settings_page() {
    if (isset($_POST['bg_slider_duration'])) {
        update_option('bg_slider_duration', intval($_POST['bg_slider_duration']));
        echo '<div class="notice notice-success is-dismissible"><p>Settings saved.</p></div>';
    }
    
    $duration = get_option('bg_slider_duration', 4000);
    ?>
    <div class="wrap">
        <h1>Background Slider Settings</h1>
        <form method="post">
            <label for="bg_slider_duration">Slide Duration (milliseconds):</label> 
            <input type="number" id="bg_slider_duration" name="bg_slider_duration" value="<?php echo esc_attr($duration); ?>" min="100" step="100" />
            <p><input type="submit" class="button-primary" value="Save Changes" /></p>
        </form>
    </div>
    <?php
}

// meta box for pages
function bg_slider_add_meta_box() {
    add_meta_box(
        'bg_slider_meta',
        'Background Slider Images',
        'bg_slider_meta_box_callback',
        'page',
        'bottom'
    );
}
add_action('add_meta_boxes', 'bg_slider_add_meta_box');

// enqueue admin CSS
function bg_slider_enqueue_admin_styles($hook) {
    if ('post.php' === $hook || 'post-new.php' === $hook) {
        global $post;
        if ($post && $post->post_type === 'page') {
            wp_enqueue_style('bg-slider-admin-style', plugin_dir_url(__FILE__) . 'background-slider-admin.css');
        }
    }
}
add_action('admin_enqueue_scripts', 'bg_slider_enqueue_admin_styles');

function bg_slider_meta_box_callback($post) {
    $position = get_post_meta($post->ID, '_bg_slider_position', true);
    $images = get_post_meta($post->ID, '_bg_slider_images', true);
    echo '<div id="bg-slider-meta-box">';
    
    $duration = get_post_meta($post->ID, '_bg_slider_duration', true);
    $fade_start = get_post_meta($post->ID, '_bg_slider_fade_start', true);
    $fade_end = get_post_meta($post->ID, '_bg_slider_fade', true);
    $crossfade_duration = get_post_meta($post->ID, '_bg_slider_crossfade_duration', true);
    $crossfade_type = get_post_meta($post->ID, '_bg_slider_crossfade_type', true);
    $z_index = get_post_meta($post->ID, '_bg_slider_z_index', true);
    
    echo '<input type="hidden" id="bg_slider_images" name="bg_slider_images" value="' . esc_attr($images) . '" />';
    
    // image preview area
    echo '<div id="bg_slider_preview" style="margin-top:10px;display: flex;flex-wrap: wrap;gap: 4px;align-items: center;justify-content: center;">';
    echo '<div id="bg_slider_preview_inner" style="display: flex; flex-direction: row; flex-wrap: nowrap; gap: 4px; align-items: center; justify-content: center;"></div>';
    echo '<button type="button" class="button" id="bg_slider_add_image" style="height:32px;width:32px;margin-left:4px;display:flex;align-items:center;justify-content:center;font-size:24px;">+</button>';
    echo '</div>';
    
    // slider controls below images
    echo '<div class="bg-slider-controls-row" style="display:flex;flex-wrap:wrap;gap:18px;margin-top:18px;margin-bottom:8px;justify-content:center;">';
    
    // fade range slider
    echo '<div class="bg-slider-control-card" style="background:#fff;border-radius:8px;box-shadow:0 1px 4px rgba(0,0,0,0.06);padding:12px 16px;display:flex;flex-direction:column;align-items:center;justify-content:center;min-width:170px;">';
    echo '<label id="bg_slider_fade_range_label" style="font-weight:500;margin-bottom:6px;">Fade Range (%)</label>';
    echo '<span id="bg_slider_fade_range_values" style="font-size:13px;color:#666;margin-bottom:6px;">' . esc_attr($fade_start !== '' ? $fade_start : 0) . '% - ' . esc_attr($fade_end !== '' ? $fade_end : 60) . '%</span>';
    echo '<div id="bg_slider_fade_range" style="width:120px;margin-bottom:6px;" tabindex="0" aria-labelledby="bg_slider_fade_range_label"></div>';
    echo '<input type="hidden" id="bg_slider_fade_start" name="bg_slider_fade_start" value="' . esc_attr($fade_start !== '' ? $fade_start : 0) . '" />';
    echo '<input type="hidden" id="bg_slider_fade" name="bg_slider_fade" value="' . esc_attr($fade_end !== '' ? $fade_end : 60) . '" />';
    echo '</div>';
    
    // duration
    echo '<div class="bg-slider-control-card" style="background:#fff;border-radius:8px;box-shadow:0 1px 4px rgba(0,0,0,0.06);padding:12px 16px;display:flex;flex-direction:column;align-items:center;justify-content:center;min-width:170px;">';
    echo '<label for="bg_slider_duration" style="font-weight:500;margin-bottom:6px;">Slide Duration (ms)</label>';
    echo '<input type="number" id="bg_slider_duration" name="bg_slider_duration" value="' . esc_attr($duration ? $duration : 4000) . '" min="100" step="100" style="width:100px;font-size:14px;" />';
    echo '</div>';
    
    // crossfade duration
    echo '<div class="bg-slider-control-card" style="background:#fff;border-radius:8px;box-shadow:0 1px 4px rgba(0,0,0,0.06);padding:12px 16px;display:flex;flex-direction:column;align-items:center;justify-content:center;min-width:170px;">';
    echo '<label for="bg_slider_crossfade_duration" style="font-weight:500;margin-bottom:6px;">Crossfade Duration (ms)</label>';
    echo '<input type="number" id="bg_slider_crossfade_duration" name="bg_slider_crossfade_duration" value="' . esc_attr($crossfade_duration ? $crossfade_duration : 1000) . '" min="100" step="100" style="width:100px;font-size:14px;" />';
    echo '</div>';
    
    // crossfade type
    echo '<div class="bg-slider-control-card" style="background:#fff;border-radius:8px;box-shadow:0 1px 4px rgba(0,0,0,0.06);padding:12px 16px;display:flex;flex-direction:column;align-items:center;justify-content:center;min-width:170px;">';
    echo '<label for="bg_slider_crossfade_type" style="font-weight:500;margin-bottom:6px;">Crossfade Type</label>';
    echo '<select id="bg_slider_crossfade_type" name="bg_slider_crossfade_type" style="width:110px;font-size:14px;">';
    echo '<option value="linear"' . ($crossfade_type == 'linear' ? ' selected' : '') . '>Linear</option>';
    echo '<option value="ease-in"' . ($crossfade_type == 'ease-in' ? ' selected' : '') . '>Ease-in</option>';
    echo '<option value="ease-out"' . ($crossfade_type == 'ease-out' ? ' selected' : '') . '>Ease-out</option>';
    echo '<option value="ease-in-out"' . ($crossfade_type == 'ease-in-out' ? ' selected' : '') . '>Ease-in-out</option>';
    echo '</select>';
    echo '</div>';
    
    // z-index
    echo '<div class="bg-slider-control-card" style="background:#fff;border-radius:8px;box-shadow:0 1px 4px rgba(0,0,0,0.06);padding:12px 16px;display:flex;flex-direction:column;align-items:center;justify-content:center;min-width:170px;">';
    echo '<label for="bg_slider_z_index" style="font-weight:500;margin-bottom:6px;">Z-Index</label>';
    echo '<input type="number" id="bg_slider_z_index" name="bg_slider_z_index" value="' . esc_attr($z_index !== '' ? $z_index : 0) . '" step="1" style="width:100px;font-size:14px;" />';
    echo '</div>';

    // position setting box (small)
    echo '<div class="bg-slider-control-card" style="background:#fff;border-radius:8px;box-shadow:0 1px 4px rgba(0,0,0,0.06);padding:12px 8px;display:flex;flex-direction:column;align-items:center;justify-content:center;min-width:110px;max-width:120px;">';
    echo '<label for="bg_slider_position" style="font-weight:500;margin-bottom:6px;font-size:13px;">Position</label>';
    echo '<select id="bg_slider_position" name="bg_slider_position" style="width:80px;font-size:13px;">';
    $positions = array('absolute', 'fixed', 'relative');
    foreach ($positions as $opt) {
        echo '<option value="' . $opt . '"' . ($position == $opt ? ' selected' : '') . '>' . ucfirst($opt) . '</option>';
    }
    echo '</select>';
    echo '</div>';
    
    echo '</div>'; // end controls row
    echo '</div>'; // end meta box
    
    // noUiSlider library
    echo '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/nouislider@15.7.0/dist/nouislider.min.css" />';
    echo '<script src="https://cdn.jsdelivr.net/npm/nouislider@15.7.0/dist/nouislider.min.js"></script>';
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var slider = document.getElementById('bg_slider_fade_range');
        if (slider && window.noUiSlider) {
            noUiSlider.create(slider, {
                start: [parseInt(document.getElementById('bg_slider_fade_start').value), parseInt(document.getElementById('bg_slider_fade').value)],
                connect: true,
                range: { min: 0, max: 100 },
                step: 1
            });
            slider.noUiSlider.on('update', function(values) {
                document.getElementById('bg_slider_fade_start').value = Math.round(values[0]);
                document.getElementById('bg_slider_fade').value = Math.round(values[1]);
                document.getElementById('bg_slider_fade_range_values').textContent = Math.round(values[0]) + '% - ' + Math.round(values[1]) + '%';
            });
        }
    });
    </script>
    <script>
    jQuery(document).ready(function($){
        var frame;
        
        function renderThumbnails() {
            var urls = $('#bg_slider_images').val() ? $('#bg_slider_images').val().split(',') : [];
            var html = '';
            urls.forEach(function(url, i) {
                url = url.trim();
                html += '<div class="bg-slider-thumb" data-index="'+i+'" style="position:relative;max-width:80px;max-height:80px;">';
                html += '<img src="'+url+'" class="bg-slider-thumb-img" style="width:80px;height:80px;object-fit:cover;border:1px solid #ccc;cursor:pointer;" />';
                html += '<button type="button" class="bg-slider-thumb-remove" title="Remove" style="position:absolute;top:2px;right:2px;width:20px;height:20px;background:#fff;border-radius:50%;border:1px solid #ccc;color:#000;font-weight:bold;line-height:18px;text-align:center;cursor:pointer;padding:0;">&times;</button>';
                html += '</div>';
            });
            $('#bg_slider_preview_inner').html(html);
        }
        
        renderThumbnails();
        
        // add new image
        $('#bg_slider_add_image').on('click', function(e){
            e.preventDefault();
            if (frame) { 
                frame.open(); 
                return; 
            }
            frame = wp.media({
                title: 'Add Background Image',
                button: { text: 'Add Image' },
                multiple: false
            });
            frame.on('select', function(){
                var selection = frame.state().get('selection');
                var urls = $('#bg_slider_images').val() ? $('#bg_slider_images').val().split(',') : [];
                selection.each(function(attachment){
                    var url = attachment.attributes.url;
                    urls.push(url);
                });
                $('#bg_slider_images').val(urls.join(','));
                renderThumbnails();
            });
            frame.open();
        });
        
        // replace existing image
        $('#bg_slider_preview_inner').on('click', '.bg-slider-thumb-img', function(){
            var idx = $(this).parent().data('index');
            var replaceFrame = wp.media({
                title: 'Replace Background Image',
                button: { text: 'Replace Image' },
                multiple: false
            });
            replaceFrame.on('select', function(){
                var selection = replaceFrame.state().get('selection');
                var urls = $('#bg_slider_images').val() ? $('#bg_slider_images').val().split(',') : [];
                selection.each(function(attachment){
                    var url = attachment.attributes.url;
                    urls[idx] = url;
                });
                $('#bg_slider_images').val(urls.join(','));
                renderThumbnails();
            });
            replaceFrame.open();
        });
        
        // remove image
        $('#bg_slider_preview_inner').on('click', '.bg-slider-thumb-remove', function(e){
            e.preventDefault();
            var idx = $(this).parent().data('index');
            var urls = $('#bg_slider_images').val() ? $('#bg_slider_images').val().split(',') : [];
            urls.splice(idx, 1);
            $('#bg_slider_images').val(urls.join(','));
            renderThumbnails();
        });
    });
    </script>
    <?php
}

function bg_slider_save_meta_box($post_id) {
    if (isset($_POST['bg_slider_images'])) {
        update_post_meta($post_id, '_bg_slider_images', sanitize_text_field($_POST['bg_slider_images']));
    }
    if (isset($_POST['bg_slider_duration'])) {
        update_post_meta($post_id, '_bg_slider_duration', intval($_POST['bg_slider_duration']));
    }
    if (isset($_POST['bg_slider_fade'])) {
        update_post_meta($post_id, '_bg_slider_fade', intval($_POST['bg_slider_fade']));
    }
    if (isset($_POST['bg_slider_fade_start'])) {
        update_post_meta($post_id, '_bg_slider_fade_start', intval($_POST['bg_slider_fade_start']));
    }
    if (isset($_POST['bg_slider_crossfade_duration'])) {
        update_post_meta($post_id, '_bg_slider_crossfade_duration', intval($_POST['bg_slider_crossfade_duration']));
    }
    if (isset($_POST['bg_slider_crossfade_type'])) {
        update_post_meta($post_id, '_bg_slider_crossfade_type', sanitize_text_field($_POST['bg_slider_crossfade_type']));
    }
    if (isset($_POST['bg_slider_z_index'])) {
        update_post_meta($post_id, '_bg_slider_z_index', intval($_POST['bg_slider_z_index']));
    }
}
add_action('save_post', 'bg_slider_save_meta_box');

// enqueue front-end scripts
function bg_slider_enqueue_scripts() {
    wp_enqueue_style('bg-slider-style', plugin_dir_url(__FILE__) . 'background-slider.css');
    wp_enqueue_script('bg-slider-script', plugin_dir_url(__FILE__) . 'background-slider.js', array('jquery'), null, true);
    
    $duration = get_option('bg_slider_duration', 4000);
    wp_localize_script('bg-slider-script', 'bgSliderSettings', array('duration' => $duration));
}

add_action('wp_enqueue_scripts', 'bg_slider_enqueue_scripts');

// shortcode
function bg_slider_shortcode($atts) {
    $post_id = get_the_ID();
    $meta_images = '';
    $meta_duration = '';
    $meta_fade_start = '';
    $meta_fade = '';
    
    if ($post_id) {
        $meta_images = get_post_meta($post_id, '_bg_slider_images', true);
        $meta_duration = get_post_meta($post_id, '_bg_slider_duration', true);
        $meta_fade_start = get_post_meta($post_id, '_bg_slider_fade_start', true);
        $meta_fade = get_post_meta($post_id, '_bg_slider_fade', true);
    }
    
    $atts = shortcode_atts(array(
        'images' => $meta_images ? $meta_images : '',
        'duration' => $meta_duration ? $meta_duration : get_option('bg_slider_duration', 4000),
        'fade-start' => ($meta_fade_start !== '') ? $meta_fade_start : 0,
        'fade' => $meta_fade ? $meta_fade : 60
    ), $atts);
    
    if (!$atts['images']) return '';
    
    $images = explode(',', $atts['images']);
    $output = '<div id="bg-slider-container" data-duration="' . esc_attr($atts['duration']) . '" data-fade-start="' . esc_attr($atts['fade-start']) . '" data-fade="' . esc_attr($atts['fade']) . '" data-crossfade-duration="' . esc_attr($crossfade_duration ? $crossfade_duration : 1000) . '" data-crossfade-type="' . esc_attr($crossfade_type ? $crossfade_type : 'linear') . '">';
    
    foreach ($images as $img) {
        $output .= '<img class="bg-slider-image" src="' . esc_url(trim($img)) . '" style="display:none;" />';
    }
    
    $output .= '</div>';
    return $output;
}
add_shortcode('background_slider', 'bg_slider_shortcode');
