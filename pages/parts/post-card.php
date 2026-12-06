<?php
defined('ABSPATH') || exit;

$item = get_post($args['post'] ?? null);
$tag  = $args['tag'] ?? 'h2';
?>
<article class="post-card">
	<div class="post-card__head">
		<span class="post-card__icon" aria-hidden="true"><?php echo autoline_icon( autoline_post_icon($item), '', 24 ); ?></span>
		<div class="post-card__meta">
			<time datetime="<?php echo esc_attr( get_the_date('c', $item) ); ?>"><?php echo esc_html( get_the_date('j F Y', $item) ); ?></time>
			<span><?php echo esc_html( autoline_reading_time($item) . ' мин чтения' ); ?></span>
		</div>
	</div>
	<<?php echo $tag; ?> class="post-card__title"><a class="post-card__link" href="<?php echo esc_url( get_permalink($item) ); ?>"><?php echo esc_html( autoline_glue( get_the_title($item) ) ); ?></a></<?php echo $tag; ?>>
	<p class="post-card__text"><?php echo esc_html( autoline_glue( get_the_excerpt($item) ) ); ?></p>
	<span class="post-card__more" aria-hidden="true">Читать статью<?php echo autoline_icon('arrow', '', 18); ?></span>
</article>
