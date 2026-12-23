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

  /* 1. Fattore di scala in base alla larghezza della finestra */
  function calc() {
    var w = window.innerWidth;
    if (w < C.minViewport || (mqDesk && !mqDesk.matches)) return 1;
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
    var okSel = true;
    try { document.createElement('i').matches(C.splideSel); } catch (e) { okSel = false; }
    if (okSel) {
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
    if (C.fontMode === 'fixed') return 1 + b;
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

  /* 6. Aggiornamento di animazioni e caroselli dopo ogni cambio di scala */
  function refresh() {
    try { if (window.ScrollTrigger && window.ScrollTrigger.refresh) window.ScrollTrigger.refresh(); } catch (e) {}
    window.dispatchEvent(new Event('resize'));
    window.dispatchEvent(new CustomEvent('ad:scale', { detail: { zoom: Z } }));
  }

  function schedule() {
    clearTimeout(timer);
    timer = setTimeout(function () { if (!ready) return; build(); refresh(); }, 120);
  }

  function init() {
    rules = collect();
    ready = true;
    build();
    if (Z !== 1) refresh();
  }

  apply(calc(), true);
  window.addEventListener('resize', function () { apply(calc()); });
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
  window.addEventListener('load', init); // seconda passata: stili caricati in ritardo
})();
