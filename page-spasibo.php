<?php
/*
Template Name: Спасибо за заявку
*/

get_header();

$booking    = autoline_thanks_booking();
$route      = $booking['route'] ?? null;
$vehicle_notice = autoline_vehicle_notice();
$pax        = max(1, (int) ( $booking['pax'] ?? 1 ));
$total      = $route && $route['price'] ? autoline_price( $route['price'] * $pax ) : '';
$return     = $route['return'] ?? null;
$pax_word   = $pax % 10 === 1 && $pax % 100 !== 11 ? 'пассажир' : ( in_array( $pax % 10, [ 2, 3, 4 ], true ) && !in_array( $pax % 100, [ 12, 13, 14 ], true ) ? 'пассажира' : 'пассажиров' );

$trip_day  = '';
$trip_day_short = '';
$trip_week = '';
$trip_ts   = $booking['date'] ? DateTime::createFromFormat( '!d.m.Y', $booking['date'], wp_timezone() ) : false;
if ( $trip_ts ) {
	$diff      = (int) ( new DateTime( 'today', wp_timezone() ) )->diff( $trip_ts )->format( '%r%a' );
	$trip_day  = wp_date( 'j F', $trip_ts->getTimestamp() );
	$trip_day_short = wp_date( 'j M', $trip_ts->getTimestamp() );
	$trip_week = $diff === 0 ? 'сегодня' : ( $diff === 1 ? 'завтра' : wp_date( 'l', $trip_ts->getTimestamp() ) );
}

$progress = [
	[ 'done', 'Заявка отправлена', $booking['sent'] ? 'в ' . $booking['sent'] : 'только что' ],
	[ 'now', 'Звонок диспетчера', $route ? 'подтвердит место и время' : 'подберёт рейс' ],
	[ 'next', 'Поездка', $trip_day ?: 'в день рейса' ],
];

$prep = array_values( array_filter( [
	$route && $route['checkpoint'] ? [ 'passport', 'Паспорт РФ', 'С пропиской — его проверяют на КПП ' . $route['checkpoint'] . '.' ] : null,
	[ 'bag', 'Багаж', ( $route && $route['baggage'] ? $route['baggage'] : 'Одно место багажа входит в цену билета' ) . ( $route && $route['extraFrom'] ? ', следующее — ' . $route['extraFrom'] : '' ) . '.' ],
	$route && $route['pets'] ? [ 'paw', 'Животные', $route['pets'] ] : null,
	[ 'pin', $route && $route['dep'] ? 'Посадка в ' . $route['dep'] : 'Посадка', ( $route && $route['fromAddr'] ? $route['fromAddr'] . '. ' : '' ) . 'Приходите заранее, до времени отправления.' ],
] ) );

$links = array_values( array_filter( array_map( function( $slug ) {
	$page = get_page_by_path( $slug );
	return $page && $page->post_status === 'publish' ? [ get_permalink( $page ), get_the_title( $page ) ] : null;
}, [ 'granica', 'pravila', 'kontakty' ] ) ) );
?>

