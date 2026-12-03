<?php
/**
 * Seção da home com os últimos posts de uma categoria.
 * Uso: get_template_part('template-parts/home/secao-categoria', null, ['slug' => 'ctf']);
 */
$slug = $args['slug'] ?? '';
$cat  = $slug ? get_category_by_slug($slug) : null;

if (!$cat) {
	return;
}

$query = new WP_Query(array(
	'posts_per_page'      => 3,
	'cat'                 => $cat->term_id,
	'ignore_sticky_posts' => true,
	'post__not_in'        => $args['excluir'] ?? array(),
));

if (!$query->have_posts()) {
	return;
}
?>
<section class="secao-categoria secao-categoria--<?php echo esc_attr($cat->slug); ?>">
	<div class="container">
		<header class="secao-categoria__header">
			<h2 class="secao-categoria__title">
				<span class="brand-prompt">&gt;</span> <?php echo esc_html($cat->name); ?>
			</h2>
			<a class="secao-categoria__more" href="<?php echo esc_url(get_category_link($cat)); ?>">ver tudo &rarr;</a>
		</header>

		<div class="grid-cards">
			<?php
			while ($query->have_posts()) :
				$query->the_post();
				get_template_part('template-parts/cards/card-post');
			endwhile;
			wp_reset_postdata();
			?>
		</div>
	</div>
</section>
