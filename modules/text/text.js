/* AD Bricks Addons - testi animati. Usa la copia di GSAP caricata da SNN.
   Il testo originale resta leggibile dagli screen reader e senza JavaScript. */
(function () {
  var reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
  var device = innerWidth >= 991 ? 'desktop' : innerWidth > 767 ? 'tablet' : 'mobile';

  function config(el) {
    var bytes = Uint8Array.from(atob(el.getAttribute('data-ad-text')), function (c) { return c.charCodeAt(0); });
    var c = JSON.parse(new TextDecoder().decode(bytes));
    ['duration', 'px', 'off'].forEach(function (k) {
      var own = c[device + k[0].toUpperCase() + k.slice(1)];
      if (own !== undefined) c[k] = own;
    });
    return c;
  }

  function span(cls, text) {
    var s = document.createElement('span');
    s.className = cls;
    if (text !== undefined) s.textContent = text;
    return s;
  }

  // Copia leggibile per gli screen reader, versione animata nascosta a loro.
  // I link restano raggiungibili: in quel caso non si nasconde nulla.
  function accessible(el) {
    if (el.querySelector('a,button') || el.closest('a,button')) return el;
    var copy = span('ad-sr', el.textContent.replace(/\s+/g, ' ').trim()), stage = span('ad-stage');
    stage.setAttribute('aria-hidden', 'true');
    while (el.firstChild) stage.appendChild(el.firstChild);
    el.append(copy, stage);
    return stage;
  }

  // Divide i nodi di testo in parole (e lettere) conservando link, grassetti e a capo.
  function split(root, letters, masked) {
    var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT), nodes = [], units = [];
    while (walker.nextNode()) nodes.push(walker.currentNode);
    nodes.forEach(function (node) {
      if (!node.textContent.trim()) return;
      var out = document.createDocumentFragment();
      node.textContent.split(/(\s+)/).forEach(function (part) {
        if (!part) return;
        if (/^\s+$/.test(part)) { out.append(' '); return; }
        var word = span('ad-w' + (masked ? ' is-masked' : ''));
        if (letters) {
          var chars = window.Intl && Intl.Segmenter
            ? Array.from(new Intl.Segmenter().segment(part), function (s) { return s.segment; })
            : Array.from(part);
          chars.forEach(function (ch) { var c = span('ad-c', ch); word.append(c); units.push(c); });
        } else {
          var unit = span('ad-u', part);
          word.append(unit);
          units.push(unit);
        }
        out.append(word);
      });
      node.replaceWith(out);
    });
    return units;
  }

  function trigger(el, c) {
    return c.replay
      ? { trigger: el, start: 'top 88%', toggleActions: 'restart none none reset' }
      : { trigger: el, start: 'top 88%', once: true };
  }

  function reveal(el, c) {
    var units = split(accessible(el), c.fx === 'letters', c.mask), delay = c.delay || 0;
    var step = c.stagger !== undefined ? c.stagger : { letters: 0.025, words: 0.06, lines: 0.12 }[c.fx];
    var stagger = step;
    if (c.fx === 'lines') {
      // Le parole della stessa riga partono insieme.
      var line = -1, top = null, lines = units.map(function (u) {
        var y = u.getBoundingClientRect().top;
        if (top === null || Math.abs(y - top) > 4) { line++; top = y; }
        return line;
      });
      stagger = function (i) { return lines[i] * step; };
    }
    var from = c.mask ? { yPercent: 125 } : { opacity: 0, y: '0.6em' };
    var to = c.mask ? { yPercent: 0 } : { opacity: 1, y: 0 };
    Object.assign(to, { duration: c.duration || 0.8, ease: c.ease || 'power3.out', stagger: stagger, delay: c.scrub ? 0 : delay });
    to.scrollTrigger = c.scrub ? { trigger: el, start: 'top 90%', end: 'top 40%', scrub: 0.6 } : trigger(el, c);
    gsap.fromTo(units, from, to);
  }

  function fill(el, c) {
    var units = split(accessible(el), false, false);
    gsap.fromTo(units, { opacity: c.dim !== undefined ? c.dim : 0.2 }, {
      opacity: 1, ease: 'none', stagger: 0.5,
      scrollTrigger: { trigger: el, start: 'top 80%', end: 'bottom 45%', scrub: 0.4 }
    });
  }

  function highlight(el, c) {
    var mark = span('ad-hl'), size = (c.height || 40) + '%', color = c.color || '#F6D500';
    while (el.firstChild) mark.appendChild(el.firstChild);
    el.append(mark);
    mark.style.backgroundImage = 'linear-gradient(' + color + ',' + color + ')';
    gsap.fromTo(mark, { backgroundSize: '0% ' + size }, {
      backgroundSize: '100% ' + size, duration: c.duration || 0.8, delay: c.delay || 0, ease: 'power2.inOut', scrollTrigger: trigger(el, c)
    });
  }

  function whenVisible(el, fn) {
    new IntersectionObserver(function (entries, observer) {
      if (entries[0].isIntersecting) { observer.disconnect(); fn(); }
    }, { threshold: 0.2 }).observe(el);
  }

  function type(el, c) {
    var own = el.textContent.replace(/\s+/g, ' ').trim(), list = [own].concat(c.phrases || []);
    var stage = accessible(el), text = document.createElement('span'), cursor = span('ad-cursor', c.cursor || '|');
    // Tiene l'altezza della frase intera: la pagina non deve saltare.
    var height = el.getBoundingClientRect().height;
    stage.textContent = '';
    stage.append(text, cursor);
    el.style.minHeight = height / (parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--ad-zoom')) || 1) + 'px';
    var speed = 1000 / (c.speed || 14), pause = (c.pause !== undefined ? c.pause : 1.8) * 1000, n = 0, i = 0, back = false;
    function step() {
      var chars = Array.from(list[n]);
      i += back ? -1 : 1;
      text.textContent = chars.slice(0, i).join('');
      if (!back && i >= chars.length) {
        if (n === list.length - 1 && !c.loop) return;
        back = true;
        if (list.length === 1) { back = false; i = 0; }
        return setTimeout(step, pause);
      }
      if (back && i <= 0) { back = false; i = 0; n = (n + 1) % list.length; return setTimeout(step, 300); }
      setTimeout(step, back ? speed / 2 : speed);
    }
    whenVisible(el, function () { setTimeout(step, (c.delay || 0) * 1000); });
  }

  function scramble(el, c) {
    var stage = accessible(el), walker = document.createTreeWalker(stage, NodeFilter.SHOW_TEXT), nodes = [];
    while (walker.nextNode()) if (walker.currentNode.textContent.trim()) nodes.push([walker.currentNode, Array.from(walker.currentNode.textContent)]);
    var pool = Array.from('abcdefghilmnopqrstuvz0123456789#%&'), state = { p: 0 };
    function draw() {
      nodes.forEach(function (n) {
        var fixed = Math.floor(n[1].length * state.p);
        n[0].textContent = n[1].map(function (ch, i) {
          return i < fixed || /\s/.test(ch) ? ch : pool[Math.floor(Math.random() * pool.length)];
        }).join('');
      });
    }
    gsap.fromTo(state, { p: 0 }, { p: 1, duration: c.duration || 1.2, delay: c.delay || 0, ease: 'none', onUpdate: draw, scrollTrigger: trigger(el, c) });
  }

  function rotate(el, c, still) {
    var words = c.words || [];
    if (!words.length) return;
    var walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT), spot = null;
    while (!spot && walker.nextNode()) {
      var at = walker.currentNode.textContent.indexOf('[parole]');
      if (at >= 0) { spot = walker.currentNode.splitText(at); spot.textContent = spot.textContent.slice(8); }
    }
    var box = span('ad-rotate');
    if (spot) spot.before(box); else el.append(' ', box);
    if (still) { box.append(words[0]); return; }
    var copy = span('ad-sr', words.join(', '));
    box.before(copy);
    box.setAttribute('aria-hidden', 'true');
    var items = words.map(function (w) { var s = span('', w); box.append(s); return s; }), n = 0;
    gsap.set(items, { yPercent: function (i) { return i ? 130 : 0; } });
    var widths = function () { return items.map(function (s) { return s.offsetWidth; }); };
    gsap.set(box, { width: widths()[0], justifyItems: 'start' });
    addEventListener('resize', function () { gsap.set(box, { width: widths()[n] }); });
    if (items.length < 2) return;
    setInterval(function () {
      if (document.hidden) return;
      var old = items[n];
      n = (n + 1) % items.length;
      gsap.to(old, { yPercent: -130, duration: 0.6, ease: 'power3.inOut' });
      gsap.fromTo(items[n], { yPercent: 130 }, { yPercent: 0, duration: 0.6, ease: 'power3.inOut' });
      gsap.to(box, { width: widths()[n], duration: 0.6, ease: 'power3.inOut' });
    }, ((c.pause !== undefined ? c.pause : 1.8) + 0.6) * 1000);
  }

  function marquee(el, c) {
    var html = el.innerHTML, gap = c.gap !== undefined ? c.gap : 60, track = span('ad-marquee-track'), tween;
    el.classList.add('ad-marquee');
    function build() {
      if (tween) tween.kill();
      el.textContent = '';
      track.textContent = '';
      track.style.transform = '';
      el.append(track);
      var first = document.createElement('span');
      first.innerHTML = html;
      first.style.paddingRight = gap + 'px';
      track.append(first);
      var width = first.offsetWidth;
      if (!width) return;
      for (var i = Math.ceil(el.clientWidth / width); i > 0; i--) {
        var copy = first.cloneNode(true);
        copy.setAttribute('aria-hidden', 'true');
        copy.querySelectorAll('a,button').forEach(function (a) { a.tabIndex = -1; });
        track.append(copy);
      }
      tween = gsap.fromTo(track, { x: c.reverse ? -width : 0 }, { x: c.reverse ? 0 : -width, duration: width / (c.px || 80), ease: 'none', repeat: -1 });
    }
    build();
    var last = innerWidth;
    addEventListener('resize', function () { if (innerWidth !== last) { last = innerWidth; build(); } });
    new IntersectionObserver(function (e) { if (tween) tween[e[0].isIntersecting ? 'play' : 'pause'](); }).observe(el);
    if (c.hover) {
      el.addEventListener('mouseenter', function () { tween && tween.pause(); });
      el.addEventListener('mouseleave', function () { tween && tween.play(); });
    }
  }

  var effects = { letters: reveal, words: reveal, lines: reveal, fill: fill, highlight: highlight, type: type, scramble: scramble, rotate: rotate, marquee: marquee };

  function init() {
    if (window.gsap && window.ScrollTrigger) gsap.registerPlugin(ScrollTrigger);
    document.querySelectorAll('[data-ad-text]').forEach(function (el) {
      try {
        var c = config(el), still = reduced || c.off || !window.gsap;
        // Senza animazione il testo resta com'è; solo la frase con le parole va completata.
        if (still) { if (c.fx === 'rotate') rotate(el, c, true); return; }
        effects[c.fx](el, c);
      } catch (e) { console.error('SupermegaYeah Testo animato:', e); }
    });
  }

  // I font cambiano larghezza e a capo: si misura quando sono pronti.
  function ready() { (document.fonts ? Promise.race([document.fonts.ready, new Promise(function (r) { setTimeout(r, 1500); })]) : Promise.resolve()).then(init); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ready); else ready();
})();
