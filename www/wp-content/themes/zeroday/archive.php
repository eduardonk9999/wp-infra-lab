<?php
/**
 * Archive de categoria/tag/data.
 */
get_header();
?>
<main class="container archive">
	<header class="archive__header">
		<h1 class="archive__title">
			<span class="brand-prompt">&gt;</span> <?php echo wp_kses_post(get_the_archive_title()); ?>
		</h1>
		<?php if (get_the_archive_description()) : ?>
			<div class="archive__desc"><?php echo wp_kses_post(get_the_archive_description()); ?></div>
		<?php endif; ?>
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
