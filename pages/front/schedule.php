<?php
defined('ABSPATH') || exit;

$custom = isset($args['routes']);
$routes = $custom ? $args['routes'] : autoline_home_routes();
if ( !$routes ) return;

$eyebrow   = $custom ? '' : autoline_home_text('schedule_eyebrow');
$title     = $custom ? (string) ( $args['title'] ?? '' ) : autoline_home_text('schedule_title');
$link_text = $custom ? '' : autoline_home_text('schedule_link_text');
$link_url  = $custom ? '' : autoline_home_text('schedule_link_url');
$limit     = (int) ( $args['limit'] ?? 0 );
$total     = count( $routes );
$collapse  = $limit > 0 && $total > $limit;
?>
<section class="schedule" id="schedule"<?php echo $collapse ? ' data-schedule' : ''; ?>>
	<div class="container">
		<?php if ( $eyebrow || $title ) : ?>
		<div class="section-head section-head--row">
			<div class="section-head__text">
				<?php if ( $eyebrow ) : ?><span class="eyebrow"><?php echo esc_html( $eyebrow ); ?></span><?php endif; ?>
				<?php if ( $title ) : ?><h2 class="h2"><?php echo esc_html( $title ); ?></h2><?php endif; ?>
			</div>
			<?php if ( $link_text && $link_url ) : ?>
				<a class="link section-head__link" href="<?php echo esc_url( $link_url ); ?>"><?php echo esc_html( $link_text ); ?></a>
			<?php endif; ?>
		</div>
		<?php endif; ?>

		<?php if ( $collapse ) : ?>
			<p class="schedule__status" data-schedule-status aria-live="polite" hidden></p>
		<?php endif; ?>

		<div class="schedule__table" role="table" aria-label="Расписание рейсов">
			<div class="schedule__row schedule__row--head" role="row">
				<span role="columnheader">Направление</span>
				<span role="columnheader">Отправление</span>
				<span role="columnheader">Прибытие</span>
				<span role="columnheader">В пути</span>
				<span role="columnheader">Цена</span>
				<span role="columnheader"><span class="visually-hidden">Бронь</span></span>
			</div>

			<?php foreach ( array_values( $routes ) as $i => $route ) :
				$note = implode( ' · ', array_filter([ $route['days'], $route['note'] ]) );
				$more = $collapse && $i >= $limit;
			?>
				<div class="schedule__row" role="row" data-from="<?php echo esc_attr( $route['from'] ); ?>" data-to="<?php echo esc_attr( $route['to'] ); ?>"<?php echo $more ? ' data-more hidden' : ''; ?>>
					<div class="schedule__route" role="cell">
						<a class="schedule__name" href="<?php echo esc_url( $route['url'] ); ?>"><?php echo esc_html( $route['from'] . ' → ' . $route['to'] ); ?></a>
						<?php if ( $note ) : ?><span class="schedule__note"><?php echo esc_html( $note ); ?></span><?php endif; ?>
					</div>
					<span class="schedule__time" role="cell"><span class="schedule__label">Отправление</span><?php echo esc_html( $route['dep'] ); ?></span>
					<svg class="schedule__line" width="64" height="12" viewBox="0 0 64 12" aria-hidden="true"><circle cx="6" cy="6" r="4" fill="none" stroke="#13161C" stroke-width="2"/><path d="M12 6h40" stroke="#13161C" stroke-width="2" stroke-dasharray="4 4"/><circle cx="58" cy="6" r="4" fill="#13161C"/></svg>
					<span class="schedule__time" role="cell"><span class="schedule__label">Прибытие</span><?php echo esc_html( $route['arr'] ); ?></span>
					<span class="schedule__dur" role="cell"><?php echo esc_html( $route['dur'] ); ?></span>
					<span class="schedule__price" role="cell"><?php echo esc_html( $route['priceText'] ); ?></span>
					<span role="cell" class="schedule__action">
						<a class="btn btn--sm btn--dark schedule__btn" href="<?php echo esc_url( $route['url'] ); ?>" aria-label="<?php echo esc_attr( 'Выбрать рейс ' . $route['from'] . ' — ' . $route['to'] ); ?>">Выбрать</a>
					</span>
				</div>
			<?php endforeach; ?>
		</div>

		<?php if ( $collapse ) : ?>
			<p class="schedule__empty" data-schedule-empty hidden>По этому направлению рейса нет. Попробуйте обратное направление или позвоните диспетчеру — подскажем ближайший вариант.</p>
			<div class="schedule__foot">
				<button class="btn btn--outline schedule__more" type="button" data-schedule-more aria-expanded="false">Показать все направления (<?php echo (int) $total; ?>)</button>
			</div>
		<?php endif; ?>
	</div>
</section>
