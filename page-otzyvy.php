<?php
/*
 * Template Name: Отзывы
 */
get_header();
?>

<main id="main" class="inner-page">
	<?php while ( have_posts() ) : the_post();
		get_template_part('pages/page/head');
	endwhile;

	get_template_part('pages/front/reviews', null, [ 'limit' => 0 ]);
	?>

	<?php
	while ( have_posts() ) : the_post(); get_template_part('pages/page/content'); endwhile;
	get_template_part('pages/front/cta');
	?>
</main>

<?php get_footer(); ?>
