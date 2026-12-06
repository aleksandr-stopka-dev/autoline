<?php
defined('ABSPATH') || exit;

const AUTOLINE_CAPTCHA_VALIDATE = 'https://smartcaptcha.yandexcloud.net/validate';
const AUTOLINE_ANTISPAM_MIN_MS  = 2000;
const AUTOLINE_ANTISPAM_FAIL    = 'Не удалось отправить. Позвоните нам или напишите в мессенджер.';

function autoline_captcha_keys() {
    return [
        'client' => trim((string) autoline_option('captcha_client_key')),
        'server' => trim((string) autoline_option('captcha_server_key')),
    ];
}

function autoline_captcha_enabled() {
    $keys = autoline_captcha_keys();

    return $keys['client'] !== '' && $keys['server'] !== '';
}

function autoline_antispam_fields() {
    echo '<div class="visually-hidden" aria-hidden="true"><label>Сайт <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>';
    echo '<input type="hidden" name="al_t" value="">';

    if (!autoline_captcha_enabled()) {
        return;
    }

    printf('<div data-captcha data-sitekey="%s"></div>', esc_attr(autoline_captcha_keys()['client']));
}

function autoline_captcha_verify($token) {
    $response = wp_remote_post(AUTOLINE_CAPTCHA_VALIDATE, [
        'timeout' => 5,
        'body'    => [
            'secret' => autoline_captcha_keys()['server'],
            'token'  => $token,
            'ip'     => $_SERVER['REMOTE_ADDR'] ?? '',
        ],
    ]);

    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) >= 500) {
        return true;
    }

    $data = json_decode(wp_remote_retrieve_body($response), true);

    return is_array($data) && ($data['status'] ?? '') === 'ok';
}

function autoline_antispam_check(array $texts = []) {
    if (!empty($_POST['website'])) {
        return AUTOLINE_ANTISPAM_FAIL;
    }

    $elapsed = (int) ($_POST['al_t'] ?? 0);
    if ($elapsed < AUTOLINE_ANTISPAM_MIN_MS || $elapsed > 7 * DAY_IN_SECONDS * 1000) {
        return AUTOLINE_ANTISPAM_FAIL;
    }

    foreach ($texts as $text) {
        if (preg_match('~https?:|www\.|t\.me/|\b[a-z0-9-]+\.(?:ru|com|net|org|info|xyz|top|click|site|online|shop|store|biz|su)\b~iu', $text)) {
            return 'Ссылки в сообщении не принимаются. Опишите словами.';
        }
    }

    if (autoline_captcha_enabled()) {
        $token = sanitize_text_field(wp_unslash($_POST['smart-token'] ?? ''));
        if ($token === '' || !autoline_captcha_verify($token)) {
            return 'Не удалось пройти проверку. Позвоните нам или напишите в мессенджер.';
        }
    }

    return '';
}
