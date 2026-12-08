<?php
defined('ABSPATH') || exit;

$routes = autoline_all_routes();
if ( !$routes ) return;

$title   = $args['title'] ?? '';
$sub     = $args['sub'] ?? '';
$bare    = !empty( $args['bare'] );
$finder  = !empty( $args['finder'] );
$quick   = (int) ( $args['quick'] ?? ( $finder ? 6 : 4 ) );
$popular = autoline_home_routes();
$badge   = autoline_booking_badge();
$current = $popular[0] ?? $routes[0];
$place   = fn($note, $address) => autoline_ucfirst( implode( ', ', array_filter([ $note, $address ]) ) );

$data = array_map( fn($r) => [
	'from'     => $r['from'],
	'to'       => $r['to'],
	'dep'      => $r['dep'],
	'arr'      => $r['arr'],
	'dur'      => $r['dur'],
	'price'    => $r['priceText'],
	'fromAddr' => $place( $r['fromNote'], $r['fromAddr'] ),
	'toAddr'   => $place( $r['toNote'], $r['toAddr'] ),
	'url'      => $r['url'],
], $routes );

$order     = array_keys( autoline_cities() );
$sort      = function( $list ) use ( $order ) {
	$list = array_values( array_unique( $list ) );
	usort( $list, fn($a, $b) => (int) array_search( $a, $order, true ) <=> (int) array_search( $b, $order, true ) );
	return $list;
};
$from_list = $sort( array_column( $routes, 'from' ) );
$to_list   = $sort( array_column( $routes, 'to' ) );
$reachable = array_column( array_filter( $routes, fn($r) => $r['from'] === $current['from'] ), 'to' );
?>
<?php if ( !$bare ) : ?><section class="picker-section">
	<div class="container"><?php endif; ?>
		<div class="picker" data-picker>
			<div class="picker__form">
				<?php if ( $badge['title'] ) : ?><span class="booking__badge"><span class="booking__badge-title"><?php echo esc_html( $badge['title'] ); ?></span><?php if ( $badge['text'] ) : ?><span class="booking__badge-text"><?php echo esc_html( $badge['text'] ); ?></span><?php endif; ?></span><?php endif; ?>
				<?php if ( $finder ) : ?>
					<div class="finder__head">
						<span class="finder__icon" aria-hidden="true"><?php echo autoline_icon('ticket', '', 22); ?></span>
						<div>
							<h2 class="finder__title"><?php echo esc_html( $title ); ?></h2>
							<?php if ( $sub ) : ?><p class="finder__sub"><?php echo esc_html( $sub ); ?></p><?php endif; ?>
						</div>
					</div>
				<?php else : ?>
					<?php if ( $title ) : ?><h2 class="picker__title"><?php echo esc_html( $title ); ?></h2><?php endif; ?>
					<?php if ( $sub ) : ?><p class="picker__sub"><?php echo esc_html( $sub ); ?></p><?php endif; ?>
				<?php endif; ?>

				<div class="finder__pair picker__pair">
					<label class="field">
						<span class="field__label">Откуда</span>
						<span class="field__select">
							<select class="field__input" data-picker-from>
								<?php foreach ( $from_list as $city ) : ?><option value="<?php echo esc_attr( $city ); ?>"<?php selected( $city, $current['from'] ); ?>><?php echo esc_html( $city ); ?></option><?php endforeach; ?>
							</select>
							<?php echo autoline_icon('chevron-down', 'field__chevron', 20); ?>
						</span>
					</label>
					<button class="booking__swap finder__swap" type="button" data-picker-swap aria-label="Поменять города местами"><?php echo autoline_icon('swap', '', 20); ?></button>
					<label class="field">
						<span class="field__label">Куда</span>
						<span class="field__select">
							<select class="field__input" data-picker-to>
								<?php foreach ( $to_list as $city ) : ?><option value="<?php echo esc_attr( $city ); ?>"<?php selected( $city, $current['to'] ); ?><?php echo in_array( $city, $reachable, true ) ? '' : ' disabled hidden'; ?>><?php echo esc_html( $city ); ?></option><?php endforeach; ?>
							</select>
							<?php echo autoline_icon('chevron-down', 'field__chevron', 20); ?>
						</span>
					</label>
				</div>

				<?php if ( $popular ) : ?>
					<div class="<?php echo $finder ? 'finder__quick' : 'picker__quick'; ?>">
						<span class="<?php echo $finder ? 'finder__quick-label' : 'picker__quick-label'; ?>">Часто выбирают</span>
						<?php if ( $finder ) : ?><div class="finder__quick-list"><?php endif; ?>
						<?php foreach ( array_slice( $popular, 0, $quick ) as $q ) : ?>
							<button class="<?php echo $finder ? 'finder__quick-item' : 'picker__chip'; ?>" type="button" data-picker-quick data-from="<?php echo esc_attr( $q['from'] ); ?>" data-to="<?php echo esc_attr( $q['to'] ); ?>"><span class="nowrap"><?php echo esc_html( $q['from'] . ' — ' . $q['to'] ); ?></span></button>
						<?php endforeach; ?>
						<?php if ( $finder ) : ?></div><?php endif; ?>
					</div>
				<?php endif; ?>
			</div>

			<div class="picker__result" aria-live="polite">
				<div class="picker__trip">
					<div class="picker__point">
						<span class="picker__time" data-p="dep"><?php echo esc_html( $current['dep'] ); ?></span>
						<span class="picker__city" data-p="from"><?php echo esc_html( $current['from'] ); ?></span>
						<span class="picker__addr" data-p="fromAddr"><?php echo esc_html( $place( $current['fromNote'], $current['fromAddr'] ) ); ?></span>
					</div>
					<div class="picker__line">
						<span class="picker__dur" data-p="dur"><?php echo esc_html( $current['dur'] ); ?></span>
						<svg width="100%" height="12" aria-hidden="true" focusable="false"><circle cx="6" cy="6" r="4" fill="none" stroke="#FFC21A" stroke-width="2"/><line x1="24" y1="6" x2="100%" y2="6" transform="translate(-12 0)" stroke="#FFC21A" stroke-width="2" stroke-dasharray="4 4"/><circle transform="translate(-6 0)" cx="100%" cy="6" r="4" fill="#FFC21A"/></svg>
						<span class="picker__direct">без пересадок</span>
					</div>
					<div class="picker__point picker__point--end">
						<span class="picker__time" data-p="arr"><?php echo esc_html( $current['arr'] ); ?></span>
						<span class="picker__city" data-p="to"><?php echo esc_html( $current['to'] ); ?></span>
						<span class="picker__addr" data-p="toAddr"><?php echo esc_html( $place( $current['toNote'], $current['toAddr'] ) ); ?></span>
					</div>
				</div>
				<div class="picker__foot">
					<div class="picker__price">
						<span class="picker__price-label">Взрослый билет</span>
						<span class="picker__price-value" data-p="price"><?php echo esc_html( $current['priceText'] ); ?></span>
					</div>
					<a class="btn btn--lg btn--primary picker__btn" href="<?php echo esc_url( $current['url'] ); ?>" data-p-link>Забронировать место<?php echo autoline_icon('arrow', '', 20); ?></a>
				</div>
			</div>

			<script type="application/json" data-picker-routes><?php echo wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ); ?></script>
		</div>
<?php if ( !$bare ) : ?>	</div>
</section><?php endif; ?>
