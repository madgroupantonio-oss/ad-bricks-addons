/* AD Bricks Addons - animazioni che lo script di SNN non sa fare.
   Prepara anche data-animate per il dispositivo e per chi preferisce meno movimento:
   deve girare prima di SNN, che parte all'evento load. */
(function () {
  var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  // Stesse soglie di SNN.
  var device = innerWidth >= 991 ? 'desktop' : innerWidth > 767 ? 'tablet' : 'mobile';

  function prepare(el) {
    var name = el.hasAttribute('data-ad-fx') ? 'data-ad-fx' : 'data-animate';
    if (reduced) { el.removeAttribute(name); return; }
    var own = el.getAttribute('data-ad-anim-' + device);
    if (own) el.setAttribute(name, own);
  }

  function parse(text) {
    var o = { from: {}, to: {} };
    text.split(',').forEach(function (pair) {
      var i = pair.indexOf(':');
      if (i < 0) return;
      var key = pair.slice(0, i).trim(), value = pair.slice(i + 1).trim();
      if (value !== '' && !isNaN(value)) value = +value;
      if (key.indexOf('style_start-') === 0) o.from[key.slice(12)] = value;
      else if (key.indexOf('style_end-') === 0) o.to[key.slice(10)] = value;
      else o[key] = value;
    });
    return o;
  }

  function find(el, by) {
    if (!by || by === 'self') return el;
    if (by === 'parent') return el.parentElement;
    try { return document.querySelector(by) || el; } catch (e) { return el; }
  }

  function drawTargets(el) {
    var shapes = Array.from(el.querySelectorAll('path,line,polyline,polygon,circle,ellipse,rect'));
    return shapes.filter(function (s) {
      if (!s.getTotalLength) return false;
      var length = 0;
      try { length = s.getTotalLength(); } catch (e) {}
      if (!length) return false;
      s.style.strokeDasharray = length + ' ' + length;
      s._adLength = length;
      return true;
    });
  }

  function vars(o) {
    return { duration: o.duration || 1, delay: o.delay || 0, ease: o.ease || 'power2.out', stagger: o.stagger || 0 };
  }

  function follow(el, o) {
    if (!matchMedia('(hover: hover) and (pointer: fine)').matches) return;
    var area = find(el, o.by), tilt = o.fx === 'tilt', power = +o.strength || (tilt ? 10 : 0.3);
    if (tilt) gsap.set(el, { transformPerspective: 900 });
    area.addEventListener('pointermove', function (e) {
      var r = area.getBoundingClientRect(), x = e.clientX - r.left - r.width / 2, y = e.clientY - r.top - r.height / 2;
      gsap.to(el, tilt
        ? { rotationY: x / r.width * 2 * power, rotationX: -y / r.height * 2 * power, duration: o.duration, ease: 'power2.out', overwrite: 'auto' }
        : { x: x * power, y: y * power, duration: o.duration, ease: 'power2.out', overwrite: 'auto' });
    });
    area.addEventListener('pointerleave', function () {
      gsap.to(el, { x: 0, y: 0, rotationX: 0, rotationY: 0, duration: o.duration, ease: 'elastic.out(1,0.5)', overwrite: 'auto' });
    });
  }

  // Flip: misura prima, cambia la classe, misura dopo, anima la differenza.
  function layout(el, o) {
    var moving = [];
    function change() {
      var items = Array.from(el.children);
      var before = items.map(function (n) { return n.getBoundingClientRect(); });
      moving.forEach(function (t) { t.kill(); });
      gsap.set(items, { clearProps: 'transform' });
      el.classList.toggle(o.class);
      moving = items.map(function (n, i) {
        var a = before[i], b = n.getBoundingClientRect();
        if (!a.width || !b.width) return gsap.fromTo(n, { opacity: 0 }, { opacity: 1, duration: o.duration, clearProps: 'opacity' });
        return gsap.fromTo(n,
          { x: a.left - b.left, y: a.top - b.top, scaleX: a.width / b.width, scaleY: a.height / b.height, transformOrigin: '0 0' },
          { x: 0, y: 0, scaleX: 1, scaleY: 1, duration: o.duration, ease: o.ease, clearProps: 'transform,transformOrigin' });
      });
    }
    var button = find(el, o.by);
    if (o.on === 'hover') {
      button.addEventListener('mouseenter', change);
      button.addEventListener('mouseleave', change);
    } else {
      onPress(button, function () {
        change();
        button.setAttribute('aria-expanded', el.classList.contains(o.class));
      });
    }
  }

  // Un elemento che non è un pulsante deve rispondere anche alla tastiera.
  function onPress(el, fn) {
    if (!el.matches('a,button,input,summary') && !el.querySelector('a,button,input')) {
      el.setAttribute('role', 'button');
      el.tabIndex = 0;
      el.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); fn(); }
      });
    }
    el.addEventListener('click', fn);
  }

  function start(el) {
    var o = parse(el.getAttribute('data-ad-fx'));
    if (o[device] === 'false') return;
    if (o.fx === 'magnet' || o.fx === 'tilt') return follow(el, o);
    if (o.fx === 'layout') return layout(el, o);

    var targets = o.stagger && el.children.length > 1 ? el.children : el;
    if (o.fx === 'draw') {
      targets = drawTargets(el);
      if (!targets.length) return;
      o.from.strokeDashoffset = function (i, s) { return s._adLength; };
      o.to.strokeDashoffset = 0;
    }

    var to = Object.assign({}, o.to, vars(o)), trigger = { trigger: el, start: o.start || 'top 85%', end: o.end || 'bottom top', markers: o.markers === 'true' };
    if (o.on === 'load') { gsap.fromTo(targets, o.from, to); return; }
    if (o.on === 'scroll') {
      trigger.scrub = o.scrub || 1;
      trigger.pin = o.pin === 'true';
      gsap.fromTo(targets, o.from, Object.assign(to, { scrollTrigger: trigger }));
      return;
    }
    if (o.on === 'toggle') {
      trigger.toggleActions = o.actions;
      trigger.pin = o.pin === 'true';
      gsap.fromTo(targets, o.from, Object.assign(to, { scrollTrigger: trigger }));
      return;
    }
    if (o.on === 'loop') {
      to.repeat = -1;
      to.yoyo = o.yoyo !== 'false';
      trigger.toggleActions = 'play pause resume pause';
      trigger.start = 'top bottom';
      gsap.fromTo(targets, o.from, Object.assign(to, { scrollTrigger: trigger }));
      return;
    }
    if (o.on === 'hover' || o.on === 'click') {
      var tween = gsap.fromTo(targets, o.from, Object.assign(to, { paused: true })), area = find(el, o.by);
      tween.progress(0);
      if (o.on === 'hover') {
        area.addEventListener('mouseenter', function () { tween.play(); });
        area.addEventListener('mouseleave', function () { tween.reverse(); });
        area.addEventListener('focusin', function () { tween.play(); });
        area.addEventListener('focusout', function () { tween.reverse(); });
      } else {
        var open = false;
        onPress(area, function () { open = !open; tween[open ? 'play' : 'reverse'](); });
      }
      return;
    }
    // Ingresso: una volta sola.
    gsap.fromTo(targets, o.from, Object.assign(to, { scrollTrigger: Object.assign(trigger, { once: true }) }));
  }

  function init() {
    document.querySelectorAll('[data-ad-anim]').forEach(prepare);
    if (reduced || !window.gsap) return;
    if (window.ScrollTrigger) gsap.registerPlugin(ScrollTrigger);
    document.querySelectorAll('[data-ad-fx]').forEach(function (el) {
      try { start(el); } catch (e) { console.error('SupermegaYeah Animazione:', e); }
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
