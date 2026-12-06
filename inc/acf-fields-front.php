<?php
defined('ABSPATH') || exit;

function autoline_home($name) {
    if (!function_exists('get_field')) return null;
    $id = (int) get_option('page_on_front');
    return $id ? get_field($name, $id) : null;
}

function autoline_home_text($name) {
    return trim((string) autoline_home($name));
}

function autoline_lines($text) {
    return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $text))));
}
