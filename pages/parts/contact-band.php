<?php
defined('ABSPATH') || exit;

$phones     = autoline_phones();
$messengers = autoline_messengers_sorted();
$email      = $args['email'] ?? '';
$call_hint  = $args['call_hint'] ?? 'Диспетчер подскажет места, время и где садиться';
$write_hint = $args['write_hint'] ?? 'Ответим в мессенджере и забронируем место';
$hours      = autoline_dispatcher_hours();
if ( !$phones && !$messengers && !$email ) return;
?>
<div class="contacts__top">
	<?php if ( $phones ) : ?>
		<div class="contacts__call">
			<h2 class="contacts__title">Позвонить</h2>
			<p class="contacts__hint"><?php echo esc_html( $call_hint ); ?></p>
			<?php if ( $hours ) : ?>
				<p class="contacts__hours">Диспетчер: <span class="nowrap">ежедневно <?php echo esc_html( $hours['open'] . '–' . $hours['close'] ); ?></span></p>
			<?php endif; ?>
			<div class="contacts__phones">
				<?php foreach ( $phones as $phone ) : ?>
					<a class="contacts__phone" href="<?php echo esc_attr( $phone['href'] ); ?>">
						<?php if ( $phone['icon'] ) : ?><img src="<?php echo esc_url( $phone['icon'] ); ?>" alt="" width="32" height="32"><?php endif; ?>
						<span class="contacts__phone-text">
							<span class="contacts__phone-num"><?php echo esc_html( $phone['number'] ); ?></span>
							<?php if ( $phone['operator'] ) : ?><span class="contacts__phone-op"><?php echo esc_html( $phone['operator'] ); ?></span><?php endif; ?>
						</span>
						<span class="contacts__phone-call" aria-hidden="true"><?php echo autoline_icon( 'phone', '', 20 ); ?></span>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

	<?php if ( $messengers || $email ) : ?>
		<div class="card contacts__write">
			<h2 class="contacts__title">Написать</h2>
			<p class="contacts__hint contacts__hint--light"><?php echo esc_html( $write_hint ); ?></p>
			<div class="contacts__messengers">
				<?php foreach ( $messengers as $key => $messenger ) : ?>
					<a class="msg-sheet__item msg-sheet__item--<?php echo esc_attr( $key ); ?>" href="<?php echo esc_url( $messenger['url'] ); ?>" target="_blank" rel="noopener">
						<span class="msg-sheet__icon"><?php echo autoline_icon( $key, '', 22 ); ?></span>
						<span class="msg-sheet__text">
							<span class="msg-sheet__name"><?php echo esc_html( $messenger['label'] ); ?></span>
							<?php if ( !empty( $messenger['handle'] ) ) : ?><span class="msg-sheet__handle"><?php echo esc_html( $messenger['handle'] ); ?></span><?php endif; ?>
						</span>
						<?php echo autoline_icon( 'chevron-right', 'msg-sheet__arrow', 20 ); ?>
					</a>
				<?php endforeach; ?>
				<?php if ( $email ) : ?>
					<a class="msg-sheet__item msg-sheet__item--email" href="mailto:<?php echo esc_attr( antispambot( $email ) ); ?>">
						<span class="msg-sheet__icon"><?php echo autoline_icon( 'mail', '', 22 ); ?></span>
						<span class="msg-sheet__text">
							<span class="msg-sheet__name">Почта</span>
							<span class="msg-sheet__handle"><?php echo esc_html( antispambot( $email ) ); ?></span>
						</span>
						<?php echo autoline_icon( 'chevron-right', 'msg-sheet__arrow', 20 ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
	<?php endif; ?>
</div>
