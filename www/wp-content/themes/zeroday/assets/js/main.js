/* zeroday — JS do tema */
(function () {
	'use strict';

	// Marca o item do menu da categoria atual (fallback de menu não tem current-menu-item).
	var path = window.location.pathname;
	document.querySelectorAll('.menu-principal a').forEach(function (link) {
		if (path !== '/' && link.pathname === path) {
			link.style.color = 'var(--accent)';
		}
	});
})();
