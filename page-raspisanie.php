<?php
get_header();

$groups = autoline_routes_by_city();
$trunk  = autoline_trunk_routes();
?>

<main id="main" class="inner-page">
	<?php while ( have_posts() ) : the_post();
		get_template_part('pages/page/head');
		get_template_part('pages/parts/picker', null, [ 'title' => 'Найдите свой рейс', 'sub' => 'Выберите города — покажем время отправления, прибытия и цену' ]);

		if ( $trunk ) : ?>
			<section class="trips">
				<div class="container">
					<div class="section-head">
						<h2 class="h2">Маршрут и время по остановкам</h2>
						<p class="lead">Каждый день навстречу друг другу идут два рейса. Сесть и выйти можно на любой остановке.</p>
					</div>
					<div class="trips__grid">
						<?php foreach ( $trunk as $route ) get_template_part('pages/parts/trip', null, [ 'route' => $route ]); ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<section class="cityboard">
			<div class="container">
				<div class="section-head">
					<h2 class="h2">Расписание по городам</h2>
					<p class="lead">Откройте свой город — увидите все направления, время и цену.</p>
				</div>
				<div class="faq__list">
					<?php foreach ( $groups as $name => $routes ) :
						$city   = autoline_city($name);
						$hub    = autoline_hub_url($name, 'from');
						$prices = array_filter( array_column( $routes, 'price' ) ); ?>
						<details class="faq__item cityboard__item" id="<?php echo esc_attr( $city['slugFrom'] ?? sanitize_title($name) ); ?>">
							<summary class="faq__question">
								<span class="cityboard__head">
									<span class="cityboard__title"><?php echo esc_html( 'Расписание автобусов ' . autoline_city_phrase($name, 'from') ); ?></span>
									<span class="cityboard__meta"><?php echo esc_html( count($routes) . ' ' . autoline_plural_routes( count($routes) ) . ( $prices ? ' · от ' . autoline_price( min($prices) ) : '' ) ); ?></span>
								</span>
								<span class="faq__icon" aria-hidden="true"></span>
							</summary>
							<div class="cityboard__body">
								<table class="timetable__table">
									<thead>
										<tr><th scope="col">Куда</th><th scope="col"><span class="timetable__full">Отправление</span><span class="timetable__short" aria-hidden="true">Отпр.</span></th><th scope="col"><span class="timetable__full">Прибытие</span><span class="timetable__short" aria-hidden="true">Приб.</span></th><th scope="col" class="timetable__dur">В пути</th><th scope="col">Цена</th></tr>
									</thead>
									<tbody>
										<?php foreach ( $routes as $route ) : ?>
											<tr>
												<th scope="row"><a href="<?php echo esc_url( $route['url'] ); ?>" title="<?php echo esc_attr( 'Автобус ' . $route['from'] . ' — ' . $route['to'] ); ?>"><?php echo esc_html( $route['to'] ); ?></a><?php if ( $route['days'] && $route['days'] !== 'Ежедневно' ) : ?><span class="timetable__days"><?php echo esc_html( $route['days'] ); ?></span><?php endif; ?></th>
												<td><?php echo esc_html( $route['dep'] ); ?></td>
												<td><?php echo esc_html( $route['arr'] ); ?></td>
												<td class="timetable__dur"><?php echo esc_html( $route['dur'] ); ?></td>
												<td class="timetable__price"><?php echo esc_html( $route['priceText'] ); ?></td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
								<?php if ( $hub ) : ?><a class="link timetable__hub" href="<?php echo esc_url( $hub ); ?>"><?php echo esc_html( 'Все автобусы ' . autoline_city_phrase($name, 'from') ); ?></a><?php endif; ?>
							</div>
						</details>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<?php get_template_part('pages/page/content');
	endwhile;

	get_template_part('pages/front/cta'); ?>
</main>

<?php get_footer(); ?>
