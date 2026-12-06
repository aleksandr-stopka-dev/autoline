<?php
get_header();

$blog = autoline_blog_page();
?>

<main id="main" class="inner-page">
	<?php while ( have_posts() ) : the_post();
		get_template_part('pages/page/head', null, [
			'parent' => $blog ? [ 'name' => get_the_title($blog), 'url' => get_permalink($blog) ] : null,
			'lead'   => has_excerpt() ? get_the_excerpt() : '',
			'meta'   => 'Обновлено ' . get_the_modified_date('j F Y'),
		]);
		get_template_part('pages/page/content');

		$more = get_posts([ 'post_type' => 'post', 'posts_per_page' => 3, 'post__not_in' => [ get_the_ID() ], 'orderby' => 'rand', 'no_found_rows' => true ]);
		if ( $more ) : ?>
			<section class="blog blog--more">
				<div class="container">
					<h2 class="h2">Читайте также</h2>
					<div class="blog__grid">
						<?php foreach ( $more as $item ) : ?>
							<?php get_template_part('pages/parts/post-card', null, [ 'post' => $item, 'tag' => 'h3' ]); ?>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
		<?php endif;
	endwhile;

	get_template_part('pages/front/cta'); ?>
</main>

<?php get_footer(); ?>
