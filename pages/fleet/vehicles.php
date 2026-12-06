<?php
defined('ABSPATH') || exit;

$vehicles = autoline_vehicles();
if ( !$vehicles ) return;

$features   = array_filter( autoline_home('fleet_features') ?: [], fn($f) => trim($f['label'] ?? '') !== '' );
$notice     = autoline_vehicle_notice();
$routes_url = get_post_type_archive_link('route');
?>
<section class="fleet-page">
	<div class="container">
		<div class="vehicle-list">
			<?php foreach ( $vehicles as $vehicle ) :
				$photos = $vehicle['photos'];
				$routes = autoline_vehicle_routes( $vehicle['slug'], 4 );
			?>
				<article class="vehicle" id="<?php echo esc_attr( $vehicle['slug'] ); ?>">
					<?php if ( $photos ) : ?>
						<div class="vehicle__gallery" data-gallery>
							<figure class="vehicle__stage">
								<img src="<?php echo esc_url( $photos[0]['src'] ); ?>" alt="<?php echo esc_attr( $photos[0]['alt'] ); ?>" width="<?php echo (int) $photos[0]['w']; ?>" height="<?php echo (int) $photos[0]['h']; ?>" loading="lazy" decoding="async" data-gallery-main>
							</figure>
							<?php if ( count($photos) > 1 ) : ?>
								<div class="vehicle__thumbs">
									<?php foreach ( $photos as $i => $photo ) : ?>
										<button class="vehicle__thumb<?php echo $i === 0 ? ' is-active' : ''; ?>" type="button" aria-label="<?php echo esc_attr( $photo['alt'] ); ?>" aria-pressed="<?php echo $i === 0 ? 'true' : 'false'; ?>" data-gallery-thumb data-src="<?php echo esc_url( $photo['src'] ); ?>" data-alt="<?php echo esc_attr( $photo['alt'] ); ?>">
											<img src="<?php echo esc_url( $photo['small'] ); ?>" alt="" width="160" height="100" loading="lazy" decoding="async">
										</button>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<div class="vehicle__info">
						<div class="vehicle__tags">
							<?php if ( $vehicle['kind'] ) : ?><span class="vehicle__tag"><?php echo esc_html( $vehicle['kind'] ); ?></span><?php endif; ?>
							<?php if ( $vehicle['seats'] ) : ?><span class="vehicle__tag vehicle__tag--seats"><?php echo esc_html( $vehicle['seats'] . ' ' . autoline_seats_word_plain( (int) $vehicle['seats'] ) ); ?></span><?php endif; ?>
						</div>
						<h2 class="h2 vehicle__name"><?php echo esc_html( $vehicle['name'] ); ?></h2>
						<?php if ( $vehicle['text'] ) : ?><p class="vehicle__text"><?php echo esc_html( $vehicle['text'] ); ?></p><?php endif; ?>

						<?php if ( $routes ) : ?>
							<div class="vehicle__routes">
								<span class="vehicle__routes-label">Работает на рейсах</span>
								<?php foreach ( $routes as $route ) : ?>
									<a class="vehicle__route" href="<?php echo esc_url( $route['url'] ); ?>"><?php echo esc_html( $route['from'] . ' → ' . $route['to'] ); ?></a>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>

						<?php if ( $routes_url ) : ?>
							<div class="vehicle__actions">
								<a class="btn btn--primary" href="<?php echo esc_url( $routes_url ); ?>">Выбрать рейс и купить билет</a>
							</div>
						<?php endif; ?>
					</div>
				</article>
			<?php endforeach; ?>
		</div>

		<?php if ( $features ) : ?>
			<ul class="vehicle__features vehicle__features--all">
				<?php foreach ( $features as $feature ) : ?>
					<li><?php if ( !empty($feature['icon']) ) echo autoline_icon($feature['icon'], '', 18); ?><?php echo esc_html( $feature['label'] ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( $notice ) : ?>
			<p class="fleet-page__notice"><?php echo autoline_icon('info', '', 20); ?><span><?php echo esc_html( $notice ); ?></span></p>
		<?php endif; ?>
	</div>
</section>
