<?php
defined('ABSPATH') || exit;

$route   = $args['route'];
$region  = $args['region'];
$to_reg  = $args['to_reg'];
$reverse = $args['reverse'];
$more    = !empty($args['more']);
$daily   = $route['days'] === 'Ежедневно';
$label   = $route['from'] . ' — ' . $route['to'];
$street  = fn($v) => preg_replace( '/((?:^|\s)(?:ул|пр|пл|пер|б-р|ш)\.)\s+|(,)\s+(?=\d)|\s+(?=\p{L}$)/u', "$1$2\u{00A0}", (string) $v );
?>
<article class="dcard" data-id="<?php echo (int) $route['id']; ?>" data-from="<?php echo esc_attr( $route['from'] ); ?>" data-to="<?php echo esc_attr( $route['to'] ); ?>" data-region="<?php echo esc_attr( $region ); ?>"<?php echo $more ? ' data-more hidden' : ''; ?>>
	<header class="dcard__top">
		<div class="dcard__cities">
			<span class="chip chip--<?php echo esc_attr( $region ?: 'ru' ); ?>"><?php echo esc_html( $route['from'] ); ?></span>
			<?php echo autoline_icon('arrow', 'dcard__arrow', 16); ?>
			<span class="chip chip--<?php echo esc_attr( $to_reg ?: 'ru' ); ?>"><?php echo esc_html( $route['to'] ); ?></span>
		</div>
		<?php if ( $route['days'] ) : ?>
			<span class="dcard__days<?php echo $daily ? ' is-daily' : ''; ?>"><?php if ( $daily ) : ?><span class="status__dot" aria-hidden="true"></span><?php endif; ?><?php echo esc_html( $route['days'] ); ?></span>
		<?php endif; ?>
	</header>

	<div class="dcard__trip">
		<div class="dcard__point">
			<span class="dcard__time"><?php echo esc_html( $route['dep'] ); ?></span>
			<span class="dcard__street"><?php echo esc_html( $street( $route['fromStreet'] ?: $route['from'] ) ); ?></span>
		</div>
		<div class="dcard__line">
			<svg width="100%" aria-hidden="true" focusable="false" height="12" viewBox="0 0 120 12" preserveAspectRatio="none"><circle cx="6" cy="6" r="4" fill="none" stroke="#13161C" stroke-width="2"/><path d="M12 6h96" stroke="#13161C" stroke-width="2" stroke-dasharray="4 4" vector-effect="non-scaling-stroke"/><circle cx="114" cy="6" r="4" fill="#13161C"/></svg>
			<?php if ( $route['dur'] ) : ?><span class="dcard__dur"><?php echo esc_html( $route['dur'] ); ?></span><?php endif; ?>
		</div>
		<div class="dcard__point dcard__point--end">
			<span class="dcard__time"><?php echo esc_html( $route['arr'] ); ?></span>
			<span class="dcard__street"><?php echo esc_html( $street( $route['toStreet'] ?: $route['to'] ) ); ?></span>
		</div>
	</div>

	<?php if ( $route['vehicle'] || $route['note'] ) : ?>
		<ul class="dcard__facts">
			<?php if ( $route['vehicle'] ) : ?>
				<li class="dcard__vehicle"><?php get_template_part('pages/parts/vehicle-line', null, [ 'label' => $route['vehicle'], 'id' => 'tip-card-' . (int) $route['id'], 'compact' => true ]); ?></li>
			<?php endif; ?>
			<?php if ( $route['note'] ) : ?><li><?php echo autoline_icon('info', '', 18); ?><span><?php echo esc_html( $route['note'] ); ?></span></li><?php endif; ?>
		</ul>
	<?php endif; ?>

	<footer class="dcard__foot">
		<div class="dcard__price">
			<?php if ( $route['priceText'] ) : ?>
				<span class="dcard__price-label">Взрослый билет</span>
				<span class="dcard__price-value"><?php echo esc_html( $route['priceText'] ); ?></span>
			<?php endif; ?>
		</div>
		<a class="btn btn--primary dcard__btn" href="<?php echo esc_url( $route['url'] ); ?>" aria-label="<?php echo esc_attr( 'Забронировать рейс ' . $label ); ?>">Забронировать</a>
	</footer>

	<div class="dcard__links">
		<a class="link dcard__link" href="<?php echo esc_url( $route['url'] ); ?>">Подробнее о рейсе</a>
		<?php if ( $reverse ) : ?>
			<a class="dcard__back" href="<?php echo esc_url( $reverse['url'] ); ?>"><?php echo autoline_icon('swap', '', 16); ?><span>Обратно<?php echo $reverse['dep'] ? ' · ' . esc_html( $reverse['dep'] ) : ''; ?></span></a>
		<?php endif; ?>
	</div>
</article>
