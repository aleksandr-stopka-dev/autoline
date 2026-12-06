<?php
defined('ABSPATH') || exit;

$route = $args['route'];
$back  = $route['return'];
$lists = array_filter([
	[ 'title' => 'Другие рейсы ' . autoline_city_phrase($route['from'], 'from'), 'mark' => 'from', 'items' => autoline_related_routes($route, 'from'), 'hub' => autoline_hub_url($route['from'], 'from') ],
	[ 'title' => 'Другие рейсы ' . autoline_city_phrase($route['to'], 'to'), 'mark' => 'to', 'items' => autoline_related_routes($route, 'to'), 'hub' => autoline_hub_url($route['to'], 'to') ],
], fn($l) => $l['items'] );

if ( !$back && !$lists ) return;

$route_note = fn($r) => implode( ' · ', array_filter([ $r['days'] === 'Ежедневно' ? 'Каждый день' : $r['days'], $r['dep'] ? 'в ' . $r['dep'] : '' ]) );
?>
<section class="related" id="routes">
	<div class="container">
		<div class="section-head section-head--row">
			<div class="section-head__text">
				<span class="eyebrow">Другие направления</span>
				<h2 class="h2">Обратно и в другие города</h2>
			</div>
			<a class="link section-head__link" href="<?php echo esc_url( get_post_type_archive_link('route') ); ?>">Все направления →</a>
		</div>

		<div class="related__grid">
			<?php if ( $back ) : ?>
				<a class="related__reverse" href="<?php echo esc_url( $back['url'] ); ?>">
					<svg class="related__road" viewBox="0 0 340 120" preserveAspectRatio="xMaxYMax slice" aria-hidden="true">
						<path d="M0 70 Q90 40 180 60 T340 50 L340 120 L0 120 Z" fill="#1E222A"/>
						<rect x="0" y="92" width="340" height="28" fill="#2A2F39"/>
						<path d="M0 106 H340" stroke="#FFC21A" stroke-width="3" stroke-dasharray="22 22"/>
					</svg>
					<span class="related__badge">Обратный рейс</span>
					<span class="related__info">
						<span class="related__name"><?php echo esc_html( $back['from'] . ' → ' . $back['to'] ); ?></span>
						<span class="related__meta"><?php echo esc_html( implode( ' · ', array_filter([ $route_note($back), $back['dur'] ? $back['dur'] . ' в пути' : '' ]) ) ); ?></span>
					</span>
					<span class="related__bottom">
						<span class="related__price"><?php echo esc_html( $back['priceText'] ); ?></span>
						<span class="related__go"><?php echo autoline_icon('arrow', '', 22); ?></span>
					</span>
				</a>
			<?php endif; ?>

			<?php foreach ( $lists as $list ) :  ?>
				<div class="related__list">
					<div class="related__list-head">
						<span class="related__mark related__mark--<?php echo esc_attr( $list['mark'] ); ?>"></span>
						<h3 class="related__list-title"><?php echo esc_html( $list['title'] ); ?></h3>
						<?php if ( $list['hub'] ) : ?><a class="link related__hub" href="<?php echo esc_url( $list['hub'] ); ?>">Все</a><?php endif; ?>
					</div>
					<div class="related__links">
						<?php foreach ( array_slice( $list['items'], 0, 3 ) as $item ) : ?>
							<a class="related__link" href="<?php echo esc_url( $item['url'] ); ?>">
								<span>
									<span class="related__link-name"><?php echo esc_html( $item['from'] . ' — ' . $item['to'] ); ?></span>
									<?php if ( $route_note($item) ) : ?><span class="related__link-note"><?php echo esc_html( $route_note($item) ); ?></span><?php endif; ?>
								</span>
								<?php echo autoline_icon('arrow', '', 18); ?>
							</a>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
