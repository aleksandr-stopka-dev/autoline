<?php
defined('ABSPATH') || exit;

$route = $args['route'];
$week  = [ '1' => 'Пн', '2' => 'Вт', '3' => 'Ср', '4' => 'Чт', '5' => 'Пт', '6' => 'Сб', '7' => 'Вс' ];
$runs  = $route['daysList'];

$note = [];
if ( $route['days'] ) {
	$note[] = $route['days'] === 'Ежедневно' ? 'Рейс ходит каждый день.' : 'Рейс ходит: ' . $route['days'] . '.';
}
if ( $route['dur'] ) {
	$note[] = $route['checkpoint']
		? 'Время в пути зависит от очереди на КПП — обычно ' . $route['durFull'] . '.'
		: 'В пути — ' . $route['durFull'] . '.';
}

$prices = array_filter([
	[ 'Взрослый билет', $route['priceText'], false ],
	[ 'Детский билет', $route['priceChild'], false ],
	[ 'Багаж', $route['baggage'], true ],
	[ 'Каждое следующее место багажа', $route['extraFrom'], false ],
	[ 'Животное в переноске на руках', $route['pets'], true ],
], fn($row) => $row[1] !== '' );
?>
<section class="route-schedule" id="schedule">
	<div class="container route-schedule__grid">
		<?php if ( $runs && $route['dep'] ) : ?>
			<div class="card route-card">
				<h2 class="route-card__title">Расписание на неделю</h2>
				<div class="week">
					<?php foreach ( $week as $num => $wd ) : $on = in_array( (string) $num, $runs, true ); ?>
						<div class="week__day<?php echo $on ? '' : ' is-off'; ?>">
							<span class="week__wd"><?php echo esc_html( $wd ); ?></span>
							<span class="week__time"><?php echo esc_html( $on ? $route['dep'] : '—' ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
				<p class="week__summary" aria-hidden="true">Отправление в <?php echo esc_html( $route['dep'] ); ?><?php echo count($runs) === 7 ? ' — каждый день' : ''; ?></p>
				<?php if ( $note ) : ?><p class="route-card__text"><?php echo esc_html( implode( ' ', $note ) ); ?></p><?php endif; ?>
				<?php if ( $route['updated'] ) : ?>
					<div class="route-card__updated"><span class="route-card__dot"></span><span>Расписание обновлено: <span class="nowrap"><?php echo esc_html( $route['updated'] ); ?></span></span></div>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php if ( $prices ) : ?>
			<div class="card route-card" id="prices">
				<h2 class="route-card__title">Стоимость</h2>
				<dl class="price-list">
					<?php foreach ( $prices as [$label, $value, $green] ) : ?>
						<div class="price-list__row">
							<dt><?php echo esc_html( $label ); ?></dt>
							<dd<?php echo $green ? ' class="is-green"' : ''; ?>><?php echo esc_html( $value ); ?></dd>
						</div>
					<?php endforeach; ?>
				</dl>
			</div>
		<?php endif; ?>
	</div>
</section>
