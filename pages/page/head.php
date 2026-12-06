<?php
defined('ABSPATH') || exit;

$title  = $args['title'] ?? get_the_title();
$lead   = $args['lead'] ?? ( has_excerpt() ? get_the_excerpt() : '' );
$parent = $args['parent'] ?? null;
$meta   = $args['meta'] ?? '';
?>
<section class="archive-head">
	<div class="container archive-head__inner">
		<nav class="breadcrumbs" aria-label="Хлебные крошки">
			<a href="<?php echo esc_url( home_url('/') ); ?>">Главная</a>
			<span aria-hidden="true">/</span>
			<?php if ( $parent ) : ?>
				<a href="<?php echo esc_url( $parent['url'] ); ?>"><?php echo esc_html( $parent['name'] ); ?></a>
				<span aria-hidden="true">/</span>
			<?php endif; ?>
			<span aria-current="page"><?php echo esc_html( $title ); ?></span>
		</nav>
		<h1 class="hero__title"><?php echo esc_html( $title ); ?></h1>
		<?php if ( $lead ) : ?><p class="lead"><?php echo esc_html( $lead ); ?></p><?php endif; ?>
		<?php if ( $meta ) : ?><p class="archive-head__meta"><?php echo esc_html( $meta ); ?></p><?php endif; ?>
	</div>
</section>
