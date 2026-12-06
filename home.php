<?php
get_header();

$blog = autoline_blog_page();
?>

<main id="main" class="inner-page">
	<?php get_template_part('pages/page/head', null, [
		'title' => $blog ? get_the_title($blog) : get_bloginfo('name'),
		'lead'  => $blog && has_excerpt($blog) ? get_the_excerpt($blog) : '',
	]); ?>

	<section class="blog section-padding">
		<div class="container">
			<?php if ( have_posts() ) : ?>
				<div class="blog__grid">
					<?php while ( have_posts() ) : the_post(); ?>
						<?php get_template_part('pages/parts/post-card', null, [ 'post' => get_post() ]); ?>
					<?php endwhile; ?>
				</div>
				<?php the_posts_pagination([ 'mid_size' => 1, 'prev_text' => 'Назад', 'next_text' => 'Дальше', 'class' => 'blog__pager' ]); ?>
			<?php endif; ?>
		</div>
	</section>

	<?php get_template_part('pages/front/cta'); ?>
</main>

<?php get_footer(); ?>
