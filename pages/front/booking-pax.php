<?php defined('ABSPATH') || exit; ?>
<div class="field">
	<span id="pax-label">Пассажиров</span>
	<div class="stepper">
		<button class="stepper__btn" type="button" aria-label="Меньше пассажиров" data-pax="-1">−</button>
		<input class="stepper__input" type="number" name="pax" value="1" min="1" max="20" inputmode="numeric" aria-labelledby="pax-label">
		<button class="stepper__btn" type="button" aria-label="Больше пассажиров" data-pax="1">+</button>
	</div>
</div>
