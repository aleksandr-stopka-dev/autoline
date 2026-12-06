<?php
defined('ABSPATH') || exit;

$route = $args['route'];

$when = $route['days'] === 'Ежедневно' ? 'каждый день' : ( $route['days'] ? 'по дням: ' . $route['days'] : '' );
$lead = array_filter([
	trim( 'Рейс ' . implode( ' ', array_filter([ $when, $route['dep'] ? 'в ' . $route['dep'] : '' ]) ) . ( $route['checkpoint'] ? ' через КПП ' . $route['checkpoint'] : '' ) ),
	$route['vehicle'],
	$route['baggage'] ? 'багаж: ' . mb_strtolower( mb_substr($route['baggage'], 0, 1) ) . mb_substr($route['baggage'], 1) : '',
]);
$lead_text = $lead && ( $when || $route['dep'] || $route['checkpoint'] ) ? implode( '. ', array_map( fn($s) => mb_strtoupper( mb_substr($s, 0, 1) ) . mb_substr($s, 1), $lead ) ) . '.' : '';

$facts = array_filter([
	'Отправление' => $route['dep'],
	'Прибытие'    => $route['arr'],
	'В пути'      => $route['dur'],
	'Цена'        => $route['priceText'],
]);
?>
<section class="hero hero--route" id="top">
	<svg class="hero__bg" viewBox="0 0 1440 640" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
		<path d="M-40 520 C 240 420, 420 600, 700 470 S 1180 300, 1500 360" fill="none" stroke="#1E222A" stroke-width="56" stroke-linecap="round"/>
		<path d="M-40 520 C 240 420, 420 600, 700 470 S 1180 300, 1500 360" fill="none" stroke="#3A3F49" stroke-width="2" stroke-dasharray="18 22"/>
		<path d="M-60 180 C 260 80, 520 260, 820 140 S 1260 40, 1520 110" fill="none" stroke="#191C23" stroke-width="40" stroke-linecap="round"/>
		<circle cx="700" cy="470" r="7" fill="#13161C" stroke="#FFC21A" stroke-width="3"/>
		<circle cx="1180" cy="330" r="7" fill="#13161C" stroke="#FFC21A" stroke-width="3"/>
		<circle cx="250" cy="452" r="7" fill="#13161C" stroke="#3A3F49" stroke-width="3"/>
	</svg>

	<div class="container hero__wrap">
		<nav class="breadcrumbs" aria-label="Хлебные крошки">
			<a href="<?php echo esc_url( home_url('/') ); ?>">Главная</a>
			<span aria-hidden="true">/</span>
			<a href="<?php echo esc_url( get_post_type_archive_link('route') ); ?>">Маршруты</a>
			<span aria-hidden="true">/</span>
			<span aria-current="page"><?php echo esc_html( $route['from'] . ' — ' . $route['to'] ); ?></span>
		</nav>

		<div class="hero__grid hero__grid--route">
			<div class="hero__content">
				<h1 class="hero__title">Автобус <?php echo esc_html( $route['from'] . "\u{A0}— " . $route['to'] ); ?></h1>

				<?php if ( $lead_text ) : ?>
					<p class="hero__lead"><?php echo esc_html( $lead_text ); ?></p>
				<?php endif; ?>

				<div class="hero__extras hero__chips">
				<?php get_template_part('pages/parts/vehicle-line', null, [ 'label' => preg_replace( '/\s·\s\d+\s\S+$/u', '', (string) $route['vehicle'] ), 'vehicle' => $route['vehicles'][0] ?? null, 'id' => 'tip-route' ]); ?>
				<?php get_template_part('pages/front/assurances', null, [ 'inline' => true ]); ?>
				</div>

				<?php if ( $facts ) : ?>
					<div class="hero__facts hero__facts--route">
						<?php foreach ( $facts as $label => $value ) : ?>
							<div class="hero__fact">
								<span class="hero__fact-label"><?php echo esc_html( $label ); ?></span>
								<span class="hero__fact-value<?php echo $label === 'Цена' ? ' is-accent' : ''; ?>"><?php echo esc_html( $value ); ?></span>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<div class="hero__extras">

				<?php if ( $route['return'] ) : $back = $route['return']; $back_meta = array_values( array_filter( [ $back['days'] ?? '', $back['dep'] && $back['arr'] ? $back['dep'] . "\u{00A0}→\u{00A0}" . $back['arr'] : ( $back['dep'] ?? '' ), $back['priceText'] ?? '' ] ) ); ?>
					<a class="back-trip" href="<?php echo esc_url( $back['url'] ); ?>">
						<span class="back-trip__icon" aria-hidden="true"><?php echo autoline_icon( 'swap', '', 20 ); ?></span>
						<span class="back-trip__text">
							<span class="back-trip__label">Обратный рейс</span>
							<span class="back-trip__route"><span class="nowrap"><?php echo esc_html( $back['from'] ); ?>&nbsp;→</span> <?php echo esc_html( $back['to'] ); ?></span>
							<?php if ( $back_meta ) : ?><span class="back-trip__meta"><?php foreach ( $back_meta as $k => $part ) : ?><span class="nowrap"><?php echo esc_html( $part ) . ( $k < count( $back_meta ) - 1 ? ' ·' : '' ); ?></span> <?php endforeach; ?></span><?php endif; ?>
						</span>
						<span class="back-trip__go" aria-hidden="true"><?php echo autoline_icon( 'arrow', '', 18 ); ?></span>
					</a>
				<?php endif; ?>
				</div>

			</div>

			<?php get_template_part('pages/front/booking', null, [ 'route' => $route ]); ?>
		</div>
	</div>

	<div class="road-strip" aria-hidden="true"></div>
</section>
