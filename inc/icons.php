<?php
defined('ABSPATH') || exit;

function autoline_icon_paths() {
    return [
        'phone'    => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
        'message'  => '<path d="M21 4L3 11l6 2 2 7 3-4 5 4z"/>',
        'time'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'pin'      => '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'passport' => '<rect x="5" y="3" width="14" height="18" rx="2"/><circle cx="12" cy="10" r="3"/><path d="M9 16h6"/>',
        'luggage'  => '<rect x="4" y="7" width="16" height="13" rx="2"/><path d="M9 7V4h6v3M4 12h16"/>',
        'shield'   => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
        'climate'  => '<path d="M12 3v18M4.2 7.5l15.6 9M4.2 16.5l15.6-9"/>',
        'wifi'     => '<path d="M2 9a15 15 0 0 1 20 0M5.5 12.5a10 10 0 0 1 13 0M9 16a5 5 0 0 1 6 0"/><circle cx="12" cy="19.5" r="1"/>',
        'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M4 7l8 6 8-6"/>',
        'telegram' => '<path d="M21 4L3 11l6 2 2 7 3-4 5 4z"/>',
        'whatsapp' => '<path d="M4 20l1.4-4A8 8 0 1 1 8 18.6z"/>',
        'max'      => '<rect x="4" y="4" width="16" height="16" rx="6"/>',
        'van'      => '<path d="M3 16V8a2 2 0 0 1 2-2h10l4 4.5V16"/><path d="M3 16h18"/><circle cx="7.5" cy="17.5" r="1.8"/><circle cx="16.5" cy="17.5" r="1.8"/><path d="M6 9h3M11 9h3"/>',
        'bus'      => '<path d="M2.5 16V8a2 2 0 0 1 2-2h9.6a2 2 0 0 1 1.5.7l4.9 5.6a2 2 0 0 1 .5 1.3V16"/><path d="M2.5 16h2.3M9.7 16h4.6M19.2 16h2.3"/><circle cx="7.25" cy="16.5" r="2.2"/><circle cx="16.75" cy="16.5" r="2.2"/><path d="M6 9.5h3.5M12 9.5h2.2l2.5 3H12z"/>',
        'direct'   => '<path d="M7 17L17 7M9 7h8v8"/>',
        'paw'      => '<circle cx="8" cy="7" r="2"/><circle cx="16" cy="7" r="2"/><circle cx="5" cy="12" r="2"/><circle cx="19" cy="12" r="2"/><path d="M8 19c0-3 1.8-5 4-5s4 2 4 5c0 1-1 1.5-2 1.2-1.3-.4-2.7-.4-4 0-1 .3-2-.2-2-1.2z"/>',
        'child'    => '<circle cx="12" cy="7" r="3"/><path d="M6 21v-2a6 6 0 0 1 12 0v2"/>',
        'seat'     => '<path d="M7 4v9a3 3 0 0 0 3 3h7l2 4M7 9h6"/>',
        'window'   => '<rect x="3" y="5" width="18" height="12" rx="2"/><path d="M3 9h18"/>',
        'bag'      => '<rect x="4" y="7" width="16" height="13" rx="2"/><path d="M9 7V4h6v3"/>',
        'menu'     => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'close'    => '<path d="M6 6l12 12M18 6L6 18"/>',
        'calendar' => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/>',
        'chevron-left'  => '<path d="M15 6l-6 6 6 6"/>',
        'chevron-right' => '<path d="M9 6l6 6-6 6"/>',
        'chevron-down'  => '<path d="M6 9l6 6 6-6"/>',
        'info'     => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7.6v.4"/>',
        'building' => '<path d="M4 21V5a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v16M15 10h4a1 1 0 0 1 1 1v10M3 21h18M8 8h3M8 12h3M8 16h3"/>',
        'ticket'   => '<path d="M4 6h16v4a2 2 0 0 0 0 4v4H4v-4a2 2 0 0 0 0-4z"/><path d="M14 6v2.5M14 10.75v2.5M14 15.5V18"/>',
        'copy'     => '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>',
        'check'    => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'swap'     => '<path d="M7 4L3 8l4 4M3 8h14M17 12l4 4-4 4M21 16H7"/>',
    ];
}

function autoline_icon_choices() {
    return [
        'shield'   => 'Надёжно (щит)',
        'van'      => 'Микроавтобус',
        'time'     => 'Время',
        'direct'   => 'Напрямую (стрелка)',
        'ticket'   => 'Билет',
        'info'     => 'Информация',
        'passport' => 'Паспорт',
        'luggage'  => 'Багаж',
        'bag'      => 'Сумка',
        'paw'      => 'Животные',
        'child'    => 'Ребёнок',
        'climate'  => 'Кондиционер',
        'wifi'     => 'Wi-Fi',
        'seat'     => 'Кресло',
        'window'   => 'Окно',
        'pin'      => 'Посадка',
        'phone'    => 'Звонок',
        'message'  => 'Сообщение',
    ];
}

add_action('wp_body_open', function() {
    echo '<svg xmlns="http://www.w3.org/2000/svg" style="position:absolute;width:0;height:0;overflow:hidden" aria-hidden="true" focusable="false">';
    foreach (autoline_icon_paths() as $name => $paths) {
        printf('<symbol id="i-%s" viewBox="0 0 24 24">%s</symbol>', esc_attr($name), $paths);
    }
    echo '</svg>';
});

function autoline_icon($name, $class = '', $size = 24, $label = '') {
    $aria = $label !== ''
        ? sprintf('role="img" aria-label="%s"', esc_attr($label))
        : 'aria-hidden="true" focusable="false"';

    return sprintf(
        '<svg class="icon%s" width="%d" height="%d" %s><use href="#i-%s"></use></svg>',
        $class ? ' ' . esc_attr($class) : '',
        (int) $size,
        (int) $size,
        $aria,
        esc_attr($name)
    );
}

function autoline_logo_mark($size = 40, $variant = 'dark') {
    $is_yellow = $variant === 'yellow';
    $bg     = $is_yellow ? '#FFC21A' : '#13161C';
    $road   = $is_yellow ? '#13161C' : '#FFFFFF';
    $stripe = $is_yellow ? '#13161C' : '#FFC21A';
    $small  = $size < 32;

    $svg  = sprintf('<svg class="logo-mark" width="%1$d" height="%1$d" viewBox="0 0 40 40" aria-hidden="true" focusable="false">', (int) $size);
    $svg .= sprintf('<rect width="40" height="40" rx="10" fill="%s"/>', $bg);
    $svg .= sprintf('<path d="M9 31 L19 9 L21 9 L31 31" fill="none" stroke="%s" stroke-width="%s" stroke-linejoin="round"/>', $road, $small ? '3.6' : '3.2');
    if (!$small) {
        $svg .= sprintf('<path d="M20 15v3M20 22v3M20 29v2" stroke="%s" stroke-width="2.4" stroke-linecap="round"/>', $stripe);
    }
    $svg .= '</svg>';

    return $svg;
}
