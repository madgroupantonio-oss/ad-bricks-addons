/* Pannello AD Addons: scelta delle immagini dalla libreria media. */
document.addEventListener('click', function (e) {
  var button = e.target.closest('[data-ad-media]');
  if (!button || !window.wp || !wp.media) return;
  var frame = wp.media({ multiple: false, library: { type: 'image' } });
  frame.on('select', function () {
    document.getElementById(button.dataset.adMedia).value = frame.state().get('selection').first().toJSON().url;
  });
  frame.open();
});
