<?php
defined('ABSPATH') || exit;

$phones     = autoline_phones();
?>
<section class="lead-band" id="lead">
	<svg class="lead-band__bg" viewBox="0 0 1440 520" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
		<path d="M-40 420 C 240 330, 420 480, 700 380 S 1180 240, 1500 290" fill="none" stroke="#1E222A" stroke-width="56" stroke-linecap="round"/>
		<path d="M-40 420 C 240 330, 420 480, 700 380 S 1180 240, 1500 290" fill="none" stroke="#3A3F49" stroke-width="2" stroke-dasharray="18 22"/>
		<path d="M-60 140 C 260 50, 520 200, 820 110 S 1260 30, 1520 90" fill="none" stroke="#191C23" stroke-width="40" stroke-linecap="round"/>
	</svg>
	<div class="container lead-band__inner">
		<div class="lead-band__text">
			<span class="lead-band__eyebrow">Не нашли свой город?</span>
			<h2 class="h2 lead-band__title">Подберём рейс за&nbsp;пару минут</h2>
			<p class="lead-band__lead">Напишите, откуда и куда едете, и оставьте номер. Диспетчер найдёт ближайший рейс или подскажет пересадку и перезвонит.</p>

			<?php if ( $phones ) : ?>
				<div class="lead-band__phones">
					<?php foreach ( $phones as $phone ) : ?>
						<a class="lead-band__phone" href="<?php echo esc_attr( $phone['href'] ); ?>">
							<?php if ( $phone['icon'] ) : ?><img src="<?php echo esc_url( $phone['icon'] ); ?>" alt="" width="28" height="28"><?php endif; ?>
							<span><span class="lead-band__phone-num"><?php echo esc_html( $phone['number'] ); ?></span><?php if ( $phone['operator'] ) : ?><span class="lead-band__phone-op"><?php echo esc_html( $phone['operator'] ); ?></span><?php endif; ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<form class="lead-form" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>" method="post" novalidate data-lead>
			<h3 class="lead-form__title">Оставьте заявку</h3>
			<label class="field">Откуда и куда
				<input class="field__input" type="text" name="wish" maxlength="120" placeholder="Например, Макеевка — Белгород">
			</label>
			<label class="field" data-field="phone">Телефон
				<input class="field__input" type="tel" name="phone" autocomplete="tel" placeholder="+7 ___ ___-__-__" required>
				<span class="field__error" hidden></span>
			</label>
			<?php autoline_antispam_fields(); ?>
			<?php autoline_consent_field(); ?>
			<input type="hidden" name="action" value="autoline_booking">
			<?php wp_nonce_field('autoline_booking', '_al_nonce', false); ?>
			<button class="btn btn--lg btn--primary btn--block" type="submit">Подобрать рейс <?php echo autoline_icon('arrow', '', 20); ?><span class="btn__loader" aria-hidden="true"><span class="btn__spinner"></span>Отправляем заявку</span></button>
			<p class="lead-form__status" role="status" aria-live="polite" hidden></p>
			<p class="lead-form__hint">Номер нужен только для связи по рейсу.</p>
		</form>
	</div>
	<div class="road-strip" aria-hidden="true"></div>
</section>
