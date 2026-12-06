<?php
defined('ABSPATH') || exit;

add_action('init', function() {
    register_post_type('city', [
        'labels' => [
            'name'          => 'Города',
            'singular_name' => 'Город',
            'add_new'       => 'Добавить город',
            'add_new_item'  => 'Новый город',
            'edit_item'     => 'Редактировать город',
            'all_items'     => 'Все города',
            'not_found'     => 'Городов нет',
        ],
        'public'             => false,
        'show_ui'            => true,
        'show_in_nav_menus'  => false,
        'menu_icon'          => 'dashicons-location',
        'menu_position'      => 6,
        'supports'           => [ 'title' ],
    ]);

    add_rewrite_tag('%al_hub%', '([^&]+)');
    add_rewrite_rule('^((?:iz|v|vo|so)-[a-z0-9-]+)/?$', 'index.php?al_hub=$matches[1]', 'top');
});

add_filter('enter_title_here', function($text, $post) {
    return $post->post_type === 'city' ? 'Город как в рейсах, например «Луганск»' : $text;
}, 10, 2);

function autoline_cities() {
    static $cities = null;
    if ($cities !== null) return $cities;

    $cities = [];
    if (!function_exists('get_field')) return $cities;

    foreach (get_posts([ 'post_type' => 'city', 'posts_per_page' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC' ]) as $post) {
        $name = trim(get_the_title($post));
        $cities[$name] = [
            'id'       => $post->ID,
            'name'     => $name,
            'from'     => (string) get_field('name_from', $post->ID),
            'to'       => (string) get_field('name_to', $post->ID),
            'slugFrom' => sanitize_title((string) get_field('slug_from', $post->ID)),
            'slugTo'   => sanitize_title((string) get_field('slug_to', $post->ID)),
            'region'   => (string) get_field('region', $post->ID),
        ];
    }

    return $cities;
}

function autoline_city($name) {
    return autoline_cities()[trim((string) $name)] ?? null;
}

function autoline_city_routes($name, $dir = 'from') {
    $key = $dir === 'from' ? 'from' : 'to';

    return array_values(array_filter(autoline_all_routes(), fn($r) => $r[$key] === $name));
}

function autoline_hub_url($name, $dir = 'from') {
    $city = autoline_city($name);
    $slug = $city ? ($dir === 'from' ? $city['slugFrom'] : $city['slugTo']) : '';
    if (!$slug || !autoline_city_routes($name, $dir)) return '';

    return home_url('/' . $slug . '/');
}

function autoline_city_phrase($name, $dir = 'from') {
    $city = autoline_city($name);
    if ($city && $city[$dir]) return $city[$dir];

    return ($dir === 'from' ? 'из города ' : 'в город ') . $name;
}

function autoline_current_hub() {
    static $hub = false;
    if ($hub !== false) return $hub;

    $hub  = null;
    $slug = sanitize_title((string) get_query_var('al_hub'));
    if (!$slug) return $hub;

    foreach (autoline_cities() as $city) {
        $dir = $city['slugFrom'] === $slug ? 'from' : ($city['slugTo'] === $slug ? 'to' : '');
        if (!$dir) continue;

        $routes = autoline_city_routes($city['name'], $dir);
        if ($routes) $hub = [ 'city' => $city, 'dir' => $dir, 'routes' => $routes, 'url' => home_url('/' . $slug . '/') ];
        break;
    }

    return $hub;
}

function autoline_hub_title($hub) {
    return 'Автобусы ' . ($hub['dir'] === 'from' ? $hub['city']['from'] : $hub['city']['to']);
}

add_filter('request', function($vars) {
    if (empty($vars['al_hub'])) return $vars;

    $slug = sanitize_title($vars['al_hub']);
    foreach (autoline_cities() as $city) {
        if (in_array($slug, [ $city['slugFrom'], $city['slugTo'] ], true)) {
            return [ 'al_hub' => $slug, 'post_type' => 'city', 'p' => $city['id'] ];
        }
    }

    return get_page_by_path($slug) ? [ 'pagename' => $slug ] : [ 'error' => '404' ];
});

add_action('template_redirect', function() {
    if (!get_query_var('al_hub')) return;

    if (!autoline_current_hub()) {
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
        nocache_headers();
    }
});

add_filter('redirect_canonical', function($redirect) {
    return get_query_var('al_hub') ? false : $redirect;
});

add_filter('template_include', function($template) {
    if (get_query_var('al_hub') && autoline_current_hub()) {
        return get_theme_file_path('hub.php');
    }
    return $template;
});

add_filter('rank_math/frontend/canonical', function($canonical) {
    $hub = autoline_current_hub();
    return $hub ? $hub['url'] : $canonical;
});

add_filter('get_canonical_url', function($url) {
    $hub = autoline_current_hub();
    return $hub ? $hub['url'] : $url;
});

add_action('acf/save_post', function($post_id) {
    if (get_post_type($post_id) === 'city') flush_rewrite_rules(false);
}, 20);

function autoline_hub_faq_items($hub) {
    $dir    = $hub['dir'];
    $routes = $hub['routes'];
    $phrase = $dir === 'from' ? $hub['city']['from'] : $hub['city']['to'];
    $other  = fn($r) => autoline_city_phrase($dir === 'from' ? $r['to'] : $r['from'], $dir === 'from' ? 'to' : 'from');
    $items  = [];

    $priced = array_values(array_filter($routes, fn($r) => $r['price']));
    if ($priced) {
        $groups = [];
        foreach ($priced as $r) $groups[$r['price']][] = $other($r);
        krsort($groups);
        $parts = [];
        foreach ($groups as $price => $names) $parts[] = autoline_price($price) . ' — ' . implode(', ', array_unique($names));
        $min = min(array_column($priced, 'price'));
        $max = max(array_column($priced, 'price'));
        $lead = $min === $max ? autoline_price($min) . ' за взрослого пассажира.' : 'От ' . autoline_price($min) . ' до ' . autoline_price($max) . ' — зависит от города.';
        $items[] = [ 'question' => 'Сколько стоит билет на автобус ' . $phrase . '?', 'answer' => $lead . ' ' . autoline_ucfirst(implode('; ', $parts)) . '.' ];
    }

    $key   = $dir === 'from' ? 'dep' : 'arr';
    $times = [];
    foreach ($routes as $r) if ($r[$key]) $times[$r[$key]][] = $other($r);
    if ($times) {
        uksort($times, fn($a, $b) => strnatcmp(str_pad($a, 5, '0', STR_PAD_LEFT), str_pad($b, 5, '0', STR_PAD_LEFT)));
        $parts = [];
        foreach ($times as $time => $names) $parts[] = 'в ' . $time . ' — ' . implode(', ', array_unique($names));
        $items[] = [
            'question' => $dir === 'from' ? 'Во сколько отправляется автобус ' . $phrase . '?' : 'Во сколько автобус приезжает ' . $phrase . '?',
            'answer'   => autoline_ucfirst(implode('; ', $parts)) . '. Рейсы ' . ( count(array_unique(array_column($routes, 'days'))) === 1 && $routes[0]['days'] === 'Ежедневно' ? 'ежедневные' : 'по расписанию на странице рейса' ) . '.',
        ];
    }

    $addr_key = $dir === 'from' ? 'fromAddr' : 'toAddr';
    $note_key = $dir === 'from' ? 'fromNote' : 'toNote';
    $places   = [];
    foreach ($routes as $r) if ($r[$addr_key]) $places[autoline_ucfirst(implode(', ', array_filter([ $r[$note_key], $r[$addr_key] ])))][] = $other($r);
    if ($places) {
        $parts = [];
        foreach ($places as $address => $names) $parts[] = $address . ( count($places) > 1 ? ' — рейсы ' . implode(', ', array_unique($names)) : '' );
        $items[] = [
            'question' => $dir === 'from' ? 'Где садиться на автобус ' . $phrase . '?' : 'Где останавливается автобус ' . $phrase . '?',
            'answer'   => implode('; ', $parts) . '. Диспетчер напомнит адрес при подтверждении брони.',
        ];
    }

    $phones = array_column(autoline_phones(), 'number');
    if ($phones) {
        $items[] = [
            'question' => 'Как забронировать билет на автобус ' . $phrase . '?',
            'answer'   => 'Выберите рейс в расписании на этой странице и оставьте заявку либо позвоните диспетчеру: ' . implode(', ', $phones) . '. Диспетчер подтвердит место, время и адрес посадки.',
        ];
    }

    return $items;
}

function autoline_hub_seo_sections($hub) {
    $dir      = $hub['dir'];
    $routes   = $hub['routes'];
    $city     = $hub['city'];
    $phrase   = $dir === 'from' ? $city['from'] : $city['to'];
    $other    = fn($r) => $dir === 'from' ? $r['to'] : $r['from'];
    $other_dir = $dir === 'from' ? 'to' : 'from';
    $sections = [];

    $labels = $dir === 'from'
        ? [ 'lnr' => 'В ЛНР', 'dnr' => 'В ДНР', 'ru' => 'По России' ]
        : [ 'lnr' => 'Из ЛНР', 'dnr' => 'Из ДНР', 'ru' => 'Из России' ];

    $groups = [];
    foreach ($routes as $r) {
        $region = autoline_city($other($r))['region'] ?? '';
        $groups[$region && isset($labels[$region]) ? $region : 'ru'][] = $r;
    }

    $html = '';
    foreach ($labels as $key => $label) {
        if (empty($groups[$key])) continue;
        $html .= '<h3>' . esc_html($label) . '</h3><ul>';
        foreach ($groups[$key] as $r) {
            $bits = array_filter([
                $r['dep'] && $r['arr'] ? $r['dep'] . ' → ' . $r['arr'] : '',
                $r['durFull'] ? 'в пути ' . $r['durFull'] : '',
                $r['priceText'] ? 'билет ' . $r['priceText'] : '',
            ]);
            $html .= '<li><a class="nowrap" href="' . esc_url($r['url']) . '">' . esc_html($r['from'] . ' → ' . $r['to']) . '</a>' . ($bits ? ' — ' . esc_html(implode(', ', $bits)) : '') . '</li>';
        }
        $html .= '</ul>';
    }
    if ($html) {
        $sections[] = [ 'title' => ($dir === 'from' ? 'Направления автобусов ' : 'Откуда идут автобусы ') . $phrase, 'html' => $html ];
    }

    $deps = array_values(array_unique(array_filter(array_column($routes, 'dep'))));
    usort($deps, fn($a, $b) => strnatcmp(str_pad($a, 5, '0', STR_PAD_LEFT), str_pad($b, 5, '0', STR_PAD_LEFT)));
    $paras = [];
    if (count($deps) > 1) {
        $paras[] = 'Первый рейс отправляется в ' . $deps[0] . ', последний — в ' . end($deps) . '.';
    } elseif ($deps) {
        $paras[] = 'Отправление — в ' . $deps[0] . '.';
    }
    $timed = array_values(array_filter($routes, fn($r) => $r['durFull'] && autoline_duration_minutes($r['durFull']) > 0));
    if (count($timed) > 1) {
        usort($timed, fn($a, $b) => autoline_duration_minutes($a['durFull']) <=> autoline_duration_minutes($b['durFull']));
        $short = $timed[0];
        $long  = end($timed);
        $paras[] = 'Дольше всего в пути рейс ' . $long['from'] . ' — ' . $long['to'] . ': ' . $long['durFull'] . '. Быстрее всех добирается рейс ' . $short['from'] . ' — ' . $short['to'] . ': ' . $short['durFull'] . '.';
    }
    $days = array_unique(array_column($routes, 'days'));
    $paras[] = count($days) === 1 && reset($days) === 'Ежедневно'
        ? 'Все рейсы выполняются ежедневно, поэтому дату поездки можно выбрать на странице нужного рейса.'
        : 'Дни выполнения указаны на странице каждого рейса — выберите подходящую дату при бронировании.';

    $points = [];
    foreach ($routes as $r) {
        $cp = trim((string) get_field('checkpoint', $r['id']));
        if ($cp !== '') $points[$cp] = true;
    }
    $points = array_keys($points);
    if ($points) {
        $paras[] = 'На рейсах через КПП ' . implode(' и ', $points) . ' время в пути может меняться из-за очереди на границе.';
    }
    $sections[] = [ 'title' => 'Расписание и время в пути ' . $phrase, 'html' => '<p>' . implode('</p><p>', array_map('esc_html', $paras)) . '</p>' ];

    if ($points) {
        $granica = get_page_by_path('granica');
        $text    = 'На рейсах через КПП ' . implode(' и ', $points) . ' возьмите паспорт РФ с пропиской.';
        $html    = '<p>' . esc_html($text) . '</p>';
        if ($granica) $html .= '<p>Как проходит проверка и что ещё взять в дорогу — на странице <a href="' . esc_url(get_permalink($granica)) . '">«' . esc_html(get_the_title($granica)) . '»</a>.</p>';
        $sections[] = [ 'title' => 'Граница и документы', 'html' => $html ];
    }

    $full   = autoline_route_full($routes[0]['id']);
    $luggage = [];
    if ($full) {
        if ($full['baggage']) $luggage[] = 'Багаж: ' . mb_strtolower($full['baggage']) . '.';
        if ($full['extraFrom']) $luggage[] = 'Каждое следующее место — ' . $full['extraFrom'] . '.';
        if ($full['pets']) $luggage[] = 'Животное в переноске на руках — ' . mb_strtolower($full['pets']) . '.';
    }
    if ($luggage) {
        $sections[] = [ 'title' => 'Багаж и животные', 'html' => '<p>' . esc_html(implode(' ', $luggage)) . '</p>' ];
    }

    $phones = array_column(autoline_phones(), 'number');
    $book   = 'Выберите рейс в списке выше, укажите дату на его странице и оставьте заявку. Можно позвонить диспетчеру' . ($phones ? ': ' . implode(', ', $phones) : '') . ' — он подтвердит место, время и адрес посадки. Оплата — наличными или переводом при посадке.';
    $html   = '<p>' . esc_html($book) . '</p>';
    $other_url = autoline_hub_url($city['name'], $other_dir);
    if ($other_url) {
        $html .= '<p>Нужен билет в обратную сторону? Смотрите <a href="' . esc_url($other_url) . '">рейсы ' . esc_html($city[$other_dir]) . '</a> или <a href="' . esc_url(get_post_type_archive_link('route')) . '">все направления Автолайна</a>.</p>';
    }
    $sections[] = [ 'title' => 'Как забронировать билет', 'html' => $html ];

    return $sections;
}
