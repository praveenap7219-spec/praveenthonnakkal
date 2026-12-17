<?php
/**
 * Praveen Thonnnakal DI Portfolio — WordPress Backend Theme (v3.0)
 * Manage all 6 categories, 4:5 images, crop/zoom/color controls, profile, contacts & Vercel sync from wp-admin.
 */

if (!defined('ABSPATH')) {
    exit;
}

/* 1. THEME SETUP & SECURITY HARDENING */
add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
});

remove_action('wp_head', 'wp_generator');
add_filter('the_generator', '__return_empty_string');
add_filter('xmlrpc_enabled', '__return_false');

if (!defined('DISALLOW_FILE_EDIT')) {
    define('DISALLOW_FILE_EDIT', true);
}

add_filter('login_errors', function () {
    return 'Invalid username or password. Please try again.';
});

add_action('init', function () {
    if (!is_admin() && isset($_REQUEST['author'])) {
        wp_die('Forbidden', 'Forbidden', array('response' => 403));
    }
});

add_filter('rest_endpoints', function ($endpoints) {
    if (!is_user_logged_in()) {
        unset($endpoints['/wp/v2/users']);
        unset($endpoints['/wp/v2/users/(?P<id>[\d]+)']);
    }
    return $endpoints;
});

/* 2. CUSTOM POST TYPE: PORTFOLIO WORKS (6 CATEGORIES) */
add_action('init', function () {
    register_post_type('di_work', array(
        'labels' => array(
            'name'          => 'DI Portfolio Works',
            'singular_name' => 'DI Work',
            'menu_name'     => 'DI Portfolio Works',
            'add_new'       => 'Add New Work',
            'add_new_item'  => 'Add New Portfolio Work',
            'edit_item'     => 'Edit Portfolio Work',
            'all_items'     => 'All Portfolio Works',
        ),
        'public'       => true,
        'menu_icon'    => 'dashicons-format-video',
        'supports'     => array('title', 'thumbnail'),
        'show_in_rest' => true,
    ));
});

/* 3. META BOX: CATEGORY, ROLE, YEAR, STUDIO & 4:5 IMAGE FRAMING */
add_action('add_meta_boxes', function () {
    add_meta_box('di_work_meta', 'DI Work Details & 4:5 Image Framing', 'praveen_di_work_meta_html', 'di_work', 'normal', 'high');
});

function praveen_di_work_meta_html($post) {
    wp_nonce_field('praveen_di_work_save', 'praveen_di_work_nonce');
    $cat      = get_post_meta($post->ID, '_di_category', true) ?: 'Feature Film';
    $role     = get_post_meta($post->ID, '_di_role', true) ?: 'DI Conformist & DI Supervisor';
    $year     = get_post_meta($post->ID, '_di_year', true);
    $notes    = get_post_meta($post->ID, '_di_notes', true) ?: 'Studio Hue, Kochi';
    $img_url  = get_post_meta($post->ID, '_di_image_url', true);
    $zoom     = get_post_meta($post->ID, '_di_zoom', true) ?: '1';
    $pan_x    = get_post_meta($post->ID, '_di_pan_x', true) ?: '0';
    $pan_y    = get_post_meta($post->ID, '_di_pan_y', true) ?: '0';
    $bright   = get_post_meta($post->ID, '_di_bright', true) ?: '100';
    $contrast = get_post_meta($post->ID, '_di_contrast', true) ?: '100';
    $saturate = get_post_meta($post->ID, '_di_saturate', true) ?: '100';

    $cats = array('Feature Film', 'Short Film', 'Ads', 'Music Video', 'Web Series', 'Documentary');
    ?>
    <table class="form-table">
        <tr>
            <th><label for="di_category">Category Column</label></th>
            <td>
                <select id="di_category" name="di_category">
                    <?php foreach ($cats as $c): ?>
                        <option value="<?php echo esc_attr($c); ?>" <?php selected($cat, $c); ?>><?php echo esc_html($c); ?></option>
                    <?php endforeach; ?>
                </select>
            </td>
        </tr>
        <tr>
            <th><label for="di_role">Role</label></th>
            <td><input type="text" id="di_role" name="di_role" value="<?php echo esc_attr($role); ?>" class="regular-text"></td>
        </tr>
        <tr>
            <th><label for="di_year">Year</label></th>
            <td><input type="text" id="di_year" name="di_year" value="<?php echo esc_attr($year); ?>" placeholder="2024" class="regular-text"></td>
        </tr>
        <tr>
            <th><label for="di_notes">Studio / Credit Notes</label></th>
            <td><input type="text" id="di_notes" name="di_notes" value="<?php echo esc_attr($notes); ?>" class="regular-text"></td>
        </tr>
        <tr>
            <th><label for="di_image_url">Google / External Poster URL</label></th>
            <td>
                <input type="url" id="di_image_url" name="di_image_url" value="<?php echo esc_attr($img_url); ?>" placeholder="https://..." class="large-text">
                <p class="description">Or set a <strong>Featured Image</strong> on the right panel (Featured Image takes priority if both are set).</p>
            </td>
        </tr>
        <tr>
            <th>4:5 Resize / Crop / Color</th>
            <td>
                Zoom: <input type="number" step="0.05" min="1" max="2.5" name="di_zoom" value="<?php echo esc_attr($zoom); ?>" style="width:75px;"> &nbsp;
                Crop X (%): <input type="number" min="-50" max="50" name="di_pan_x" value="<?php echo esc_attr($pan_x); ?>" style="width:70px;"> &nbsp;
                Crop Y (%): <input type="number" min="-50" max="50" name="di_pan_y" value="<?php echo esc_attr($pan_y); ?>" style="width:70px;"> <br><br>
                Brightness (%): <input type="number" min="50" max="150" name="di_bright" value="<?php echo esc_attr($bright); ?>" style="width:75px;"> &nbsp;
                Contrast (%): <input type="number" min="50" max="150" name="di_contrast" value="<?php echo esc_attr($contrast); ?>" style="width:75px;"> &nbsp;
                Saturation (%): <input type="number" min="0" max="200" name="di_saturate" value="<?php echo esc_attr($saturate); ?>" style="width:75px;">
            </td>
        </tr>
    </table>
    <?php
}

