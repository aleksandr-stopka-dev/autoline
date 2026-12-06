<?php
get_header();

while ( have_posts() ) : the_post();
	$route = autoline_route_full();
	if ( !$route ) continue;
?>

<main id="main" class="route-page">
	<?php
	get_template_part('pages/route/hero', null, [ 'route' => $route ]);
	get_template_part('pages/front/trust');
	get_template_part('pages/route/stops', null, [ 'route' => $route ]);
	get_template_part('pages/route/schedule', null, [ 'route' => $route ]);
	get_template_part('pages/front/fleet');
	get_template_part('pages/route/border', null, [ 'route' => $route ]);
	get_template_part('pages/front/reviews');
	get_template_part('pages/route/faq', null, [ 'route' => $route ]);
	get_template_part('pages/route/related', null, [ 'route' => $route ]);
	get_template_part('pages/route/about', null, [ 'route' => $route ]);
	get_template_part('pages/front/cta');
	?>
</main>

<?php
endwhile;

get_footer();
