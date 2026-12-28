/* AD Bricks Addons - avvio di Lenis, sincronizzato con ScrollTrigger. */
(function () {
  var C = window.AD_LENIS;
  if (!C || !window.Lenis || matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  var skip = C.prevent;
  try { if (skip) document.createElement('i').matches(skip); } catch (e) { skip = ''; }

  function start() {
    var lenis = new Lenis({
      lerp: C.lerp,
      wheelMultiplier: C.wheel,
      syncTouch: C.touch,
      syncTouchLerp: C.touchLerp,
      allowNestedScroll: true,
      anchors: C.anchors ? { offset: -C.offset } : false,
      prevent: function (node) { return !!skip && node.matches && node.matches(skip); }
    });
    window.lenis = lenis;

    if (window.gsap && window.ScrollTrigger) {
      gsap.registerPlugin(ScrollTrigger);
      lenis.on('scroll', ScrollTrigger.update);
      gsap.ticker.add(function (t) { lenis.raf(t * 1000); });
      gsap.ticker.lagSmoothing(0);
    } else {
      requestAnimationFrame(function raf(t) { lenis.raf(t); requestAnimationFrame(raf); });
    }

    // Bricks mette no-scroll sul body quando apre popup, offcanvas e menu mobile.
    function sync() { lenis[document.body.classList.contains('no-scroll') ? 'stop' : 'start'](); }
    new MutationObserver(sync).observe(document.body, { attributes: true, attributeFilter: ['class'] });
    sync();

    // Con la Scala progressiva cambia l'altezza della pagina.
    addEventListener('ad:scale', function () { lenis.resize(); });
  }

  if (document.readyState === 'complete') start(); else addEventListener('load', start);
})();
