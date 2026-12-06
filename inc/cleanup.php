<?php
defined('ABSPATH') || exit;

add_action('wp_footer', function () {
    wp_dequeue_style('core-block-supports');
});

add_action('init', function() {
    remove_action('wp_head', 'wp_generator');
    remove_action('wp_head', 'rsd_link');
    remove_action('wp_head', 'wlwmanifest_link');
    remove_action('wp_head', 'wp_shortlink_wp_head');
    remove_action('wp_head', 'wp_resource_hints', 2);
    remove_action('wp_head', 'rest_output_link_wp_head');
    remove_action('wp_head', 'wp_oembed_add_discovery_links');
    remove_action('wp_head', 'wp_oembed_add_host_js');
    remove_action('wp_head', 'wp_enqueue_stored_styles', 1);

    add_filter('xmlrpc_enabled', '__return_false');
    add_filter('wp_img_auto_sizes_enabled', '__return_false');
});

add_action('init', function() {
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('admin_print_scripts', 'print_emoji_detection_script');
    remove_action('wp_print_styles', 'print_emoji_styles');
    remove_action('admin_print_styles', 'print_emoji_styles');
    remove_action('wp_enqueue_scripts', 'wp_enqueue_emoji_styles');
    remove_action('admin_enqueue_scripts', 'wp_enqueue_emoji_styles');
    remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
    remove_filter('the_content_feed', 'wp_staticize_emoji');
    remove_filter('comment_text_rss', 'wp_staticize_emoji');

    add_filter('tiny_mce_plugins', function($plugins) {
        return is_array($plugins) ? array_diff($plugins, ['wpemoji']) : [];
    });

    add_filter('emoji_svg_url', '__return_false');
});

add_action('wp_enqueue_scripts', function() {
    wp_deregister_script('heartbeat');
}, 1);

add_filter('heartbeat_settings', function($settings) {
    $settings['interval'] = 60;
    return $settings;
});

add_filter('wp_revisions_to_keep', function($num, $post) {
    return 3;
}, 10, 2);

add_action('wp_enqueue_scripts', function() {
    wp_dequeue_style('wp-block-library');
    wp_dequeue_style('wp-block-library-theme');
    wp_dequeue_style('classic-theme-styles');
    wp_dequeue_style('global-styles');

    wp_dequeue_style('wp-img-auto-sizes-contain');
    wp_dequeue_style('wp-img-auto-sizes-cover');

    wp_styles()->done[] = 'global-styles';
    wp_styles()->done[] = 'wp-img-auto-sizes-contain';
    wp_styles()->done[] = 'wp-img-auto-sizes-cover';

}, 10000);

add_action('enqueue_block_assets', function() {
    wp_dequeue_style('global-styles');
}, 10000);

function remove_wp_ver_str($src) {
    if (strpos($src, 'ver=' . get_bloginfo('version'))) {
        $src = remove_query_arg('ver', $src);
    }
    return $src;
}
add_filter('script_loader_src', 'remove_wp_ver_str', 15);
add_filter('style_loader_src', 'remove_wp_ver_str', 15);

add_filter('get_avatar', '__return_false');

add_action('pre_ping', function(&$links) {
    $home = get_option('home');
    foreach ($links as $l => $link) {
        if (0 === strpos($link, $home)) unset($links[$l]);
    }
});

if ( is_admin() ) {
    add_action('wp_dashboard_setup', function() {
        remove_meta_box('dashboard_primary', 'dashboard', 'side');
        remove_meta_box('dashboard_quick_press', 'dashboard', 'side');
        remove_meta_box('dashboard_right_now', 'dashboard', 'normal');
        remove_meta_box('dashboard_activity', 'dashboard', 'normal');
        remove_meta_box('dashboard_site_health', 'dashboard', 'normal');
        remove_meta_box('rank_math_dashboard_widget', 'dashboard', 'normal');
        remove_meta_box('wp_mail_smtp_reports_widget_lite', 'dashboard', 'normal');
    });

    foreach ([ 'route', 'city' ] as $type) {
        add_filter("manage_{$type}_posts_columns", function($columns) {
            unset($columns['rank_math_seo_details']);
            return $columns;
        }, 100);
    }

    add_action('admin_head-post.php', 'autoline_hide_rank_math_score');
    add_action('admin_head-post-new.php', 'autoline_hide_rank_math_score');

    function autoline_hide_rank_math_score() {
        if (in_array(get_current_screen()->post_type, [ 'route', 'city' ], true)) {
            echo '<style>#rank_math_metabox .seo-score,#rank_math_metabox .rank-math-focus-keyword,#rank_math_metabox .rank-math-checklist,#submitdiv .rank-math-seo-score{display:none!important}</style>';
        }
    }

    add_filter('acf/settings/remove_wp_meta', '__return_true');

    remove_action('welcome_panel', 'wp_welcome_panel');

    add_filter('use_block_editor_for_post_type', '__return_false', 100);

    add_filter('use_widgets_block_editor', '__return_false');
}

add_action('wp_default_scripts', function ($scripts) {
    if (!empty($scripts->registered['jquery'])) {
        $scripts->registered['jquery']->deps = array_diff($scripts->registered['jquery']->deps, array('jquery-migrate'));
    }
});

add_filter('rest_endpoints', function($endpoints) {
    if (is_user_logged_in()) return $endpoints;
    foreach (array_keys($endpoints) as $route) {
        if (strpos($route, '/wp/v2/users') === 0) unset($endpoints[$route]);
    }
    return $endpoints;
});

add_action('template_redirect', function() {
    if (is_author()) {
        wp_safe_redirect(home_url('/'), 301, 'Autoline');
        exit;
    }
}, 1);
