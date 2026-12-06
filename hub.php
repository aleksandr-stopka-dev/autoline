<?php
get_header();

$hub    = autoline_current_hub();
$city   = $hub['city'];
$dir    = $hub['dir'];
$routes = $hub['routes'];
$title  = autoline_hub_title($hub);

$ends   = array_unique( array_map( fn($r) => autoline_city_phrase( $dir === 'from' ? $r['to'] : $r['from'], $dir === 'from' ? 'to' : 'from' ), $routes ) );
$prices = array_filter( array_column( $routes, 'price' ) );
$lead   = 'Рейсы ' . ( $dir === 'from' ? $city['from'] : $city['to'] ) . ': ' . implode( ', ', $ends ) . '.';
if ( $prices ) $lead .= ' Билет от ' . autoline_price( min($prices) ) . '.';

$other_dir = $dir === 'from' ? 'to' : 'from';
$other_url = autoline_hub_url( $city['name'], $other_dir );
$text      = (string) get_field( $dir === 'from' ? 'text_from' : 'text_to', $city['id'] );

$phrase    = $dir === 'from' ? $city['from'] : $city['to'];

$seo       = autoline_hub_seo_sections($hub);
$total     = count( $routes );
$limit     = 6;
$collapse  = $total > $limit;
$region_of = fn($c) => autoline_city($c)['region'] ?? '';
$reverse   = [];
foreach ( autoline_all_routes() as $r ) $reverse[ $r['from'] . '|' . $r['to'] ] = $r;

$sections = [];
if ( trim( wp_strip_all_tags($text) ) !== '' ) $sections[] = [ 'title' => 'Билеты на автобус ' . $phrase, 'html' => $text ];
foreach ( $seo as $block ) $sections[] = $block;
foreach ( $sections as $i => &$section ) $section['id'] = 'razdel-' . ( $i + 1 );
unset( $section );
$phones = autoline_phones();

$has_checkpoint = (bool) array_filter( $routes, fn($r) => (string) get_field('checkpoint', $r['id']) !== '' );
?>

<main id="main" class="hub-page">
	<section class="archive-head">
		<div class="container archive-head__inner">
			<nav class="breadcrumbs" aria-label="Хлебные крошки">
				<a href="<?php echo esc_url( home_url('/') ); ?>">Главная</a>
				<span aria-hidden="true">/</span>
				<a href="<?php echo esc_url( get_post_type_archive_link('route') ); ?>">Маршруты</a>
				<span aria-hidden="true">/</span>
				<span aria-current="page"><?php echo esc_html( mb_strtoupper( mb_substr( $city[ $dir ], 0, 1 ) ) . mb_substr( $city[ $dir ], 1 ) ); ?></span>
			</nav>
			<h1 class="hero__title"><?php echo esc_html( $title ); ?></h1>
			<p class="lead"><?php echo esc_html( $lead ); ?></p>
			<div class="hub-actions">
				<?php if ( $other_url ) : ?>
					<a class="btn btn--lg btn--primary" href="<?php echo esc_url( $other_url ); ?>">
						<?php echo esc_html( 'Рейсы ' . $city[ $other_dir ] ); ?>
						<?php echo autoline_icon('arrow', '', 20); ?>
					</a>
				<?php endif; ?>
				<a class="btn btn--lg btn--ghost" href="<?php echo esc_url( get_post_type_archive_link('route') ); ?>">Все направления</a>
			</div>
		</div>
	</section>

	<section class="dir dir--hub" id="schedule"<?php echo $collapse ? ' data-directory data-limit="' . (int) $limit . '"' : ''; ?>>
		<div class="container">
			<h2 class="h2 dir__title"><?php echo esc_html( 'Расписание автобусов ' . $phrase ); ?></h2>
			<p class="dir__sub">Выберите рейс — дату и место посадки укажете на его странице.</p>
			<div class="dir__grid">
				<?php foreach ( $routes as $i => $route ) :
					get_template_part( 'pages/archive/card', null, [
						'route'   => $route,
						'region'  => $region_of( $route['from'] ),
						'to_reg'  => $region_of( $route['to'] ),
						'reverse' => $reverse[ $route['to'] . '|' . $route['from'] ] ?? null,
						'more'    => $collapse && $i >= $limit,
					] );
				endforeach; ?>
			</div>
			<?php if ( $collapse ) : ?>
				<div class="dir__foot">
					<button class="btn btn--outline" type="button" data-dir-more aria-expanded="false">Показать все направления (<?php echo (int) $total; ?>)</button>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<?php if ( $sections ) : ?>
		<section class="page page--hub">
			<div class="container">
				<div class="page__layout">
					<aside class="page__aside">
						<nav class="page__toc" aria-label="Содержание">
							<p class="page__toc-title">Содержание</p>
							<ol>
								<?php foreach ( $sections as $i => $section ) : ?>
									<li><a href="#<?php echo esc_attr( $section['id'] ); ?>"><span><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span><?php echo esc_html( $section['title'] ); ?></a></li>
								<?php endforeach; ?>
							</ol>
						</nav>
						<?php if ( $phones ) : ?>
							<div class="page__help">
								<p class="page__help-title">Остались вопросы?</p>
								<p class="page__help-text">Диспетчер ответит по телефону</p>
								<?php foreach ( $phones as $phone ) echo autoline_phone_link( $phone, 'page__help-phone', 22 ); ?>
							</div>
						<?php endif; ?>
					</aside>

					<div class="page__main">
						<?php foreach ( $sections as $i => $section ) : ?>
							<article class="page-section" id="<?php echo esc_attr( $section['id'] ); ?>">
								<span class="page-section__num" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span>
								<div class="content">
									<h2><?php echo esc_html( $section['title'] ); ?></h2>
									<?php echo wp_kses_post( $section['html'] ); ?>
								</div>
							</article>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php get_template_part('pages/front/how'); ?>

	<?php
	if ( $has_checkpoint ) get_template_part('pages/front/border');
	get_template_part('pages/front/reviews');
	get_template_part('pages/front/faq', null, [ 'title' => 'Вопросы об автобусах ' . $phrase, 'items' => autoline_hub_faq_items($hub) ]);
	get_template_part('pages/front/cta');
	?>
</main>

<?php get_footer(); ?>
