<?php
/**
 * Post individual.
 */
get_header();

while (have_posts()) :
	the_post();
	$cat = zeroday_primeira_categoria(get_the_ID());
	?>
	<main class="container single">
		<article <?php post_class('single__article'); ?>>
			<header class="single__header">
				<?php if ($cat) : ?>
					<a class="badge badge--<?php echo esc_attr($cat->slug); ?>" href="<?php echo esc_url(get_category_link($cat)); ?>">
						<?php echo esc_html($cat->name); ?>
					</a>
				<?php endif; ?>

				<h1 class="single__title"><?php the_title(); ?></h1>

				<p class="single__meta">
					<time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date()); ?></time>
					&middot; por <?php the_author(); ?>
				</p>
			</header>

			<?php if (has_post_thumbnail()) : ?>
				<figure class="single__thumb"><?php the_post_thumbnail('large'); ?></figure>
			<?php endif; ?>

			<div class="single__content">
				<?php the_content(); ?>
			</div>

			<?php zeroday_anuncio('single'); ?>

			<footer class="single__footer">
				<?php the_tags('<p class="single__tags">tags: ', ', ', '</p>'); ?>
			</footer>
		</article>
	</main>
	<?php
endwhile;

get_footer();
