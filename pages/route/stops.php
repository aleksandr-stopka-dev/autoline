<?php
defined('ABSPATH') || exit;

$route = $args['route'];

$ru_cities = [];
foreach ( autoline_lines( autoline_home('network_ru') ) as $line ) {
	foreach ( explode( '/', $line ) as $name ) $ru_cities[] = trim( $name );
}
$is_ru = fn($name) => in_array( trim( $name ), $ru_cities, true ) || ( autoline_city($name)['region'] ?? '' ) === 'ru';

$via = [];
foreach ( $route['stops'] as $stop ) {
	if ( trim($stop['city'] ?? '') === '' ) continue;
	$address = trim($stop['address'] ?? '');
	$via[] = [
		'time' => trim($stop['time'] ?? ''), 'name' => $stop['city'], 'addr' => $address, 'note' => trim($stop['note'] ?? ''), 'type' => 'stop',
		'map'  => autoline_map_url( $stop['city'], $address, $stop['coords'] ?? '' ),
	];
}

$cp_after = 0;
if ( $route['checkpoint'] ) {
	$from_ru = $is_ru( $route['from'] );
	foreach ( $via as $k => $stop ) {
		if ( $is_ru( $stop['name'] ) !== $from_ru ) break;
		$cp_after = $k + 1;
	}
}

$nodes = [[
	'time' => $route['dep'], 'name' => $route['from'], 'addr' => trim( $route['fromAddr'] . ' — посадка', ' —' ), 'note' => $route['fromNote'], 'type' => 'end',
	'map'  => autoline_map_url( $route['from'], $route['fromAddr'], $route['coords'] ),
]];
foreach ( $via as $k => $stop ) {
	if ( $route['checkpoint'] && $k === $cp_after ) $nodes[] = [ 'time' => '', 'name' => 'КПП ' . $route['checkpoint'], 'addr' => 'проверка документов', 'note' => '', 'type' => 'cp', 'map' => '' ];
	$nodes[] = $stop;
}
if ( $route['checkpoint'] && $cp_after >= count( $via ) ) $nodes[] = [ 'time' => '', 'name' => 'КПП ' . $route['checkpoint'], 'addr' => 'проверка документов', 'note' => '', 'type' => 'cp', 'map' => '' ];
$nodes[] = [
	'time' => $route['arr'], 'name' => $route['to'], 'addr' => trim( $route['toAddr'] . ' — конечная', ' —' ), 'note' => $route['toNote'], 'type' => 'end',
	'map'  => autoline_map_url( $route['to'], $route['toAddr'], $route['dropCoords'] ),
];

$rows = [ $nodes ];

$geometry = function( $row ) {
	$n   = count( $row );
	$pts = [];
	foreach ( array_values( $row ) as $i => $_ ) {
		$pts[] = [ 60 + $i * 880 / max( 1, $n - 1 ), 120 + 36 * sin( $i * 1.05 ) ];
	}
	$path = sprintf( 'M%.1f %.1f', $pts[0][0], $pts[0][1] );
	for ( $i = 0; $i < $n - 1; $i++ ) {
		$p0 = $pts[ max( 0, $i - 1 ) ];
		$p1 = $pts[ $i ];
		$p2 = $pts[ $i + 1 ];
		$p3 = $pts[ min( $n - 1, $i + 2 ) ];
		$path .= sprintf( ' C%.1f %.1f %.1f %.1f %.1f %.1f',
			$p1[0] + ( $p2[0] - $p0[0] ) / 6, $p1[1] + ( $p2[1] - $p0[1] ) / 6,
			$p2[0] - ( $p3[0] - $p1[0] ) / 6, $p2[1] - ( $p3[1] - $p1[1] ) / 6,
			$p2[0], $p2[1] );
	}
	return [ $pts, $path ];
};

$map_url = autoline_map_url( $route['from'], $route['fromAddr'], $route['coords'] );
?>
<section class="route-stops" id="stops">
	<div class="container">
		<div class="section-head">
			<span class="eyebrow">Маршрут и остановки</span>
			<h2 class="h2">Где садиться и где выходить</h2>
		</div>

		<div class="route-line">
			<?php foreach ( $rows as $row ) : [ $pts, $path ] = $geometry( $row ); $keys = array_keys( $row ); ?>
				<div class="route-line__stage">
					<svg class="route-line__svg" viewBox="0 0 1000 240" preserveAspectRatio="none" aria-hidden="true">
						<path d="<?php echo esc_attr( $path ); ?>" fill="none" stroke="#13161C" stroke-width="10" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
						<path d="<?php echo esc_attr( $path ); ?>" fill="none" stroke="#FFC21A" stroke-width="3" stroke-dasharray="10 10" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
					</svg>
					<ol class="route-line__nodes"<?php echo $keys[0] === 0 ? ' aria-label="' . esc_attr( 'Остановки рейса ' . $route['from'] . ' — ' . $route['to'] ) . '"' : ''; ?> start="<?php echo (int) $keys[0] + 1; ?>">
						<?php foreach ( array_values( $row ) as $j => $node ) : $i = $keys[ $j ]; ?>
							<?php $extra = count( $row ) > 5 && $j >= 3 && $j < count( $row ) - 1; ?>
							<li class="route-line__node route-line__node--<?php echo esc_attr( $node['type'] ); ?> <?php echo $j % 2 ? 'is-below' : 'is-above'; ?><?php echo $j === 0 ? ' is-first' : ( $j === count( $row ) - 1 ? ' is-last' : '' ); ?><?php echo $extra ? ' is-extra' : ''; ?>" style="left:<?php echo esc_attr( round( $pts[ $j ][0] / 10, 2 ) ); ?>%;top:<?php echo esc_attr( round( $pts[ $j ][1] / 240 * 100, 2 ) ); ?>%" tabindex="0">
								<span class="route-line__dot" aria-hidden="true"></span>
								<span class="route-line__label">
									<?php if ( $node['time'] ) : ?><span class="route-line__time"><?php echo esc_html( $node['time'] ); ?></span><?php endif; ?>
									<span class="route-line__name"><?php echo esc_html( $node['name'] ); ?></span>
									<?php if ( $node['addr'] || $node['note'] || $node['map'] ) : ?>
										<span class="route-line__more">
											<?php if ( $node['addr'] ) : ?><span class="route-line__addr"><?php echo esc_html( $node['addr'] ); ?></span><?php endif; ?>
											<?php if ( $node['note'] ) : ?><span class="route-line__note"><?php echo esc_html( $node['note'] ); ?></span><?php endif; ?>
											<?php if ( $node['map'] ) : ?><a class="route-line__map link" href="<?php echo esc_url( $node['map'] ); ?>" target="_blank" rel="noopener">На карте</a><?php endif; ?>
										</span>
									<?php endif; ?>
								</span>
							</li>
							<?php if ( count( $row ) > 5 && $j === 2 ) : ?>
								<li class="route-line__fold"><button class="route-line__expand" type="button" aria-expanded="false" data-route-expand>Показать все остановки (<?php echo count( $row ); ?>)</button></li>
							<?php endif; ?>
						<?php endforeach; ?>
					</ol>
				</div>
			<?php endforeach; ?>

			<div class="route-line__bar">
				<span class="route-line__place">
					<?php echo autoline_icon('pin', '', 18); ?>
					Посадка: <?php echo esc_html( trim( $route['from'] . ', ' . $route['fromAddr'], ', ' ) ); ?>
				</span>
				<a class="link route-line__link" href="<?php echo esc_url( $map_url ); ?>" target="_blank" rel="noopener">Открыть на карте →</a>
			</div>
		</div>
	</div>
</section>
