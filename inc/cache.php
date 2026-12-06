<?php
defined('ABSPATH') || exit;

const AUTOLINE_PAGE_TTL    = 4 * HOUR_IN_SECONDS;
const AUTOLINE_ROUTES_KEY  = 'autoline_routes_cache';

function autoline_cache_dir() {
    return WP_CONTENT_DIR . '/cache/autoline/';
}

function autoline_cache_file() {
    $ignore = [ 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_referrer', 'yclid', 'ysclid', '_openstat', 'openstat', 'etext', 'fbclid', 'gclid' ];
    if (!is_front_page()) $ignore[] = 'utm_term';
    foreach (array_keys($_GET) as $key) {
        if (!in_array($key, $ignore, true)) return '';
    }

    $theme = get_template_directory();
    $stamp = max((int) @filemtime($theme . '/assets/css/style.min.css'), (int) @filemtime($theme . '/assets/js/app.js'), (int) @filemtime($theme . '/functions.php'));
    $path  = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

    return autoline_cache_dir() . md5(($_SERVER['HTTP_HOST'] ?? '') . '|' . $path . '|' . $stamp) . '.html';
}

function autoline_cacheable_request() {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || is_user_logged_in() || autoline_is_thanks() || is_404() || is_search() || is_feed() || is_robots() || is_preview() || post_password_required()) {
        return false;
    }
    if (defined('DOING_AJAX') || defined('REST_REQUEST') || !empty($_COOKIE[AUTOLINE_ROUTE_COOKIE])) {
        return false;
    }
    foreach (array_keys($_COOKIE) as $name) {
        if (strpos($name, 'wordpress_logged_in_') === 0 || strpos($name, 'comment_author_') === 0 || strpos($name, 'wp-postpass_') === 0) return false;
    }

    return autoline_cache_file() !== '';
}

add_action('template_redirect', function() {
    if (!autoline_cacheable_request()) return;

    $file = autoline_cache_file();
    header('Cache-Control: max-age=60');

    if (is_file($file) && filemtime($file) > time() - AUTOLINE_PAGE_TTL && wp_date('Ymd', filemtime($file)) === wp_date('Ymd')) {
        $mtime = filemtime($file);
        $etag  = '"' . $mtime . '-' . filesize($file) . '"';
        header('ETag: ' . $etag);
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
        header('X-Autoline-Cache: HIT');

        if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag || (isset($_SERVER['HTTP_IF_MODIFIED_SINCE']) && strtotime($_SERVER['HTTP_IF_MODIFIED_SINCE']) >= $mtime)) {
            status_header(304);
            exit;
        }

        header('Content-Type: text/html; charset=UTF-8');
        readfile($file);
        exit;
    }

    header('X-Autoline-Cache: MISS');
    ob_start(function($html) use ($file) {
        if (http_response_code() !== 200 || strlen($html) < 2000 || strpos($html, '</html>') === false) return false;
        if (wp_mkdir_p(dirname($file))) {
            $tmp = $file . '.' . wp_generate_password(6, false) . '.tmp';
            if (file_put_contents($tmp, $html) !== false) rename($tmp, $file);
        }
        return false;
    });
}, 0);

function autoline_flush_caches() {
    delete_transient(AUTOLINE_ROUTES_KEY);
    delete_transient('autoline_seats_caps');
    foreach ((array) glob(autoline_cache_dir() . '*.html') as $file) @unlink($file);
}

add_action('save_post', function($id, $post) {
    if (wp_is_post_revision($id) || wp_is_post_autosave($id) || in_array($post->post_type, [ 'booking', 'nav_menu_item' ], true)) return;
    autoline_flush_caches();
}, 10, 2);

foreach ([ 'deleted_post', 'trashed_post', 'untrashed_post', 'wp_update_nav_menu', 'switch_theme', 'permalink_structure_changed', 'update_option_blog_public', 'update_option_rank-math-options-titles', 'update_option_rank-math-options-general', 'update_option_rank-math-options-sitemap' ] as $hook) {
    add_action($hook, 'autoline_flush_caches');
}

add_action('acf/save_post', 'autoline_flush_caches', 30);
add_action('update_option_page_on_front', 'autoline_flush_caches');

add_action('updated_post_meta', function($meta_id, $post_id, $key) {
    if (strpos((string) $key, 'rank_math_') === 0) autoline_flush_caches();
}, 10, 3);
