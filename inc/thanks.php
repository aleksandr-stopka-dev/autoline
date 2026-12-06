<?php
defined('ABSPATH') || exit;

const AUTOLINE_THANKS_SLUG   = 'spasibo';
const AUTOLINE_CONSENT_SLUG  = 'soglasie-na-obrabotku-personalnyh-dannyh';
const AUTOLINE_THANKS_COOKIE = 'al_thanks';

function autoline_page_url($slug) {
    $page = get_page_by_path($slug);

    return $page && $page->post_status === 'publish' ? get_permalink($page) : '';
}

function autoline_thanks_url() {
    return autoline_page_url(AUTOLINE_THANKS_SLUG) ?: home_url('/');
}

function autoline_consent_url() {
    return autoline_page_url(AUTOLINE_CONSENT_SLUG) ?: get_privacy_policy_url();
}

function autoline_is_thanks() {
    return is_page(AUTOLINE_THANKS_SLUG);
}

function autoline_consent_field() {
    $url    = autoline_consent_url();
    $policy = get_privacy_policy_url();
    ?>
    <label class="consent" data-consent>
        <input class="consent__input" type="checkbox" name="consent" value="1" required>
        <span class="consent__box" aria-hidden="true"><?php echo autoline_icon('check', '', 14); ?></span>
        <span class="consent__text">Даю согласие на <?php if ( $url ) : ?><a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener">обработку персональных данных</a><?php else : ?>обработку персональных данных<?php endif; ?> и принимаю условия <?php if ( $policy ) : ?><a href="<?php echo esc_url( $policy ); ?>" target="_blank" rel="noopener">политики конфиденциальности</a><?php else : ?>политики конфиденциальности<?php endif; ?></span>
        <span class="consent__error" hidden>Отметьте согласие, чтобы отправить заявку</span>
    </label>
    <?php
}

function autoline_consent_given() {
    return !empty($_POST['consent']);
}

function autoline_thanks_sign($id) {
    return $id . '.' . substr(hash_hmac('sha256', (string) $id, wp_salt('auth')), 0, 20);
}

function autoline_thanks_remember($booking_id) {
    setcookie(AUTOLINE_THANKS_COOKIE, autoline_thanks_sign((int) $booking_id), [
        'expires'  => time() + HOUR_IN_SECONDS,
        'path'     => COOKIEPATH ?: '/',
        'secure'   => is_ssl(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function autoline_thanks_booking() {
    static $booking = false;
    if ($booking !== false) return $booking;

    $booking = null;
    $raw     = sanitize_text_field(wp_unslash($_COOKIE[AUTOLINE_THANKS_COOKIE] ?? ''));
    $id      = (int) strtok($raw, '.');
    if (!$id || !hash_equals(autoline_thanks_sign($id), $raw) || get_post_type($id) !== 'booking') return $booking;

    $route_id = (int) get_post_meta($id, '_route_id', true);
    $route    = $route_id ? autoline_route_full($route_id) : null;

    $booking = [
        'id'    => $id,
        'sent'  => (string) get_post_time('G:i', false, $id),
        'route' => $route,
        'title' => (string) get_post_meta($id, '_route_title', true),
        'date'  => (string) get_post_meta($id, '_trip_date', true),
        'pax'   => (int) get_post_meta($id, '_pax', true),
        'name'  => (string) get_post_meta($id, '_name', true),
        'phone' => (string) get_post_meta($id, '_phone', true),
    ];

    return $booking;
}

add_action('template_redirect', function() {
    if (!autoline_is_thanks()) return;

    nocache_headers();
    if (!autoline_thanks_booking()) {
        wp_safe_redirect(home_url('/'), 302, 'Autoline');
        exit;
    }

    setcookie(AUTOLINE_THANKS_COOKIE, '', [ 'expires' => time() - HOUR_IN_SECONDS, 'path' => COOKIEPATH ?: '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ]);
}, 1);
