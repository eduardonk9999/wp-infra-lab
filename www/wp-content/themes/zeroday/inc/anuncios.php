<?php
/**
 * Anúncios (Google AdSense).
 *
 * Config via option (sem mexer em código):
 *   wp option update zeroday_adsense_client "ca-pub-XXXXXXXXXXXXXXXX"
 * Slots opcionais por posição (se vazio, usa formato auto):
 *   wp option update zeroday_adsense_slot_home "1234567890"
 *   wp option update zeroday_adsense_slot_infeed "1234567890"
 *   wp option update zeroday_adsense_slot_single "1234567890"
 *
 * Sem client configurado, renderiza um placeholder discreto no estilo do
 * tema — o layout já fica pronto pra quando a conta for aprovada.
 * Em produção, lembrar do ads.txt na raiz do domínio.
 */

function zeroday_adsense_client(): string
{
	return trim((string) get_option('zeroday_adsense_client', ''));
}

/* Script do AdSense no <head>, só quando configurado */
function zeroday_adsense_head_script()
{
	$client = zeroday_adsense_client();
	if (!$client) {
		return;
	}
	printf(
		'<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=%s" crossorigin="anonymous"></script>' . "\n",
		esc_attr($client)
	);
}
add_action('wp_head', 'zeroday_adsense_head_script');

/**
 * Renderiza um slot de anúncio.
 *
 * @param string $posicao home | infeed | single (define a option do slot e a classe CSS)
 */
function zeroday_anuncio(string $posicao)
{
	$client = zeroday_adsense_client();
	$slot   = trim((string) get_option("zeroday_adsense_slot_{$posicao}", ''));

	echo '<div class="anuncio anuncio--' . esc_attr($posicao) . '">';

	if ($client) {
		echo '<ins class="adsbygoogle" style="display:block"'
			. ' data-ad-client="' . esc_attr($client) . '"'
			. ($slot ? ' data-ad-slot="' . esc_attr($slot) . '"' : '')
			. ' data-ad-format="auto" data-full-width-responsive="true"></ins>';
		echo '<script>(adsbygoogle = window.adsbygoogle || []).push({});</script>';
	} else {
		// Placeholder enquanto não há conta configurada.
		echo '<div class="anuncio__placeholder">[ anúncio ]</div>';
	}

	echo '</div>';
}
