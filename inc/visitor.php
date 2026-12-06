<?php
defined('ABSPATH') || exit;

const AUTOLINE_ROUTE_COOKIE = 'al_route';
const AUTOLINE_DEFAULT_PAIR = [ 'Донецк', 'Курск' ];

function autoline_norm($text) {
    $text = mb_strtolower(mb_substr((string) $text, 0, 160));
    $text = str_replace('ё', 'е', $text);

    return trim(preg_replace('/[^a-zа-я0-9]+/u', ' ', $text));
}

function autoline_city_latin($city) {
    static $map = null;

    if ($map === null) {
        $map   = [];
        $slugs = [];
        foreach (autoline_all_routes() as $route) {
            $slugs[$route['from']][] = basename(untrailingslashit((string) parse_url($route['url'], PHP_URL_PATH)));
        }
        foreach ($slugs as $name => $list) {
            if (count($list) < 2) continue;
            $prefix = array_reduce($list, fn($p, $s) => $p === null ? $s : substr($p, 0, strspn($p ^ $s, "\0")), null);
            $cut    = strrpos($prefix, '-');
            if ($cut) $map[$name] = substr($prefix, 0, $cut);
        }
    }

    return $map[$city['name'] ?? ''] ?? preg_replace('/^(?:v|vo|so)-/', '', (string) ($city['slugTo'] ?? ''));
}

function autoline_city_patterns() {
    static $patterns = null;
    if ($patterns !== null) return $patterns;

    $stem     = fn($word) => preg_replace('/[аяьйоеиыуюэ]$/u', '', $word);
    $patterns = [];

    foreach (autoline_cities() as $name => $city) {
        $forms = [ $name, preg_replace('/^(?:из|в|во|с)\s+/u', '', $city['from']), preg_replace('/^(?:из|в|во|с)\s+/u', '', $city['to']) ];
        $found = [];
        foreach ($forms as $form) {
            $form = autoline_norm($form);
            if ($form !== '') $found[] = implode(' ', array_map($stem, explode(' ', $form)));
        }
        $patterns[$name] = array_values(array_unique(array_filter($found)));
    }

    return $patterns;
}

function autoline_find_cities($text) {
    $text = autoline_norm($text);
    if ($text === '') return [];

    $hits = [];
    foreach (autoline_city_patterns() as $name => $stems) {
        foreach ($stems as $stem) {
            if (preg_match('/(?<![a-zа-я0-9])' . preg_quote($stem, '/') . '/u', $text, $m, PREG_OFFSET_CAPTURE)) {
                $hits[$name] = min($hits[$name] ?? PHP_INT_MAX, $m[0][1]);
            }
        }
    }
    asort($hits);

    $role = [];
    foreach (array_keys($hits) as $name) {
        $before = mb_substr(substr($text, 0, $hits[$name]), -12);
        $role[$name] = preg_match('/(?:^|\s)(?:из|от|с)\s+$/u', $before) ? 'from' : (preg_match('/(?:^|\s)(?:в|во|до|на)\s+$/u', $before) ? 'to' : '');
    }

    return [ 'names' => array_keys($hits), 'roles' => $role ];
}

function autoline_find_city($text) {
    $found = autoline_find_cities($text);
    if (!empty($found['names'])) return $found['names'][0];

    $slug = sanitize_title((string) $text);
    foreach (autoline_cities() as $name => $city) {
        if ($slug !== '' && in_array($slug, [ autoline_city_latin($city), $city['slugFrom'], $city['slugTo'] ], true)) return $name;
    }

    return '';
}

function autoline_query_value($key) {
    return isset($_GET[$key]) && is_string($_GET[$key]) ? sanitize_text_field(wp_unslash($_GET[$key])) : '';
}

function autoline_pick_route($routes, $from, $to) {
    $find = fn($a, $b) => current(array_filter($routes, fn($r) => $r['from'] === $a && $r['to'] === $b)) ?: null;

    if ($from && $to) {
        return $find($from, $to) ?: $find($to, $from) ?: autoline_pick_route($routes, $from, '');
    }
    if ($from) {
        return $find($from, AUTOLINE_DEFAULT_PAIR[1]) ?: current(array_filter($routes, fn($r) => $r['from'] === $from)) ?: null;
    }
    if ($to) {
        return $find(AUTOLINE_DEFAULT_PAIR[0], $to) ?: current(array_filter($routes, fn($r) => $r['to'] === $to)) ?: null;
    }

    return null;
}

function autoline_visitor() {
    static $visitor = null;
    if ($visitor !== null) return $visitor;

    $routes  = autoline_all_routes();
    $from    = autoline_find_city(autoline_query_value('from'));
    $to      = autoline_find_city(autoline_query_value('to'));
    $source  = $from || $to ? 'param' : '';

    if (!$source) {
        $found = autoline_find_cities(implode(' ', array_filter([ autoline_query_value('utm_term'), autoline_query_value('q'), autoline_query_value('kw') ])));
        if (!empty($found['names'])) {
            [ $a, $b ] = array_pad($found['names'], 2, '');
            $roles = $found['roles'];
            if (($roles[$a] ?? '') === 'to' || ($b && ($roles[$b] ?? '') === 'from')) [ $a, $b ] = [ $b, $a ];
            [ $from, $to ] = [ $a, $b ];
            $source = 'keyword';
        }
    }

    if (!$source) {
        $place = autoline_find_city(autoline_query_value('rn') ?: autoline_query_value('city'));
        if ($place) [ $from, $source ] = [ $place, 'region' ];
    }

    $route = $source ? autoline_pick_route($routes, $from, $to) : null;

    if (!$route && !empty($_COOKIE[AUTOLINE_ROUTE_COOKIE])) {
        $id    = absint($_COOKIE[AUTOLINE_ROUTE_COOKIE]);
        $route = current(array_filter($routes, fn($r) => $r['id'] === $id)) ?: null;
        $source = $route ? 'cookie' : '';
    }

    if (!$route) {
        $route  = autoline_pick_route($routes, AUTOLINE_DEFAULT_PAIR[0], AUTOLINE_DEFAULT_PAIR[1]) ?: (autoline_home_routes()[0] ?? $routes[0] ?? null);
        $source = '';
    }

    $visitor = [ 'route' => $route, 'source' => $source, 'personal' => $source !== '' && $route !== null, 'routes' => $routes ];

    return $visitor;
}
