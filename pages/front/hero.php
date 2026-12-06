<?php
defined('ABSPATH') || exit;

$badge      = autoline_home_text('hero_badge');
$title_from = autoline_home_text('hero_title_from');
$title_to   = autoline_home_text('hero_title_to');
$kicker     = autoline_home_text('hero_title_kicker');
$lead       = autoline_home_text('hero_lead');
$visitor    = autoline_visitor();
if ( in_array( $visitor['source'], [ 'keyword', 'param' ], true ) && $visitor['route'] ) {
	$title_from = $visitor['route']['from'];
	$title_to   = $visitor['route']['to'];
}
$min_price  = $visitor['personal'] && !empty($visitor['route']['price']) ? $visitor['route']['price'] : autoline_min_price();
$facts      = array_map( function( $f ) use ( $min_price ) {
	if ( ( $f['kind'] ?? '' ) === 'min_price' ) $f['value'] = $min_price ? 'от ' . autoline_price( $min_price ) : '';
	return $f;
}, autoline_home('hero_facts') ?: [] );
$facts      = array_filter( $facts, fn($f) => trim($f['value'] ?? '') !== '' );
$msg_label  = autoline_home_text('hero_messengers_label');
$messengers = autoline_messengers();
?>
<section class="hero" id="top">
	<svg class="hero__bg" viewBox="0 0 1440 640" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
		<path d="M-40 520 C 240 420, 420 600, 700 470 S 1180 300, 1500 360" fill="none" stroke="#1E222A" stroke-width="56" stroke-linecap="round"/>
		<path d="M-40 520 C 240 420, 420 600, 700 470 S 1180 300, 1500 360" fill="none" stroke="#3A3F49" stroke-width="2" stroke-dasharray="18 22"/>
		<path d="M-60 180 C 260 80, 520 260, 820 140 S 1260 40, 1520 110" fill="none" stroke="#191C23" stroke-width="40" stroke-linecap="round"/>
		<circle cx="700" cy="470" r="7" fill="#13161C" stroke="#FFC21A" stroke-width="3"/>
		<circle cx="1180" cy="330" r="7" fill="#13161C" stroke="#FFC21A" stroke-width="3"/>
		<circle cx="250" cy="452" r="7" fill="#13161C" stroke="#3A3F49" stroke-width="3"/>
	</svg>

	<div class="container hero__grid">
		<div class="hero__content">
			<?php if ( $badge ) : ?>
				<?php
				$badge_parts = array_values( array_filter( array_map( 'trim', explode( '·', $badge ) ), 'strlen' ) ); ?>
				<span class="hero__badge"><span class="status__dot"></span><span class="hero__badge-text"><?php
					foreach ( $badge_parts as $i => $part ) {
						if ( $i ) echo '<span class="hero__badge-sep" aria-hidden="true"> · </span>';
						echo '<span class="hero__badge-part">' . esc_html( $part ) . '</span>';
					}
				?></span></span>
			<?php endif; ?>

			<h1 class="hero__title">
				<?php if ( $kicker ) : ?><span class="hero__kicker"><?php echo esc_html( $kicker ); ?></span><?php endif; ?>
				<?php echo esc_html( $title_from ?: get_bloginfo('name') ); ?>
				<?php if ( $title_to ) : ?>
					<svg class="hero__arrows" viewBox="0 0 56 36" role="img" aria-label="и обратно"><path d="M4 11h44M38 3l10 8-10 8" fill="none" stroke="#FFC21A" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M52 25H8M18 17L8 25l10 8" fill="none" stroke="#FFC21A" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
					<?php echo esc_html( $title_to ); ?>
				<?php endif; ?>
			</h1>

			<?php if ( $lead ) : ?>
				<p class="hero__lead"><?php echo esc_html( $lead ); ?></p>
			<?php endif; ?>

			<?php if ( $facts ) : ?>
				<div class="hero__facts">
					<?php foreach ( $facts as $fact ) : ?>
						<div class="hero__fact">
							<span class="hero__fact-value<?php echo !empty($fact['accent']) ? ' is-accent' : ''; ?>"><?php echo esc_html( $fact['value'] ); ?></span>
							<?php if ( !empty($fact['label']) ) : ?>
								<span class="hero__fact-label"><?php echo esc_html( $fact['label'] ); ?></span>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ( $messengers ) : ?>
				<div class="hero__messengers">
					<?php if ( $msg_label ) : ?>
						<span class="hero__messengers-label"><?php echo esc_html( $msg_label ); ?></span>
					<?php endif; ?>
					<?php foreach ( $messengers as $key => $messenger ) : ?>
						<a class="messenger-link messenger-link--<?php echo esc_attr($key); ?>" href="<?php echo esc_url( $messenger['url'] ); ?>" target="_blank" rel="noopener">
							<?php echo autoline_icon($key, '', 18); ?><?php echo esc_html( $messenger['label'] ); ?>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<?php get_template_part('pages/front/booking'); ?>
	</div>

	<div class="road-strip" aria-hidden="true"></div>
</section>
