// Selettore a tendina: si chiude con Esc, con un clic fuori e quando il fuoco esce.
(function () {
	var close = function (box) { box.open = false; };
	document.querySelectorAll('.ad-lingue.is-menu details').forEach(function (box) {
		box.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && box.open) { close(box); box.querySelector('summary').focus(); }
		});
		box.addEventListener('focusout', function (e) {
			if (e.relatedTarget && !box.contains(e.relatedTarget)) close(box);
		});
		document.addEventListener('click', function (e) { if (!box.contains(e.target)) close(box); });
		// Vicino al bordo destro il menu si apre verso sinistra.
		box.addEventListener('toggle', function () {
			var list = box.querySelector('ul');
			list.style.left = list.style.right = '';
			if (box.open && list.getBoundingClientRect().right > document.documentElement.clientWidth) { list.style.left = 'auto'; list.style.right = '0'; }
		});
	});
})();
