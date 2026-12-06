<?php
get_header();

$groups = [];
foreach ( autoline_all_routes() as $route ) {
	if ( $route['price'] ) $groups[ $route['price'] ][] = $route;
}
krsort( $groups );
?>

<main id="main" class="inner-page">
	<?php while ( have_posts() ) : the_post();
		get_template_part('pages/page/head');
		get_template_part('pages/parts/picker', null, [ 'title' => 'Узнайте цену своего билета', 'sub' => 'Выберите города — покажем стоимость и время рейса' ]); ?>

		<section class="tariffs">
			<div class="container">
				<div class="section-head">
					<h2 class="h2">Сколько стоит билет</h2>
					<p class="lead">Цена зависит только от направления. Это стоимость билета для взрослого пассажира.</p>
				</div>
				<div class="tariffs__grid">
					<?php foreach ( $groups as $price => $routes ) :
						$common = array_intersect( ...array_map( fn($r) => [ $r['from'], $r['to'] ], $routes ) );
						$city   = count( $routes ) > 1 ? ( array_values( $common )[0] ?? '' ) : '';
						$title  = $city ? autoline_ucfirst( autoline_city_phrase( $city, 'to' ) . ' и ' . autoline_city_phrase( $city, 'from' ) ) : ( $price === array_key_last( $groups ) ? 'Короткие рейсы между соседними городами' : 'Дальние рейсы между остальными городами' );
						$mins   = array_filter( array_map( fn($r) => autoline_duration_minutes( $r['durFull'] ), $routes ) );
						$short  = $mins ? array_values( array_filter( $routes, fn($r) => autoline_duration_minutes( $r['durFull'] ) === min( $mins ) ) )[0]['dur'] : '';
						$long   = $mins ? array_values( array_filter( $routes, fn($r) => autoline_duration_minutes( $r['durFull'] ) === max( $mins ) ) )[0]['dur'] : '';
						$meta   = count( $routes ) . ' ' . autoline_plural_routes( count( $routes ) ) . ( $short ? ' · в пути ' . ( $short === $long ? $short : 'от ' . $short . ' до ' . $long ) : '' ); ?>
						<article class="tariff" id="cena-<?php echo (int) $price; ?>">
							<p class="tariff__price"><?php echo esc_html( autoline_price( $price ) ); ?></p>
							<h3 class="tariff__title"><?php echo esc_html( $title ); ?></h3>
							<p class="tariff__meta"><?php echo esc_html( $meta ); ?></p>
							<ul class="tariff__list">
								<?php foreach ( array_slice( $routes, 0, 4 ) as $route ) : ?>
									<li><a href="<?php echo esc_url( $route['url'] ); ?>"><span class="nowrap"><?php echo esc_html( $route['from'] ); ?> —</span> <span class="nowrap"><?php echo esc_html( $route['to'] ); ?></span></a></li>
								<?php endforeach; ?>
							</ul>
							<?php if ( count( $routes ) > 4 ) : ?>
								<details class="tariff__all">
									<summary><?php echo esc_html( 'Ещё ' . ( count( $routes ) - 4 ) . ' ' . autoline_plural_routes( count( $routes ) - 4 ) ); ?></summary>
									<ul class="tariff__list">
										<?php foreach ( array_slice( $routes, 4 ) as $route ) : ?>
											<li><a href="<?php echo esc_url( $route['url'] ); ?>"><span class="nowrap"><?php echo esc_html( $route['from'] ); ?> —</span> <span class="nowrap"><?php echo esc_html( $route['to'] ); ?></span></a></li>
										<?php endforeach; ?>
									</ul>
								</details>
							<?php endif; ?>
						</article>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<?php get_template_part('pages/page/content');
	endwhile;

	get_template_part('pages/front/cta'); ?>
</main>

<?php get_footer(); ?>
