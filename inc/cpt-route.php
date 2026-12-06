<?php
defined('ABSPATH') || exit;

add_action('init', function() {
    register_post_type('route', [
        'labels' => [
            'name'          => 'Рейсы',
            'singular_name' => 'Рейс',
            'add_new'       => 'Добавить рейс',
            'add_new_item'  => 'Новый рейс',
            'edit_item'     => 'Редактировать рейс',
            'all_items'     => 'Все рейсы',
            'search_items'  => 'Найти рейс',
            'not_found'     => 'Рейсов нет',
        ],
        'public'       => true,
        'has_archive'  => 'marshruty',
        'rewrite'      => [ 'slug' => 'marshruty', 'with_front' => false ],
        'menu_icon'    => 'dashicons-location-alt',
        'menu_position'=> 5,
        'supports'     => [ 'title', 'page-attributes' ],
    ]);
});

function autoline_price($value) {
    return $value !== '' && $value !== null ? number_format((float) $value, 0, '', "\u{00A0}") . "\u{00A0}₽" : '';
}

function autoline_days_text($days) {
    $days = array_map('strval', (array) $days);
    if (!$days) return '';
    if (count($days) === 7) return 'Ежедневно';

    $names = [ '1' => 'пн', '2' => 'вт', '3' => 'ср', '4' => 'чт', '5' => 'пт', '6' => 'сб', '7' => 'вс' ];
    sort($days);
    return implode(', ', array_map(fn($d) => $names[$d] ?? '', $days));
}

function autoline_street($address) {
    $address = trim((string) $address);
    $parts   = array_map('trim', explode(',', $address));

    foreach ($parts as $i => $part) {
        if (preg_match('/(^|\s)(ул|пр|просп|пл|пер|бул|ш|наб)\.|^(пр-т|б-р|трасса|тракт)|шоссе$/ui', $part)) {
            $number = isset($parts[$i + 1]) && preg_match('/^\d/u', $parts[$i + 1]) ? ', ' . $parts[$i + 1] : '';
            return $part . $number;
        }
    }

    return $address;
}

function autoline_short_duration($text) {
    $text = trim((string) $text);
    if (!preg_match('/^(?:(\d+)\s*ч(?:ас\p{L}*)?)?\s*(?:(\d+)\s*м(?:ин\p{L}*)?)?$/u', $text, $m) || $text === '') return $text;

    $h   = $m[1] ?? '';
    $min = $m[2] ?? '';

    return trim(($h !== '' ? $h . 'ч' : '') . ($h !== '' && $min !== '' ? "\u{00A0}" : '') . ($min !== '' ? $min . 'м' : ''));
}

function autoline_route($post = null) {
    $post = get_post($post);
    if (!$post || $post->post_type !== 'route' || !function_exists('get_field')) return null;

    $id    = $post->ID;
    $price = get_field('price_adult', $id);
    $days  = get_field('days', $id);
    $from_addr = get_field('boarding_address', $id);
    $to_addr   = get_field('dropoff_address', $id);

    return [
        'id'        => $id,
        'title'     => get_the_title($id),
        'url'       => get_permalink($id),
        'from'      => (string) get_field('from_city', $id),
        'to'        => (string) get_field('to_city', $id),
        'dep'       => (string) get_field('dep_time', $id),
        'arr'       => (string) get_field('arr_time', $id),
        'dur'       => autoline_short_duration(get_field('duration', $id)),
        'durFull'   => (string) get_field('duration', $id),
        'days'      => autoline_days_text($days),
        'note'      => (string) get_field('home_note', $id),
        'price'     => $price !== '' && $price !== null ? (int) $price : null,
        'priceText' => autoline_price($price),
        'fromAddr'  => (string) $from_addr,
        'toAddr'    => (string) $to_addr,
        'fromNote'  => (string) get_field('boarding_note', $id),
        'toNote'    => (string) get_field('dropoff_note', $id),
        'fromStreet' => autoline_street($from_addr),
        'toStreet'  => autoline_street($to_addr),
        'daysList'  => array_map('strval', (array) $days),
        'vehicle'   => autoline_route_vehicle_text($id),
    ];
}

