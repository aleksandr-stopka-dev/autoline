<?php
defined('ABSPATH') || exit;

$eyebrow  = autoline_home_text('fleet_eyebrow');
$title    = autoline_home_text('fleet_title');
$stats    = array_filter( autoline_home('fleet_stats') ?: [], fn($s) => trim($s['value'] ?? '') !== '' );
$text     = autoline_home_text('fleet_text');
$link     = autoline_home_text('fleet_link_text');
$fleet_url = autoline_fleet_url();
$features = array_filter( autoline_home('fleet_features') ?: [], fn($f) => trim($f['label'] ?? '') !== '' );

if ( !$title && !$stats && !$text ) return;
?>
<section class="fleet" id="fleet">
	<div class="container">
		<div class="section-head">
			<?php if ( $eyebrow ) : ?><span class="eyebrow"><?php echo esc_html( $eyebrow ); ?></span><?php endif; ?>
			<?php if ( $title ) : ?><h2 class="h2"><?php echo esc_html( $title ); ?></h2><?php endif; ?>
		</div>

		<div class="fleet__scene">
			<svg class="fleet__bg" viewBox="0 0 1200 440" preserveAspectRatio="xMidYMax slice" aria-hidden="true">
				<circle cx="980" cy="120" r="90" fill="#FFC21A" opacity="0.9"/>
				<path d="M0 330 Q200 260 420 300 T860 270 T1200 250 L1200 440 L0 440 Z" fill="#1E222A"/>
				<path d="M0 370 Q260 330 560 352 T1200 330 L1200 440 L0 440 Z" fill="#191C23"/>
				<rect x="0" y="388" width="1200" height="52" fill="#2A2F39"/>
				<path d="M0 414 H1200" stroke="#FFC21A" stroke-width="5" stroke-dasharray="48 48"/>
			</svg>
			<?php get_template_part('pages/front/svg-van'); ?>

			<div class="fleet__info">
				<?php if ( $stats ) : ?>
					<div class="fleet__stats">
						<?php foreach ( $stats as $stat ) : ?>
							<div class="fleet__stat">
								<span class="fleet__stat-value<?php echo !empty($stat['accent']) ? ' is-accent' : ''; ?>"><?php echo esc_html( $stat['value'] ); ?></span>
								<?php if ( !empty($stat['label']) ) : ?><span class="fleet__stat-label"><?php echo esc_html( $stat['label'] ); ?></span><?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<?php if ( $text ) : ?><p class="fleet__text"><?php echo esc_html( $text ); ?></p><?php endif; ?>
				<?php if ( $link && $fleet_url ) : ?><a class="fleet__link" href="<?php echo esc_url( $fleet_url ); ?>"><?php echo esc_html( $link ); ?></a><?php endif; ?>
			</div>
		</div>

		<?php if ( $features ) : ?>
			<div class="fleet__features">
				<?php foreach ( $features as $feature ) : ?>
					<span class="fleet__feature">
						<?php if ( !empty($feature['icon']) ) echo autoline_icon($feature['icon'], '', 20); ?>
						<?php echo esc_html( $feature['label'] ); ?>
					</span>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
