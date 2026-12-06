<?php
/*
 * Template Name: Контакты и реквизиты
 */
get_header();

$email      = trim( (string) autoline_option('email') );
$places     = array_values( array_filter( autoline_boarding_places(), fn( $p ) => $p['city'] !== 'Зоринск' ) );
$requisites = autoline_requisites();
?>

<main id="main" class="inner-page">
	<?php while ( have_posts() ) : the_post();
		get_template_part('pages/page/head');
	endwhile; ?>

	<section class="contacts section-padding">
		<div class="container">
			<?php get_template_part('pages/parts/contact-band', null, [ 'email' => $email ]); ?>

			<?php if ( $requisites ) : ?>
				<div class="contacts__requisites">
					<div class="contacts__req-head">
						<h2 class="contacts__title">Реквизиты</h2>
						<p class="contacts__hint contacts__hint--light">Нажмите на значение, чтобы скопировать</p>
					</div>
					<dl class="contacts__req-grid">
						<?php foreach ( $requisites as $label => $value ) : ?>
							<div class="contacts__req<?php echo mb_strlen( $value ) > 28 ? ' contacts__req--wide' : ''; ?>">
								<dt><?php echo esc_html( $label ); ?></dt>
								<dd>
									<button class="contacts__copy" type="button" data-copy="<?php echo esc_attr( $value ); ?>" aria-label="<?php echo esc_attr( 'Скопировать: ' . $label ); ?>">
										<span class="contacts__copy-value"><?php echo esc_html( $value ); ?></span>
										<span class="contacts__copy-icon" aria-hidden="true"><?php echo autoline_icon( 'copy', '', 18 ); ?><?php echo autoline_icon( 'check', '', 18 ); ?></span>
									</button>
								</dd>
							</div>
						<?php endforeach; ?>
					</dl>
				</div>
			<?php endif; ?>

			<?php if ( $places ) : ?>
				<div class="contacts__places-head">
					<div class="contacts__places-text">
						<h2 class="h2">Где садиться</h2>
						<p class="lead">Адреса посадки и время отправления. Точное место подтвердит диспетчер.</p>
					</div>
					<label class="contacts__search">
						<span class="visually-hidden">Найти город</span>
						<?php echo autoline_icon( 'pin', '', 20 ); ?>
						<input class="contacts__search-input" type="search" placeholder="Найти свой город" autocomplete="off" data-places-search>
					</label>
				</div>
				<div class="contacts__places" data-places>
					<?php foreach ( $places as $place ) :
						$times = [];
						foreach ( $place['routes'] as $r ) if ( $r['dep'] !== '' ) $times[ $r['dep'] ] = true;
						$times = array_keys( $times );
						usort( $times, fn( $a, $b ) => strnatcmp( str_pad( $a, 5, '0', STR_PAD_LEFT ), str_pad( $b, 5, '0', STR_PAD_LEFT ) ) );
						$hub = autoline_hub_url( $place['city'], 'from' );
					?>
						<article class="card contacts__place" data-place="<?php echo esc_attr( mb_strtolower( $place['city'] . ' ' . $place['address'] ) ); ?>">
							<header class="contacts__place-head">
								<span class="contacts__place-pin"><?php echo autoline_icon( 'pin', '', 20 ); ?></span>
								<h3 class="contacts__place-city"><?php echo esc_html( $place['city'] ); ?></h3>
							</header>
							<p class="contacts__place-addr"><?php echo esc_html( $place['address'] ); ?></p>
							<?php if ( $place['note'] ) : ?><p class="contacts__place-note"><?php echo esc_html( $place['note'] ); ?></p><?php endif; ?>
							<?php if ( $times ) : ?>
								<div class="contacts__times">
									<span class="contacts__times-label">Отправление</span>
									<?php foreach ( $times as $t ) : ?><span class="contacts__time"><?php echo esc_html( $t ); ?></span><?php endforeach; ?>
								</div>
							<?php endif; ?>
							<footer class="contacts__place-foot">
								<a class="contacts__map" href="<?php echo esc_url( $place['map'] ); ?>" target="_blank" rel="noopener"><?php echo autoline_icon( 'pin', '', 18 ); ?>На карте</a>
								<?php if ( $hub ) : ?><a class="contacts__hub" href="<?php echo esc_url( $hub ); ?>">Все рейсы <?php echo autoline_icon( 'arrow', '', 16 ); ?></a><?php endif; ?>
							</footer>
						</article>
					<?php endforeach; ?>
				</div>
				<p class="contacts__empty" data-places-empty hidden>Такого города нет в списке. Позвоните диспетчеру — подскажем, где сесть.</p>
			<?php endif; ?>
		</div>
	</section>

	<?php
	while ( have_posts() ) : the_post(); get_template_part('pages/page/content'); endwhile;
	get_template_part('pages/front/cta');
	?>
</main>

<?php get_footer(); ?>