function autoline_min_price() {
    $prices = array_filter(array_column(autoline_all_routes(), 'price'));

    return $prices ? min($prices) : null;
}

function autoline_home_routes() {
    $query = new WP_Query([
        'post_type'      => 'route',
        'posts_per_page' => 20,
        'orderby'        => [ 'menu_order' => 'ASC', 'date' => 'ASC' ],
        'meta_query'     => [[ 'key' => 'show_on_home', 'value' => '1' ]],
        'no_found_rows'  => true,
    ]);

    $posts = $query->posts;
    $min   = 8;

    if (count($posts) < $min) {
        $posts = array_merge($posts, get_posts([
            'post_type'      => 'route',
            'posts_per_page' => $min - count($posts),
            'post__not_in'   => wp_list_pluck($posts, 'ID') ?: [ 0 ],
            'orderby'        => [ 'menu_order' => 'ASC', 'title' => 'ASC' ],
            'no_found_rows'  => true,
        ]));
    }

    return array_values(array_filter(array_map('autoline_route', $posts)));
}

function autoline_all_routes() {
    static $routes = null;
    if ($routes !== null) return $routes;

    $cached = get_transient(AUTOLINE_ROUTES_KEY);
    if (is_array($cached)) return $routes = $cached;

    $posts = get_posts([
        'post_type'      => 'route',
        'posts_per_page' => -1,
        'orderby'        => [ 'menu_order' => 'ASC', 'title' => 'ASC' ],
        'no_found_rows'  => true,
    ]);

    $routes = array_values(array_filter(array_map('autoline_route', $posts), fn($r) => $r['from'] !== '' && $r['to'] !== ''));
    set_transient(AUTOLINE_ROUTES_KEY, $routes, DAY_IN_SECONDS);

    return $routes;
}

add_action('after_switch_theme', 'flush_rewrite_rules');

add_action('pre_get_posts', function($query) {
    if (is_admin() || !$query->is_main_query() || !$query->is_post_type_archive('route')) return;

    $query->set('posts_per_page', 1);
    $query->set('no_found_rows', true);
});

add_action('template_redirect', function() {
    if (is_post_type_archive('route') && is_paged()) {
        wp_safe_redirect(get_post_type_archive_link('route'), 301, 'Autoline');
        exit;
    }
}, 1);

function autoline_transport_text($transport) {
    $transport = (array) $transport;
    $has_sprinter = in_array('sprinter', $transport, true);
    $has_minivan  = in_array('minivan', $transport, true);

    if ($has_sprinter && $has_minivan) return 'Sprinter 16–20 мест или минивэн 8';
    if ($has_sprinter) return 'Mercedes Sprinter, 16–20 мест';
    if ($has_minivan) return 'Минивэн, 8 мест';
    return '';
}

function autoline_route_vehicle_text($id) {
    return autoline_vehicle_label( autoline_route_vehicles($id) );
}

