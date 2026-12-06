<?php
defined('ABSPATH') || exit;

if ( trim( wp_strip_all_tags( get_the_content() ) ) === '' ) return;

$html  = apply_filters( 'the_content', get_the_content() );
$parts = preg_split( '/(?=<h2[\s>])/i', $html );
$intro = preg_match( '/^\s*<h2[\s>]/i', $parts[0] ) ? '' : array_shift( $parts );

$sections = [];
foreach ( $parts as $i => $part ) {
	preg_match( '/<h2[^>]*>(.*?)<\/h2>/is', $part, $m );
	$sections[] = [
		'id'    => 'razdel-' . ( $i + 1 ),
		'title' => trim( wp_strip_all_tags( $m[1] ?? '' ) ),
		'html'  => $part,
	];
}

$phones = autoline_phones();
?>
<section class="page section-padding">
	<div class="container">
		<?php if ( count( $sections ) < 2 ) : ?>
			<div class="page__body content"><?php echo $html; ?></div>
		<?php else : ?>
			<div class="page__layout">
				<aside class="page__aside">
					<nav class="page__toc" aria-label="Содержание">
						<p class="page__toc-title">Содержание</p>
						<ol>
							<?php foreach ( $sections as $i => $section ) : ?>
								<li><a href="#<?php echo esc_attr( $section['id'] ); ?>"><span><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span><?php echo esc_html( $section['title'] ); ?></a></li>
							<?php endforeach; ?>
						</ol>
					</nav>
					<?php if ( $phones ) : ?>
						<div class="page__help">
							<p class="page__help-title">Остались вопросы?</p>
							<p class="page__help-text">Диспетчер ответит по телефону</p>
							<?php foreach ( $phones as $phone ) echo autoline_phone_link( $phone, 'page__help-phone', 22 ); ?>
						</div>
					<?php endif; ?>
				</aside>

				<div class="page__main">
					<?php if ( trim( wp_strip_all_tags( $intro ) ) !== '' ) : ?>
						<div class="page__intro content"><?php echo $intro; ?></div>
					<?php endif; ?>
					<?php foreach ( $sections as $i => $section ) : ?>
						<article class="page-section" id="<?php echo esc_attr( $section['id'] ); ?>">
							<span class="page-section__num" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span>
							<div class="content"><?php echo $section['html']; ?></div>
						</article>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>
	</div>
</section>
