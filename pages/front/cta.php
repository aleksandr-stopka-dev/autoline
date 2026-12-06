<?php
defined('ABSPATH') || exit;

$title  = autoline_home_text('cta_title');
$text   = autoline_home_text('cta_text');
$phones = autoline_phones();
if ( !$title || !$phones ) return;
?>
<section class="cta">
	<div class="container cta__inner">
		<div class="cta__text">
			<span class="cta__icon" aria-hidden="true"><?php echo autoline_icon('phone', '', 46); ?></span>
			<div>
				<h2 class="h2 cta__title"><?php echo esc_html( $title ); ?></h2>
				<?php if ( $text ) : ?><p class="cta__lead"><?php echo esc_html( $text ); ?></p><?php endif; ?>
			</div>
		</div>
		<div class="cta__phones">
			<?php foreach ( $phones as $i => $phone ) : ?>
				<a class="cta__phone<?php echo $i ? ' cta__phone--outline' : ''; ?>" href="<?php echo esc_attr( $phone['href'] ); ?>">
					<?php if ( $phone['icon'] ) : ?><img src="<?php echo esc_url( $phone['icon'] ); ?>" alt="" width="30" height="30"><?php endif; ?>
					<span class="cta__phone-text">
						<span class="cta__phone-num"><?php echo esc_html( $phone['number'] ); ?></span>
						<?php if ( $phone['operator'] ) : ?><span class="cta__phone-op"><?php echo esc_html( $phone['operator'] ); ?></span><?php endif; ?>
					</span>
					<span class="cta__phone-call" aria-hidden="true"><?php echo autoline_icon('phone', '', 20); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
