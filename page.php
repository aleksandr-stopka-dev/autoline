<?php get_header(); ?>

<main id="main">
	<?php while ( have_posts() ) : the_post();
		get_template_part('pages/page/head');
		get_template_part('pages/page/content');
	endwhile; ?>

	<?php get_template_part('pages/front/cta'); ?>
</main>

<?php get_footer(); ?>
