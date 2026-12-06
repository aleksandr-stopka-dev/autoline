<?php
defined('ABSPATH') || exit;

function autoline_metrika_id() {
    $id = preg_replace('/\D/', '', (string) autoline_option('metrika_id'));

    return strlen($id) >= 5 ? $id : '';
}

add_action('wp_head', function() {
    $id = autoline_metrika_id();
    if (!$id || is_user_logged_in()) return;

    $options = [ 'clickmap' => true, 'trackLinks' => true, 'accurateTrackBounce' => true, 'webvisor' => (bool) autoline_option('metrika_webvisor') ];

    printf("<script>window.alYm=%s;(function(m,e,t,r,i,k,a){m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};m[i].l=1*new Date();k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)})(window,document,\"script\",\"https://mc.yandex.ru/metrika/tag.js\",\"ym\");ym(%s,\"init\",%s);</script>\n", $id, $id, wp_json_encode($options));
}, 99);

add_action('wp_footer', function() {
    $id = autoline_metrika_id();
    if (!$id || is_user_logged_in()) return;

    printf('<noscript><div><img src="https://mc.yandex.ru/watch/%s" style="position:absolute;left:-9999px" alt=""></div></noscript>' . "\n", esc_attr($id));
}, 99);
