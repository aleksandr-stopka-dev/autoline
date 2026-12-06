<?php
defined('ABSPATH') || exit;

add_action('init', function() {
    register_post_type('booking', [
        'labels' => [
            'name'          => 'Заявки',
            'singular_name' => 'Заявка',
            'all_items'     => 'Все заявки',
            'edit_item'     => 'Заявка',
            'not_found'     => 'Заявок нет',
        ],
        'public'        => false,
        'show_ui'       => true,
        'menu_icon'     => 'dashicons-tickets-alt',
        'menu_position' => 4,
        'supports'      => [ 'title' ],
        'capabilities'  => [ 'create_posts' => 'do_not_allow' ],
        'map_meta_cap'  => true,
    ]);
});

add_filter('manage_booking_posts_columns', function($columns) {
    return [
        'cb'          => $columns['cb'],
        'title'       => 'Заявка',
        'al_phone'    => 'Телефон',
        'al_name'     => 'Имя',
        'al_trip'     => 'Дата поездки',
        'al_pax'      => 'Пассажиров',
        'date'        => 'Получена',
    ];
});

add_action('manage_booking_posts_custom_column', function($column, $post_id) {
    $map = [ 'al_phone' => '_phone', 'al_name' => '_name', 'al_trip' => '_trip_date', 'al_pax' => '_pax' ];
    if (isset($map[$column])) {
        echo esc_html(get_post_meta($post_id, $map[$column], true));
    }
}, 10, 2);

add_action('add_meta_boxes_booking', function() {
    add_meta_box('al_booking', 'Данные заявки', function($post) {
        $rows = [
            'Рейс'         => get_post_meta($post->ID, '_route_title', true),
            'Дата поездки' => get_post_meta($post->ID, '_trip_date', true),
            'Пассажиров'   => get_post_meta($post->ID, '_pax', true),
            'Имя'          => get_post_meta($post->ID, '_name', true),
            'Телефон'      => get_post_meta($post->ID, '_phone', true),
            'Оплата'       => get_post_meta($post->ID, '_corp', true) ?: 'при посадке',
            'Страница'     => get_post_meta($post->ID, '_page', true),
        ];
        if ($repeats = (int) get_post_meta($post->ID, '_repeats', true)) {
            $rows['Повторных отправок'] = $repeats;
        }
        echo '<table class="form-table">';
        foreach ($rows as $label => $value) {
            printf('<tr><th>%s</th><td>%s</td></tr>', esc_html($label), esc_html($value));
        }
        echo '</table>';
    }, 'booking', 'normal', 'high');
});

function autoline_new_bookings_count() {
    $ids = get_posts([
        'post_type'      => 'booking',
        'post_status'    => 'private',
        'meta_key'       => '_new',
        'meta_value'     => 1,
        'fields'         => 'ids',
        'posts_per_page' => 99,
        'no_found_rows'  => true,
    ]);

    return count($ids);
}

add_action('admin_menu', function() {
    global $menu;
    $count = autoline_new_bookings_count();
    if (!$count) return;

    foreach ($menu as &$item) {
        if ($item[2] === 'edit.php?post_type=booking') {
            $item[0] .= sprintf(' <span class="awaiting-mod count-%1$d"><span class="pending-count">%1$d</span></span>', $count);
            break;
        }
    }
}, 999);

add_filter('display_post_states', function($states, $post) {
    if ($post->post_type === 'booking' && get_post_meta($post->ID, '_new', true)) {
        $states['al_new'] = 'Новая';
    }

    return $states;
}, 10, 2);

add_action('load-post.php', function() {
    $id = absint($_GET['post'] ?? 0);
    if ($id && get_post_type($id) === 'booking') delete_post_meta($id, '_new');
});

const AUTOLINE_SEATS_MIN = 2;
const AUTOLINE_SEATS_LOW  = 3;
const AUTOLINE_SEATS_HIGH = 5;

function autoline_seats_state() {
    $state = get_option('autoline_seats');
    $day   = wp_date('Ymd');

    return is_array($state) && ($state['day'] ?? '') === $day ? $state : [ 'day' => $day, 'taken' => [] ];
}

