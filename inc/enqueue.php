<?php
defined('ABSPATH') || exit;

add_action( 'wp_enqueue_scripts', function() {
    $theme_uri  = get_template_directory_uri();
    $theme_path = get_template_directory();

    $style_file = '/assets/css/style.min.css';
    if ( file_exists( $theme_path . $style_file ) ) {
        wp_enqueue_style( 'main-style', $theme_uri . $style_file, [], filemtime( $theme_path . $style_file ), 'all' );
    }

    $js_file = '/assets/js/app.js';
    if ( file_exists( $theme_path . $js_file ) && filesize( $theme_path . $js_file ) > 0 ) {
        wp_enqueue_script( 'main-app', $theme_uri . $js_file, [], filemtime( $theme_path . $js_file ), [
            'in_footer' => true,
            'strategy'  => 'defer',
        ] );
    }
});

add_action( 'wp_head', function() {
    $fonts = [ 'golos-text-cyrillic.woff2', 'unbounded-cyrillic.woff2' ];

    foreach ( $fonts as $font ) {
        printf(
            '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
            esc_url( get_template_directory_uri() . '/assets/fonts/' . $font )
        );
    }
}, 1 );
