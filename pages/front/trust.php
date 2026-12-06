<?php
defined('ABSPATH') || exit;

$items = array_filter( autoline_home('trust_items') ?: [], fn($i) => trim($i['title'] ?? '') !== '' );
if ( !$items ) return;
?>
<section class="trust">
	<div class="container">
		<div class="trust__grid">
			<?php foreach ( $items as $item ) : ?>
				<div class="trust__item">
					<?php if ( !empty($item['icon']) ) : ?>
						<span class="trust__icon"><?php echo autoline_icon($item['icon'], '', 26); ?></span>
					<?php endif; ?>
					<div class="trust__body">
						<span class="trust__title"><?php echo esc_html( $item['title'] ); ?></span>
						<?php if ( !empty($item['text']) ) : ?>
							<span class="trust__text"><?php echo esc_html( $item['text'] ); ?></span>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
