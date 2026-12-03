<?php
/**
 * SEO: meta description, Open Graph/Twitter cards e JSON-LD.
 * O core já cuida de title-tag, canonical, robots e /wp-sitemap.xml.
 */

/** Descrição da página atual, limpa e encurtada. */
function zeroday_meta_description(): string
{
	if (is_singular('post')) {
		$desc = get_the_excerpt();
	} elseif (is_category() || is_tag()) {
		$desc = term_description() ?: sprintf(
			'Últimas notícias de %s no zeroday.',
			single_term_title('', false)
		);
	} elseif (is_search()) {
		$desc = sprintf('Resultados da busca por "%s" no zeroday.', get_search_query());
	} else {
		$desc = get_bloginfo('description');
	}

	$desc = wp_strip_all_tags((string) $desc);
	return mb_substr(trim(preg_replace('/\s+/', ' ', $desc)), 0, 160);
}

function zeroday_seo_meta()
{
	$desc = zeroday_meta_description();
	$url  = is_singular() ? get_permalink() : home_url(add_query_arg(array(), $GLOBALS['wp']->request ?? ''));

	printf('<meta name="description" content="%s">' . "\n", esc_attr($desc));

	/* Open Graph */
	printf('<meta property="og:site_name" content="%s">' . "\n", esc_attr(get_bloginfo('name')));
	printf('<meta property="og:type" content="%s">' . "\n", is_singular('post') ? 'article' : 'website');
	printf('<meta property="og:title" content="%s">' . "\n", esc_attr(wp_get_document_title()));
	printf('<meta property="og:description" content="%s">' . "\n", esc_attr($desc));
	printf('<meta property="og:url" content="%s">' . "\n", esc_url($url));
	printf('<meta property="og:locale" content="pt_BR">' . "\n");

	if (is_singular('post') && has_post_thumbnail()) {
		$img = wp_get_attachment_image_url(get_post_thumbnail_id(), 'large');
		if ($img) {
			printf('<meta property="og:image" content="%s">' . "\n", esc_url($img));
		}
	}

	/* Twitter */
	printf('<meta name="twitter:card" content="summary">' . "\n");
	printf('<meta name="twitter:title" content="%s">' . "\n", esc_attr(wp_get_document_title()));
	printf('<meta name="twitter:description" content="%s">' . "\n", esc_attr($desc));
}
add_action('wp_head', 'zeroday_seo_meta', 1);

/** JSON-LD: NewsArticle no single, WebSite na home. */
function zeroday_seo_jsonld()
{
	if (is_singular('post')) {
		$dados = array(
			'@context'      => 'https://schema.org',
			'@type'         => 'NewsArticle',
			'headline'      => get_the_title(),
			'description'   => zeroday_meta_description(),
			'datePublished' => get_the_date('c'),
			'dateModified'  => get_the_modified_date('c'),
			'mainEntityOfPage' => get_permalink(),
			'author'        => array(
				'@type' => 'Person',
				'name'  => get_the_author_meta('display_name', (int) get_post_field('post_author')),
			),
			'publisher'     => array(
				'@type' => 'Organization',
				'name'  => get_bloginfo('name'),
			),
		);
		if (has_post_thumbnail()) {
			$img = wp_get_attachment_image_url(get_post_thumbnail_id(), 'large');
			if ($img) {
				$dados['image'] = array($img);
			}
		}
	} elseif (is_front_page()) {
		$dados = array(
			'@context' => 'https://schema.org',
			'@type'    => 'WebSite',
			'name'     => get_bloginfo('name'),
			'description' => get_bloginfo('description'),
			'url'      => home_url('/'),
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => home_url('/?s={search_term_string}'),
				'query-input' => 'required name=search_term_string',
			),
		);
	} else {
		return;
	}

	printf(
		'<script type="application/ld+json">%s</script>' . "\n",
		wp_json_encode($dados, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
	);
}
add_action('wp_head', 'zeroday_seo_jsonld', 2);

/** Feeds RSS do site anunciados no head (descoberta). */
add_theme_support('automatic-feed-links');
