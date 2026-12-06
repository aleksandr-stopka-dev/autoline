	<?php
	$phones      = autoline_phones();
	$messengers  = autoline_messengers();
	$booking_url = autoline_booking_url();
	$email       = autoline_email();
	$requisites  = array_filter([
		'name'    => trim( (string) autoline_option('carrier_name') ),
		'inn'     => autoline_option('inn')  ? 'ИНН ' . autoline_option('inn') : '',
		'ogrn'    => autoline_option('ogrn') ? 'ОГРН ' . autoline_option('ogrn') : '',
		'license' => autoline_option('license') ? 'Лицензия ' . autoline_option('license') : '',
	]);
	$founded = (int) autoline_option('founded_year');
	$year    = (int) wp_date('Y');
	?>

	<footer class="footer">
		<div class="container">
			<div class="footer__grid">
				<div class="footer__col footer__col--brand">
					<?php if ( is_front_page() ) : ?>
						<span class="logo footer__logo"><?php echo autoline_logo(40); ?></span>
					<?php else : ?>
						<a class="logo footer__logo" href="<?php echo esc_url( home_url('/') ); ?>"><?php echo autoline_logo(40); ?></a>
					<?php endif; ?>

					<?php if ( $messengers ) : ?>
						<div class="footer__messengers">
							<?php foreach ( $messengers as $key => $messenger ) : ?>
								<a class="footer__messenger footer__messenger--<?php echo esc_attr( $key ); ?>" href="<?php echo esc_url( $messenger['url'] ); ?>" aria-label="<?php echo esc_attr( $messenger['label'] ); ?>" target="_blank" rel="noopener">
									<?php echo autoline_icon($key, '', 20); ?>
								</a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>

				<?php if ( $requisites ) : ?>
					<div class="footer__col">
						<span class="footer__title">Перевозчик</span>
						<?php foreach ( $requisites as $line ) : ?>
							<span><?php echo esc_html( $line ); ?></span>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<?php if ( $email || $phones ) : ?>
					<div class="footer__col">
						<span class="footer__title">Контакты</span>
						<?php if ( $phones ) : ?>
							<div class="footer__phones">
								<?php foreach ( $phones as $phone ) echo autoline_phone_link($phone, 'footer__phone'); ?>
							</div>
						<?php endif; ?>
						<?php if ( $email ) : ?>
							<a class="footer__email" href="mailto:<?php echo esc_attr( antispambot( $email ) ); ?>"><?php echo antispambot( esc_html( $email ) ); ?></a>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<?php if ( has_nav_menu('footer_menu') ) :
					$footer_menu = wp_get_nav_menu_object( get_nav_menu_locations()['footer_menu'] ?? 0 );
					$footer_menu_title = $footer_menu ? $footer_menu->name : ''; ?>
					<nav class="footer__col" aria-label="<?php echo esc_attr( $footer_menu_title ?: 'Меню' ); ?>">
						<?php if ( $footer_menu_title ) : ?><span class="footer__title"><?php echo esc_html( $footer_menu_title ); ?></span><?php endif; ?>
						<?php wp_nav_menu([
							'theme_location' => 'footer_menu',
							'container'      => false,
							'menu_class'     => 'footer__menu',
							'depth'          => 1,
							'fallback_cb'    => false,
						]); ?>
					</nav>
				<?php endif; ?>
			</div>
		</div>

		<div class="container">
			<div class="footer__bottom">
				<span>© <?php echo esc_html( ($founded && $founded < $year ? $founded . '–' : '') . $year . ' ' . get_bloginfo('name') ); ?></span>
				<?php if ( autoline_captcha_enabled() ) : ?><span class="footer__captcha">Формы защищены <a href="https://yandex.ru/legal/smartcaptcha_notice/" target="_blank" rel="noopener nofollow">Yandex SmartCaptcha</a></span><?php endif; ?>
				<span class="footer__dev" data-nosnippet>
					Разработка сайта —
					<a href="https://stopka-dev.com" target="_blank" rel="noopener">stopka-dev.com</a>
				</span>
			</div>
		</div>
	</footer>

<?php $float_msgs = autoline_messengers_sorted(); ?>
<?php if ( $phones || $float_msgs ) : ?>
	<div class="float-chat">
		<div class="msg-sheet float-chat__sheet" id="float-sheet" hidden>
			<p class="msg-sheet__title">Как вам удобнее?</p>
			<?php foreach ( $float_msgs as $key => $msg ) : ?>
				<a class="msg-sheet__item msg-sheet__item--<?php echo esc_attr( $key ); ?>" href="<?php echo esc_url( $msg['url'] ); ?>" target="_blank" rel="noopener">
					<span class="msg-sheet__icon"><?php echo autoline_icon( $key, '', 22 ); ?></span>
					<span class="msg-sheet__text">
						<span class="msg-sheet__name"><?php echo esc_html( $msg['label'] ); ?></span>
						<?php if ( !empty( $msg['handle'] ) ) : ?><span class="msg-sheet__handle"><?php echo esc_html( $msg['handle'] ); ?></span><?php endif; ?>
					</span>
					<?php echo autoline_icon( 'chevron-right', 'msg-sheet__arrow', 20 ); ?>
				</a>
			<?php endforeach; ?>
			<?php foreach ( $phones as $phone ) : ?>
				<a class="msg-sheet__item" href="<?php echo esc_attr( $phone['href'] ); ?>">
					<span class="msg-sheet__icon msg-sheet__icon--op">
						<?php if ( $phone['icon'] ) : ?><img src="<?php echo esc_url( $phone['icon'] ); ?>" alt="" width="28" height="28"><?php else : echo autoline_icon( 'phone', '', 22 ); endif; ?>
					</span>
					<span class="msg-sheet__text">
						<span class="msg-sheet__name nowrap"><?php echo esc_html( $phone['number'] ); ?></span>
						<?php if ( $phone['operator'] ) : ?><span class="msg-sheet__handle">Позвонить · <?php echo esc_html( $phone['operator'] ); ?></span><?php endif; ?>
					</span>
					<?php echo autoline_icon( 'chevron-right', 'msg-sheet__arrow', 20 ); ?>
				</a>
			<?php endforeach; ?>
		</div>
		<button class="float-chat__btn" type="button" aria-expanded="false" aria-controls="float-sheet" data-sheet-toggle>
			<?php echo autoline_icon( 'message', '', 22 ); ?><span class="float-chat__text">Написать или позвонить</span>
		</button>
	</div>
<?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>
