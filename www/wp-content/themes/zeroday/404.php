<?php get_header(); ?>
<main class="container page-404">
	<h1 class="page-404__code">404!!!</h1>
	<p class="page-404__msg"><code>segfault: página não encontrada</code></p>
	<a class="hero__cta" href="<?php echo esc_url(home_url('/')); ?>">&larr; voltar pra home</a>
</main>
<?php get_footer(); ?>
