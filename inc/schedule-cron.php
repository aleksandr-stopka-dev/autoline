<?php
defined('ABSPATH') || exit;

const AUTOLINE_SCHEDULE_HOOK = 'autoline_refresh_schedule_date';

add_filter('cron_schedules', function($schedules) {
    $schedules['weekly'] = [ 'interval' => WEEK_IN_SECONDS, 'display' => 'Раз в неделю' ];
    return $schedules;
});

add_action('init', function() {
    if (wp_next_scheduled(AUTOLINE_SCHEDULE_HOOK)) return;

    $monday = new DateTimeImmutable('next monday 03:00', wp_timezone());
    wp_schedule_event($monday->getTimestamp(), 'weekly', AUTOLINE_SCHEDULE_HOOK);
});

add_action(AUTOLINE_SCHEDULE_HOOK, function() {
    $today = wp_date('Ymd');
    $ids   = get_posts([ 'post_type' => 'route', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'no_found_rows' => true ]);

    foreach ($ids as $id) {
        update_post_meta($id, 'schedule_updated', $today);
        clean_post_cache($id);
    }
});

add_action('switch_theme', function() {
    wp_clear_scheduled_hook(AUTOLINE_SCHEDULE_HOOK);
});
