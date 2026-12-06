<?php
/*
 * Template Name: Граница и документы
 */
get_header(); ?>

<main id="main" class="inner-page">
	<?php while ( have_posts() ) : the_post();
		get_template_part('pages/page/head');
		get_template_part('pages/parts/picker', null, [ 'title' => 'Выберите рейс через КПП', 'sub' => 'Покажем время отправления, прибытия, цену и место посадки' ]);
		get_template_part('pages/page/content');
	endwhile; ?>

	<section class="contacts contacts--band">
		<div class="container">
			<?php get_template_part('pages/parts/contact-band', null, [
				'call_hint'  => 'Подскажем про документы, КПП и свободные места',
				'write_hint' => 'Напишите, откуда и куда едете, — забронируем место',
			]); ?>
		</div>
	</section>

	<?php
	get_template_part('pages/front/border');
	get_template_part('pages/front/faq');
	get_template_part('pages/front/cta');
	?>
</main>

<?php get_footer(); ?>
