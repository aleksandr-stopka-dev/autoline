<?php
defined('ABSPATH') || exit;

function autoline_plain($text) {
    return trim(preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', wp_strip_all_tags((string) $text))));
}

function autoline_ucfirst($text) {
    return mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1);
}

function autoline_plural_routes($n) {
    $n10 = $n % 10;
    if ($n % 100 > 10 && $n % 100 < 20) return 'рейсов';
    return $n10 === 1 ? 'рейс' : ($n10 > 1 && $n10 < 5 ? 'рейса' : 'рейсов');
}

function autoline_plural_cities($n) {
    $n10 = $n % 10;
    if ($n % 100 > 10 && $n % 100 < 20) return 'городов';
    return $n10 === 1 ? 'город' : ($n10 > 1 && $n10 < 5 ? 'города' : 'городов');
}

function autoline_rank_math() {
    return defined('RANK_MATH_VERSION');
}

function autoline_seo() {
    static $seo = null;
    if ($seo !== null) return $seo;

    $seo  = [ 'crumbs' => [] ];
    $home = [ 'name' => 'Главная', 'url' => home_url('/') ];
    $all  = [ 'name' => 'Маршруты', 'url' => get_post_type_archive_link('route') ];

    if (is_singular('route') && ($route = autoline_route(get_queried_object_id()))) {
        $seo['crumbs'] = [ $home, $all, [ 'name' => $route['from'] . ' — ' . $route['to'], 'url' => $route['url'] ] ];
    } elseif (($hub = autoline_current_hub())) {
        $seo['crumbs'] = [ $home, $all, [ 'name' => autoline_ucfirst($hub['city'][$hub['dir']]), 'url' => $hub['url'] ] ];
    } elseif (is_post_type_archive('route')) {
        $seo['crumbs'] = [ $home, $all ];
    } elseif (is_home() && ($blog = autoline_blog_page())) {
        $seo['crumbs'] = [ $home, [ 'name' => get_the_title($blog), 'url' => get_permalink($blog) ] ];
    } elseif (is_singular('post')) {
        $post          = get_queried_object();
        $blog          = autoline_blog_page();
        $seo['crumbs'] = array_values(array_filter([ $home, $blog ? [ 'name' => get_the_title($blog), 'url' => get_permalink($blog) ] : null, [ 'name' => get_the_title($post), 'url' => get_permalink($post) ] ]));
    } elseif (is_singular() && !is_front_page()) {
        $post          = get_queried_object();
        $seo['crumbs'] = [ $home, [ 'name' => get_the_title($post), 'url' => get_permalink($post) ] ];
    }

    return $seo;
}

function autoline_seo_route() {
    static $route = false;
    if ($route !== false) return $route;

    $id    = is_singular('route') ? get_queried_object_id() : (is_admin() && get_post_type(get_the_ID()) === 'route' ? get_the_ID() : 0);
    $route = $id ? autoline_route_full($id) : null;

    return $route;
}

