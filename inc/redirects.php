<?php
defined('ABSPATH') || exit;

const AUTOLINE_LEGACY_PAGES = [
    'o-nas'                                             => 'kontakty',
    'informacziya-dlya-passazhirov'                     => 'pravila',
    'karta-sajta'                                       => '',
    'politika-v-otnoshenii-obrabotki-personalnyh-dannyh' => 'politika-konfidentsialnosti',
];

const AUTOLINE_LEGACY_ALIASES = [
    'alchevsk-perevalsk' => 'Алчевск',
];

add_action('template_redirect', function() {
    if (!is_404()) return;

    $path   = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    $target = '';

    if (preg_match('#^marshruty/([a-z0-9-]+)$#', $path, $m)) {
        $target = autoline_legacy_route_target($m[1]) ?: get_post_type_archive_link('route');
    } elseif (array_key_exists($path, AUTOLINE_LEGACY_PAGES)) {
        $slug   = AUTOLINE_LEGACY_PAGES[$path];
        $target = $slug === '' ? get_post_type_archive_link('route') : autoline_page_url($slug);
    }

    if ($target) {
        wp_safe_redirect($target, 301, 'Autoline');
        exit;
    }
}, 1);

function autoline_legacy_translit($text) {
    $map = [
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'yo', 'ж' => 'zh',
        'з' => 'z', 'и' => 'i', 'й' => 'j', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o',
        'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'cz',
        'ч' => 'ch', 'ш' => 'sh', 'щ' => 'shh', 'ъ' => '', 'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya',
    ];

    return trim(preg_replace('/[^a-z0-9]+/', '-', strtr(mb_strtolower((string) $text), $map)), '-');
}

function autoline_legacy_route_target($slug) {
    $slug  = preg_replace('/-\d+$/', '', $slug);
    $latin = [];
    foreach (autoline_cities() as $name => $city) {
        $latin[autoline_city_latin($city)] = $name;
        $latin[autoline_legacy_translit($name)] = $name;
    }
    foreach (AUTOLINE_LEGACY_ALIASES as $alias => $name) $latin[$alias] = $name;
    uksort($latin, fn($a, $b) => strlen($b) - strlen($a));

    foreach ($latin as $from_slug => $from) {
        if (strpos($slug, $from_slug . '-') !== 0) continue;
        $to = $latin[substr($slug, strlen($from_slug) + 1)] ?? null;
        if ($to === null) continue;

        foreach (autoline_all_routes() as $route) {
            if ($route['from'] === $from && $route['to'] === $to) return $route['url'];
        }

        return autoline_hub_url($from, 'from') ?: autoline_hub_url($to, 'to') ?: get_post_type_archive_link('route');
    }

    return '';
}
