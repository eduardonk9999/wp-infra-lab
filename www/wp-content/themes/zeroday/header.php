<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<header class="site-header">
	<div class="container site-header__inner">
		<a class="site-header__brand" href="<?php echo esc_url(home_url('/')); ?>">
			<span class="brand-prompt">~$</span> zeroday<span class="brand-cursor">_</span>
		</a>

		<nav class="site-header__nav" aria-label="Menu principal">
			<?php
			wp_nav_menu(array(
				'theme_location' => 'menu-principal',
				'container'      => false,
				'menu_class'     => 'menu-principal',
				'fallback_cb'    => function () {
					echo '<ul class="menu-principal">';
					foreach (get_categories(array('hide_empty' => false)) as $cat) {
						printf(
							'<li><a href="%s">%s</a></li>',
							esc_url(get_category_link($cat)),
							esc_html($cat->name)
						);
					}
					echo '</ul>';
				},
			));
			?>
		</nav>

		<form class="site-header__search" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
			<input type="search" name="s" placeholder="grep..." value="<?php echo get_search_query(); ?>" aria-label="Buscar">
		</form>
	</div>
</header>
