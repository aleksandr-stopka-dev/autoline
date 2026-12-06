<?php
defined('ABSPATH') || exit;

$eyebrow = autoline_home_text('border_eyebrow');
$title   = autoline_home_text('border_title');
$text    = autoline_home_text('border_text');
$button  = autoline_home_text('border_button');
$cards   = array_filter( autoline_home('border_cards') ?: [], fn($c) => trim($c['title'] ?? '') !== '' && trim($c['text'] ?? '') !== '' );
$phones  = autoline_phones();

if ( !$title && !$cards ) return;
?>
<section class="border-info" id="border">
	<div class="border-info__stripe" aria-hidden="true"></div>
	<div class="container border-info__grid">
		<div class="border-info__intro">
			<?php if ( $eyebrow ) : ?><span class="eyebrow eyebrow--yellow"><?php echo esc_html( $eyebrow ); ?></span><?php endif; ?>
			<?php if ( $title ) : ?><h2 class="h2"><?php echo esc_html( $title ); ?></h2><?php endif; ?>
			<?php if ( $text ) : ?><p class="border-info__text"><?php echo esc_html( $text ); ?></p><?php endif; ?>
			<?php if ( $button && $phones ) : ?>
				<div class="border-info__call">
					<?php if ( count( $phones ) === 1 ) : ?>
						<a class="btn btn--primary border-info__btn" href="<?php echo esc_attr( $phones[0]['href'] ); ?>"><?php echo esc_html( $button ); ?></a>
					<?php else : ?>
						<button class="btn btn--primary border-info__btn" type="button" aria-expanded="false" aria-controls="border-call" data-sheet-toggle><?php echo esc_html( $button ); ?></button>
						<?php echo autoline_call_sheet( $phones, 'border-call', 'border-info__sheet' ); ?>
					<?php endif; ?>
				</div>
			<?php endif; ?>
			<svg class="border-info__barrier" viewBox="0 0 460 150" aria-hidden="true">
				<rect x="0" y="128" width="460" height="22" fill="#1E222A"/>
				<rect x="40" y="40" width="34" height="90" rx="4" fill="#2A2F39"/>
				<rect x="36" y="32" width="42" height="14" rx="3" fill="#3A3F49"/>
				<circle cx="57" cy="62" r="8" fill="#3DDC84"/>
				<g transform="rotate(-12 57 92)">
					<rect x="57" y="84" width="380" height="16" rx="8" fill="#FFFFFF"/>
					<rect x="97" y="84" width="34" height="16" fill="#FFC21A"/>
					<rect x="171" y="84" width="34" height="16" fill="#FFC21A"/>
					<rect x="245" y="84" width="34" height="16" fill="#FFC21A"/>
					<rect x="319" y="84" width="34" height="16" fill="#FFC21A"/>
					<rect x="393" y="84" width="34" height="16" fill="#FFC21A"/>
				</g>
				<circle cx="57" cy="92" r="9" fill="#545A64"/>
			</svg>
		</div>

		<?php if ( $cards ) : ?>
			<div class="border-info__cards">
				<?php foreach ( $cards as $card ) : ?>
					<div class="border-info__card">
						<?php if ( !empty($card['icon']) ) echo autoline_icon($card['icon'], 'border-info__icon', 32); ?>
						<h3 class="border-info__card-title"><?php echo esc_html( $card['title'] ); ?></h3>
						<p class="border-info__card-text"><?php echo esc_html( $card['text'] ); ?></p>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
