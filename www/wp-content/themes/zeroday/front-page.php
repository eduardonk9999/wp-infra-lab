<?php
/**
 * Homepage: destaque + últimas + seções por categoria.
 */
get_header();

get_template_part('template-parts/home/hero');

echo '<div class="container">';
zeroday_anuncio('home');
echo '</div>';

// Últimas notícias (pula o post do hero).
$hero_id = null;
$ultimo  = get_posts(array('numberposts' => 1));
if ($ultimo) {
	$hero_id = $ultimo[0]->ID;
}

$ultimas = new WP_Query(array(
	'posts_per_page'      => 6,
	'ignore_sticky_posts' => true,
	'post__not_in'        => $hero_id ? array($hero_id) : array(),
));

if ($ultimas->have_posts()) : ?>
	<section class="secao-categoria secao-ultimas">
		<div class="container">
			<header class="secao-categoria__header">
				<h2 class="secao-categoria__title"><span class="brand-prompt">&gt;</span> Últimas</h2>
			</header>

			<div class="grid-cards">
				<?php
				while ($ultimas->have_posts()) :
					$ultimas->the_post();
					get_template_part('template-parts/cards/card-post');
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		</div>
	</section>
<?php endif;

// Seções fixas da home, uma por editoria (anúncio in-feed no meio).
foreach (array('invasoes', 'ctf', 'bug-bounty', 'vulnerabilidades') as $i => $slug) {
	if ($i === 2) {
		echo '<div class="container">';
		zeroday_anuncio('infeed');
		echo '</div>';
	}
	get_template_part('template-parts/home/secao-categoria', null, array(
		'slug'    => $slug,
		'excluir' => $hero_id ? array($hero_id) : array(),
	));
}

get_footer();
