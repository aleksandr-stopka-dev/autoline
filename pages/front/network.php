<?php
defined('ABSPATH') || exit;

$eyebrow = autoline_home_text('network_eyebrow');
$title   = autoline_home_text('network_title');
$lead    = autoline_home_text('network_lead');
$dnr     = autoline_lines( autoline_home('network_dnr') );
$lnr     = autoline_lines( autoline_home('network_lnr') );
$ru      = autoline_lines( autoline_home('network_ru') );
$cp      = [
	'label' => autoline_home_text('network_cp_label'),
	'title' => autoline_home_text('network_cp_title'),
	'text'  => autoline_home_text('network_cp_text'),
];

if ( !$dnr && !$lnr && !$ru ) return;

$chips = function($cities, $mod) {
	foreach ( $cities as $city ) {
		$url = function_exists('autoline_hub_url') ? autoline_hub_url( $city, 'from' ) : '';
		if ( $url ) {
			printf( '<a class="chip chip--%s chip--link" href="%s">%s</a>', esc_attr($mod), esc_url($url), esc_html($city) );
		} else {
			printf( '<span class="chip chip--%s">%s</span>', esc_attr($mod), esc_html($city) );
		}
	}
};
?>
<section class="network" id="network">
	<div class="container">
		<div class="section-head">
			<?php if ( $eyebrow ) : ?><span class="eyebrow"><?php echo esc_html( $eyebrow ); ?></span><?php endif; ?>
			<?php if ( $title ) : ?><h2 class="h2"><?php echo esc_html( $title ); ?></h2><?php endif; ?>
			<?php if ( $lead ) : ?><p class="lead"><?php echo esc_html( $lead ); ?></p><?php endif; ?>
		</div>

		<div class="network__grid">
			<?php if ( $dnr || $lnr ) : ?>
				<div class="card network__card">
					<?php if ( $dnr ) : ?>
						<div class="network__region"><span class="network__mark network__mark--dnr"></span><h3 class="h3 h3--text">ДНР</h3></div>
						<div class="network__chips"><?php $chips($dnr, 'dnr'); ?></div>
					<?php endif; ?>
					<?php if ( $lnr ) : ?>
						<div class="network__region<?php echo $dnr ? ' network__region--split' : ''; ?>"><span class="network__mark network__mark--lnr"></span><h3 class="h3 h3--text">ЛНР</h3></div>
						<div class="network__chips"><?php $chips($lnr, 'lnr'); ?></div>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $cp['title'] ) : ?>
				<div class="card card--dark network__cp">
					<svg viewBox="0 0 320 170" aria-hidden="true">
						<path d="M20 30 C110 30 110 85 160 85" stroke="#1C57D6" stroke-width="7" fill="none" stroke-linecap="round"/>
						<path d="M20 140 C110 140 110 85 160 85" stroke="#3DDC84" stroke-width="7" fill="none" stroke-linecap="round"/>
						<path d="M160 85 H300" stroke="#FFC21A" stroke-width="7" fill="none" stroke-linecap="round"/>
						<circle cx="20" cy="30" r="9" fill="#13161C" stroke="#1C57D6" stroke-width="4"/>
						<circle cx="20" cy="140" r="9" fill="#13161C" stroke="#3DDC84" stroke-width="4"/>
						<rect x="144" y="69" width="32" height="32" rx="9" fill="#FFFFFF"/>
						<path d="M152 85h16M160 77v16" stroke="#13161C" stroke-width="3" stroke-linecap="round"/>
						<circle cx="300" cy="85" r="9" fill="#13161C" stroke="#FFC21A" stroke-width="4"/>
						<text x="34" y="20" fill="#A9AFBA" font-family="Golos Text, sans-serif" font-size="12" font-weight="600">ДНР</text>
						<text x="34" y="164" fill="#A9AFBA" font-family="Golos Text, sans-serif" font-size="12" font-weight="600">ЛНР</text>
						<text x="262" y="66" fill="#A9AFBA" font-family="Golos Text, sans-serif" font-size="12" font-weight="600">Россия</text>
					</svg>
					<div class="network__cp-text">
						<?php if ( $cp['label'] ) : ?><span class="network__cp-label"><?php echo esc_html( $cp['label'] ); ?></span><?php endif; ?>
						<span class="network__cp-title"><?php echo esc_html( $cp['title'] ); ?></span>
						<?php if ( $cp['text'] ) : ?><span class="network__cp-desc"><?php echo esc_html( $cp['text'] ); ?></span><?php endif; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( $ru ) : ?>
				<div class="card network__card">
					<div class="network__region"><span class="network__mark network__mark--ru"></span><h3 class="h3 h3--text">Россия</h3></div>
					<div class="network__chips"><?php $chips($ru, 'ru'); ?></div>
					<svg class="network__sign" viewBox="0 0 280 110" aria-hidden="true">
						<rect x="132" y="50" width="7" height="60" fill="#545A64"/>
						<rect x="64" y="6" width="144" height="62" rx="9" fill="#1C57D6"/>
						<rect x="69" y="11" width="134" height="52" rx="6" fill="none" stroke="#FFFFFF" stroke-width="2"/>
						<text x="82" y="33" fill="#FFFFFF" font-family="Golos Text, sans-serif" font-weight="700" font-size="15"><?php echo esc_html( $ru[0] ); ?></text>
						<?php if ( isset($ru[1]) ) : ?>
							<text x="82" y="55" fill="#FFFFFF" font-family="Golos Text, sans-serif" font-weight="700" font-size="15"><?php echo esc_html( $ru[1] ); ?></text>
						<?php endif; ?>
						<path d="M176 22 l9 6 l-9 6 M164 28 h21" stroke="#FFFFFF" stroke-width="2.4" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
						<path d="M176 44 l9 6 l-9 6 M164 50 h21" stroke="#FFFFFF" stroke-width="2.4" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
					</svg>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>
