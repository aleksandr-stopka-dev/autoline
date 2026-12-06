<?php
defined('ABSPATH') || exit;

const AUTOLINE_REVIEW_EMAIL = 'info@autoline-kursk.ru';

function autoline_review_recipient() {
    return autoline_option('booking_email') ?: autoline_option('email') ?: AUTOLINE_REVIEW_EMAIL;
}

add_action('admin_post_nopriv_autoline_review', 'autoline_handle_review');
add_action('admin_post_autoline_review', 'autoline_handle_review');

function autoline_handle_review() {
    $is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'fetch';
    $back    = wp_get_referer() ?: home_url('/');

    $done = function($ok, $message, $field = '') use ($is_ajax, $back) {
        if ($is_ajax) {
            $ok ? wp_send_json_success([ 'message' => $message ]) : wp_send_json_error([ 'message' => $message, 'field' => $field ], 400);
        }
        wp_safe_redirect(add_query_arg('review', $ok ? 'ok' : 'error', $back) . '#reviews');
        exit;
    };

    if (!isset($_POST['_al_review_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_al_review_nonce'])), 'autoline_review')) {
        $done(false, 'Страница устарела. Обновите её и отправьте отзыв ещё раз.');
    }

    $ip_key = 'al_review_' . md5($_SERVER['REMOTE_ADDR'] ?? '');
    $count  = (int) get_transient($ip_key);
    if ($count >= 3) {
        $done(false, 'Слишком много отзывов подряд. Попробуйте позже.');
    }

    $name  = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
    $route = sanitize_text_field(wp_unslash($_POST['route_text'] ?? ''));
    $text  = sanitize_textarea_field(wp_unslash($_POST['text'] ?? ''));

    $blocked = autoline_antispam_check([ $name, $route, $text ]);
    if ($blocked !== '') {
        $done(false, $blocked);
    }

    if ($name === '') $done(false, 'Напишите, как вас зовут', 'name');
    if (!autoline_consent_given()) $done(false, 'Отметьте согласие на обработку персональных данных', 'consent');
    if (mb_strlen($text) < 10) $done(false, 'Напишите отзыв — хотя бы пару слов', 'text');

    $sent = wp_mail(
        autoline_review_recipient(),
        'Отзыв с сайта: ' . $name,
        implode("\n", [
            'Имя: ' . $name,
            'Направление: ' . ($route ?: '—'),
            '',
            $text,
            '',
            'Страница: ' . $back,
        ])
    );

    if (!$sent) {
        $done(false, 'Не удалось отправить отзыв. Напишите нам в мессенджер.');
    }

    set_transient($ip_key, $count + 1, 10 * MINUTE_IN_SECONDS);
    $done(true, 'Спасибо! Отзыв отправлен.');
}

function autoline_reviews() {
    return [
        [ 'name' => 'Николай П.', 'route' => 'Донецк → Курск', 'text' => 'Регулярно езжу Донецк — Курск. Чёткое расписание, водители знают маршрут, КПП проходят быстро.' ],
        [ 'name' => 'Виктория Р.', 'route' => 'Луганск → Курск', 'text' => 'Забронировала через сайт — всё просто. Приехали вовремя, в салоне чисто, водитель профессионал.' ],
        [ 'name' => 'Андрей К.', 'route' => 'Луганск → Россошь', 'text' => 'Ездил в Россошь. Мягкий ход, вежливый водитель, КПП прошли спокойно.' ],
        [ 'name' => 'Елена С.', 'route' => 'Курск → Луганск', 'text' => 'Диспетчер перезвонил сразу после заявки, назвал место посадки и время. Ехали с большой сумкой — багаж взяли без проблем.' ],
        [ 'name' => 'Сергей М.', 'route' => 'Белгород → Донецк', 'text' => 'Ездим к родным несколько раз в год. Автобус комфортный, кондиционер работает, остановки по пути вовремя.' ],
        [ 'name' => 'Ирина Т.', 'route' => 'Курск → Донецк', 'text' => 'Ехала с ребёнком, на детское кресло договорились заранее. Водитель аккуратный, поездка прошла спокойно.' ],
        [ 'name' => 'Алексей В.', 'route' => 'Горловка → Курск', 'text' => 'Удобно, что садишься в своём городе и едешь без пересадок. Цена на сайте совпала с той, что назвали по телефону.' ],
        [ 'name' => 'Марина Д.', 'route' => 'Луганск → Белгород', 'text' => 'Бронировала в мессенджере, ответили за несколько минут. Приехали по расписанию, водитель помог с чемоданами.' ],
        [ 'name' => 'Владимир Л.', 'route' => 'Алчевск → Курск', 'text' => 'Пользуюсь не первый год. На КПП всё чётко: водитель заранее напоминает, какие документы приготовить.' ],
    ];
}
