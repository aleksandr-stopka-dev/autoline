<?php
defined('ABSPATH') || exit;

$route = $args['route'];
if ( !$route['checkpoint'] ) return;

$notes   = array_slice( array_filter( autoline_home('border_cards') ?: [], fn($c) => trim($c['text'] ?? '') !== '' ), 0, 2 );
$granica = get_page_by_path('granica');
$link    = $granica ? get_permalink($granica) : home_url('/#border');
?>
<section class="route-border">
	<div class="container">
		<div class="route-border__box">
			<div class="route-border__stripe" aria-hidden="true"></div>
			<div class="route-border__grid">
				<div class="route-border__head">
					<h2 class="route-border__title">КПП на этом рейсе</h2>
					<p class="route-border__cp">КПП <?php echo esc_html( $route['checkpoint'] ); ?></p>
				</div>
				<?php foreach ( $notes as $note ) : ?>
					<div class="route-border__note">
						<?php if ( !empty($note['icon']) ) echo autoline_icon($note['icon'], '', 28); ?>
						<span><?php echo esc_html( $note['text'] ); ?></span>
					</div>
				<?php endforeach; ?>
				<a class="btn btn--primary route-border__btn" href="<?php echo esc_url( $link ); ?>">Всё о КПП и документах →</a>
			</div>
		</div>
	</div>
</section>
