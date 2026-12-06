<?php
defined('ABSPATH') || exit;

function autoline_hubs_sitemap_urls() {
    $urls = [ get_post_type_archive_link('route') ];
    foreach (autoline_cities() as $city) {
        foreach ([ 'from', 'to' ] as $dir) {
            if ($url = autoline_hub_url($city['name'], $dir)) $urls[] = $url;
        }
    }

    return array_values(array_filter(array_unique($urls)));
}

add_action('init', function() {
    $path = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if ($path !== 'sitemap-hubs.xml') return;

    status_header(200);
    header('Content-Type: application/xml; charset=UTF-8');
    header('X-Robots-Tag: noindex');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach (autoline_hubs_sitemap_urls() as $url) echo '<url><loc>' . esc_url($url) . '</loc></url>' . "\n";
    echo '</urlset>';
    exit;
}, 20);

function autoline_sitemap_cache_flush() {
    if (class_exists('\RankMath\Sitemap\Cache')) \RankMath\Sitemap\Cache::invalidate_storage();
}

if (autoline_rank_math()) {
    add_filter('rank_math/sitemap/index', function($xml) {
        return $xml . '<sitemap><loc>' . esc_url(home_url('/sitemap-hubs.xml')) . '</loc></sitemap>';
    });

    add_action('init', function() {
        if (get_option('autoline_seed_rankmath_sitemap_1')) return;

        $sitemap = (array) get_option('rank-math-options-sitemap', []);
        $sitemap['items_per_page'] = 1000;
        update_option('rank-math-options-sitemap', $sitemap);
        autoline_sitemap_cache_flush();

        update_option('autoline_seed_rankmath_sitemap_1', 1, false);
    }, 32);

    add_action('init', function() {
        if (get_option('autoline_seed_rankmath_route_snippet_2')) return;

        $titles = (array) get_option('rank-math-options-titles', []);
        $titles['pt_route_title']       = 'Автобус %al_from% — %al_to% %al_dep%: %al_ticket%, расписание %sep% %sitename%';
        $titles['pt_route_description'] = '%al_route_trip%';
        update_option('rank-math-options-titles', $titles);

        update_option('autoline_seed_rankmath_route_snippet_2', 1, false);
    }, 33);

    add_action('transition_post_status', function($new, $old, $post) {
        if ($new !== 'publish' && $old !== 'publish') return;
        if (!in_array($post->post_type, [ 'route', 'city', 'page', 'post' ], true)) return;
        autoline_sitemap_cache_flush();
    }, 99, 3);
}

add_filter('robots_txt', function($output) {
    if (stripos($output, 'ybaip') !== false) return $output;

    return preg_replace('/^(Clean-param:\s*\S+)(\s+\/)/mi', '$1&ybaip$2', $output, 1);
}, 99);
