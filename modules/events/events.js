/* Eventi: filtri senza ricaricare, calendario, slider, mappa, prenotazione. */
(function () {
  'use strict';
  var C = window.AD_EVENTS || {};
  var reduced = matchMedia('(prefers-reduced-motion: reduce)');

  /* La pagina sa già mostrarsi con ogni filtro: si prende da lì solo l'elenco. */
  function fetchView(box, url) {
    box.setAttribute('aria-busy', 'true');
    return fetch(url, { credentials: 'same-origin' }).then(function (r) {
      if (!r.ok) throw new Error(r.status);
      return r.text();
    }).then(function (html) {
      var next = new DOMParser().parseFromString(html, 'text/html').getElementById(box.id);
      if (!next) throw new Error('vuoto');
      // Fuori da un parser i noscript diventano elementi veri.
      [].forEach.call(next.querySelectorAll('noscript'), function (el) { el.remove(); });
      return document.importNode(next, true);
    });
  }
  function changed(box) {
    if (window.ScrollTrigger) window.ScrollTrigger.refresh();
    // Bricks carica le immagini solo quando si vedono, ma quelle arrivate dopo vanno segnalate.
    if (typeof window.bricksLazyLoad === 'function') window.bricksLazyLoad();
    watchMore(box);
    box.dispatchEvent(new CustomEvent('ad:events', { bubbles: true }));
  }
  /* Più elenchi nella stessa pagina: un link conosce solo le scelte di quando è stato scritto,
     quelle fatte dopo negli altri elenchi stanno nell'indirizzo attuale. */
  function keepOthers(box, href) {
    var url = new URL(href, location.href), mine = 'ev[' + box.id.replace('ad-events-', '') + ']';
    var other = function (k) { return k.indexOf('ev[') === 0 && k.indexOf(mine) !== 0; };
    Array.from(url.searchParams.keys()).filter(other).forEach(function (k) { url.searchParams.delete(k); });
    new URL(location.href).searchParams.forEach(function (v, k) { if (other(k)) url.searchParams.set(k, v); });
    return url.href;
  }
  function load(box, url) {
    url = keepOthers(box, url);
    fetchView(box, url).then(function (next) {
      var focus = document.activeElement && box.contains(document.activeElement) ? document.activeElement : null;
      var label = focus && (focus.getAttribute('aria-label') || focus.textContent);
      box.replaceWith(next);
      history.replaceState(history.state, '', url);
      if (focus) {
        var same = [].find.call(next.querySelectorAll('a,button,input'), function (el) { return (el.getAttribute('aria-label') || el.textContent) === label; });
        if (same) same.focus({ preventScroll: true });
      }
      // Dal fondo di un elenco lungo si torna al suo inizio.
      if (next.getBoundingClientRect().top < 0) next.scrollIntoView({ block: 'start', behavior: reduced.matches ? 'auto' : 'smooth' });
      changed(next);
    }).catch(function () { location.href = url; });
  }
  function more(link) {
    var box = link.closest('.ad-events');
    if (box.getAttribute('aria-busy')) return;
    fetchView(box, link.href).then(function (next) {
      var list = box.querySelector('.ad-events-items'), first = null;
      [].forEach.call(next.querySelectorAll('.ad-events-items > li'), function (li) {
        // Il mese già aperto continua senza ripetere il titolo.
        if (li.dataset.month && list.querySelector('[data-month="' + li.dataset.month + '"]')) return;
        list.appendChild(li);
        first = first || li.querySelector('a');
      });
      var old = box.querySelector('.ad-events-more'), fresh = next.querySelector('.ad-events-more'), focused = old.contains(document.activeElement);
      if (fresh) old.replaceWith(fresh); else old.remove();
      box.removeAttribute('aria-busy');
      if (focused && first) first.focus({ preventScroll: true });
      changed(box);
    }).catch(function () { location.href = link.href; });
  }
  function watchMore(root) {
    [].forEach.call(root.matches && root.matches('.ad-events') ? [root] : root.querySelectorAll('.ad-events'), function (box) {
      var link = box.querySelector('[data-ev-more]');
      if (!link || box.dataset.paging !== 'infinite' || !window.IntersectionObserver) return;
      var io = new IntersectionObserver(function (e) {
        if (e[0].isIntersecting) { io.disconnect(); more(link); }
      }, { rootMargin: '400px' });
      io.observe(link);
    });
  }

  function slide(list, dir) {
    var last = list.scrollWidth - list.clientWidth, one = list.children[0], two = list.children[1];
    var step = two ? two.offsetLeft - one.offsetLeft : list.clientWidth;
    var to = Math.round(list.scrollLeft / step + dir) * step;
    if (dir > 0 && list.scrollLeft > last - 5) to = 0; else if (dir < 0 && list.scrollLeft < 5) to = last;
    list.scrollTo({ left: Math.max(0, Math.min(last, to)), behavior: reduced.matches ? 'auto' : 'smooth' });
  }
  /* Gallerie che scorrono da sole: ferme sotto il mouse, con il fuoco, fuori vista o in pausa. */
  function autoplay() {
    if (reduced.matches) return;
    [].forEach.call(document.querySelectorAll('.ad-event-slider[data-seconds]'), function (box) {
      if (box.dataset.on) return;
      box.dataset.on = '1';
      var list = box.querySelector('.ad-event-gallery'), pause = box.querySelector('[data-ev-pause]'), seen = !window.IntersectionObserver;
      if (pause) pause.hidden = false;
      if (!seen) new IntersectionObserver(function (e) { seen = e[0].isIntersecting; }).observe(box);
      setInterval(function () {
        if (!seen || document.hidden || box.matches(':hover') || box.contains(document.activeElement) || document.querySelector('dialog[open]')) return;
        if (pause && pause.getAttribute('aria-pressed') === 'true') return;
        if (list.scrollWidth > list.clientWidth + 5) slide(list, 1);
      }, Math.max(2, +box.dataset.seconds) * 1000);
    });
  }
  /* Immagine ingrandita con contatore, frecce, tastiera e trascinamento. */
  function zoom(link) {
    var list = link.closest('[data-ev-zoom]'), links = [].slice.call(list.querySelectorAll('a')), at = links.indexOf(link), words = JSON.parse(list.dataset.evZoom);
    var box = document.createElement('dialog'), img = new Image(), count = document.createElement('p'), from = null;
    if (!box.showModal) { location.href = link.href; return; }
    box.className = 'ad-event-zoom';
    box.setAttribute('aria-label', words.title);
    count.setAttribute('aria-live', 'polite');
    function go(dir) {
      at = (at + dir + links.length) % links.length;
      img.src = links[at].href;
      img.alt = (links[at].querySelector('img') || {}).alt || '';
      count.textContent = (at + 1) + ' / ' + links.length;
    }
    function button(dir, label, path) {
      var b = document.createElement('button');
      b.type = 'button';
      b.dataset.go = dir;
      b.setAttribute('aria-label', label);
      b.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="' + path + '"/></svg>';
      b.addEventListener('click', function () { if (dir) go(dir); else box.close(); });
      box.appendChild(b);
    }
    button(0, words.close, 'M6 6l12 12M18 6L6 18');
    if (links.length > 1) { button(-1, words.prev, 'M15 5l-7 7 7 7'); button(1, words.next, 'M9 5l7 7-7 7'); }
    box.appendChild(img);
    box.appendChild(count);
    box.addEventListener('keydown', function (e) {
      var dir = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
      if (dir && links.length > 1) { e.preventDefault(); go(dir); }
    });
    box.addEventListener('pointerdown', function (e) { from = e.clientX; });
    box.addEventListener('pointerup', function (e) {
      var d = from === null ? 0 : e.clientX - from;
      from = null;
      if (Math.abs(d) > 50 && links.length > 1) go(d < 0 ? 1 : -1);
      else if (e.target === box) box.close();
    });
    img.draggable = false;
    box.addEventListener('close', function () { box.remove(); link.focus({ preventScroll: true }); });
    document.body.appendChild(box);
    go(0);
    box.showModal();
  }

  document.addEventListener('change', function (e) {
    var form = e.target.closest && e.target.closest('.ad-events-pick');
    if (form) { form.requestSubmit ? form.requestSubmit() : pick(form); }
  });
  function pick(form) {
    var url = new URL(form.action);
    new FormData(form).forEach(function (v, k) { if (v) url.searchParams.set(k, v); });
    load(form.closest('.ad-events'), url.href);
  }

  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || !e.target.closest) return;
    var el;
    if ((el = e.target.closest('.ad-events a[data-ev]'))) { e.preventDefault(); load(el.closest('.ad-events'), el.href); return; }
    if ((el = e.target.closest('[data-ev-more]'))) { e.preventDefault(); more(el); return; }
    if ((el = e.target.closest('[data-ev-day]'))) {
      var cal = el.closest('.ad-events'), popup = cal.querySelector('.ad-events-popup');
      if (!popup) [].forEach.call(cal.querySelectorAll('[data-ev-day]'), function (b) { b.setAttribute('aria-pressed', String(b === el)); });
      [].forEach.call(cal.querySelectorAll('[data-ev-agenda]'), function (d) { d.hidden = d.dataset.evAgenda !== el.dataset.evDay; });
      var free = cal.querySelector('[data-ev-agenda=""]'), none = cal.querySelector('[data-ev-none]');
      if (none && free) none.remove();
      if (free && el.classList.contains('is-free')) { free.firstElementChild.textContent = el.getAttribute('aria-label'); free.hidden = false; }
      if (popup && popup.showModal) popup.showModal();
      return;
    }
    if (e.target.matches('.ad-events-popup') || e.target.closest('[data-ev-close]')) {
      var open = e.target.closest('dialog'), r = open.getBoundingClientRect();
      // Un clic nel margine interno della finestra non la chiude.
      if (e.target !== open || e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) open.close();
      return;
    }
    if ((el = e.target.closest('[data-ev-pause]'))) { el.setAttribute('aria-pressed', String(el.getAttribute('aria-pressed') !== 'true')); return; }
    if ((el = e.target.closest('[data-ev-zoom] a'))) { e.preventDefault(); zoom(el); return; }
    if ((el = e.target.closest('[data-ev-slide]'))) {
      slide(el.closest('.ad-event-slider,.ad-events').querySelector('.ad-event-gallery,.ad-events-items'), +el.dataset.evSlide);
      return;
    }
    if ((el = e.target.closest('[data-ev-map]'))) { showMap(el.closest('.ad-event-map')); return; }
    if ((el = e.target.closest('[data-ev-share]'))) {
      if (navigator.share) { e.preventDefault(); navigator.share({ title: el.dataset.title, url: el.href }).catch(function () {}); } else if (navigator.clipboard) {
        e.preventDefault();
        var text = el.textContent;
        navigator.clipboard.writeText(el.href).then(function () { el.textContent = el.dataset.done; setTimeout(function () { el.textContent = text; }, 2500); });
      }
    }
  });

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form.matches('.ad-events-search,.ad-events-pick')) {
      e.preventDefault();
      pick(form);
    } else if (form.matches('[data-ev-book]')) {
      e.preventDefault();
      book(form);
    }
  });

  /* Prenotazione */
  function captcha() {
    if (!C.recaptcha) return Promise.resolve('');
    captcha.ready = captcha.ready || script('https://www.google.com/recaptcha/api.js?render=' + encodeURIComponent(C.recaptcha));
    return captcha.ready.then(function () {
      return new Promise(function (ok) { window.grecaptcha.ready(function () { window.grecaptcha.execute(C.recaptcha, { action: 'prenota' }).then(ok, function () { ok(''); }); }); });
    }).catch(function () { return ''; });
  }
  document.addEventListener('focusin', function (e) { if (C.recaptcha && e.target.closest && e.target.closest('[data-ev-book]')) captcha(); });
  function book(form) {
    var note = form.querySelector('.ad-event-note'), button = form.querySelector('[type=submit]');
    var say = function (text, bad) { note.classList.toggle('is-error', !!bad); note.textContent = text; };
    var wrong = [].find.call(form.elements, function (el) { return !el.validity.valid; });
    if (wrong) { say((wrong.closest('label').firstChild.textContent || '').trim() + ': ' + wrong.validationMessage, true); wrong.focus(); return; }
    button.disabled = true;
    say('');
    captcha().then(function (token) {
      var data = {};
      new FormData(form).forEach(function (v, k) { data[k] = v; });
      data.token = token;
      return fetch(C.rest + 'event-booking', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data), credentials: 'omit' });
    }).then(function (r) {
      return r.json().then(function (json) {
        if (!r.ok) { say(json.message || C.error, true); button.disabled = false; return; }
        [].slice.call(form.children).forEach(function (el) { if (el !== note) el.remove(); });
        say(json.message);
        note.tabIndex = -1;
        note.focus();
        form.dispatchEvent(new CustomEvent('ad:booked', { bubbles: true }));
      });
    }).catch(function () { say(C.error, true); button.disabled = false; });
  }

  /* Mappa */
  function script(src) {
    return new Promise(function (ok, no) { var s = document.createElement('script'); s.src = src; s.onload = ok; s.onerror = no; document.head.appendChild(s); });
  }
  function leaflet() {
    if (!leaflet.ready) {
      var css = document.createElement('link');
      css.rel = 'stylesheet';
      css.href = C.vendor + 'leaflet.css';
      document.head.appendChild(css);
      leaflet.ready = window.L && window.L.map ? Promise.resolve() : script(C.vendor + 'leaflet.js');
    }
    return leaflet.ready;
  }
  function showMap(box) {
    if (!box || box.classList.contains('is-on')) return;
    if (box.dataset.src) {
      var frame = document.createElement('iframe');
      frame.src = box.dataset.src;
      frame.title = box.dataset.label;
      frame.loading = 'lazy';
      box.textContent = '';
      box.classList.add('is-on');
      box.appendChild(frame);
      return;
    }
    leaflet().then(function () {
      if (box.classList.contains('is-on')) return;
      box.classList.add('is-on');
      box.textContent = '';
      var holder = box.appendChild(document.createElement('div')), at = [+box.dataset.lat, +box.dataset.lng];
      var L = window.L, map = L.map(holder, { scrollWheelZoom: false }).setView(at, 16);
      L.Icon.Default.imagePath = C.vendor + 'images/';
      L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' }).addTo(map);
      var label = document.createElement('span');
      label.textContent = box.dataset.label;
      L.marker(at, { alt: box.dataset.label }).addTo(map).bindPopup(label);
    });
  }
  function consent(detail) {
    if (detail && C.consent !== 'click' && detail[C.consent]) [].forEach.call(document.querySelectorAll('.ad-event-map'), showMap);
  }
  ['cf_consent', 'cf_consent_loaded'].forEach(function (name) { addEventListener(name, function (e) { consent(e.detail); }); });
  addEventListener('cf_init', function () { consent(window.CookieFirst && window.CookieFirst.consent); });

  function start() {
    watchMore(document);
    autoplay();
    consent(window.CookieFirst && window.CookieFirst.consent);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
