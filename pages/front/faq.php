<?php
defined('ABSPATH') || exit;

$title = $args['title'] ?? autoline_home_text('faq_title');
$items = array_values( array_filter( $args['items'] ?? ( autoline_home('faq') ?: [] ), fn($f) => trim($f['question'] ?? '') !== '' && trim($f['answer'] ?? '') !== '' ) );
if ( !$items ) return;
?>
<section class="faq" id="faq">
	<div class="container faq__inner">
		<?php if ( $title ) : ?><h2 class="h2"><?php echo esc_html( $title ); ?></h2><?php endif; ?>
		<div class="faq__list">
			<?php foreach ( $items as $i => $item ) : ?>
				<details class="faq__item" <?php echo $i === 0 ? 'open' : ''; ?>>
					<summary class="faq__question">
						<?php echo esc_html( $item['question'] ); ?>
						<span class="faq__icon" aria-hidden="true"></span>
					</summary>
					<p class="faq__answer"><?php echo wp_kses( $item['answer'], [ 'br' => [] ] ); ?></p>
				</details>
			<?php endforeach; ?>
		</div>
	</div>
</section>
