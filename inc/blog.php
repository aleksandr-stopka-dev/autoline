<?php
defined('ABSPATH') || exit;

function autoline_blog_page() {
    $id = (int) get_option('page_for_posts');
    return $id ? get_post($id) : null;
}

function autoline_routes_by_city() {
    $groups = [];
    foreach (autoline_all_routes() as $route) $groups[$route['from']][] = $route;

    $order = array_keys(autoline_cities());
    uksort($groups, fn($a, $b) => (int) array_search($a, $order, true) <=> (int) array_search($b, $order, true));

    return $groups;
}

add_filter('comments_open', fn($open, $post_id) => get_post_type($post_id) === 'post' ? false : $open, 10, 2);
add_filter('pings_open', '__return_false');
add_filter('excerpt_more', fn() => '…');

add_action('pre_get_posts', function($query) {
    if (!is_admin() && $query->is_main_query() && $query->is_home()) $query->set('posts_per_page', 30);
});

function autoline_trunk_routes() {
    $count = fn($r) => (int) get_post_meta($r['id'], 'stops', true);
    $pick  = function($routes) use ($count) {
        usort($routes, fn($a, $b) => $count($b) <=> $count($a));
        return $routes ? autoline_route_full($routes[0]['id']) : null;
    };

    $first = $pick(autoline_all_routes());
    if (!$first) return [];

    $second = $pick(array_values(array_filter(autoline_all_routes(), fn($r) => $r['from'] === $first['to'])));

    $pair = array_values(array_filter([ $first, $second ]));
    usort($pair, fn($a, $b) => (int) ((autoline_city($a['from'])['region'] ?? '') === 'ru') <=> (int) ((autoline_city($b['from'])['region'] ?? '') === 'ru'));

    return $pair;
}

function autoline_trip_points($route) {
    $place  = fn($note, $address) => autoline_ucfirst(implode(', ', array_filter([ $note, $address ])));
    $points = [[ 'time' => $route['dep'], 'city' => $route['from'], 'address' => $place($route['fromNote'], $route['fromAddr']) ]];
    foreach ($route['stops'] as $stop) {
        $points[] = [ 'time' => (string) ($stop['time'] ?? ''), 'city' => trim((string) $stop['city']), 'address' => $place(trim((string) ($stop['note'] ?? '')), trim((string) ($stop['address'] ?? ''))) ];
    }
    $points[] = [ 'time' => $route['arr'], 'city' => $route['to'], 'address' => $place($route['toNote'], $route['toAddr']) ];

    return array_map(fn($p) => $p + [ 'region' => autoline_city($p['city'])['region'] ?? '' ], $points);
}

function autoline_duration_minutes($text) {
    preg_match('/(?:(\d+)\s*ч)?\s*(?:(\d+)\s*м)?/u', (string) $text, $m);
    return (int) ($m[1] ?? 0) * 60 + (int) ($m[2] ?? 0);
}

function autoline_post_icon($post) {
    $title = mb_strtolower(get_the_title($post));
    $map   = [ 'кпп' => 'shield', 'документ' => 'passport', 'багаж' => 'luggage', 'ребён' => 'child', 'животн' => 'paw', 'агрегатор' => 'ticket', 'билет' => 'ticket', 'расписан' => 'calendar' ];
    foreach ($map as $needle => $icon) {
        if (mb_strpos($title, $needle) !== false) return $icon;
    }

    return 'bus';
}

function autoline_reading_time($post) {
    $words = count(preg_split('/\s+/u', trim(wp_strip_all_tags(get_post_field('post_content', $post))), -1, PREG_SPLIT_NO_EMPTY));

    return max(1, (int) round($words / 180));
}

function autoline_glue($text) {
    $text = preg_replace('/(\d) (?=\d{3}\b)/u', "$1\u{00A0}", (string) $text);
    $text = preg_replace('/(\d) (?=(?:₽|ч|мин|км|часов|часа|час)\b|₽)/u', "$1\u{00A0}", $text);
    $text = preg_replace('/(?<=^|\s)([а-яёА-ЯЁ]{1,2}) /u', "$1\u{00A0}", $text);

    return preg_replace('/ (?=—)/u', "\u{00A0}", $text);
}
