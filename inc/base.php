<?php
defined('ABSPATH') || exit;

add_action('after_setup_theme', function() {
    add_theme_support('title-tag');

    add_theme_support('post-thumbnails');

    add_theme_support('html5', [
        'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'script', 'style'
    ]);

    register_nav_menus([
        'header_menu' => 'Header menu',
        'footer_menu' => 'Footer menu',
    ]);
});

show_admin_bar(false);

add_filter('nav_menu_item_id', '__return_false');

add_filter('nav_menu_css_class', function($classes, $item, $args) {
    $important_classes = [
        'current-menu-item', 
        'current-menu-ancestor', 
        'menu-item-has-children'
    ];

    $classes = array_intersect($classes, $important_classes);

    if (autoline_is_anchor_item($item)) {
        $classes = array_diff($classes, ['current-menu-item', 'current-menu-ancestor']);
    }

    return $classes;
}, 10, 3);

add_filter('nav_menu_link_attributes', function($atts, $item) {
    if (autoline_is_anchor_item($item)) unset($atts['aria-current']);
    return $atts;
}, 10, 2);

function autoline_is_anchor_item($item) {
    return strpos((string) $item->url, '#') !== false;
}
add_action('wp_head', function() {
    if (has_site_icon()) return;

    $dir = get_theme_file_uri('assets/favicon/');
    printf('<link rel="icon" href="%s" sizes="48x48">' . "\n", esc_url($dir . 'favicon.ico'));
    printf('<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url($dir . 'favicon.svg'));
    printf('<link rel="apple-touch-icon" href="%s">' . "\n", esc_url($dir . 'apple-touch-icon.png'));
    printf('<link rel="manifest" href="%s">' . "\n", esc_url($dir . 'site.webmanifest'));
    echo '<meta name="theme-color" content="#13161C">' . "\n";
}, 2);
