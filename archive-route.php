<?php
get_header();

$routes_all = autoline_all_routes();

$region_of = fn($city) => autoline_city($city)['region'] ?? '';
$regions   = [ 'dnr' => 'ДНР', 'lnr' => 'ЛНР', 'ru' => 'Россия' ];

$reverse = [];
foreach ( $routes_all as $r ) $reverse[ $r['from'] . '|' . $r['to'] ] = $r;

$from_list = array_values( array_unique( array_column( $routes_all, 'from' ) ) );
$to_list   = array_values( array_unique( array_column( $routes_all, 'to' ) ) );
sort( $from_list );
sort( $to_list );

$cities    = array_unique( array_merge( $from_list, $to_list ) );
$prices    = array_filter( array_column( $routes_all, 'price' ) );
$total     = count( $routes_all );
$limit     = 12;
$collapse  = $total > $limit;

$region_count = [];
foreach ( $routes_all as $r ) {
	$key = $region_of( $r['from'] );
	if ( $key ) $region_count[ $key ] = ( $region_count[ $key ] ?? 0 ) + 1;
}

$quick = array_slice( array_filter( autoline_home_routes(), fn($r) => $r['from'] !== '' && $r['to'] !== '' ), 0, 6 );
$badge = autoline_home_text('hero_badge');

$visitor = autoline_visitor();
$pref    = $visitor['personal'] ? $visitor['route'] : ( $reverse['Курск|Донецк'] ?? null );
$fbadge = autoline_booking_badge();
$msg_label  = autoline_home_text('hero_messengers_label');
$messengers = autoline_messengers();

$word = function( $n, $one, $few, $many ) {
	$t = $n % 100; $o = $n % 10;
	return $t > 10 && $t < 20 ? $many : ( $o === 1 ? $one : ( $o > 1 && $o < 5 ? $few : $many ) );
};
?>