<main id="main" class="thanks">
	<section class="thanks__hero">
		<svg class="thanks__bg" viewBox="0 0 1440 640" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
			<path d="M-40 520 C 240 420, 420 600, 700 470 S 1180 300, 1500 360" fill="none" stroke="#1E222A" stroke-width="56" stroke-linecap="round"/>
			<path d="M-40 520 C 240 420, 420 600, 700 470 S 1180 300, 1500 360" fill="none" stroke="#3A3F49" stroke-width="2" stroke-dasharray="18 22"/>
			<path d="M-60 180 C 260 80, 520 260, 820 140 S 1260 40, 1520 110" fill="none" stroke="#191C23" stroke-width="40" stroke-linecap="round"/>
			<circle cx="700" cy="470" r="7" fill="#13161C" stroke="#FFC21A" stroke-width="3"/>
			<circle cx="1180" cy="330" r="7" fill="#13161C" stroke="#FFC21A" stroke-width="3"/>
			<circle cx="250" cy="452" r="7" fill="#13161C" stroke="#3A3F49" stroke-width="3"/>
		</svg>

		<div class="container thanks__grid">
			<div class="thanks__intro">
				<h1 class="thanks__title">Спасибо! <span class="thanks__title-accent">Заявка принята</span></h1>
				<p class="thanks__lead">Диспетчер перезвонит<?php if ( $booking['phone'] ) : ?> на&nbsp;номер <span class="nowrap"><?php echo esc_html( $booking['phone'] ); ?></span><?php endif; ?> и <?php echo $route ? 'подтвердит место, время и адрес посадки' : 'подберёт подходящий рейс'; ?>.</p>
			</div>

			<ol class="thanks__progress" aria-label="Статус заявки">
				<?php foreach ( $progress as [ $state, $title, $text ] ) : ?>
					<li class="thanks__progress-step is-<?php echo esc_attr( $state ); ?>"<?php echo $state === 'now' ? ' aria-current="step"' : ''; ?>>
						<span class="thanks__progress-dot" aria-hidden="true"><?php if ( $state === 'done' ) echo autoline_icon( 'check', '', 14 ); ?></span>
						<span class="thanks__progress-title"><?php echo esc_html( $title ); ?></span>
						<span class="thanks__progress-text"><?php echo esc_html( $text ); ?></span>
					</li>
				<?php endforeach; ?>
				<?php if ( $return ) : ?>
					<li class="thanks__progress-return">
						<a class="thanks__return" href="<?php echo esc_url( ( $trip_ts ? add_query_arg( 'date', ( clone $trip_ts )->modify( '+1 day' )->format( 'Y-m-d' ), $return['url'] ) : $return['url'] ) ); ?>">
							<span class="thanks__return-icon" aria-hidden="true"><?php echo autoline_icon( 'swap', '', 20 ); ?></span>
							<span class="thanks__return-text">
								<span class="thanks__return-label">Обратный билет</span>
								<span class="thanks__return-route"><span class="nowrap"><?php echo esc_html( $return['from'] ); ?>&nbsp;→</span> <?php echo esc_html( $return['to'] ); ?></span>
								<span class="thanks__return-meta"><?php echo esc_html( implode( ' · ', array_filter( [ $return['days'], $return['dep'] && $return['arr'] ? $return['dep'] . "\u{00A0}→\u{00A0}" . $return['arr'] : '', $return['priceText'] ] ) ) ); ?></span>
							</span>
							<span class="thanks__return-btn" aria-hidden="true"><?php echo autoline_icon( 'arrow', '', 20 ); ?></span>
						</a>
					</li>
				<?php endif; ?>
			</ol>

			<article class="ticket" aria-label="Ваша заявка">
				<div class="ticket__head">
					<span class="ticket__label"><?php echo autoline_icon( 'ticket', '', 18 ); ?>Ваша поездка</span>
					<?php if ( $trip_day ) : ?>
						<span class="ticket__date"><?php echo autoline_icon( 'calendar', '', 18 ); ?><span><span class="ticket__date-full"><?php echo esc_html( $trip_day ); ?></span><span class="ticket__date-short"><?php echo esc_html( $trip_day_short ); ?></span><?php if ( $trip_week ) : ?><span class="ticket__week">, <?php echo esc_html( $trip_week ); ?></span><?php endif; ?></span></span>
					<?php endif; ?>
				</div>

				<?php if ( $route ) : ?>
					<div class="ticket__trip">
						<div class="ticket__point">
							<span class="ticket__time"><?php echo esc_html( $route['dep'] ); ?></span>
							<span class="ticket__city"><?php echo esc_html( $route['from'] ); ?></span>
							<?php if ( $route['fromAddr'] ) : ?>
								<span class="ticket__addr"><?php echo esc_html( preg_replace( '/ (\S+)$/u', "\u{00A0}$1", $route['fromAddr'] ) ); ?></span>
								<a class="ticket__map" href="<?php echo esc_url( autoline_map_url( $route['from'], $route['fromAddr'], $route['coords'] ) ); ?>" target="_blank" rel="noopener"><?php echo autoline_icon( 'pin', '', 16 ); ?>На&nbsp;карте</a>
							<?php endif; ?>
						</div>
						<div class="ticket__line" aria-hidden="true">
							<span class="ticket__track"><span class="ticket__van"><?php echo autoline_icon( 'van', '', 20 ); ?></span></span>
							<?php if ( $route['dur'] ) : ?><span class="ticket__dur"><?php echo esc_html( $route['dur'] ); ?></span><?php endif; ?>
						</div>
						<div class="ticket__point ticket__point--end">
							<span class="ticket__time"><?php echo esc_html( $route['arr'] ); ?></span>
							<span class="ticket__city"><?php echo esc_html( $route['to'] ); ?></span>
							<?php if ( $route['toAddr'] ) : ?>
								<span class="ticket__addr"><?php echo esc_html( preg_replace( '/ (\S+)$/u', "\u{00A0}$1", $route['toAddr'] ) ); ?></span>
								<a class="ticket__map" href="<?php echo esc_url( autoline_map_url( $route['to'], $route['toAddr'] ) ); ?>" target="_blank" rel="noopener"><?php echo autoline_icon( 'pin', '', 16 ); ?>На&nbsp;карте</a>
							<?php endif; ?>
						</div>
					</div>

					<dl class="ticket__rows">
						<div class="ticket__row">
							<dt><?php echo autoline_icon( 'seat', '', 16 ); ?>Пассажиры</dt>
							<dd><?php echo esc_html( $pax . ' ' . $pax_word ); ?></dd>
						</div>
						<?php if ( $route['vehicle'] ) : ?>
							<div class="ticket__row ticket__row--vehicle">
								<dt><?php echo autoline_icon( 'van', '', 16 ); ?>Транспорт</dt>
								<dd><?php echo esc_html( str_replace( ' · ', "\u{00A0}· ", $route['vehicle'] ) ); ?></dd>
								<?php if ( $vehicle_notice ) : ?>
									<span class="info-tip">
										<button class="info-tip__btn" type="button" aria-expanded="false" aria-controls="tip-ticket" aria-label="Машина может быть заменена" data-tip-toggle><?php echo autoline_icon( 'info', '', 18 ); ?></button>
										<span class="info-tip__pop" id="tip-ticket" role="tooltip"><?php echo esc_html( $vehicle_notice ); ?></span>
									</span>
								<?php endif; ?>
							</div>
						<?php endif; ?>
						<?php if ( $route['days'] ) : ?>
							<div class="ticket__row">
								<dt><?php echo autoline_icon( 'calendar', '', 16 ); ?>Рейс</dt>
								<dd><?php echo esc_html( $route['days'] ); ?></dd>
							</div>
						<?php endif; ?>
						<?php if ( $route['checkpoint'] ) : ?>
							<div class="ticket__row">
								<dt><?php echo autoline_icon( 'passport', '', 16 ); ?>КПП</dt>
								<dd><?php echo esc_html( $route['checkpoint'] ); ?></dd>
							</div>
						<?php endif; ?>
					</dl>
				<?php else : ?>
					<div class="ticket__wish">
						<span class="ticket__wish-label">Направление</span>
						<p class="ticket__wish-text"><?php echo esc_html( $booking['title'] ?: 'Рейс подберёт диспетчер' ); ?></p>
						<p class="ticket__note">Диспетчер подберёт рейс, время и место посадки.</p>
					</div>
				<?php endif; ?>

				<div class="ticket__stub">
					<span class="ticket__status"><span class="ticket__pulse" aria-hidden="true"></span>Ждёт звонка диспетчера</span>
					<?php if ( $total ) : ?>
						<span class="ticket__total"><span class="ticket__total-label">Стоимость</span><span class="nowrap"><?php echo esc_html( $total ); ?></span></span>
					<?php endif; ?>
				</div>
			</article>
		</div>
		<div class="road-strip" aria-hidden="true"></div>
	</section>

	<section class="thanks__prep">
		<div class="container">
			<div class="thanks__head">
				<h2 class="thanks__h2">Как подготовиться к&nbsp;поездке</h2>
				<p class="thanks__sub">Пара минут сейчас — и в день рейса не придётся ничего искать.</p>
			</div>
			<ul class="thanks__cards">
				<?php foreach ( $prep as [ $icon, $title, $text ] ) : ?>
					<li class="thanks__card">
						<span class="thanks__card-icon"><?php echo autoline_icon( $icon, '', 24 ); ?></span>
						<h3 class="thanks__card-title"><?php echo esc_html( $title ); ?></h3>
						<p class="thanks__card-text"><?php echo esc_html( str_replace( ' — ', "\u{00A0}— ", $text ) ); ?></p>
					</li>
				<?php endforeach; ?>
			</ul>

			<nav class="thanks__links" aria-label="Полезные страницы">
				<?php foreach ( $links as [ $url, $title ] ) : ?>
					<a class="thanks__link" href="<?php echo esc_url( $url ); ?>"><span><?php echo esc_html( $title ); ?></span><?php echo autoline_icon( 'arrow', '', 18 ); ?></a>
				<?php endforeach; ?>
				<a class="thanks__link thanks__link--home" href="<?php echo esc_url( home_url( '/' ) ); ?>"><span>На главную</span><?php echo autoline_icon( 'arrow', '', 18 ); ?></a>
			</nav>
		</div>
	</section>

	<?php get_template_part( 'pages/front/faq' ); ?>
</main>

<?php get_footer(); ?>