function autoline_seo_vars() {
    $route = fn() => autoline_seo_route();
    $hub   = fn() => autoline_current_hub();
    $price = fn($value) => $value ? autoline_plain(autoline_price($value)) : '';

    return [
        'al_from' => [ 'Город отправления', 'Луганск', fn() => $route()['from'] ?? '' ],
        'al_to'   => [ 'Город прибытия', 'Курск', fn() => $route()['to'] ?? '' ],
        'al_price' => [ 'Цена взрослого билета', '4 000 ₽', fn() => $price($route()['price'] ?? null) ],
        'al_price_from' => [ '«билеты от {цена}» или «билеты», если цены нет', 'билеты от 4 000 ₽', function() use ($route, $price) {
            $value = $price($route()['price'] ?? null);
            return $value ? 'билеты от ' . $value : 'билеты';
        } ],
        'al_route_when' => [ 'Дни, время отправления и КПП', 'ежедневно в 10:00 через КПП Бугаёвка / Танюшевка', function() use ($route) {
            $r = $route();
            if (!$r) return '';
            $when = $r['days'] === 'Ежедневно' ? 'ежедневно' : ($r['days'] ? 'по дням: ' . $r['days'] . ',' : '');
            $text = trim($when . ($r['dep'] ? ' в ' . $r['dep'] : ''));
            return trim($text . ($r['checkpoint'] ? ' через КПП ' . $r['checkpoint'] : ''));
        } ],
        'al_dep' => [ '«в {время}» отправления', 'в 10:00', fn() => !empty($route()['dep']) ? 'в ' . $route()['dep'] : '' ],
        'al_ticket' => [ '«билет {цена}» или «билеты», если цены нет', 'билет 4 000 ₽', function() use ($route, $price) {
            $value = $price($route()['price'] ?? null);
            return $value ? 'билет ' . $value : 'билеты';
        } ],
        'al_route_trip' => [ 'Поездка: когда и откуда, прибытие и куда, КПП, багаж', 'Каждый день в 10:00 — Луганск, ул. Советская, 76. Прибытие в 19:30 — Курск, ул. Студенческая, 1. Через КПП Бугаёвка / Танюшевка, багаж в цене.', function() use ($route) {
            $r = $route();
            if (!$r) return '';
            $place = function($city, $addr) {
                $addr = trim((string) $addr);
                if ($addr === '') return $city;
                return mb_stripos($addr, $city) === 0 ? $addr : trim($city . ', ' . $addr, ', ');
            };
            $when  = $r['days'] === 'Ежедневно' || $r['days'] === '' ? 'Каждый день' : 'По дням: ' . $r['days'] . ',';
            $start = trim($when . ($r['dep'] ? ' в ' . $r['dep'] : '')) . ' — ' . $place($r['from'], $r['fromAddr']) . '.';
            $end   = 'Прибытие' . ($r['arr'] ? ' в ' . $r['arr'] : '') . ' — ' . $place($r['to'], $r['toAddr']) . '.';
            $kpp   = $r['checkpoint'] ? 'Через КПП ' . $r['checkpoint'] : '';
            $bag   = $r['baggage'] ? 'багаж в цене' : '';
            $own   = 'Свои машины с 2014 года.';
            $join  = function(array $extra, $own = '') use ($start, $end) {
                $extra = array_filter($extra);
                $tail  = $extra ? autoline_ucfirst(implode(', ', $extra)) . '.' : '';
                return trim(implode(' ', array_filter([ $start, $end, $tail, $own ])));
            };
            foreach ([ $join([ $kpp, $bag ], $own), $join([ $kpp, $bag ]), $join([ $kpp ]), $join([ $bag ]) ] as $text) {
                if (mb_strlen($text) <= 160) return $text;
            }
            return $join([]);
        } ],
        'al_route_facts' => [ 'Время в пути, цена, багаж', '9 ч 30 мин в пути, 4 000 ₽, багаж включён', function() use ($route, $price) {
            $r = $route();
            if (!$r) return '';
            return autoline_ucfirst(implode(', ', array_filter([ $r['durFull'] ? $r['durFull'] . ' в пути' : '', $price($r['price']), $r['baggage'] ? 'багаж включён' : '' ])));
        } ],
        'al_hub_title' => [ 'Заголовок хаба города', 'Автобусы из Луганска', fn() => $hub() ? autoline_hub_title($hub()) : '' ],
        'al_hub_count' => [ 'Число рейсов хаба', '13 рейсов', function() use ($hub) {
            $count = $hub() ? count($hub()['routes']) : 0;
            return $count ? $count . ' ' . autoline_plural_routes($count) : '';
        } ],
        'al_hub_price_from' => [ '«билеты от {мин. цена}» по рейсам хаба', 'билеты от 600 ₽', function() use ($hub, $price) {
            $prices = $hub() ? array_filter(array_column($hub()['routes'], 'price')) : [];
            return $prices ? 'билеты от ' . $price(min($prices)) : 'цены и билеты';
        } ],
        'al_hub_cities' => [ 'Первые три города хаба и «ещё N городов»', 'В Курск, в Белгород, в Новый Оскол и ещё 10 городов', function() use ($hub) {
            $h = $hub();
            if (!$h) return '';
            $ends = array_values(array_unique(array_map(fn($r) => autoline_city_phrase($h['dir'] === 'from' ? $r['to'] : $r['from'], $h['dir'] === 'from' ? 'to' : 'from'), $h['routes'])));
            $more = count($ends) - 3;
            return autoline_ucfirst(implode(', ', array_slice($ends, 0, 3)) . ($more > 0 ? ' и ещё ' . $more . ' ' . autoline_plural_cities($more) : ''));
        } ],
        'al_routes_count' => [ 'Сколько всего рейсов', '195 рейсов', function() {
            $count = count(autoline_all_routes());
            return $count . ' ' . autoline_plural_routes($count);
        } ],
        'al_min_price' => [ 'Минимальная цена билета', '400 ₽', fn() => $price(autoline_min_price()) ],
        'al_home_route' => [ 'Направления из заголовка главной', 'Донецк, Луганск — Курск, Белгород, Россошь', function() {
            $from = autoline_home_text('hero_title_from');
            $to   = autoline_home_text('hero_title_to');
            return $from && $to ? $from . ' — ' . $to : '';
        } ],
        'al_fleet_models' => [ 'Модели машин автопарка', 'Renault Trafic, Opel Vivaro, Mercedes-Benz Sprinter', fn() => implode(', ', array_slice(array_column(autoline_vehicles(), 'name'), 0, 3)) ],
    ];
}

