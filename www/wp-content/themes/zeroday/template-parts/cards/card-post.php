<?php
/**
 * Card de post usado na home e nos archives.
 * Espera estar dentro do loop (the_post() já chamado).
 */
$cat = zeroday_primeira_categoria(get_the_ID());
?>
<article class="card-post">
	<a class="card-post__thumb" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php echo zeroday_thumb(get_the_ID()); ?>
	</a>

	<div class="card-post__body">
		<?php if ($cat) : ?>
			<a class="badge badge--<?php echo esc_attr($cat->slug); ?>" href="<?php echo esc_url(get_category_link($cat)); ?>">
				<?php echo esc_html($cat->name); ?>
			</a>
		<?php endif; ?>

		<h3 class="card-post__title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</h3>

		<p class="card-post__excerpt"><?php echo esc_html(get_the_excerpt()); ?></p>

		<time class="card-post__date" datetime="<?php echo esc_attr(get_the_date('c')); ?>">
			<?php echo esc_html(get_the_date()); ?>
		</time>
	</div>
</article>
