<?php
defined('ABSPATH') || exit;

$route   = $args['route'];
$carrier = trim( (string) autoline_option('carrier_name') ) ?: get_bloginfo('name');

$facts = array_filter([
	'Перевозчик'     => $carrier,
	'Отправление'    => implode( ', ', array_filter([ $route['dep'], $route['fromAddr'] ]) ),
	'Прибытие'       => implode( ', ', array_filter([ $route['arr'], $route['toAddr'] ]) ),
	'В пути'         => $route['dur'],
	'Пункт пропуска' => $route['checkpoint'],
	'Транспорт'      => $route['vehicle'] ?: $route['transport'],
	'Багаж'          => $route['baggage'],
	'Цена'           => $route['priceText'],
]);
?>
<section class="route-about">
	<div class="container route-about__grid">
		<div class="route-about__text">
			<h2 class="h2 route-about__title">Об автобусе <?php echo esc_html( $route['from'] . ' — ' . $route['to'] ); ?></h2>
			<?php if ( $route['about'] ) : ?>
				<div class="route-about__body" id="about-body" data-clamp><?php echo wp_kses_post( $route['about'] ); ?></div>
				<button class="expand-btn route-about__more" type="button" aria-expanded="false" aria-controls="about-body" data-clamp-toggle hidden>
					<span data-toggle-label>Читать далее</span>
					<?php echo autoline_icon('chevron-down', 'expand-btn__icon', 18); ?>
				</button>
			<?php endif; ?>
		</div>

		<div class="card route-about__facts" data-clamp-ref>
			<h3 class="route-about__facts-title">Коротко о рейсе</h3>
			<dl class="price-list price-list--facts">
				<?php foreach ( $facts as $label => $value ) : ?>
					<div class="price-list__row">
						<dt><?php echo esc_html( $label ); ?></dt>
						<dd><?php echo esc_html( $value ); ?></dd>
					</div>
				<?php endforeach; ?>
			</dl>
			<a class="btn btn--primary btn--block route-about__btn" href="#book">Забронировать место</a>
		</div>
	</div>
</section>
