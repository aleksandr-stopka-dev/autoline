<?php
defined('ABSPATH') || exit;

$reviews = autoline_reviews();
$limit   = (int) ( $args['limit'] ?? 3 );
if ( $limit > 0 ) $reviews = array_slice( $reviews, 0, $limit );

$title  = autoline_home_text('reviews_title');
$button = autoline_home_text('reviews_button');
?>
<section class="reviews" id="reviews">
	<div class="container">
		<div class="section-head section-head--row">
			<?php if ( $title ) : ?><h2 class="h2"><?php echo esc_html( $title ); ?></h2><?php endif; ?>
			<?php if ( $button ) : ?>
				<a class="btn btn--sm btn--outline reviews__btn reviews__btn--head" href="<?php echo esc_url( AUTOLINE_REVIEWS_URL ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $button ); ?></a>
			<?php endif; ?>
		</div>

		<div class="reviews__grid">
			<?php foreach ( $reviews as $review ) : ?>
				<figure class="review">
					<svg class="review__quote" width="44" height="34" viewBox="0 0 44 34" aria-hidden="true"><path d="M0 34V20C0 8 6 1 18 0v7c-6 1-9 5-9 11h9v16zM26 34V20C26 8 32 1 44 0v7c-6 1-9 5-9 11h9v16z" fill="#FFC21A"/></svg>
					<blockquote class="review__text"><?php echo esc_html( $review['text'] ); ?></blockquote>
					<figcaption class="review__meta">
						<?php if ( $review['name'] ) : ?><span class="review__name"><?php echo esc_html( $review['name'] ); ?></span><?php endif; ?>
						<?php if ( $review['route'] ) : ?><span class="review__route"><?php echo esc_html( $review['route'] ); ?></span><?php endif; ?>
					</figcaption>
				</figure>
			<?php endforeach; ?>
		</div>

		<?php if ( $button ) : ?>
			<div class="reviews__more">
				<a class="btn btn--sm btn--outline reviews__btn" href="<?php echo esc_url( AUTOLINE_REVIEWS_URL ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $button ); ?></a>
			</div>
		<?php endif; ?>
	</div>
</section>