<main id="main" class="routes-archive">
	<section class="dir-hero">
		<svg class="dir-hero__bg" viewBox="0 0 1440 640" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
		<path d="M-40 520 C 240 420, 420 600, 700 470 S 1180 300, 1500 360" fill="none" stroke="#1E222A" stroke-width="56" stroke-linecap="round"/>
		<path d="M-40 520 C 240 420, 420 600, 700 470 S 1180 300, 1500 360" fill="none" stroke="#3A3F49" stroke-width="2" stroke-dasharray="18 22"/>
		<path d="M-60 180 C 260 80, 520 260, 820 140 S 1260 40, 1520 110" fill="none" stroke="#191C23" stroke-width="40" stroke-linecap="round"/>
		<circle cx="700" cy="470" r="7" fill="#13161C" stroke="#FFC21A" stroke-width="3"/>
		<circle cx="1180" cy="330" r="7" fill="#13161C" stroke="#FFC21A" stroke-width="3"/>
		<circle cx="250" cy="452" r="7" fill="#13161C" stroke="#3A3F49" stroke-width="3"/>
	</svg>

		<div class="container dir-hero__wrap">
			<nav class="breadcrumbs" aria-label="Хлебные крошки">
				<a href="<?php echo esc_url( home_url('/') ); ?>">Главная</a>
				<span aria-hidden="true">/</span>
				<span aria-current="page">Маршруты</span>
			</nav>

			<div class="dir-hero__grid">
			<div class="dir-hero__content">
				<?php if ( $badge ) :
					$badge_parts = array_values( array_filter( array_map( 'trim', explode( '·', $badge ) ), 'strlen' ) ); ?>
					<span class="hero__badge"><span class="status__dot"></span><span class="hero__badge-text"><?php
						foreach ( $badge_parts as $i => $part ) {
							if ( $i ) echo '<span class="hero__badge-sep" aria-hidden="true"> · </span>';
							echo '<span class="hero__badge-part">' . esc_html( $part ) . '</span>';
						}
					?></span></span>
				<?php endif; ?>

				<h1 class="hero__title dir-hero__title">Все направления</h1>
				<p class="dir-hero__lead">Время, цена и место посадки по каждому рейсу между ДНР, ЛНР и Россией. Выберите город или оставьте номер — подберём рейс.</p>

				<?php if ( $total ) : ?>
					<dl class="dir-hero__stats">
						<div class="dir-hero__stat">
							<dt class="dir-hero__stat-label"><?php echo esc_html( $word( $total, 'рейс', 'рейса', 'рейсов' ) ); ?></dt>
							<dd class="dir-hero__stat-value"><?php echo (int) $total; ?></dd>
						</div>
						<div class="dir-hero__stat">
							<dt class="dir-hero__stat-label"><?php echo esc_html( $word( count( $cities ), 'город', 'города', 'городов' ) ); ?></dt>
							<dd class="dir-hero__stat-value"><?php echo (int) count( $cities ); ?></dd>
						</div>
						<?php if ( $prices ) : ?>
							<div class="dir-hero__stat">
								<dt class="dir-hero__stat-label">билет</dt>
								<dd class="dir-hero__stat-value is-accent">от <?php echo esc_html( autoline_price( min( $prices ) ) ); ?></dd>
							</div>
						<?php endif; ?>
					</dl>
				<?php endif; ?>

				<?php if ( $messengers ) : ?>
					<div class="hero__messengers">
						<?php if ( $msg_label ) : ?><span class="hero__messengers-label"><?php echo esc_html( $msg_label ); ?></span><?php endif; ?>
						<?php foreach ( $messengers as $key => $messenger ) : ?>
							<a class="messenger-link messenger-link--<?php echo esc_attr( $key ); ?>" href="<?php echo esc_url( $messenger['url'] ); ?>" target="_blank" rel="noopener"><?php echo autoline_icon( $key, '', 18 ); ?><?php echo esc_html( $messenger['label'] ); ?></a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>

			<?php if ( $total ) : ?>
				<form class="finder" data-finder<?php if ( $pref ) : ?> data-default-from="<?php echo esc_attr( $pref['from'] ); ?>" data-default-to="<?php echo esc_attr( $pref['to'] ); ?>"<?php endif; ?> role="search" aria-label="Поиск рейса">
					<?php if ( $fbadge['title'] ) : ?>
						<span class="booking__badge"><span class="booking__badge-title"><?php echo esc_html( $fbadge['title'] ); ?></span><?php if ( $fbadge['text'] ) : ?><span class="booking__badge-text"><?php echo esc_html( $fbadge['text'] ); ?></span><?php endif; ?></span>
					<?php endif; ?>
					<div class="finder__head">
						<span class="finder__icon" aria-hidden="true"><?php echo autoline_icon('ticket', '', 22); ?></span>
						<div>
							<h2 class="finder__title">Найдите свой рейс</h2>
							<p class="finder__sub">Результат появится сразу ниже</p>
						</div>
					</div>

					<div class="finder__pair">
						<label class="field">
							<span class="field__label">Откуда</span>
							<span class="field__select">
								<select class="field__input" data-finder-from>
									<option value="">Любой город</option>
									<?php foreach ( $from_list as $city ) : ?><option value="<?php echo esc_attr( $city ); ?>"><?php echo esc_html( $city ); ?></option><?php endforeach; ?>
								</select>
								<?php echo autoline_icon('chevron-down', 'field__chevron', 20); ?>
							</span>
						</label>
						<button class="booking__swap finder__swap" type="button" data-finder-swap aria-label="Поменять города местами"><?php echo autoline_icon('swap', '', 20); ?></button>
						<label class="field">
							<span class="field__label">Куда</span>
							<span class="field__select">
								<select class="field__input" data-finder-to>
									<option value="">Любой город</option>
									<?php foreach ( $to_list as $city ) : ?><option value="<?php echo esc_attr( $city ); ?>"><?php echo esc_html( $city ); ?></option><?php endforeach; ?>
								</select>
								<?php echo autoline_icon('chevron-down', 'field__chevron', 20); ?>
							</span>
						</label>
					</div>

					<button class="btn btn--lg btn--primary btn--block finder__go" type="submit">
						<span data-finder-go>Показать рейсы</span>
						<?php echo autoline_icon('arrow', '', 20); ?>
					</button>

					<?php if ( $quick ) : ?>
						<div class="finder__quick">
							<span class="finder__quick-label">Часто выбирают</span>
							<div class="finder__quick-list">
								<?php foreach ( $quick as $q ) : ?>
									<button class="finder__quick-item" type="button" data-finder-quick data-from="<?php echo esc_attr( $q['from'] ); ?>" data-to="<?php echo esc_attr( $q['to'] ); ?>"><span class="nowrap"><?php echo esc_html( $q['from'] . ' — ' . $q['to'] ); ?></span></button>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endif; ?>
				</form>
			<?php endif; ?>
			</div>
		</div>
		<div class="road-strip" aria-hidden="true"></div>
	</section>

	<?php get_template_part('pages/front/trust'); ?>

	<section class="dir" id="schedule" data-directory<?php echo $collapse ? ' data-limit="' . (int) $limit . '"' : ''; ?>>
		<div class="container">
			<div class="dir__bar">
				<div class="dir__tabs" role="group" aria-label="Откуда отправление">
					<button class="dir__tab is-active" type="button" data-region="" aria-pressed="true">Все <span class="dir__tab-n"><?php echo (int) $total; ?></span></button>
					<?php foreach ( $regions as $key => $label ) : if ( empty( $region_count[ $key ] ) ) continue; ?>
						<button class="dir__tab" type="button" data-region="<?php echo esc_attr( $key ); ?>" aria-pressed="false">Из <?php echo esc_html( $key === 'ru' ? 'России' : $label ); ?> <span class="dir__tab-n"><?php echo (int) $region_count[ $key ]; ?></span></button>
					<?php endforeach; ?>
				</div>
				<p class="dir__status" data-dir-status aria-live="polite"></p>
			</div>

			<div class="dir__grid">
				<?php foreach ( $routes_all as $i => $route ) :
					get_template_part( 'pages/archive/card', null, [
						'route'   => $route,
						'region'  => $region_of( $route['from'] ),
						'to_reg'  => $region_of( $route['to'] ),
						'reverse' => $reverse[ $route['to'] . '|' . $route['from'] ] ?? null,
						'more'    => $collapse && $i >= $limit,
					] );
				endforeach; ?>
			</div>

			<div class="dir__empty" data-dir-empty hidden>
				<span class="dir__empty-icon" aria-hidden="true"><?php echo autoline_icon('pin', '', 28); ?></span>
				<h3 class="dir__empty-title">Прямого рейса по этому маршруту нет</h3>
				<p class="dir__empty-text">Попробуйте обратное направление или оставьте номер — диспетчер подскажет ближайший вариант или пересадку.</p>
				<div class="dir__empty-actions">
					<button class="btn btn--outline" type="button" data-dir-reset>Сбросить фильтры</button>
					<a class="btn btn--primary" href="#lead">Подобрать рейс</a>
				</div>
			</div>

			<?php if ( $collapse ) : ?>
				<div class="dir__foot">
					<button class="btn btn--outline" type="button" data-dir-more aria-expanded="false">Показать все направления (<?php echo (int) $total; ?>)</button>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<?php
	get_template_part('pages/front/how');
	get_template_part('pages/front/network');
	get_template_part('pages/front/reviews');
	get_template_part('pages/archive/lead');
	?>
</main>

<?php get_footer(); ?>