add_action('save_post_di_work', function ($post_id) {
    if (!isset($_POST['praveen_di_work_nonce']) || !wp_verify_nonce($_POST['praveen_di_work_nonce'], 'praveen_di_work_save')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;

    $keys = array('di_category', 'di_role', 'di_year', 'di_notes', 'di_image_url', 'di_zoom', 'di_pan_x', 'di_pan_y', 'di_bright', 'di_contrast', 'di_saturate');
    foreach ($keys as $k) {
        if (isset($_POST[$k])) {
            update_post_meta($post_id, '_' . $k, sanitize_text_field($_POST[$k]));
        }
    }
});

/* 4. ADMIN SETTINGS PAGE: PROFILE, PHOTO, CONTACTS & VERCEL DEPLOY HOOK */
add_action('admin_menu', function () {
    add_menu_page(
        'DI Profile & Vercel',
        'DI Profile & Vercel',
        'manage_options',
        'praveen-di-settings',
        'praveen_di_settings_page',
        'dashicons-admin-users',
        26
    );
});

function praveen_di_settings_page() {
    if (!current_user_can('manage_options')) return;

    if (isset($_POST['praveen_di_save_profile']) && check_admin_referer('praveen_di_profile_nonce')) {
        $opts = array(
            'name'        => sanitize_text_field($_POST['name'] ?? 'Praveen Thonnnakal'),
            'role'        => sanitize_text_field($_POST['role'] ?? 'DI Conformist & DI Supervisor'),
            'experience'  => sanitize_text_field($_POST['experience'] ?? '10+ Years in Malayalam Film Industry'),
            'studio'      => sanitize_text_field($_POST['studio'] ?? 'Studio Hue • Kochi'),
            'bio'         => sanitize_textarea_field($_POST['bio'] ?? ''),
            'email'       => sanitize_email($_POST['email'] ?? ''),
            'phone'       => sanitize_text_field($_POST['phone'] ?? ''),
            'instagram'   => esc_url_raw($_POST['instagram'] ?? ''),
            'linkedin'    => esc_url_raw($_POST['linkedin'] ?? ''),
            'imdb'        => esc_url_raw($_POST['imdb'] ?? ''),
            'imageUrl'    => esc_url_raw($_POST['imageUrl'] ?? ''),
            'zoom'        => floatval($_POST['zoom'] ?? 1),
            'x'           => intval($_POST['x'] ?? 0),
            'y'           => intval($_POST['y'] ?? 0),
            'brightness'  => intval($_POST['brightness'] ?? 100),
            'vercel_hook' => esc_url_raw($_POST['vercel_hook'] ?? ''),
        );
        update_option('praveen_di_profile_options', $opts);
        echo '<div class="updated"><p>Profile & Contact details saved!</p></div>';
    }

    if (isset($_POST['praveen_di_trigger_vercel']) && check_admin_referer('praveen_di_profile_nonce')) {
        $opts = get_option('praveen_di_profile_options', array());
        if (!empty($opts['vercel_hook'])) {
            $resp = wp_remote_post($opts['vercel_hook']);
            if (!is_wp_error($resp)) {
                echo '<div class="updated"><p>Vercel rebuild triggered successfully!</p></div>';
            } else {
                echo '<div class="error"><p>Failed to trigger Vercel hook.</p></div>';
            }
        }
    }

    $p = wp_parse_args(get_option('praveen_di_profile_options', array()), array(
        'name' => 'Praveen Thonnnakal',
        'role' => 'DI Conformist & DI Supervisor',
        'experience' => '10+ Years in Malayalam Film Industry',
        'studio' => 'Studio Hue • Kochi',
        'bio' => 'DI Conformist and DI Supervisor with 10+ years of experience in the Malayalam film industry, working out of Studio Hue, Kochi. Specialized in conforming, VFX turnovers, finishing pipelines, and theatrical/OTT delivery.',
        'email' => 'praveenthonnnakal@gmail.com',
        'phone' => '+91 98470 00000',
        'instagram' => 'https://instagram.com/praveenthonnnakal',
        'linkedin' => 'https://linkedin.com/in/praveenthonnnakal',
        'imdb' => '',
        'imageUrl' => '',
        'zoom' => 1,
        'x' => 0,
        'y' => 0,
        'brightness' => 100,
        'vercel_hook' => '',
    ));
    ?>
    <div class="wrap">
        <h1>Praveen Thonnnakal — Portfolio Profile, Contacts & Vercel Sync</h1>
        <p>Live REST API Endpoint for Vercel: <code><?php echo esc_html(rest_url('praveen-di/v1/portfolio')); ?></code></p>
        <form method="post">
            <?php wp_nonce_field('praveen_di_profile_nonce'); ?>
            <table class="form-table">
                <tr><th>Name</th><td><input type="text" name="name" value="<?php echo esc_attr($p['name']); ?>" class="regular-text"></td></tr>
                <tr><th>Role</th><td><input type="text" name="role" value="<?php echo esc_attr($p['role']); ?>" class="regular-text"></td></tr>
                <tr><th>Experience</th><td><input type="text" name="experience" value="<?php echo esc_attr($p['experience']); ?>" class="regular-text"></td></tr>
                <tr><th>Studio & Location</th><td><input type="text" name="studio" value="<?php echo esc_attr($p['studio']); ?>" class="regular-text"></td></tr>
                <tr><th>Bio</th><td><textarea name="bio" rows="4" class="large-text"><?php echo esc_textarea($p['bio']); ?></textarea></td></tr>
                <tr><th>4:5 Profile Photo URL</th><td><input type="url" name="imageUrl" value="<?php echo esc_attr($p['imageUrl']); ?>" placeholder="Upload to Media Library and paste URL here..." class="large-text"></td></tr>
                <tr>
                    <th>Profile 4:5 Framing</th>
                    <td>
                        Zoom: <input type="number" step="0.05" min="1" max="2.5" name="zoom" value="<?php echo esc_attr($p['zoom']); ?>" style="width:75px;"> &nbsp;
                        Crop X: <input type="number" min="-50" max="50" name="x" value="<?php echo esc_attr($p['x']); ?>" style="width:70px;"> &nbsp;
                        Crop Y: <input type="number" min="-50" max="50" name="y" value="<?php echo esc_attr($p['y']); ?>" style="width:70px;"> &nbsp;
                        Brightness: <input type="number" min="50" max="150" name="brightness" value="<?php echo esc_attr($p['brightness']); ?>" style="width:75px;">
                    </td>
                </tr>
                <tr><th>Email</th><td><input type="email" name="email" value="<?php echo esc_attr($p['email']); ?>" class="regular-text"></td></tr>
                <tr><th>Mobile / WhatsApp</th><td><input type="text" name="phone" value="<?php echo esc_attr($p['phone']); ?>" class="regular-text"></td></tr>
                <tr><th>Instagram URL</th><td><input type="url" name="instagram" value="<?php echo esc_attr($p['instagram']); ?>" class="regular-text"></td></tr>
                <tr><th>LinkedIn URL</th><td><input type="url" name="linkedin" value="<?php echo esc_attr($p['linkedin']); ?>" class="regular-text"></td></tr>
                <tr><th>IMDb URL</th><td><input type="url" name="imdb" value="<?php echo esc_attr($p['imdb']); ?>" class="regular-text"></td></tr>
                <tr>
                    <th>Vercel Deploy Hook URL (Optional)</th>
                    <td>
                        <input type="url" name="vercel_hook" value="<?php echo esc_attr($p['vercel_hook']); ?>" placeholder="https://api.vercel.com/v1/integrations/deploy/..." class="large-text">
                        <p class="description">Paste your Vercel Deploy Hook URL here to trigger GitHub/Vercel rebuilds directly from WordPress.</p>
                    </td>
                </tr>
            </table>
            <p>
                <input type="submit" name="praveen_di_save_profile" class="button button-primary" value="Save Profile & Contacts">
                <?php if (!empty($p['vercel_hook'])): ?>
                    <input type="submit" name="praveen_di_trigger_vercel" class="button" value="Trigger Vercel Rebuild Now">
                <?php endif; ?>
            </p>
        </form>
    </div>
    <?php
}

/* 5. HEADLESS REST API ENDPOINT FOR VERCEL (/wp-json/praveen-di/v1/portfolio) */
add_action('rest_api_init', function () {
    register_rest_route('praveen-di/v1', '/portfolio', array(
        'methods'             => 'GET',
        'callback'            => 'praveen_di_get_portfolio_json',
        'permission_callback' => '__return_true',
    ));
});

add_action('rest_api_init', function () {
    remove_filter('rest_pre_serve_request', 'rest_send_cors_headers');
    add_filter('rest_pre_serve_request', function ($value) {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
        return $value;
    });
}, 15);

function praveen_di_get_portfolio_json() {
    $p = wp_parse_args(get_option('praveen_di_profile_options', array()), array(
        'name' => 'Praveen Thonnnakal',
        'role' => 'DI Conformist & DI Supervisor',
        'experience' => '10+ Years in Malayalam Film Industry',
        'studio' => 'Studio Hue • Kochi',
        'bio' => 'DI Conformist and DI Supervisor with 10+ years of experience in the Malayalam film industry, working out of Studio Hue, Kochi. Specialized in conforming, VFX turnovers, finishing pipelines, and theatrical/OTT delivery.',
        'email' => 'praveenthonnnakal@gmail.com',
        'phone' => '+91 98470 00000',
        'instagram' => 'https://instagram.com/praveenthonnnakal',
        'linkedin' => 'https://linkedin.com/in/praveenthonnnakal',
        'imdb' => '',
        'imageUrl' => '',
        'zoom' => 1,
        'x' => 0,
        'y' => 0,
        'brightness' => 100,
    ));

    $query = new WP_Query(array(
        'post_type'      => 'di_work',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'orderby'        => 'menu_order date',
        'order'          => 'ASC',
    ));

    $items = array();
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $id = get_the_ID();
            $thumb = get_the_post_thumbnail_url($id, 'large');
            $ext_url = get_post_meta($id, '_di_image_url', true);
            $items[] = array(
                'id'        => 'wp-' . $id,
                'title'     => get_the_title(),
                'category'  => get_post_meta($id, '_di_category', true) ?: 'Feature Film',
                'role'      => get_post_meta($id, '_di_role', true) ?: 'DI Conformist & DI Supervisor',
                'year'      => get_post_meta($id, '_di_year', true) ?: '',
                'notes'     => get_post_meta($id, '_di_notes', true) ?: 'Studio Hue, Kochi',
                'wikiTitle' => get_post_meta($id, '_di_wiki', true) ?: get_the_title(),
                'imageUrl'  => $thumb ? $thumb : ($ext_url ?: ''),
                'imgTransform' => array(
                    'zoom'       => floatval(get_post_meta($id, '_di_zoom', true) ?: 1),
                    'x'          => intval(get_post_meta($id, '_di_pan_x', true) ?: 0),
                    'y'          => intval(get_post_meta($id, '_di_pan_y', true) ?: 0),
                    'brightness' => intval(get_post_meta($id, '_di_bright', true) ?: 100),
                    'contrast'   => intval(get_post_meta($id, '_di_contrast', true) ?: 100),
                    'saturate'   => intval(get_post_meta($id, '_di_saturate', true) ?: 100),
                ),
            );
        }
        wp_reset_postdata();
    }

    return array(
        'profile' => array(
            'name'       => $p['name'],
            'role'       => $p['role'],
            'experience' => $p['experience'],
            'studio'     => $p['studio'],
            'bio'        => $p['bio'],
            'email'      => $p['email'],
            'phone'      => $p['phone'],
            'instagram'  => $p['instagram'],
            'linkedin'   => $p['linkedin'],
            'imdb'       => $p['imdb'],
            'imageUrl'   => $p['imageUrl'],
            'imgTransform' => array(
                'zoom'       => floatval($p['zoom']),
                'x'          => intval($p['x']),
                'y'          => intval($p['y']),
                'brightness' => intval($p['brightness']),
                'contrast'   => 100,
                'saturate'   => 100,
            ),
        ),
        'items' => $items,
    );
}

