<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">

    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
	<a class="skip-link" href="#main">К содержимому</a>

	<?php
	$phones      = autoline_phones();
	$messengers  = autoline_messengers();
	$logo_tag    = is_front_page() ? 'span' : 'a';
	$logo_href   = is_front_page() ? '' : ' href="' . esc_url( home_url('/') ) . '"';
	?>

	<header class="header">
		<div class="container">
			<div class="header__inner">
				<<?php echo $logo_tag . $logo_href; ?> class="logo header__logo">
					<?php echo autoline_logo(40); ?>
				</<?php echo $logo_tag; ?>>

				<?php if ( has_nav_menu('header_menu') ) : ?>
					<nav class="header__nav" aria-label="Основное меню">
						<?php wp_nav_menu([
							'theme_location' => 'header_menu',
							'container'      => false,
							'menu_class'     => 'header__menu',
							'depth'          => 1,
							'fallback_cb'    => false,
						]); ?>
					</nav>
				<?php endif; ?>

				<div class="header__actions">
					<?php if ( $phones ) : ?>
						<div class="header__phones">
							<?php foreach ( $phones as $phone ) echo autoline_phone_link($phone, 'header__phone'); ?>
						</div>
					<?php endif; ?>

					<a class="btn btn--sm btn--primary header__book" href="<?php echo esc_url( get_post_type_archive_link( 'route' ) ); ?>">Забронировать</a>

					<?php if ( $phones ) : ?>
						<div class="header__call">
							<?php if ( count( $phones ) === 1 ) : ?>
								<a class="header__call-btn" href="<?php echo esc_attr( $phones[0]['href'] ); ?>" aria-label="Позвонить"><?php echo autoline_icon('phone', '', 20); ?></a>
							<?php else : ?>
								<button class="header__call-btn" type="button" aria-label="Позвонить" aria-expanded="false" aria-controls="header-call" data-sheet-toggle><?php echo autoline_icon('phone', '', 20); ?></button>
								<?php echo autoline_call_sheet( $phones, 'header-call', 'header__sheet' ); ?>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<button class="header__burger" type="button" aria-label="Открыть меню" aria-expanded="false" aria-controls="mobile-menu" data-menu-toggle>
						<?php echo autoline_icon('menu', 'header__burger-open', 20); ?>
						<?php echo autoline_icon('close', 'header__burger-close', 20); ?>
					</button>
				</div>
			</div>
		</div>

		<div class="mobile-menu" id="mobile-menu" hidden>
			<div class="container">
				<?php if ( has_nav_menu('header_menu') ) : ?>
					<nav aria-label="Основное меню">
						<?php wp_nav_menu([
							'theme_location' => 'header_menu',
							'container'      => false,
							'menu_class'     => 'mobile-menu__list',
							'depth'          => 1,
							'fallback_cb'    => false,
						]); ?>
					</nav>
				<?php endif; ?>

				<?php if ( $phones ) : ?>
					<div class="mobile-menu__phones">
						<?php foreach ( $phones as $phone ) echo autoline_phone_link($phone, 'mobile-menu__phone', 24); ?>
					</div>
				<?php endif; ?>

				<?php if ( $messengers ) : ?>
					<div class="mobile-menu__messengers">
						<?php foreach ( $messengers as $key => $messenger ) : ?>
							<a class="messenger-link messenger-link--<?php echo esc_attr($key); ?>" href="<?php echo esc_url( $messenger['url'] ); ?>" target="_blank" rel="noopener">
								<?php echo autoline_icon($key, '', 18); ?><?php echo esc_html( $messenger['label'] ); ?>
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<a class="btn btn--lg btn--primary btn--block" href="<?php echo esc_url( get_post_type_archive_link( 'route' ) ); ?>" data-menu-close>Забронировать</a>
			</div>
		</div>
	</header>
