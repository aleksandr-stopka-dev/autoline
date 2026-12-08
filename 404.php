<?php
get_header();

$routes_url = get_post_type_archive_link( 'route' ) ?: home_url( '/marshruty/' );
?>

<main id="main" class="notfound">
	<svg class="notfound__bg" viewBox="0 0 1440 640" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
		<path d="M-40 520 C 240 420, 420 600, 700 470 S 1180 300, 1500 360" fill="none" stroke="#E6E8E1" stroke-width="56" stroke-linecap="round"/>
		<path d="M-40 520 C 240 420, 420 600, 700 470 S 1180 300, 1500 360" fill="none" stroke="#C4C7BD" stroke-width="2" stroke-dasharray="18 22"/>
		<path d="M-60 180 C 260 80, 520 260, 820 140 S 1260 40, 1520 110" fill="none" stroke="#E6E8E1" stroke-width="40" stroke-linecap="round"/>
		<circle cx="700" cy="470" r="7" fill="#FFFFFF" stroke="#FFC21A" stroke-width="3"/>
		<circle cx="1180" cy="330" r="7" fill="#FFFFFF" stroke="#FFC21A" stroke-width="3"/>
		<circle cx="250" cy="452" r="7" fill="#FFFFFF" stroke="#C4C7BD" stroke-width="3"/>
	</svg>
	<div class="container notfound__wrap">
		<div class="notfound__intro">
			<p class="notfound__code" aria-hidden="true"><span>4</span><svg class="notfound__wheel" viewBox="0 0 120 120" focusable="false"><circle cx="60" cy="60" r="58" fill="#05070A"/><circle cx="60" cy="60" r="55" fill="none" stroke="#2A2F39" stroke-width="3"/><circle cx="60" cy="60" r="36" fill="#C9CDD4"/><circle cx="60" cy="60" r="28" fill="#2A2F39"/><path d="M60 34V86M34 60H86M42 42L78 78M78 42L42 78" stroke="#C9CDD4" stroke-width="6" stroke-linecap="round"/><circle cx="60" cy="60" r="11" fill="#FFC21A"/></svg><span>4</span></p>
			<h1 class="notfound__title">Здесь остановки нет</h1>
			<p class="notfound__lead">Страница не&nbsp;найдена: ссылка устарела или в&nbsp;адресе ошибка. Зато рейсы на&nbsp;месте&nbsp;— выберите свой, и&nbsp;мы покажем время и&nbsp;цену.</p>
			<div class="notfound__actions">
				<a class="btn btn--lg btn--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>">На главную</a>
				<a class="btn btn--lg btn--outline" href="<?php echo esc_url( $routes_url ); ?>">Все маршруты</a>
			</div>
		</div>

		<div class="notfound__finder">
			<?php get_template_part('pages/parts/picker', null, [ 'title' => 'Найдите свой рейс', 'sub' => 'Результат появится сразу ниже', 'bare' => true, 'finder' => true, 'quick' => 6 ]); ?>
		</div>
	</div>
</main>

<?php get_footer(); ?>
