<?php
defined('ABSPATH') || exit;

add_action('send_headers', function() {
    if (is_admin()) return;

    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: SAMEORIGIN');
    if (is_ssl()) header('Strict-Transport-Security: max-age=31536000');
});

add_action('wp_head', function() {
    if (!autoline_rank_math()) return;

    $image = get_theme_file_uri('assets/img/og-default.png');
    printf('<meta property="og:image" content="%s">' . "\n", esc_url($image));
    echo '<meta property="og:image:width" content="1200">' . "\n";
    echo '<meta property="og:image:height" content="630">' . "\n";
    echo '<meta property="og:image:type" content="image/png">' . "\n";
    printf('<meta name="twitter:image" content="%s">' . "\n", esc_url($image));
}, 99);
