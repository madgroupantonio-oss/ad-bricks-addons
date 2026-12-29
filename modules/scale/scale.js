/* AD Bricks Addons - modulo "Scala progressiva"
   Riduce o ingrandisce l'intera pagina (CSS zoom) in proporzione alla larghezza della finestra:
   il layout disegnato alla larghezza di riferimento mantiene le stesse proporzioni su ogni schermo.
   Derivato dallo snippet "zoom 125%": stesse correzioni per vh, caroselli Splide e lightbox,
   ma con un fattore continuo (non fisso) e una correzione opzionale dei font. */
(function () {
  var C = window.AD_SCALE;
  if (!C || /[?&]ad-scale=off(&|$)/.test(location.search)) return;

  var de = document.documentElement;
  var STYLE_ID = 'ad-scale-dyn';
  var Z = 1, ready = false, timer = null, rules = null;

  var mqDesk = C.desktopOnly ? window.matchMedia('(hover: hover) and (pointer: fine)') : null;
  var VH = /(-?\d*\.?\d+)(d|s|l)?vh\b/g, VH_TEST = /vh\b/;
  var UNIT = /(-?\d*\.?\d+)(px|rem|vw)\b/g, UNIT_TEST = /\d(px|rem|vw)\b/;
  var ROOT = /(^|,)\s*(html|:root)\s*(,|$)/i;
  var round = function (n) { return +n.toFixed(4); };
  var valid = function (sel) { try { document.createElement('i').matches(sel); return sel; } catch (e) { return ''; } };
  var KEEP = C.keepSel ? valid(C.keepSel) : '', FIT = C.fitSel ? valid(C.fitSel) : '';

  /* 1. Fattore di scala in base alla larghezza della finestra */
  function calc() {
    var w = window.innerWidth;
    if (w < C.minViewport || (mqDesk && !mqDesk.matches)) return 1;
    // Solo con un certo ingrandimento dello schermo (o zoom del browser), con 5 punti di tolleranza
    if (C.screen) return Math.abs(window.devicePixelRatio - C.screen) < 0.051 ? C.screenZoom : 1;
    var z = Math.min(C.zMax, Math.max(C.zMin, w / C.refWidth));
    return Math.round(z * 1000) / 1000;
  }

  function apply(z, force) {
    if (z === Z && !force) return;
    Z = z;
    if (z === 1) { de.style.removeProperty('zoom'); } else { de.style.zoom = z; }
    de.style.setProperty('--ad-zoom', z);
    schedule();
  }

  /* 2. Caroselli Splide: con lo zoom le misure lette dal browser sono gia ridotte */
  if (C.fixSplide && C.splideSel) {
    if (valid(C.splideSel)) {
      var origRect = Element.prototype.getBoundingClientRect;
      Element.prototype.getBoundingClientRect = function () {
        var r = origRect.call(this);
        if (Z === 1 || !this.matches || !this.matches(C.splideSel)) return r;
        return new DOMRect(r.x / Z, r.y / Z, r.width / Z, r.height / Z);
      };
    }
  }

  /* 3. Raccolta (una volta) delle regole CSS da correggere: altezze in vh e font */
  function collect() {
    var out = { vh: [], font: [] }, ex = null, vr = null;
    try { if (C.vhExclude) ex = new RegExp(C.vhExclude); } catch (e) {}
    try { if (C.fontVars) vr = new RegExp(C.fontVars); } catch (e) {}

    function walk(list, mq) {
      for (var i = 0; i < list.length; i++) {
        var r = list[i];
        if (!r.style) {
          if (r.cssRules) walk(r.cssRules, r.media ? (mq || r.media.mediaText) : mq);
          continue;
        }
        var sel = r.selectorText;
        if (!sel) continue;
        var st = r.style, root = ROOT.test(sel);

        if (C.fixVh && !(ex && ex.test(sel))) {
          var d = [];
          ['height', 'min-height', 'max-height'].forEach(function (p) {
            var v = st.getPropertyValue(p);
            if (v && VH_TEST.test(v) && v.indexOf('var(') < 0) d.push([p, v, st.getPropertyPriority(p)]);
          });
          if (d.length) out.vh.push({ s: sel, m: mq, d: d });
        }

        if (C.fontBoost) {
          var f = [];
          for (var k = 0; k < st.length; k++) {
            var n = st[k];
            if (!((n === 'font-size' && !root) || (n.indexOf('--') === 0 && vr && vr.test(n)))) continue;
            var val = st.getPropertyValue(n);
            if (val && val.indexOf('var(') < 0 && UNIT_TEST.test(val)) f.push([n, val.trim(), st.getPropertyPriority(n)]);
          }
          if (f.length) out.font.push({ s: sel, m: mq, d: f });
        }
      }
    }

    for (var s = 0; s < document.styleSheets.length; s++) {
      var ss = document.styleSheets[s];
      if (ss.ownerNode && ss.ownerNode.id === STYLE_ID) continue;
      try { walk(ss.cssRules, ''); } catch (e) {}
    }
    return out;
  }

  /* 4. Fattore di aumento dei font */
  function fontFactor() {
    var b = (C.fontBoost || 0) / 100;
    if (!b || Z >= 1) return 1;
    if (C.fontMode === 'fixed' || C.screen) return 1 + b;
    var span = 1 - C.zMin;
    var t = span > 0 ? Math.min(1, (1 - Z) / span) : 1;
    return 1 + b * t;
  }

  /* 5. CSS dinamico: lightbox a scala piena, vh corretti, font aumentati */
  function wrap(mq, css) { return mq ? '@media ' + mq + '{' + css + '}' : css; }
  function decl(list, fn) {
    return list.map(function (x) { return x[0] + ':' + fn(x[1]) + (x[2] ? '!important' : '') + ';'; }).join('');
  }

  function build() {
    var el = document.getElementById(STYLE_ID);
    if (!el) { el = document.createElement('style'); el.id = STYLE_ID; }
    var css = '';
    if (Z !== 1) {
      if (C.counterSel) css += C.counterSel + '{zoom:' + round(1 / Z) + '}';
      // Un testo dentro un altro non va ingrandito due volte
      if (KEEP && Z < 1) css += ':is(' + KEEP + '){zoom:' + round(1 / Z) + '}:is(' + KEEP + ') :is(' + KEEP + '){zoom:1}';
      if (rules) {
        rules.vh.forEach(function (r) {
          css += wrap(r.m, r.s + '{' + decl(r.d, function (v) {
            return v.replace(VH, function (m, n, p) { return round(parseFloat(n) / Z) + (p || '') + 'vh'; });
          }) + '}');
        });
        var f = fontFactor();
        if (f !== 1) rules.font.forEach(function (r) {
          css += wrap(r.m, r.s + '{' + decl(r.d, function (v) {
            return v.replace(UNIT, function (m, n, u) { return round(parseFloat(n) * f) + u; });
          }) + '}');
        });
      }
    }
    el.textContent = css;
    document.head.appendChild(el); // sempre in fondo, per vincere a parita di specificita
  }

  /* 6. Titoli sulle stesse righe del progetto. Per ogni titolo si contano le righe con la misura
     ridotta (il progetto) e con quella ingrandita: se sono di piu, si cerca la misura giusta. */
  var MARK = 'data-ad-fit', fitTimer = null;
  // Un carosello o una scheda che si apre dopo cambia lo spazio del titolo: conta solo la larghezza
  var wide = window.WeakMap && new WeakMap(), room = wide && window.ResizeObserver && new ResizeObserver(function (list) {
    var moved = false;
    list.forEach(function (e) {
      var old = wide.get(e.target), now = e.contentRect.width;
      if (old !== undefined && Math.abs(old - now) > 1) moved = true;
      wide.set(e.target, now);
    });
    if (moved && Z < 1) refit(150);
  });
  function lines(el) {
    // Solo i testi: un blocco dentro il titolo darebbe anche il suo riquadro, che copre più righe
    var range = document.createRange(), n = 0, bottom = -Infinity, rects = [], node;
    var texts = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
    while ((node = texts.nextNode())) {
      range.selectNodeContents(node);
      rects.push.apply(rects, range.getClientRects());
    }
    rects.filter(function (r) { return r.width > 0 && r.height > 0; })
      .sort(function (a, b) { return a.top - b.top; })
      .forEach(function (r) {
        if (r.top + r.height / 2 >= bottom) { n++; bottom = r.bottom; }
      });
    return n;
  }
  function fit() {
    if (!FIT) return;
    // Il segno sta sull'elemento: i caroselli copiano le slide con la misura già scritta
    document.querySelectorAll('[' + MARK + ']').forEach(function (el) {
      el.style.removeProperty('zoom');
      el.removeAttribute(MARK);
    });
    if (room) room.disconnect();
    var f = fontFactor(), list = [];
    if (Z >= 1) return;
    document.querySelectorAll(FIT).forEach(function (el) {
      var up = el.parentElement;
      if (el.style.zoom || (up && up.closest(FIT))) return;
      var inside = KEEP && up && up.closest(KEEP), self = KEEP && !inside && el.matches(KEEP);
      var hi = self ? 1 / Z : 1, lo = (inside ? Z : 1) / f;
      if (hi - lo <= 0.001) return;
      list.push({ el: el, lo: lo, hi: hi });
      if (room && up) room.observe(up);
    });
    // Prima si scrive su tutti, poi si legge: il browser ricalcola la pagina una volta per passo
    function measure(key, out) {
      list.forEach(function (t) { t.el.style.zoom = t[key]; });
      list.forEach(function (t) { t[out] = lines(t.el); });
    }
    measure('lo', 'want');
    measure('hi', 'now');
    list = list.filter(function (t) {
      if (t.now > t.want && t.want) return true;
      t.el.style.removeProperty('zoom');
      return false;
    });
    for (var i = 0; i < 6 && list.length; i++) {
      list.forEach(function (t) { t.mid = (t.lo + t.hi) / 2; });
      measure('mid', 'now');
      list.forEach(function (t) { if (t.now > t.want) t.hi = t.mid; else t.lo = t.mid; });
    }
    list.forEach(function (t) { t.el.style.zoom = round(t.lo); t.el.setAttribute(MARK, ''); });
  }

  function refit(wait) {
    clearTimeout(fitTimer);
    fitTimer = setTimeout(function () {
      var high = de.scrollHeight;
      fit();
      try { if (high !== de.scrollHeight && window.ScrollTrigger && window.ScrollTrigger.refresh) window.ScrollTrigger.refresh(); } catch (e) {}
    }, wait);
  }

  /* 7. Aggiornamento di animazioni e caroselli dopo ogni cambio di scala */
  function refresh() {
    try { if (window.ScrollTrigger && window.ScrollTrigger.refresh) window.ScrollTrigger.refresh(); } catch (e) {}
    window.dispatchEvent(new Event('resize'));
    window.dispatchEvent(new CustomEvent('ad:scale', { detail: { zoom: Z } }));
    // I caroselli si rifanno su questo evento: lo spazio dei titoli può cambiare
    if (FIT && Z < 1) refit(200);
  }

  function schedule() {
    clearTimeout(timer);
    timer = setTimeout(function () { if (!ready) return; build(); fit(); refresh(); }, 120);
  }

  function init() {
    rules = collect();
    ready = true;
    build();
    fit();
    if (Z !== 1) refresh();
  }

  apply(calc(), true);
  var width = window.innerWidth;
  function update() {
    apply(calc());
    // A scala invariata cambia comunque lo spazio dei titoli
    if (!FIT || !ready || Z >= 1 || width === window.innerWidth) return;
    width = window.innerWidth;
    refit(150);
  }
  window.addEventListener('resize', update);
  if (C.screen) {
    // Finestra spostata su un altro schermo
    var mqScreen = window.matchMedia('(min-resolution: ' + (C.screen - 0.05) + 'dppx) and (max-resolution: ' + (C.screen + 0.05) + 'dppx)');
    if (mqScreen.addEventListener) mqScreen.addEventListener('change', update);
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
  window.addEventListener('load', init); // seconda passata: stili caricati in ritardo
  if (FIT && document.fonts && document.fonts.ready) document.fonts.ready.then(function () { if (ready) fit(); });
})();
