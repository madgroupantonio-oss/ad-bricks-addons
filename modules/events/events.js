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
      return document.importNode(next, true);
    });
  }
  function changed(box) {
    if (window.ScrollTrigger) window.ScrollTrigger.refresh();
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

  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || !e.target.closest) return;
    var el;
    if ((el = e.target.closest('.ad-events a[data-ev]'))) { e.preventDefault(); load(el.closest('.ad-events'), el.href); return; }
    if ((el = e.target.closest('[data-ev-more]'))) { e.preventDefault(); more(el); return; }
    if ((el = e.target.closest('[data-ev-day]'))) {
      var cal = el.closest('.ad-events');
      [].forEach.call(cal.querySelectorAll('[data-ev-day]'), function (b) { b.setAttribute('aria-pressed', String(b === el)); });
      [].forEach.call(cal.querySelectorAll('[data-ev-agenda]'), function (d) { d.hidden = d.dataset.evAgenda !== el.dataset.evDay; });
      return;
    }
    if ((el = e.target.closest('[data-ev-slide]'))) {
      var list = el.closest('.ad-events').querySelector('.ad-events-items'), last = list.scrollWidth - list.clientWidth, dir = +el.dataset.evSlide;
      var to = list.scrollLeft + dir * list.clientWidth;
      if (to < -5) to = last; else if (to > last + 5) to = 0;
      list.scrollTo({ left: to, behavior: reduced.matches ? 'auto' : 'smooth' });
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
    if (form.matches('.ad-events-search')) {
      e.preventDefault();
      var url = new URL(form.action);
      new FormData(form).forEach(function (v, k) { if (v) url.searchParams.set(k, v); });
      load(form.closest('.ad-events'), url.href);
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
    consent(window.CookieFirst && window.CookieFirst.consent);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
