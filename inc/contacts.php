<?php
defined('ABSPATH') || exit;

function autoline_option($name) {
    return function_exists('get_field') ? get_field($name, 'option') : null;
}

function autoline_email() {
    return trim((string) autoline_option('email'));
}

function autoline_dispatcher_hours() {
    $open  = trim((string) autoline_option('field_al_hours_open'));
    $close = trim((string) autoline_option('field_al_hours_close'));
    if (!preg_match('/^\d{1,2}:\d{2}$/', $open) || !preg_match('/^\d{1,2}:\d{2}$/', $close)) return null;
    return [ 'open' => $open, 'close' => $close ];
}

function autoline_tel_href($number) {
    return 'tel:' . preg_replace('/[^\d+]/', '', (string) $number);
}

function autoline_phones() {
    $rows   = autoline_option('phones') ?: [];
    $icons  = [ 'phoenix' => 'Феникс', 'beeline' => 'Билайн' ];
    $phones = [];

    foreach ($rows as $row) {
        $number = trim($row['number'] ?? '');
        if ($number === '') continue;

        $operator = $row['operator'] ?? '';
        $phones[] = [
            'number'   => $number,
            'href'     => autoline_tel_href($number),
            'operator' => isset($icons[$operator]) ? $icons[$operator] : '',
            'icon'     => isset($icons[$operator]) ? get_template_directory_uri() . '/assets/img/operators/' . $operator . '.svg' : '',
        ];
    }

    return $phones;
}

function autoline_messengers() {
    $list = [];

    $telegram = ltrim(trim((string) autoline_option('telegram')), '@');
    if ($telegram !== '') {
        $list['telegram'] = [ 'label' => 'Telegram', 'url' => 'https://t.me/' . rawurlencode($telegram), 'handle' => '@' . $telegram ];
    }

    $whatsapp = preg_replace('/\D/', '', (string) autoline_option('whatsapp'));
    if ($whatsapp !== '') {
        $list['whatsapp'] = [ 'label' => 'WhatsApp', 'url' => 'https://wa.me/' . $whatsapp, 'handle' => trim((string) autoline_option('whatsapp')) ];
    }

    $max = trim((string) autoline_option('max'));
    if ($max !== '') {
        $list['max'] = [ 'label' => 'MAX', 'url' => $max, 'handle' => 'Написать в MAX' ];
    }

    return $list;
}

function autoline_messengers_sorted() {
    $list   = autoline_messengers();
    $sorted = [];
    foreach ([ 'whatsapp', 'max', 'telegram' ] as $key) {
        if (isset($list[$key])) $sorted[$key] = $list[$key];
    }

    return $sorted + $list;
}

function autoline_booking_url() {
    if (autoline_has_booking_form()) return '#book';
    if (is_post_type_archive('route') || autoline_current_hub()) return '#schedule';

    return get_post_type_archive_link('route');
}

function autoline_has_booking_form() {
    return is_front_page() || is_singular('route');
}

function autoline_phone_link($phone, $class = '', $icon_size = 20) {
    $icon = $phone['icon']
        ? sprintf('<img src="%s" alt="%s" width="%d" height="%d">', esc_url($phone['icon']), esc_attr($phone['operator']), $icon_size, $icon_size)
        : '';

    return sprintf(
        '<a class="%s" href="%s">%s<span>%s</span></a>',
        esc_attr($class),
        esc_attr($phone['href']),
        $icon,
        esc_html($phone['number'])
    );
}

function autoline_call_sheet($phones, $id, $class = '') {
    ob_start(); ?>
    <div class="msg-sheet<?php echo $class ? ' ' . esc_attr($class) : ''; ?>" id="<?php echo esc_attr($id); ?>" hidden>
        <p class="msg-sheet__title">На какой номер позвонить?</p>
        <?php foreach ($phones as $phone) : ?>
            <a class="msg-sheet__item" href="<?php echo esc_attr($phone['href']); ?>">
                <span class="msg-sheet__icon msg-sheet__icon--op">
                    <?php if ($phone['icon']) : ?><img src="<?php echo esc_url($phone['icon']); ?>" alt="" width="28" height="28"><?php else : echo autoline_icon('phone', '', 22); endif; ?>
                </span>
                <span class="msg-sheet__text">
                    <span class="msg-sheet__name nowrap"><?php echo esc_html($phone['number']); ?></span>
                    <?php if ($phone['operator']) : ?><span class="msg-sheet__handle"><?php echo esc_html($phone['operator']); ?></span><?php endif; ?>
                </span>
                <?php echo autoline_icon('chevron-right', 'msg-sheet__arrow', 20); ?>
            </a>
        <?php endforeach; ?>
    </div>
    <?php return ob_get_clean();
}

function autoline_logo($size = 40, $with_tagline = true) {
    $logo    = autoline_option('logo');
    $tagline = $with_tagline ? trim((string) autoline_option('tagline')) : '';
    $name    = get_bloginfo('name');

    if ($logo) {
        return sprintf('<img class="logo__img" src="%s" alt="%s">', esc_url($logo), esc_attr($name));
    }

    $html  = autoline_logo_mark($size, 'yellow');
    $html .= '<span class="logo__text">';
    $html .= sprintf('<span class="logo__name">%s</span>', esc_html($name));
    if ($tagline !== '') {
        $html .= sprintf('<span class="logo__tagline">%s</span>', esc_html($tagline));
    }
    $html .= '</span>';

    return $html;
}

function autoline_requisites() {
    return array_filter([
        'Перевозчик'        => trim((string) autoline_option('carrier_name')),
        'ИНН'               => trim((string) autoline_option('inn')),
        'ОГРН'              => trim((string) autoline_option('ogrn')),
        'Лицензия'          => trim((string) autoline_option('license')),
        'Юридический адрес' => trim((string) autoline_option('legal_address')),
    ]);
}

function autoline_boarding_places() {
    $places = [];

    foreach (autoline_all_routes() as $route) {
        if ($route['fromAddr'] === '') continue;

        $key = $route['from'] . '|' . $route['fromAddr'];
        if (!isset($places[$key])) {
            $places[$key] = [
                'city'    => $route['from'],
                'address' => $route['fromAddr'],
                'note'    => $route['fromNote'],
                'map'     => autoline_map_url($route['from'], $route['fromAddr'], (string) get_field('coords', $route['id'])),
                'routes'  => [],
            ];
        }
        $places[$key]['routes'][] = $route;
    }

    return array_values($places);
}
