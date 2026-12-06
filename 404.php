<?php
get_header();

$routes_url = get_post_type_archive_link( 'route' ) ?: home_url( '/marshruty/' );
?>

<main id="main" class="notfound">
	<svg class="notfound__bg" viewBox="0 0 1440 640" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
		<path d="M-40 520 C 240 420, 420 600, 700 470 S 1180 300, 1500 360" fill="none" stroke="#E6E8E1" stroke-width="56" stroke-linecap="round"/>
		<path d="M-40 520 C 240 420, 420 600, 700 470 S 1180 300, 1500 360" fill="none" stroke="#C4C7BD" stroke-width="2" stroke-dasharray="18 22"/>
		<path d="M-60 180 C 260 80, 520 260, 820 140 S 1260 40, 1520 110" fill="none" stroke="#ECEEE8" stroke-width="40" stroke-linecap="round"/>
		<circle cx="700" cy="470" r="7" fill="#FFFFFF" stroke="#FFC21A" stroke-width="3"/>
		<circle cx="1180" cy="330" r="7" fill="#FFFFFF" stroke="#FFC21A" stroke-width="3"/>
		<circle cx="250" cy="452" r="7" fill="#FFFFFF" stroke="#C4C7BD" stroke-width="3"/>
	</svg>

	<div class="container notfound__wrap">
		<span class="notfound__code" aria-hidden="true">404</span>
		<h1 class="notfound__title">Такой страницы нет</h1>
		<p class="notfound__lead">Возможно, ссылка устарела или адрес набран с ошибкой. Вернитесь на&nbsp;главную или выберите рейс из&nbsp;списка направлений.</p>
		<div class="notfound__actions">
			<a class="btn btn--lg btn--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>">На главную</a>
			<a class="btn btn--lg btn--outline" href="<?php echo esc_url( $routes_url ); ?>">Все маршруты</a>
		</div>
	</div>
</main>

<?php get_footer(); ?>
