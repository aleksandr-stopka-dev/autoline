<?php
defined('ABSPATH') || exit;

function autoline_assurances() {
    return array_values( array_filter( autoline_option('assurances') ?: [], fn($i) => trim($i['title'] ?? '') !== '' ) );
}

function autoline_booking_badge() {
    return [ 'title' => trim( (string) autoline_option('booking_badge') ), 'text' => trim( (string) autoline_option('booking_badge_text') ) ];
}

function autoline_booking_corp_field() {
    static $n = 0;
    $id = 'corp-pop-' . ++$n;
    ?>
    <div class="booking__corp" data-corp>
        <input type="hidden" name="corp" value="" data-corp-flag>
        <input type="hidden" name="company" value="" data-corp-company>
        <button class="booking__corp-toggle" type="button" aria-haspopup="dialog" aria-controls="<?php echo esc_attr($id); ?>" data-corp-open><?php echo autoline_icon('building', 'booking__corp-icon', 16); ?><span class="booking__corp-label" data-corp-label>Оплата от организации — по счёту</span></button>
        <button class="booking__corp-reset" type="button" aria-label="Убрать оплату от организации" data-corp-reset hidden><?php echo autoline_icon('close', '', 14); ?></button>
        <dialog class="review-dialog corp-pop" id="<?php echo esc_attr($id); ?>" aria-labelledby="<?php echo esc_attr($id); ?>-title" data-corp-dialog>
            <div class="review-form">
                <div class="review-form__head">
                    <p class="review-form__title" id="<?php echo esc_attr($id); ?>-title">Оплата от организации</p>
                    <button class="review-form__close" type="button" aria-label="Закрыть" data-corp-close><?php echo autoline_icon('close', '', 20); ?></button>
                </div>
                <label class="field" data-corp-field>Организация или ИНН
                    <input class="field__input" type="text" placeholder="ООО «Название» или ИНН" maxlength="120" autocomplete="organization" required aria-describedby="<?php echo esc_attr($id); ?>-error" data-corp-input>
                    <span class="field__error" id="<?php echo esc_attr($id); ?>-error" hidden></span>
                </label>
                <p class="corp-pop__text">Выставим счёт для оплаты по безналу.<br>Диспетчер уточнит реквизиты и нужные документы.</p>
                <button class="btn btn--primary" type="button" data-corp-save>Готово</button>
            </div>
        </dialog>
    </div>
    <?php
}

function autoline_vehicle_notice() {
    return trim( (string) autoline_option('vehicle_notice') );
}

function autoline_fleet_url() {
    static $url = null;
    if ( $url === null ) {
        $page = get_page_by_path('avtopark');
        $url  = $page && $page->post_status === 'publish' ? get_permalink($page) : '';
    }
    return $url;
}

function autoline_vehicles() {
    static $list = null;
    if ( $list !== null ) return $list;

    $list = [];
    foreach ( (array) autoline_option('fleet_vehicles') as $row ) {
        $name = trim( $row['name'] ?? '' );
        if ( $name === '' ) continue;

        $slug = sanitize_title( $name );

        $photos = [];
        foreach ( (array) ( $row['photos'] ?? [] ) as $img ) {
            if ( !is_array($img) ) continue;
            $photos[] = [
                'src'   => $img['sizes']['large'] ?? $img['url'],
                'small' => $img['sizes']['medium_large'] ?? $img['url'],
                'w'     => $img['sizes']['large-width'] ?? $img['width'],
                'h'     => $img['sizes']['large-height'] ?? $img['height'],
                'alt'   => $img['alt'] ?: $name,
            ];
        }
        foreach ( $photos as $i => $p ) {
            if ( $p['alt'] === '' ) $photos[ $i ]['alt'] = $name . ( $i ? ': фото ' . ( $i + 1 ) : '' );
        }

        $list[ $slug ] = [
            'slug'   => $slug,
            'name'   => $name,
            'kind'   => trim( $row['kind'] ?? '' ),
            'seats'  => trim( $row['seats'] ?? '' ),
            'text'   => trim( $row['text'] ?? '' ),
            'photos' => $photos,
        ];
    }

    return $list;
}

function autoline_route_vehicles($route_id) {
    $all    = autoline_vehicles();
    $chosen = array_filter( (array) get_field('vehicles', $route_id) );
    return array_values( array_filter( array_map( fn($slug) => $all[ $slug ] ?? null, $chosen ) ) );
}

function autoline_vehicle_label($vehicles) {
    if ( !$vehicles ) return '';

    $label = implode( ' / ', array_column( $vehicles, 'name' ) );
    $seats = array_unique( array_filter( array_column( $vehicles, 'seats' ) ) );
    if ( count($seats) === 1 ) $label .= ' · ' . reset($seats) . ' ' . autoline_seats_word_plain( (int) reset($seats) );

    return $label;
}

function autoline_seats_word_plain($n) {
    if ( !$n ) return 'мест';
    $last = $n % 10;
    if ( $n % 100 >= 11 && $n % 100 <= 14 ) return 'мест';
    return $last === 1 ? 'место' : ( $last >= 2 && $last <= 4 ? 'места' : 'мест' );
}

function autoline_vehicle_routes($slug, $limit = 6) {
    $posts = get_posts([
        'post_type'      => 'route',
        'posts_per_page' => $limit,
        'orderby'        => [ 'menu_order' => 'ASC', 'title' => 'ASC' ],
        'no_found_rows'  => true,
        'meta_query'     => [[ 'key' => 'vehicles', 'value' => '"' . $slug . '"', 'compare' => 'LIKE' ]],
    ]);
    return array_values( array_filter( array_map( 'autoline_route', $posts ) ) );
}

add_filter('acf/load_field/key=field_al_r_vehicles', function($field) {
    $field['choices'] = [];
    foreach ( autoline_vehicles() as $slug => $vehicle ) {
        $field['choices'][ $slug ] = $vehicle['name'] . ( $vehicle['seats'] ? ', ' . $vehicle['seats'] . ' ' . autoline_seats_word_plain( (int) $vehicle['seats'] ) : '' );
    }
    return $field;
});
