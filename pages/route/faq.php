<?php
defined('ABSPATH') || exit;

$route = $args['route'];
$name  = $route['from'] . ' — ' . $route['to'];
$items = autoline_route_faq_items( $route );
if ( !$items ) return;
?>
<section class="faq" id="faq">
	<div class="container faq__inner">
		<h2 class="h2">Вопросы о рейсе <span class="nowrap"><?php echo esc_html( $name ); ?></span></h2>
		<div class="faq__list">
			<?php foreach ( $items as $i => $item ) : ?>
				<details class="faq__item" <?php echo $i === 0 ? 'open' : ''; ?>>
					<summary class="faq__question">
						<?php echo esc_html( str_replace( ' — ', "\u{A0}— ", $item['question'] ) ); ?>
						<span class="faq__icon" aria-hidden="true"></span>
					</summary>
					<p class="faq__answer"><?php echo preg_replace( '/(\d) (?=\d{3}(?!\d)|₽)/u', "$1\u{A0}", wp_kses( $item['answer'], [ 'br' => [] ] ) ); ?></p>
				</details>
			<?php endforeach; ?>
		</div>
	</div>
</section>
