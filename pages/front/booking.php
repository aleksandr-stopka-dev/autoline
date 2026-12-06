<?php
defined('ABSPATH') || exit;

$fixed  = $args['route'] ?? null;
$routes = $fixed ? [ $fixed ] : autoline_all_routes();
$visitor = $fixed ? null : autoline_visitor();
$cur     = $fixed ?: ( $visitor['route'] ?? $routes[0] ?? null );
$title  = $fixed ? 'Билет ' . $fixed['from'] . ' → ' . $fixed['to'] : autoline_home_text('booking_title');
$hint   = autoline_home_text('booking_hint');
$state  = isset($_GET['booking']) ? sanitize_key($_GET['booking']) : '';

$route_keys = [ 'id', 'url', 'from', 'to', 'dep', 'arr', 'dur', 'price', 'fromStreet', 'toStreet', 'daysList', 'vehicle' ];
$seats_for  = autoline_seats_map();
$vehicle_name = fn($label) => preg_replace( '/\s·\s\d+\s\S+$/u', '', (string) $label );
$route_data = fn($route) => [ 'vehicle' => $vehicle_name( $route['vehicle'] ?? '' ) ] + array_intersect_key( $route, array_flip($route_keys) ) + [ 'seats' => $seats_for( $route['id'] ), 'cap' => autoline_seats_cap( $route['id'] ) ];
$route_json = fn($route) => wp_json_encode( $route_data($route) );

$from_cities = array_values(array_unique(array_column($routes, 'from')));
sort($from_cities);
$to_cities = $cur ? array_values(array_unique(array_column(array_filter($routes, fn($r) => $r['from'] === $cur['from']), 'to'))) : [];
sort($to_cities);
$has_reverse = $cur && array_filter($routes, fn($r) => $r['from'] === $cur['to'] && $r['to'] === $cur['from']);