/* 6. AUTO-SEED ALL 46 FILMS & WEB SERIES ON THEME ACTIVATION */
add_action('after_switch_theme', function () {
    if (get_option('praveen_di_v3_seeded')) return;

    $seed = array(
        array('title'=>'Anjaam Pathiraa','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2020','notes'=>'Studio Hue, Kochi','wiki'=>'Anjaam Pathiraa'),
        array('title'=>'Bhoothakaalam','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2022','notes'=>'Studio Hue, Kochi','wiki'=>'Bhoothakaalam'),
        array('title'=>'Paappan','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2022','notes'=>'Studio Hue, Kochi','wiki'=>'Paappan'),
        array('title'=>'Kaduva','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2022','notes'=>'Studio Hue, Kochi','wiki'=>'Kaduva'),
        array('title'=>'Hridayam','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2022','notes'=>'Studio Hue, Kochi','wiki'=>'Hridayam'),
        array('title'=>'Malikappuram','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2022','notes'=>'Studio Hue, Kochi','wiki'=>'Malikappuram'),
        array('title'=>'Nayattu','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2021','notes'=>'Studio Hue, Kochi','wiki'=>'Nayattu'),
        array('title'=>'Iratta','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2023','notes'=>'Studio Hue, Kochi','wiki'=>'Iratta'),
        array('title'=>'Pada','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2022','notes'=>'Studio Hue, Kochi','wiki'=>'Pada (film)'),
        array('title'=>'Jai Ganesh','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2024','notes'=>'Studio Hue, Kochi','wiki'=>'Jai Ganesh'),
        array('title'=>'Thankamani','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2024','notes'=>'Studio Hue, Kochi','wiki'=>'Thankamani (film)'),
        array('title'=>'Por Thozhil (Tamil)','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2023','notes'=>'Studio Hue, Kochi','wiki'=>'Por Thozhil'),
        array('title'=>'Churuli','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2021','notes'=>'Studio Hue, Kochi','wiki'=>'Churuli'),
        array('title'=>'Ariyippu','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2022','notes'=>'Studio Hue, Kochi','wiki'=>'Ariyippu'),
        array('title'=>'Nna Thaan Case Kodu','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2022','notes'=>'Studio Hue, Kochi','wiki'=>'Nna Thaan Case Kodu'),
        array('title'=>'Face and Faceless','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2024','notes'=>'Studio Hue, Kochi','wiki'=>'Face and Faceless'),
        array('title'=>'Nanpakal Nerathu Mayakkam','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2022','notes'=>'Studio Hue, Kochi','wiki'=>'Nanpakal Nerathu Mayakkam'),
        array('title'=>'Kaathal – The Core','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2023','notes'=>'Studio Hue, Kochi','wiki'=>'Kaathal – The Core'),
        array('title'=>'Drishyam 2','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2021','notes'=>'Studio Hue, Kochi','wiki'=>'Drishyam 2'),
        array('title'=>'Neru','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2023','notes'=>'Studio Hue, Kochi','wiki'=>'Neru'),
        array('title'=>'Bramayugam','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2024','notes'=>'Studio Hue, Kochi','wiki'=>'Bramayugam'),
        array('title'=>'Alone','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2023','notes'=>'Studio Hue, Kochi','wiki'=>'Alone (2023 film)'),
        array('title'=>'12th Man','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2022','notes'=>'Studio Hue, Kochi','wiki'=>'12th Man (film)'),
        array('title'=>'Saudi Vellakka','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2022','notes'=>'Studio Hue, Kochi','wiki'=>'Saudi Vellakka'),
        array('title'=>'Porinju Mariam Jose','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2019','notes'=>'Studio Hue, Kochi','wiki'=>'Porinju Mariam Jose'),
        array('title'=>'Appan','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2022','notes'=>'Studio Hue, Kochi','wiki'=>'Appan (film)'),
        array('title'=>'Monster','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2022','notes'=>'Studio Hue, Kochi','wiki'=>'Monster (2022 film)'),
        array('title'=>'Sunny','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2021','notes'=>'Studio Hue, Kochi','wiki'=>'Sunny (2021 film)'),
        array('title'=>'Kooman','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2022','notes'=>'Studio Hue, Kochi','wiki'=>'Kooman'),
        array('title'=>'Bheemante Vazhi','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2021','notes'=>'Studio Hue, Kochi','wiki'=>'Bheemante Vazhi'),
        array('title'=>'Kothu','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2022','notes'=>'Studio Hue, Kochi','wiki'=>'Kothu'),
        array('title'=>'Kadina Kadoramee Andakadaham','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2023','notes'=>'Studio Hue, Kochi','wiki'=>'Kadina Kadoramee Andakadaham'),
        array('title'=>'Dear Friend','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2022','notes'=>'Studio Hue, Kochi','wiki'=>'Dear Friend (2022 film)'),
        array('title'=>'Ayalvaashi','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2023','notes'=>'Studio Hue, Kochi','wiki'=>'Ayalvaashi'),
        array('title'=>'Njan Marykutty','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2018','notes'=>'Studio Hue, Kochi','wiki'=>'Njan Marykutty'),
        array('title'=>'Mandakini','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2024','notes'=>'Studio Hue, Kochi','wiki'=>'Mandakini (2024 film)'),
        array('title'=>'Pathaam Valavu','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2022','notes'=>'Studio Hue, Kochi','wiki'=>'Pathaam Valavu'),
        array('title'=>'Kunjeldho','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2021','notes'=>'Studio Hue, Kochi','wiki'=>'Kunjeldho'),
        array('title'=>'Oru Thekkan Thallu Case','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2022','notes'=>'Studio Hue, Kochi','wiki'=>'Oru Thekkan Thallu Case'),
        array('title'=>'Malayankunju','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2022','notes'=>'Studio Hue, Kochi','wiki'=>'Malayankunju'),
        array('title'=>'Level Cross','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2024','notes'=>'Studio Hue, Kochi','wiki'=>'Level Cross (film)'),
        array('title'=>'SPA','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2025','notes'=>'Studio Hue, Kochi','wiki'=>'SPA Malayalam movie'),
        array('title'=>'Moonwalk (Tamil)','cat'=>'Feature Film','role'=>'DI Conformist & DI Supervisor','year'=>'2025','notes'=>'Studio Hue, Kochi','wiki'=>'Moonwalk Tamil movie'),
        array('title'=>'Perilloor Premier League','cat'=>'Web Series','role'=>'DI Conformist & DI Supervisor','year'=>'2024','notes'=>'Studio Hue, Kochi','wiki'=>'Perilloor Premier League'),
        array('title'=>'Masterpeace','cat'=>'Web Series','role'=>'DI Conformist & DI Supervisor','year'=>'2023','notes'=>'Studio Hue, Kochi','wiki'=>'Masterpeace (web series)'),
        array('title'=>'Jai Mahendran','cat'=>'Web Series','role'=>'DI Conformist & DI Supervisor','year'=>'2024','notes'=>'Studio Hue, Kochi','wiki'=>'Jai Mahendran'),
    );

    foreach ($seed as $idx => $s) {
        $post_id = wp_insert_post(array(
            'post_title'  => $s['title'],
            'post_type'   => 'di_work',
            'post_status' => 'publish',
            'menu_order'  => $idx + 1,
        ));
        if ($post_id) {
            update_post_meta($post_id, '_di_category', $s['cat']);
            update_post_meta($post_id, '_di_role', $s['role']);
            update_post_meta($post_id, '_di_year', $s['year']);
            update_post_meta($post_id, '_di_notes', $s['notes']);
            update_post_meta($post_id, '_di_wiki', $s['wiki']);
            update_post_meta($post_id, '_di_zoom', '1');
            update_post_meta($post_id, '_di_pan_x', '0');
            update_post_meta($post_id, '_di_pan_y', '0');
            update_post_meta($post_id, '_di_bright', '100');
            update_post_meta($post_id, '_di_contrast', '100');
            update_post_meta($post_id, '_di_saturate', '100');
        }
    }
    update_option('praveen_di_v3_seeded', 1);
});
