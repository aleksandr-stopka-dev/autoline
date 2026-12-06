<?php get_header(); ?>

<main id="main" class="home">
	<?php
	foreach ( [ 'hero', 'trust', 'schedule', 'network', 'border', 'fleet', 'how', 'reviews', 'faq', 'cta' ] as $part ) {
		get_template_part( 'pages/front/' . $part );
	}
	?>
</main>

<?php get_footer(); ?>