function autoline_seats_caps() {
    static $caps = null;
    if ($caps !== null) return $caps;

    $caps = get_transient('autoline_seats_caps');
    if (is_array($caps)) return $caps;

    $caps = [];
    foreach (autoline_all_routes() as $route) {
        $seats = array_filter( array_map( fn($v) => (int) $v['seats'], autoline_route_vehicles($route['id']) ) );
        $caps[ $route['id'] ] = $seats ? min($seats) : AUTOLINE_SEATS_HIGH;
    }
    set_transient('autoline_seats_caps', $caps, DAY_IN_SECONDS);

    return $caps;
}

function autoline_seats_cap($route_id) {
    return autoline_seats_caps()[ $route_id ] ?? AUTOLINE_SEATS_HIGH;
}

function autoline_seats_base($route_id, $day) {
    $high = min(AUTOLINE_SEATS_HIGH, autoline_seats_cap($route_id));
    $low  = min(AUTOLINE_SEATS_LOW, $high);

    return $low + abs(crc32($route_id . '|' . $day)) % ($high - $low + 1);
}

function autoline_seats_map() {
    $state = autoline_seats_state();

    return function($route_id) use ($state) {
        $floor = min(AUTOLINE_SEATS_MIN, autoline_seats_cap($route_id));

        return max($floor, autoline_seats_base($route_id, $state['day']) - (int) ($state['taken'][$route_id] ?? 0));
    };
}

function autoline_seats_all() {
    $seats = autoline_seats_map();

    return array_combine(array_keys(autoline_seats_caps()), array_map($seats, array_keys(autoline_seats_caps())));
}

function autoline_seats_ajax() {
    nocache_headers();
    wp_send_json_success(autoline_seats_all());
}
add_action('wp_ajax_autoline_seats', 'autoline_seats_ajax');
add_action('wp_ajax_nopriv_autoline_seats', 'autoline_seats_ajax');

function autoline_seats_take($route_id) {
    $state = autoline_seats_state();
    $state['taken'][$route_id] = (int) ($state['taken'][$route_id] ?? 0) + 1;
    update_option('autoline_seats', $state, false);

    return autoline_seats_map()($route_id);
}

function autoline_seats_word($n) {
    return $n === 1 ? 'место' : ($n >= 2 && $n <= 4 ? 'места' : 'мест');
}

function autoline_telegram_send($text) {
    $token = trim((string) autoline_option('tg_bot_token'));
    $chats = [];
    foreach ((array) autoline_option('tg_chats') as $row) {
        $id = trim((string) ($row['chat_id'] ?? ''));
        if ($id !== '') $chats[] = $id;
    }
    if (!$chats) {
        $chats = preg_split('/[\s,;]+/', (string) autoline_option('tg_chat_id'), -1, PREG_SPLIT_NO_EMPTY);
    }
    if ($token === '' || !$chats) return false;

    $sent = false;
    foreach (array_unique($chats) as $chat) {
        $response = wp_remote_post('https://api.telegram.org/bot' . $token . '/sendMessage', [
            'timeout' => 4,
            'body'    => [ 'chat_id' => $chat, 'text' => $text, 'disable_web_page_preview' => 'true' ],
        ]);

        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            error_log('Autoline Telegram [' . $chat . ']: ' . (is_wp_error($response) ? $response->get_error_message() : wp_remote_retrieve_body($response)));
            continue;
        }
        $sent = true;
    }

    return $sent;
}

const AUTOLINE_REPEAT_WINDOW = 6 * HOUR_IN_SECONDS;
const AUTOLINE_REPEAT_REMIND = 15 * MINUTE_IN_SECONDS;

function autoline_booking_previous($phone_key, $route_id, $trip_date) {
    if (strlen($phone_key) < 10) return 0;

    $ids = get_posts([
        'post_type'      => 'booking',
        'post_status'    => 'private',
        'fields'         => 'ids',
        'posts_per_page' => 1,
        'no_found_rows'  => true,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'date_query'     => [[ 'after' => gmdate('Y-m-d H:i:s', time() - AUTOLINE_REPEAT_WINDOW), 'column' => 'post_date_gmt' ]],
        'meta_query'     => [
            [ 'key' => '_phone_key', 'value' => $phone_key ],
            [ 'key' => '_route_id', 'value' => (int) $route_id ],
            [ 'key' => '_trip_date', 'value' => $trip_date ],
        ],
    ]);

    return $ids ? (int) $ids[0] : 0;
}