add_action('rank_math/vars/register_extra_replacements', function() {
    foreach (autoline_seo_vars() as $id => [ $description, $example, $callback ]) {
        rank_math_register_var_replacement($id, [
            'name'        => 'Автолайн: ' . $description,
            'description' => $description,
            'variable'    => $id,
            'example'     => is_admin() && ($value = (string) $callback()) !== '' ? $value : $example,
            'nocache'     => true,
        ], $callback);
    }
});

add_filter('rank_math/excluded_post_types', function($types) {
    $types['city'] = 'city';
    return $types;
});

add_filter('option_rank_math_known_post_types', fn($types) => (array) $types + [ 'city' => 'city' ]);

add_filter('rank_math/json_ld', '__return_empty_array', 99);

function autoline_ld_hours() {
    $hours = autoline_dispatcher_hours();
    if (!$hours) return [];
    $pad = fn($t) => str_pad($t, 5, '0', STR_PAD_LEFT);
    return [ 'hoursAvailable' => [
        '@type'     => 'OpeningHoursSpecification',
        'dayOfWeek' => [ 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' ],
        'opens'     => $pad($hours['open']),
        'closes'    => $pad($hours['close']),
    ] ];
}

function autoline_ld_organization() {
    $org = [ '@type' => 'Organization', '@id' => home_url('/#organization'), 'name' => get_bloginfo('name'), 'url' => home_url('/') ];

    $legal = trim((string) autoline_option('carrier_name'));
    if ($legal) $org['legalName'] = $legal;

    $phones = autoline_phones();
    if ($phones) {
        $org['telephone']    = preg_replace('/[^\d+]/', '', $phones[0]['number']);
        $org['contactPoint'] = array_map(fn($p) => [
            '@type'             => 'ContactPoint',
            'telephone'         => preg_replace('/[^\d+]/', '', $p['number']),
            'contactType'       => 'reservations',
            'availableLanguage' => 'ru',
        ] + autoline_ld_hours(), $phones);
    }

    $same = array_column(autoline_messengers(), 'url');
    if ($same) $org['sameAs'] = array_values($same);

    if ($email = trim((string) autoline_option('email'))) $org['email'] = $email;
    if ($address = trim((string) autoline_option('legal_address'))) $org['address'] = [ '@type' => 'PostalAddress', 'streetAddress' => $address, 'addressCountry' => 'RU' ];
    if ($inn = trim((string) autoline_option('inn'))) $org['taxID'] = $inn;
    if ($ogrn = trim((string) autoline_option('ogrn'))) $org['identifier'] = [ '@type' => 'PropertyValue', 'propertyID' => 'ОГРН', 'value' => $ogrn ];
    if ($founded = (int) autoline_option('founded_year')) $org['foundingDate'] = (string) $founded;

    $logo = autoline_option('logo');
    if ($logo) $org['logo'] = is_array($logo) ? ($logo['url'] ?? '') : $logo;

    return $org;
}

function autoline_ld_stop($city, $address, $coords) {
    $stop = [ '@type' => 'BusStop', 'name' => trim($city . ', ' . $address, ', ') ];
    if (preg_match('/^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*$/', (string) $coords, $m)) {
        $stop['geo'] = [ '@type' => 'GeoCoordinates', 'latitude' => (float) $m[1], 'longitude' => (float) $m[2] ];
    }
    return $stop;
}

function autoline_ld_time($time) {
    if (!preg_match('/^(\d{1,2}):(\d{2})/', (string) $time, $m)) return '';
    return (new DateTimeImmutable('today', wp_timezone()))->setTime((int) $m[1], (int) $m[2])->format('H:i:sP');
}

function autoline_ld_faq($items) {
    $entities = array_map(fn($i) => [
        '@type'          => 'Question',
        'name'           => autoline_plain($i['question']),
        'acceptedAnswer' => [ '@type' => 'Answer', 'text' => autoline_plain($i['answer']) ],
    ], array_values(array_filter($items, fn($i) => trim($i['question'] ?? '') !== '' && trim($i['answer'] ?? '') !== '')));

    return $entities ? [ '@type' => 'FAQPage', 'mainEntity' => $entities ] : null;
}

add_action('wp_head', function() {
    if (is_404() || is_search()) return;

    $seo   = autoline_seo();
    $graph = [ autoline_ld_organization() ];
    $org   = [ '@id' => home_url('/#organization') ];

    if (is_page('otzyvy')) {
        $graph[0]['review'] = array_map(fn($r) => [
            '@type'      => 'Review',
            'author'     => [ '@type' => 'Person', 'name' => $r['name'] ],
            'reviewBody' => $r['text'],
        ], array_values(array_filter(autoline_reviews(), fn($r) => trim($r['name']) !== '' && trim($r['text']) !== '')));
    }

    if (is_front_page()) {
        $graph[] = [ '@type' => 'WebSite', '@id' => home_url('/#website'), 'url' => home_url('/'), 'name' => get_bloginfo('name'), 'inLanguage' => 'ru-RU', 'publisher' => $org ];
        if ($faq = autoline_ld_faq(autoline_home('faq') ?: [])) $graph[] = $faq;
    }

    if ($seo['crumbs'] && count($seo['crumbs']) > 1) {
        $graph[] = [
            '@type'           => 'BreadcrumbList',
            'itemListElement' => array_map(fn($c, $i) => [ '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c['name'], 'item' => $c['url'] ], $seo['crumbs'], array_keys($seo['crumbs'])),
        ];
    }

    if (is_singular('route') && ($route = autoline_route_full(get_queried_object_id()))) {
        $trip = [
            '@type'            => 'BusTrip',
            '@id'              => $route['url'] . '#trip',
            'name'             => 'Автобус ' . $route['from'] . ' — ' . $route['to'],
            'url'              => $route['url'],
            'provider'         => $org,
            'departureBusStop' => autoline_ld_stop($route['from'], $route['fromAddr'], $route['coords']),
            'arrivalBusStop'   => autoline_ld_stop($route['to'], $route['toAddr'], $route['dropCoords']),
        ];
        if ($t = autoline_ld_time($route['dep'])) $trip['departureTime'] = $t;
        if ($t = autoline_ld_time($route['arr'])) $trip['arrivalTime'] = $t;
        if ($route['price']) {
            $trip['offers'] = [
                '@type'         => 'Offer',
                'price'         => $route['price'],
                'priceCurrency' => 'RUB',
                'availability'  => 'https://schema.org/InStock',
                'url'           => $route['url'],
                'seller'        => $org,
            ];
        }
        $graph[] = $trip;
        if ($faq = autoline_ld_faq(autoline_route_faq_items($route))) $graph[] = $faq;
    }

    if (is_singular('post')) {
        $post    = get_queried_object();
        $graph[] = [
            '@type'            => 'BlogPosting',
            '@id'              => get_permalink($post) . '#article',
            'headline'         => get_the_title($post),
            'description'      => autoline_plain(get_the_excerpt($post)),
            'datePublished'    => get_post_time('c', false, $post),
            'dateModified'     => get_post_modified_time('c', false, $post),
            'mainEntityOfPage' => get_permalink($post),
            'inLanguage'       => 'ru-RU',
            'author'           => $org,
            'publisher'        => $org,
        ];
    }

    if (($hub = autoline_current_hub())) {
        if ($faq = autoline_ld_faq(autoline_hub_faq_items($hub))) $graph[] = $faq;
        $graph[] = [
            '@type'           => 'ItemList',
            'name'            => autoline_hub_title($hub),
            'itemListElement' => array_map(fn($r, $i) => [ '@type' => 'ListItem', 'position' => $i + 1, 'url' => $r['url'], 'name' => $r['from'] . ' — ' . $r['to'] ], $hub['routes'], array_keys($hub['routes'])),
        ];
    }

    printf("<script type=\"application/ld+json\">%s</script>\n", wp_json_encode([ '@context' => 'https://schema.org', '@graph' => $graph ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG));
}, 4);
