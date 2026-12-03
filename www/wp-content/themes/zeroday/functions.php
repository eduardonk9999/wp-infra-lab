<?php
/* SETUP DO TEMA */
function zeroday_theme_setup()
{
	add_theme_support('title-tag');
	add_theme_support('post-thumbnails');
	add_theme_support('html5', array('search-form', 'gallery', 'caption', 'style', 'script'));
	add_image_size('card-home', 640, 360, true);

	register_nav_menus(array(
		'menu-principal' => 'Menu Principal',
	));
}
add_action('after_setup_theme', 'zeroday_theme_setup');

/* ASSETS */
function zeroday_enqueue_assets()
{
	$theme_uri  = get_template_directory_uri();
	$theme_path = get_template_directory();

	wp_enqueue_style(
		'zeroday-main',
		$theme_uri . '/assets/css/main.css',
		array(),
		filemtime($theme_path . '/assets/css/main.css')
	);

	wp_enqueue_script(
		'zeroday-main',
		$theme_uri . '/assets/js/main.js',
		array(),
		filemtime($theme_path . '/assets/js/main.js'),
		true
	);
}
add_action('wp_enqueue_scripts', 'zeroday_enqueue_assets');

/* EXCERPT */
add_filter('excerpt_length', function () {
	return 24;
});
add_filter('excerpt_more', function () {
	return '&hellip;';
});

/* HELPERS */

/**
 * Slug da primeira categoria do post (pra colorir o badge via CSS).
 */
function zeroday_primeira_categoria(int $post_id = 0): ?WP_Term
{
	$cats = get_the_category($post_id);
	return $cats ? $cats[0] : null;
}

/**
 * Thumbnail do post ou placeholder "glitch" quando o post não tem imagem.
 */
function zeroday_thumb(int $post_id, string $size = 'card-home'): string
{
	if (has_post_thumbnail($post_id)) {
		return get_the_post_thumbnail($post_id, $size, array('loading' => 'lazy'));
	}

	$cat  = zeroday_primeira_categoria($post_id);
	$slug = $cat ? esc_attr($cat->slug) : 'default';

	return '<div class="thumb-placeholder thumb-placeholder--' . $slug . '" aria-hidden="true"><span>0d</span></div>';
}

/* MÓDULOS */
require_once get_template_directory() . '/inc/anuncios.php';
require_once get_template_directory() . '/inc/seo.php';

/* LIMPEZA DE HEAD (padrão OKN) */
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('wp_head', 'wp_generator');
add_filter('show_admin_bar', '__return_false');