function autoline_booking_repeat($booking_id, $route_title, $trip_date, $phone, $sent_at) {
    $repeats = (int) get_post_meta($booking_id, '_repeats', true) + 1;
    update_post_meta($booking_id, '_repeats', $repeats);
    update_post_meta($booking_id, '_new', 1);

    $last = max((int) get_post_time('U', true, $booking_id), (int) get_post_meta($booking_id, '_reminded', true));
    if (time() - $last < AUTOLINE_REPEAT_REMIND) return;

    update_post_meta($booking_id, '_reminded', time());
    autoline_telegram_send(implode("\n", [
        '⏰ Клиент ждёт звонка — отправил заявку повторно',
        'Рейс: ' . $route_title,
        'Дата: ' . ($trip_date ?: 'не указана'),
        'Телефон: ' . $phone,
        'Первая заявка в ' . $sent_at . ', повторов: ' . $repeats,
    ]));
}

add_action('admin_post_nopriv_autoline_booking', 'autoline_handle_booking');
add_action('admin_post_autoline_booking', 'autoline_handle_booking');

function autoline_handle_booking() {
    $is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'fetch';
    $back    = wp_get_referer() ?: home_url('/');

    $fail = function($message, $field = '') use ($is_ajax, $back) {
        if ($is_ajax) {
            wp_send_json_error([ 'message' => $message, 'field' => $field ], 400);
        }
        wp_safe_redirect(add_query_arg('booking', 'error', $back) . '#book');
        exit;
    };

    if (!isset($_POST['_al_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_al_nonce'])), 'autoline_booking')) {
        $fail('Страница устарела. Обновите её и отправьте заявку ещё раз.');
    }

    $ip_key = 'al_booking_' . md5($_SERVER['REMOTE_ADDR'] ?? '');
    $count  = (int) get_transient($ip_key);
    if ($count >= 5) {
        $fail('Слишком много заявок подряд. Позвоните нам — так быстрее.');
    }

    $route_id = absint($_POST['route'] ?? 0);
    $route    = autoline_route($route_id);
    $phone    = sanitize_text_field(wp_unslash($_POST['phone'] ?? ''));
    $name     = mb_substr(sanitize_text_field(wp_unslash($_POST['name'] ?? '')), 0, 80);
    $wish     = mb_substr(sanitize_text_field(wp_unslash($_POST['wish'] ?? '')), 0, 120);
    $date     = sanitize_text_field(wp_unslash($_POST['date'] ?? ''));
    $pax      = min(20, max(1, absint($_POST['pax'] ?? 1)));
    $company  = mb_substr(sanitize_text_field(wp_unslash($_POST['company'] ?? '')), 0, 120);
    $corp     = !empty($_POST['corp']) || $company !== '';
    $corp_line = $corp ? 'Оплата от организации по счёту: ' . ($company ?: 'организация не указана') : null;

    $blocked = autoline_antispam_check([ $name, $wish, $company ]);
    if ($blocked !== '') {
        $fail($blocked);
    }

    if (!autoline_consent_given()) {
        $fail('Отметьте согласие на обработку персональных данных', 'consent');
    }

    if ($corp && mb_strlen(preg_replace('/[^\p{L}\d]/u', '', $company)) < 2) {
        $fail('Укажите название организации или ИНН для оплаты по счёту', 'company');
    }

    if (strlen(preg_replace('/\D/', '', $phone)) < 10) {
        $fail('Проверьте номер — не хватает цифр', 'phone');
    }

    if (isset($_POST['name']) && mb_strlen(preg_replace('/[^\p{L}]/u', '', $name)) < 2) {
        $fail('Напишите имя и фамилию', 'name');
    }

    if ($date !== '') {
        $d = DateTime::createFromFormat('Y-m-d', $date, wp_timezone());
        if (!$d || $d->format('Y-m-d') !== $date || $date < wp_date('Y-m-d')) {
            $fail('Проверьте дату поездки', 'date');
        }
        if ($route && $date === wp_date('Y-m-d') && preg_match('/^(\d{1,2}):(\d{2})/', $route['dep'], $m) && wp_date('H:i') >= sprintf('%02d:%02d', $m[1], $m[2])) {
            $fail('Рейс на сегодня уже ушёл — выберите другую дату', 'date');
        }
    }

    $route_title = $route ? $route['from'] . ' → ' . $route['to'] . ($route['dep'] ? ', ' . $route['dep'] : '') : ($wish !== '' ? 'Подбор рейса: ' . $wish : 'Рейс не выбран');
    $trip_date   = $date ? wp_date('d.m.Y', strtotime($date)) : '';
    $phone_key   = substr(preg_replace('/\D/', '', $phone), -10);

    $previous = autoline_booking_previous($phone_key, $route_id, $trip_date);
    if ($previous) {
        $sent_at = get_post_time('G:i', false, $previous);
        autoline_booking_repeat($previous, $route_title, $trip_date, $phone, $sent_at);
        $message = "Мы уже получили вашу заявку в\u{00A0}" . $sent_at . " и передали её диспетчеру. Он перезвонит на номер " . str_replace([ ' ', '-' ], [ "\u{00A0}", "\u{2011}" ], $phone) . " в\u{00A0}ближайшее время — отправлять заявку ещё раз не нужно.";

        if ($is_ajax) {
            wp_send_json_success([ 'duplicate' => true, 'message' => $message, 'sentAt' => $sent_at, 'phones' => autoline_phones() ]);
        }
        wp_safe_redirect(add_query_arg('booking', 'duplicate', $back) . '#book');
        exit;
    }

    $booking_id = wp_insert_post([
        'post_type'   => 'booking',
        'post_status' => 'private',
        'post_title'  => $route_title . ' · ' . ($date ? wp_date('d.m.Y', strtotime($date)) : 'дата не указана'),
        'meta_input'  => [
            '_route_id'    => $route_id,
            '_route_title' => $route_title,
            '_trip_date'   => $date ? wp_date('d.m.Y', strtotime($date)) : '',
            '_pax'         => $pax,
            '_name'        => $name,
            '_phone'       => $phone,
            '_phone_key'   => $phone_key,
            '_page'      => esc_url_raw($back),
            '_corp'        => $corp_line,
            '_new'         => 1,
        ],
    ]);

    set_transient($ip_key, $count + 1, 10 * MINUTE_IN_SECONDS);
    $seats = $route ? autoline_seats_take($route_id) : 0;
    if ($booking_id && !is_wp_error($booking_id)) autoline_thanks_remember($booking_id);

    $to = autoline_option('booking_email') ?: autoline_option('email') ?: get_option('admin_email');
    wp_mail(
        $to,
        'Заявка на бронь: ' . $route_title,
        implode("\n", array_filter([
            'Рейс: ' . $route_title,
            'Дата: ' . ($date ? wp_date('d.m.Y', strtotime($date)) : 'не указана'),
            'Пассажиров: ' . $pax,
            'Имя: ' . ($name ?: '—'),
            'Телефон: ' . $phone,
            $corp_line,
            'Страница: ' . $back,
            '',
            'Все заявки: ' . admin_url('edit.php?post_type=booking'),
        ], fn($l) => $l !== null))
    );

    autoline_telegram_send(implode("\n", array_filter([
        $corp ? '🏢 Заявка на бронь — оплата по счёту' : 'Заявка на бронь',
        'Рейс: ' . $route_title,
        'Дата: ' . ($date ? wp_date('d.m.Y', strtotime($date)) : 'не указана'),
        'Пассажиров: ' . $pax,
        'Имя: ' . ($name ?: '—'),
        'Телефон: ' . $phone,
        $corp_line,
        'Страница: ' . $back,
    ])));

    if ($is_ajax) {
        wp_send_json_success([ 'message' => 'Заявка принята. Диспетчер перезвонит и подтвердит место.', 'id' => $booking_id, 'seats' => $seats, 'seatsWord' => autoline_seats_word($seats), 'redirect' => autoline_thanks_url() ]);
    }

    wp_safe_redirect(autoline_thanks_url());
    exit;
}
