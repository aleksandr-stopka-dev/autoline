<?php
defined('ABSPATH') || exit;

$label   = trim( (string) ( $args['label'] ?? '' ) );
$bind    = $args['bind'] ?? '';
$vehicle = $args['vehicle'] ?? null;
$id      = $args['id'] ?? 'tip';
$notice  = autoline_vehicle_notice();
$fleet   = autoline_fleet_url();
$photo   = $vehicle['photos'][0] ?? null;
if ( $label === '' && !$bind ) return;
?>
<div class="vehicle-line<?php echo !empty($args['compact']) ? ' vehicle-line--compact' : ''; ?>"<?php echo $label === '' ? ' hidden' : ''; ?> data-vehicle-line>
	<?php if ( $photo ) : ?>
		<img class="vehicle-line__photo" src="<?php echo esc_url( $photo['small'] ); ?>" alt="" width="56" height="35" loading="lazy" decoding="async">
	<?php else : ?>
		<span class="vehicle-line__icon"><?php echo autoline_icon('bus', '', 20); ?></span>
	<?php endif; ?>
	<span class="vehicle-line__text">
		<?php if ( empty($args['compact']) ) : ?><span class="vehicle-line__label">Машина на рейсе</span><?php endif; ?>
		<?php if ( $fleet && !$bind ) : ?>
			<a class="vehicle-line__name" href="<?php echo esc_url( $fleet ); ?>"><?php echo esc_html( $label ); ?></a>
		<?php else : ?>
			<span class="vehicle-line__name"<?php echo $bind ? ' data-trip="' . esc_attr( $bind ) . '"' : ''; ?>><?php echo esc_html( $label ); ?></span>
		<?php endif; ?>
	</span>
	<?php if ( $notice ) : ?>
		<span class="info-tip">
			<button class="info-tip__btn" type="button" aria-expanded="false" aria-controls="<?php echo esc_attr( $id ); ?>" aria-label="Машина может быть заменена" data-tip-toggle><?php echo autoline_icon('info', '', 18); ?></button>
			<span class="info-tip__pop" id="<?php echo esc_attr( $id ); ?>" role="tooltip"><?php echo esc_html( $notice ); ?></span>
		</span>
	<?php endif; ?>
</div>
