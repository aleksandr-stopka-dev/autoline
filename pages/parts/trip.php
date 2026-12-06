<?php
defined('ABSPATH') || exit;

$route  = $args['route'];
$points = autoline_trip_points( $route );
$border = get_page_by_path('granica');
$shown  = false;
$prev   = null;
?>
<article class="trip">
	<header class="trip__head">
		<h3 class="trip__title"><span class="nowrap"><?php echo esc_html( $route['from'] ); ?> →</span> <?php echo esc_html( $route['to'] ); ?></h3>
		<p class="trip__meta"><?php echo esc_html( implode( ' · ', array_filter([ $route['days'], $route['durFull'] ? $route['durFull'] . ' в пути' : '', $route['priceText'] ]) ) ); ?></p>
	</header>

	<ol class="trip__list">
		<?php foreach ( $points as $point ) :
			$is_ru = $point['region'] === 'ru';
			if ( $route['checkpoint'] && !$shown && $prev !== null && $prev !== $is_ru ) :
				$shown = true; ?>
				<li class="trip__stop trip__stop--border">
					<span class="trip__time" aria-hidden="true"></span>
					<div class="trip__place">
						<span class="trip__city"><?php echo esc_html( 'КПП ' . $route['checkpoint'] ); ?></span>
						<?php if ( $border ) : ?><a class="trip__addr" href="<?php echo esc_url( get_permalink($border) ); ?>">Что взять с собой на КПП</a><?php endif; ?>
					</div>
				</li>
			<?php endif;
			$prev = $is_ru;
			$hub  = autoline_hub_url( $point['city'], 'from' ); ?>
			<li class="trip__stop">
				<span class="trip__time"><?php echo esc_html( $point['time'] ); ?></span>
				<div class="trip__place">
					<?php if ( $hub ) : ?>
						<a class="trip__city" href="<?php echo esc_url( $hub ); ?>" title="<?php echo esc_attr( 'Автобусы ' . autoline_city_phrase( $point['city'], 'from' ) ); ?>"><?php echo esc_html( $point['city'] ); ?></a>
					<?php else : ?>
						<span class="trip__city"><?php echo esc_html( $point['city'] ); ?></span>
					<?php endif; ?>
					<?php if ( $point['address'] ) : ?><span class="trip__addr"><?php echo esc_html( $point['address'] ); ?></span><?php endif; ?>
				</div>
			</li>
		<?php endforeach; ?>
	</ol>

	<a class="btn btn--dark btn--block trip__btn" href="<?php echo esc_url( $route['url'] ); ?>"><?php echo esc_html( 'Рейс ' . $route['from'] . ' — ' . $route['to'] ); ?></a>
</article>
