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
				<button class="btn btn--sm btn--outline reviews__btn reviews__btn--head" type="button" data-review-open aria-haspopup="dialog"><?php echo esc_html( $button ); ?></button>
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
				<button class="btn btn--sm btn--outline reviews__btn" type="button" data-review-open aria-haspopup="dialog"><?php echo esc_html( $button ); ?></button>
			</div>
		<?php endif; ?>
	</div>

	<?php if ( $button ) : ?>
		<dialog class="review-dialog" tabindex="-1" aria-labelledby="review-dialog-title" data-review-dialog>
			<form class="review-form" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>" method="post" novalidate data-review-form>
				<div class="review-form__head">
					<h2 class="review-form__title" id="review-dialog-title">Ваш отзыв</h2>
					<button class="review-form__close" type="button" data-review-close aria-label="Закрыть"><?php echo autoline_icon('close', '', 20); ?></button>
				</div>

				<label class="field" data-field="name">Имя
					<input class="field__input" type="text" name="name" autocomplete="name" placeholder="Как к вам обращаться" required>
					<span class="field__error" hidden></span>
				</label>
				<label class="field">Направление
					<input class="field__input" type="text" name="route_text" placeholder="Например, Луганск → Курск">
				</label>
				<label class="field" data-field="text">Отзыв
					<textarea class="field__input" name="text" rows="5" placeholder="Как прошла поездка?" required></textarea>
					<span class="field__error" hidden></span>
				</label>

				<?php autoline_antispam_fields(); ?>
				<?php autoline_consent_field(); ?>
				<input type="hidden" name="action" value="autoline_review">
				<?php wp_nonce_field('autoline_review', '_al_review_nonce', false); ?>

				<button class="btn btn--lg btn--primary btn--block" type="submit">Отправить отзыв</button>
				<p class="review-form__status" role="status" aria-live="polite" hidden></p>
			</form>
		</dialog>
	<?php endif; ?>
</section>
