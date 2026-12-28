// Guida: apre nell'indice la sezione che stai leggendo.
(function () {
  var index = document.querySelector('.ad-guide-index');
  function show() {
    var id = decodeURIComponent(location.hash.slice(1));
    if (!id) return;
    var link = index.querySelector('a[href="#' + CSS.escape(id) + '"]');
    var box = link && link.closest('details');
    index.querySelectorAll('[aria-current]').forEach(function (a) { a.removeAttribute('aria-current'); });
    if (link) link.setAttribute('aria-current', 'true');
    if (box) box.open = true;
  }
  addEventListener('hashchange', show);
  show();
})();
