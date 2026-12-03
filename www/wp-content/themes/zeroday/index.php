<?php
/**
 * Fallback: listagem genérica (home de posts, search, etc).
 */
get_header();
?>
<main class="container archive">
	<header class="archive__header">
		<h1 class="archive__title">
			<span class="brand-prompt">&gt;</span>
			<?php
			if (is_search()) {
				printf('Busca: "%s"', esc_html(get_search_query()));
			} else {
				echo 'Notícias';
			}
			?>
		</h1>
	</header>

	<?php if (have_posts()) : ?>
		<div class="grid-cards">
			<?php
			while (have_posts()) :
				the_post();
				get_template_part('template-parts/cards/card-post');
			endwhile;
			?>
		</div>

		<nav class="paginacao">
			<?php the_posts_pagination(array('mid_size' => 2)); ?>
		</nav>
	<?php else : ?>
		<p class="archive__empty">Nada encontrado. <code>exit 1</code></p>
	<?php endif; ?>
</main>
<?php
get_footer();
