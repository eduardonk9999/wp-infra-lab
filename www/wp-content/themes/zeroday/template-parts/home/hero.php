<?php
/**
 * Destaque da home: post mais recente.
 */
$hero = new WP_Query(array(
	'posts_per_page'      => 1,
	'ignore_sticky_posts' => false,
));

if (!$hero->have_posts()) {
	return;
}

while ($hero->have_posts()) :
	$hero->the_post();
	$cat = zeroday_primeira_categoria(get_the_ID());
	?>
	<section class="hero">
		<div class="container hero__inner">
			<div class="hero__content">
				<p class="hero__kicker">// destaque</p>

				<?php if ($cat) : ?>
					<a class="badge badge--<?php echo esc_attr($cat->slug); ?>" href="<?php echo esc_url(get_category_link($cat)); ?>">
						<?php echo esc_html($cat->name); ?>
					</a>
				<?php endif; ?>

				<h1 class="hero__title">
					<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
				</h1>

				<p class="hero__excerpt"><?php echo esc_html(get_the_excerpt()); ?></p>

				<a class="hero__cta" href="<?php the_permalink(); ?>">ler matéria &rarr;</a>
			</div>

			<a class="hero__thumb" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
				<?php echo zeroday_thumb(get_the_ID()); ?>
			</a>
		</div>
	</section>
	<?php
endwhile;
wp_reset_postdata();
