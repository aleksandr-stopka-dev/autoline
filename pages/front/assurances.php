<?php
defined('ABSPATH') || exit;

$items = autoline_assurances();
if ( !$items ) return;
?>
<ul class="assure<?php echo !empty($args['inline']) ? ' assure--inline' : ''; ?>">
	<?php foreach ( $items as $item ) : ?>
		<li class="assure__item">
			<?php if ( !empty($item['icon']) ) : ?><span class="assure__icon"><?php echo autoline_icon($item['icon'], '', 22); ?></span><?php endif; ?>
			<span class="assure__body">
				<span class="assure__title"><?php echo esc_html( $item['title'] ); ?></span>
				<?php if ( !empty($item['text']) ) : ?><span class="assure__text"><?php echo esc_html( $item['text'] ); ?></span><?php endif; ?>
			</span>
		</li>
	<?php endforeach; ?>
</ul>