function autoline_route_full($post = null) {
    $route = autoline_route($post);
    if (!$route) return null;

    $id = $route['id'];
    $price_child = get_field('price_child', $id);
    $extra       = get_field('extra_baggage_from', $id);
    $updated     = get_field('schedule_updated', $id);
    $return_id   = (int) get_field('return_route', $id);

    return array_merge($route, [
        'checkpoint'  => (string) get_field('checkpoint', $id),
        'transport'   => autoline_transport_text(get_field('transport', $id)),
        'vehicles'    => autoline_route_vehicles($id),
        'coords'      => trim((string) get_field('coords', $id)),
        'dropCoords'  => trim((string) get_field('dropoff_coords', $id)),
        'stops'       => array_values(array_filter((array) get_field('stops', $id), fn($s) => trim($s['city'] ?? '') !== '')),
        'priceChild'  => autoline_price($price_child),
        'baggage'     => (string) get_field('baggage', $id),
        'extraFrom'   => $extra !== '' && $extra !== null ? 'от ' . autoline_price($extra) : '',
        'pets'        => metadata_exists('post', $id, 'pets') ? (string) get_field('pets', $id) : (string) (acf_get_field('field_al_r_pets')['default_value'] ?? ''),
        'faq'         => array_values(array_filter((array) get_field('faq', $id), fn($f) => trim($f['question'] ?? '') !== '' && trim($f['answer'] ?? '') !== '')),
        'about'       => (string) get_field('about_text', $id),
        'updated'     => $updated ? wp_date('j F Y', strtotime($updated)) : '',
        'return'      => $return_id && get_post_status($return_id) === 'publish' ? autoline_route($return_id) : null,
    ]);
}

function autoline_route_faq_items($route) {
    $name  = $route['from'] . ' — ' . $route['to'];
    $when  = $route['days'] === 'Ежедневно' ? 'Каждый день' : ( $route['days'] ? 'По дням: ' . $route['days'] . ',' : '' );
    $items = [];

    if ( $route['priceText'] ) {
        $answer = $route['priceText'] . ' за взрослого пассажира.';
        if ( $route['baggage'] ) $answer .= ' Багаж: ' . mb_strtolower( $route['baggage'] ) . '.';
        if ( $route['extraFrom'] ) $answer .= ' Каждое следующее место — ' . $route['extraFrom'] . '.';
        $items[] = [ 'question' => 'Сколько стоит билет на автобус ' . $name . '?', 'answer' => $answer ];
    }

    if ( $route['dep'] ) {
        $answer = trim( $when . ' в ' . $route['dep'] ) . ( $route['fromAddr'] ? ', посадка: ' . $route['fromAddr'] . ( $route['fromNote'] ? ' (' . $route['fromNote'] . ')' : '' ) : '' ) . '.';
        if ( $route['arr'] ) $answer .= ' Прибытие — в ' . $route['arr'] . ( $route['toAddr'] ? ', ' . $route['toAddr'] : '' ) . '.';
        $items[] = [ 'question' => 'Во сколько отправляется автобус ' . $name . '?', 'answer' => mb_strtoupper( mb_substr($answer, 0, 1) ) . mb_substr($answer, 1) ];
    }

    if ( $route['dur'] ) {
        $answer = 'Обычно ' . $route['dur'] . '.';
        if ( $route['checkpoint'] ) $answer .= ' Время может меняться в зависимости от очереди на КПП ' . $route['checkpoint'] . '.';
        $items[] = [ 'question' => 'Сколько ехать на автобусе ' . $name . '?', 'answer' => $answer ];
    }

    return array_merge($items, $route['faq']);
}

function autoline_related_routes($route, $by = 'from') {
    $key   = $by === 'from' ? 'from_city' : 'to_city';
    $value = $by === 'from' ? $route['from'] : $route['to'];

    $posts = get_posts([
        'post_type'      => 'route',
        'posts_per_page' => 6,
        'post__not_in'   => array_filter([ $route['id'], $route['return']['id'] ?? 0 ]),
        'meta_query'     => [[ 'key' => $key, 'value' => $value ]],
        'orderby'        => 'menu_order',
        'order'          => 'ASC',
    ]);

    return array_values(array_filter(array_map('autoline_route', $posts)));
}

function autoline_map_url($city, $address, $coords = '') {
    if (preg_match('/^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*$/', $coords, $m)) {
        return sprintf('https://yandex.ru/maps/?ll=%2$s,%1$s&pt=%2$s,%1$s&z=17&l=map', $m[1], $m[2]);
    }
    return 'https://yandex.ru/maps/?text=' . rawurlencode(trim($city . ', ' . $address, ', '));
}