$wd_short = [ 1 => 'Пн', 2 => 'Вт', 3 => 'Ср', 4 => 'Чт', 5 => 'Пт', 6 => 'Сб', 7 => 'Вс' ];
$months   = [ 1 => 'янв', 'фев', 'мар', 'апр', 'мая', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек' ];
$today    = new DateTimeImmutable( 'today', wp_timezone() );
$day_label = fn( $d ) => $wd_short[ (int) $d->format('N') ] . ', ' . $d->format('j') . ' ' . $months[ (int) $d->format('n') ];

$default_day = $today->modify('+1 day');
if ( !$fixed && !empty($cur['daysList']) ) {
	for ( $i = 1; $i <= 7 && !in_array( $default_day->format('N'), $cur['daysList'], true ); $i++ ) $default_day = $default_day->modify('+1 day');
}

$month_names = [ 1 => 'Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь', 'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь' ];
$dates = [];
if ( $fixed ) {
	$runs     = $fixed['daysList'] ?? [];
	$last     = $today->modify('+3 months');
	for ( $i = 0, $d = $today; $d <= $last; $i++, $d = $today->modify("+$i day") ) {
		$wd = (int) $d->format('N');
		$dates[] = [
			'value' => $d->format('Y-m-d'),
			'wd'    => $wd_short[ $wd ],
			'num'   => $d->format('j'),
			'label' => $day_label( $d ),
			'month' => $month_names[ (int) $d->format('n') ] . ' ' . $d->format('Y'),
			'on'    => !$runs || in_array( (string) $wd, $runs, true ),
		];
	}
	if ( $fixed['dep'] && preg_match( '/^(\d{1,2}):(\d{2})/', $fixed['dep'], $m ) ) {
		$departed = wp_date('H:i') >= sprintf( '%02d:%02d', $m[1], $m[2] );
		if ( $departed && $dates ) $dates[0]['on'] = false;
	}
	$first_on = array_search( true, array_column($dates, 'on'), true );
	$want = isset($_GET['date']) ? sanitize_text_field(wp_unslash($_GET['date'])) : '';
	if ( preg_match('/^\d{4}-\d{2}-\d{2}$/', $want) ) {
		foreach ( $dates as $i => $date ) {
			if ( $date['value'] >= $want && $date['on'] ) { $first_on = $i; break; }
		}
	}
}

$button_text = function( $route, $date_label = '', $short = false ) {
	$parts = array_filter([ $date_label, $route['priceText'] ?? '' ]);
	$meta  = $parts ? ( $short ? '' : ( $date_label ? 'на ' : 'за ' ) ) . implode( ' · ', $parts ) : '';
	return 'Забронировать' . ( $meta ? ' <span class="nowrap">' . esc_html( $meta ) . '</span>' : '' );
};
?>
<form class="booking<?php echo $fixed ? ' booking--route' : ''; ?>" id="book" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>" method="post" novalidate data-booking data-today="<?php echo esc_attr( wp_date('Y-m-d') ); ?>" data-seats-url="<?php echo esc_url( admin_url('admin-ajax.php?action=autoline_seats') ); ?>" data-thanks-url="<?php echo esc_url( autoline_thanks_url() ); ?>"<?php echo $visitor ? ' data-visitor="' . esc_attr( $visitor['source'] ?: 'default' ) . '"' : ''; ?>>
	<div class="booking__head">
		<?php $badge = autoline_booking_badge(); if ( $badge['title'] ) : ?>
			<span class="booking__badge"><span class="booking__badge-title"><?php echo esc_html( $badge['title'] ); ?></span><?php if ( $badge['text'] ) : ?><span class="booking__badge-text"><?php echo esc_html( $badge['text'] ); ?></span><?php endif; ?></span>
		<?php endif; ?>
		<?php if ( $title ) : ?><h2 class="booking__title"><?php echo esc_html( $title ); ?></h2><?php endif; ?>
	</div>

	<?php if ( $fixed ) : ?>
		<input type="hidden" name="route" value="<?php echo (int) $fixed['id']; ?>" data-route="<?php echo esc_attr( $route_json($fixed) ); ?>">

		<fieldset class="booking__dates" data-days>
			<legend class="visually-hidden">Дата поездки</legend>
			<div class="booking__dates-head">
				<span class="booking__legend" aria-hidden="true">Дата поездки</span>
				<span class="booking__seats" data-seats data-pending><span class="booking__seats-dot" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 16 16"><circle class="booking__seats-ring" cx="8" cy="8" r="4" fill="#C2331F" opacity="0.55"><animate attributeName="r" values="4;8" dur="1.8s" repeatCount="indefinite"/><animate attributeName="opacity" values="0.55;0" dur="1.8s" repeatCount="indefinite"/></circle><circle cx="8" cy="8" r="4" fill="#C2331F"/></svg></span>осталось <b data-seats-n><?php echo (int) $seats_for( $fixed['id'] ); ?></b> <span data-seats-word><?php echo esc_html( autoline_seats_word( $seats_for( $fixed['id'] ) ) ); ?></span></span>
				<span class="booking__dates-month" data-days-month aria-live="polite"><?php echo esc_html( $dates[0]['month'] ); ?></span>
			</div>
			<div class="booking__days-wrap" data-days-wrap>
				<button class="booking__dates-nav booking__dates-nav--prev" type="button" data-days-step="-1" aria-label="Предыдущие дни" disabled><?php echo autoline_icon('chevron-left', '', 20); ?></button>
				<button class="booking__dates-nav booking__dates-nav--next" type="button" data-days-step="1" aria-label="Следующие дни"><?php echo autoline_icon('chevron-right', '', 20); ?></button>
				<div class="booking__days" data-days-track>
				<?php foreach ( $dates as $i => $date ) : ?>
					<label class="booking__day<?php echo $date['on'] ? '' : ' is-off'; ?>" data-month="<?php echo esc_attr( $date['month'] ); ?>">
						<input class="visually-hidden" type="radio" name="date" value="<?php echo esc_attr( $date['value'] ); ?>" data-label="<?php echo esc_attr( $date['label'] ); ?>"
							<?php checked( $i, $first_on ); ?> <?php disabled( !$date['on'] ); ?>>
						<span class="booking__day-wd"><?php echo esc_html( $date['wd'] ); ?></span>
						<span class="booking__day-num"><?php echo esc_html( $date['num'] ); ?></span>
					</label>
				<?php endforeach; ?>
				</div>
			</div>
		</fieldset>

		<div class="booking__row booking__row--who">
			<label class="field" data-field="phone"><span class="visually-hidden">Телефон</span>
				<input class="field__input" type="tel" name="phone" autocomplete="tel" placeholder="+7 ___ ___-__-__" required>
				<span class="field__error" hidden></span>
			</label>
			<label class="field" data-field="name"><span class="visually-hidden">Имя и фамилия</span>
				<input class="field__input" type="text" name="name" autocomplete="name" placeholder="Имя и фамилия" maxlength="80" required>
				<span class="field__error" hidden></span>
			</label>
		</div>
	<?php else : ?>
		<?php if ( $cur ) : ?>
			<div class="booking__search">
				<label class="field">
					<span class="field__label">Откуда</span>
					<span class="field__select">
						<select class="field__input" data-book-from>
							<?php foreach ( $from_cities as $city ) : ?>
								<option value="<?php echo esc_attr( $city ); ?>" <?php selected( $city, $cur['from'] ); ?>><?php echo esc_html( $city ); ?></option>
							<?php endforeach; ?>
						</select>
						<?php echo autoline_icon('chevron-down', 'field__chevron', 20); ?>
					</span>
				</label>
				<button class="booking__swap" type="button" data-book-swap aria-label="Обратный рейс" <?php disabled( !$has_reverse ); ?>>
					<?php echo autoline_icon('swap', '', 20); ?>
				</button>
				<label class="field">
					<span class="field__label">Куда</span>
					<span class="field__select">
						<select class="field__input" data-book-to>
							<?php foreach ( $to_cities as $city ) : ?>
								<option value="<?php echo esc_attr( $city ); ?>" <?php selected( $city, $cur['to'] ); ?>><?php echo esc_html( $city ); ?></option>
							<?php endforeach; ?>
						</select>
						<?php echo autoline_icon('chevron-down', 'field__chevron', 20); ?>
					</span>
				</label>
			</div>
			<input type="hidden" name="route" value="<?php echo (int) $cur['id']; ?>" data-route="<?php echo esc_attr( $route_json($cur) ); ?>">
			<?php
			$routes_json = wp_json_encode( array_map( $route_data, $routes ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG );
			add_action( 'wp_footer', function() use ( $routes_json ) {
				echo '<script type="application/json" data-book-routes>' . $routes_json . '</script>' . "\n";
			}, 5 );
			?>

			<div class="booking__trip" aria-live="polite">
				<div class="booking__point">
					<span class="booking__time" data-trip="dep"><?php echo esc_html( $cur['dep'] ); ?></span>
					<span class="booking__city" data-trip="from"><?php echo esc_html( $cur['from'] ); ?></span>
					<span class="booking__addr" data-trip="fromStreet"><?php echo esc_html( $cur['fromStreet'] ); ?></span>
				</div>
				<div class="booking__line">
					<svg width="72" height="12" viewBox="0 0 72 12" aria-hidden="true"><circle cx="6" cy="6" r="4" fill="none" stroke="#13161C" stroke-width="2"/><path d="M12 6h48" stroke="#13161C" stroke-width="2" stroke-dasharray="4 4"/><circle cx="66" cy="6" r="4" fill="#13161C"/></svg>
					<span data-trip="dur"><?php echo esc_html( $cur['dur'] ); ?></span>
					<span class="booking__seats" data-seats data-pending><span class="booking__seats-dot" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 16 16"><circle class="booking__seats-ring" cx="8" cy="8" r="4" fill="#C2331F" opacity="0.55"><animate attributeName="r" values="4;8" dur="1.8s" repeatCount="indefinite"/><animate attributeName="opacity" values="0.55;0" dur="1.8s" repeatCount="indefinite"/></circle><circle cx="8" cy="8" r="4" fill="#C2331F"/></svg></span>осталось <b data-seats-n><?php echo (int) $seats_for( $cur['id'] ); ?></b> <span data-seats-word><?php echo esc_html( autoline_seats_word( $seats_for( $cur['id'] ) ) ); ?></span></span>
				</div>
				<div class="booking__point booking__point--end">
					<span class="booking__time" data-trip="arr"><?php echo esc_html( $cur['arr'] ); ?></span>
					<span class="booking__city" data-trip="to"><?php echo esc_html( $cur['to'] ); ?></span>
					<span class="booking__addr" data-trip="toStreet"><?php echo esc_html( $cur['toStreet'] ); ?></span>
				</div>
			</div>
			<div class="booking__aside">
				<a class="link booking__more" href="<?php echo esc_url( $cur['url'] ); ?>" data-trip-url>Подробнее<span class="booking__more-full"> о рейсе</span> →</a>
				<?php get_template_part('pages/parts/vehicle-line', null, [ 'label' => $vehicle_name( $cur['vehicle'] ), 'bind' => 'vehicle', 'id' => 'tip-booking', 'compact' => true ]); ?>
			</div>
		<?php endif; ?>

		<div class="booking__row booking__row--trip">
			<div class="field datepick" data-datepick>
				<span id="book-date-label">Дата поездки</span>
				<input type="hidden" name="date" value="<?php echo esc_attr( $default_day->format('Y-m-d') ); ?>" data-min="<?php echo esc_attr( $today->format('Y-m-d') ); ?>">
				<button class="field__input datepick__toggle" type="button" aria-haspopup="dialog" aria-expanded="false" aria-controls="book-date-pop" aria-labelledby="book-date-label book-date-value">
					<span id="book-date-value" data-datepick-value><?php echo esc_html( $day_label( $default_day ) ); ?></span>
					<?php echo autoline_icon('calendar', 'datepick__icon', 20); ?>
				</button>
				<div class="datepick__pop" id="book-date-pop" role="dialog" aria-label="Выбор даты поездки" hidden>
					<div class="datepick__head">
						<button class="datepick__nav" type="button" data-datepick-step="-1" aria-label="Предыдущий месяц"><?php echo autoline_icon('chevron-left', '', 20); ?></button>
						<span class="datepick__month" data-datepick-month aria-live="polite"></span>
						<button class="datepick__nav" type="button" data-datepick-step="1" aria-label="Следующий месяц"><?php echo autoline_icon('chevron-right', '', 20); ?></button>
					</div>
					<div class="datepick__week" aria-hidden="true">
						<?php foreach ( $wd_short as $wd ) : ?><span><?php echo esc_html( $wd ); ?></span><?php endforeach; ?>
					</div>
					<div class="datepick__grid" data-datepick-grid></div>
					<p class="datepick__legend" data-datepick-legend hidden>Зачёркнутые дни — рейса в этот день нет</p>
				</div>
			</div>
			<?php get_template_part('pages/front/booking-pax'); ?>
		</div>

		<div class="booking__row booking__row--contact">
			<label class="field" data-field="name">Имя и фамилия
				<input class="field__input" type="text" name="name" autocomplete="name" placeholder="Как к вам обращаться" maxlength="80" required>
				<span class="field__error" hidden></span>
			</label>
			<label class="field" data-field="phone">Телефон
				<input class="field__input" type="tel" name="phone" autocomplete="tel" placeholder="+7 ___ ___-__-__" required>
				<span class="field__error" hidden></span>
			</label>
		</div>
	<?php endif; ?>

	<?php autoline_booking_corp_field(); ?>
	<?php autoline_antispam_fields(); ?>
	<?php autoline_consent_field(); ?>
	<input type="hidden" name="action" value="autoline_booking">
	<?php wp_nonce_field('autoline_booking', '_al_nonce', false); ?>

	<?php if ( $fixed ) : ?>
	<div class="booking__go">
		<div class="stepper stepper--compact" role="group" aria-label="Пассажиров">
			<button class="stepper__btn" type="button" aria-label="Меньше пассажиров" data-pax="-1">−</button>
			<span class="stepper__value">
				<input class="stepper__input" type="number" name="pax" value="1" min="1" max="20" inputmode="numeric" aria-label="Пассажиров">
				<span class="stepper__unit" aria-hidden="true">чел.</span>
			</span>
			<button class="stepper__btn" type="button" aria-label="Больше пассажиров" data-pax="1">+</button>
		</div>
	<button class="btn btn--lg btn--primary btn--block booking__submit" type="submit">
		<span data-booking-total><?php echo $button_text( $cur, $fixed && $first_on !== false ? $dates[ $first_on ]['label'] : '', true ); ?></span>
		<span class="btn__loader" aria-hidden="true"><span class="btn__spinner"></span>Отправляем заявку</span>
	</button>
	</div>
	<?php else : ?>
	<button class="btn btn--lg btn--primary btn--block booking__submit" type="submit">
		<span data-booking-total><?php echo $button_text( $cur ); ?></span>
		<?php echo autoline_icon('arrow', '', 20); ?>
		<span class="btn__loader" aria-hidden="true"><span class="btn__spinner"></span>Отправляем заявку</span>
	</button>
	<?php endif; ?>

	<p class="booking__error" role="alert" <?php echo $state === 'error' ? '' : 'hidden'; ?>><?php if ( $state === 'error' ) : ?>Не удалось отправить заявку. Позвоните нам или напишите в мессенджер.<?php endif; ?></p>

	<?php if ( $hint ) : ?>
		<p class="booking__hint"><?php echo esc_html( $hint ); ?></p>
	<?php endif; ?>

	<?php if ( $fixed && ( $messengers = autoline_messengers() ) ) : ?>
		<div class="booking__messengers">
			<span class="booking__messengers-label">Или напишите:</span>
			<?php foreach ( $messengers as $key => $messenger ) : ?>
				<a class="messenger-link messenger-link--<?php echo esc_attr($key); ?>" href="<?php echo esc_url( $messenger['url'] ); ?>" target="_blank" rel="noopener">
					<?php echo autoline_icon($key, '', 18); ?><?php echo esc_html( $messenger['label'] ); ?>
				</a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</form>
