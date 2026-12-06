<?php
defined('ABSPATH') || exit;

$title = autoline_home_text('how_title');
$steps = array_values( array_filter( autoline_home('how_steps') ?: [], fn($s) => trim($s['title'] ?? '') !== '' ) );
if ( !$steps ) return;
?>
<section class="how">
	<div class="container">
		<?php if ( $title ) : ?><h2 class="h2"><?php echo esc_html( $title ); ?></h2><?php endif; ?>
		<ol class="how__steps">
			<?php foreach ( $steps as $i => $step ) : ?>
				<li class="how__step">
					<span class="how__num<?php echo $i === count($steps) - 1 ? ' is-last' : ''; ?>" aria-hidden="true"><?php echo $i + 1; ?></span>
					<h3 class="h3 h3--text"><?php echo esc_html( $step['title'] ); ?></h3>
					<?php if ( !empty($step['text']) ) : ?><p class="how__text"><?php echo esc_html( $step['text'] ); ?></p><?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	</div>
</section>
