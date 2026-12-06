<?php
defined('ABSPATH') || exit;

add_filter('acf/load_field/name=icon', function($field) {
    if ( $field['type'] === 'select' ) $field['choices'] = autoline_icon_choices();
    return $field;
});
