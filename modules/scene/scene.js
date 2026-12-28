/**
 * Motore delle scene: una linea del tempo sopra le animazioni native del browser.
 * Non usa GSAP, quindi funziona con ogni tema.
 *
 * Scena:   <div class="ad-scene" data-ad-scene='{...}'><div class="ad-stage">livelli</div></div>
 * Livello: qualunque elemento con data-ad-layer='{...}'. Lo stato finale è il suo CSS normale.
 * I nomi delle opzioni sono quelli di options.php.
 */
(function () {
  'use strict';
  if (window.adScene) return;

  const clamp = (n, a, b) => Math.min(b, Math.max(a, n));
  const num = (v, d) => (v === undefined || v === null || v === '' || isNaN(v) ? d : +v);
  const parse = (text) => { try { return JSON.parse(text) || {}; } catch (e) { return {}; } };
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');

  /* ---------- Curve ---------- */

  // Rimbalzo ed elastico non esistono come curva semplice: si descrivono per punti.
  const points = (fn) => 'linear(' + Array.from({ length: 41 }, (_, i) => +fn(i / 40).toFixed(4)).join(',') + ')';
  const bounce = (p) => {
    const n = 7.5625;
    if (p < 1 / 2.75) return n * p * p;
    if (p < 2 / 2.75) return n * (p -= 1.5 / 2.75) * p + 0.75;
    if (p < 2.5 / 2.75) return n * (p -= 2.25 / 2.75) * p + 0.9375;
    return n * (p -= 2.625 / 2.75) * p + 0.984375;
  };
  const elastic = (p) => (p === 0 || p === 1 ? p : 2 ** (-10 * p) * Math.sin(((p * 10 - 0.75) * 2 * Math.PI) / 3) + 1);
  const EASES = {
    linear: 'linear',
    soft: 'cubic-bezier(.33,1,.68,1)',
    strong: 'cubic-bezier(.16,1,.3,1)',
    inout: 'cubic-bezier(.65,0,.35,1)',
    slow: 'cubic-bezier(.32,0,.67,0)',
    back: 'cubic-bezier(.34,1.56,.64,1)',
    elastic: points(elastic),
    bounce: points(bounce),
  };
  const ease = (name) => {
    const curve = EASES[name] || EASES.soft;
    return curve.indexOf('linear(') || CSS.supports('animation-timing-function', curve) ? curve : EASES.back;
  };

  /* ---------- Modelli: da dove arriva (o dove va) un livello ---------- */

  const PRESETS = {
    fade: { o: 0 },
    up: { y: 60, o: 0 },
    down: { y: -60, o: 0 },
    left: { x: -80, o: 0 },
    right: { x: 80, o: 0 },
    zoomin: { s: 0.7, o: 0 },
    zoomout: { s: 1.3, o: 0 },
    turn: { r: -25, s: 0.8, o: 0 },
    blur: { b: 16, o: 0 },
    wipe: { clip: 'inset(0 100% 0 0)' },
    wipeup: { clip: 'inset(100% 0 0 0)' },
    grow: { s: 0 },
    draw: { draw: true },
    custom: {},
  };

  function frame(v) {
    const k = {};
    if (v.x || v.y) k.translate = `${v.x || 0}px ${v.y || 0}px`;
    if (v.s !== undefined && v.s !== 1) k.scale = String(v.s);
    if (v.r) k.rotate = v.r + 'deg';
    if (v.o !== undefined && v.o !== 1) k.opacity = clamp(v.o, 0, 1);
    if (v.b) k.filter = `blur(${v.b}px)`;
    if (v.clip) k.clipPath = v.clip;
    return k;
  }

  function values(preset, c, prefix) {
    const v = { ...PRESETS[preset] };
    for (const key of ['x', 'y', 's', 'r', 'o', 'b']) {
      const own = c[prefix + key.toUpperCase()];
      if (own !== undefined && own !== '') v[key] = +own;
    }
    return v;
  }

  const shapes = (el) => [...el.querySelectorAll('path,line,polyline,polygon,circle,ellipse,rect')].filter((s) => !s.closest('defs,clipPath,mask'));

  /* ---------- Trasformazione di un tracciato in un altro ---------- */

  const SAMPLES = 180;
  function sample(path) {
    const total = path.getTotalLength();
    return Array.from({ length: SAMPLES }, (_, i) => { const p = path.getPointAtLength((total * i) / SAMPLES); return [p.x, p.y]; });
  }
  function morpher(path, target) {
    const own = path.getAttribute('d');
    const probe = path.cloneNode();
    probe.removeAttribute('id');
    probe.setAttribute('d', target);
    let a, b;
    try { a = sample(path); b = sample(probe); } catch (e) { return null; }
    if (!own || !probe.getTotalLength()) return null;
    const closed = /z\s*$/i.test(own) && /z\s*$/i.test(target);
    if (closed) {
      // Fa corrispondere i punti più vicini, altrimenti la forma si attorciglia.
      let best = null;
      for (const list of [b, [...b].reverse()]) {
        for (let shift = 0; shift < SAMPLES; shift += 3) {
          let sum = 0;
          for (let i = 0; i < SAMPLES; i += 6) {
            const q = list[(i + shift) % SAMPLES];
            sum += (a[i][0] - q[0]) ** 2 + (a[i][1] - q[1]) ** 2;
          }
          if (!best || sum < best.sum) best = { sum, list, shift };
        }
      }
      b = best.list.map((_, i) => best.list[(i + best.shift) % SAMPLES]);
    }
    let last = own;
    const set = (d) => { if (d !== last) path.setAttribute('d', (last = d)); };
    return (p) => {
      if (p <= 0) return set(own);
      if (p >= 1) return set(target);
      set('M' + a.map((q, i) => (q[0] + (b[i][0] - q[0]) * p).toFixed(2) + ' ' + (q[1] + (b[i][1] - q[1]) * p).toFixed(2)).join('L') + (closed ? 'Z' : ''));
    };
  }
  const smooth = (p) => (p < 0.5 ? 2 * p * p : 1 - (-2 * p + 2) ** 2 / 2);

  /* ---------- Orologio comune: gira solo se una scena ne ha bisogno ---------- */

  const running = new Set();
  let raf = 0, before = 0;
  function beat(now) {
    const dt = Math.min(0.1, (now - before) / 1000);
    before = now;
    for (const s of [...running]) s.tick(dt);
    raf = running.size ? requestAnimationFrame(beat) : 0;
  }
  function run(scene, on) {
    if (on) running.add(scene); else running.delete(scene);
    if (running.size && !raf) { before = performance.now(); raf = requestAnimationFrame(beat); }
  }

  /**
   * Dove si trova la linea del tempo dopo `e` secondi.
   * Con "avanti e indietro" i giri dispari vanno al contrario.
   */
  function position(e, total, repeat, gap, yoyo) {
    const cycle = total + gap;
    const last = repeat < 0 ? Infinity : repeat;
    let i = Math.floor(e / cycle);
    let t = Math.min(total, e - i * cycle);
    let done = false;
    if (i > last || (i === last && t >= total)) { i = last; t = total; done = true; }
    return { t: yoyo && i % 2 ? total - t : t, done };
  }

  /* ---------- Scena ---------- */

  class Scene {
    constructor(root, options) {
      this.root = root;
      this.options = options || {};
      this.c = this.options.config || parse(root.dataset.adScene);
      this.stage = root.querySelector(':scope > .ad-stage') || root;
      this.elapsed = 0;
      this.dir = 1;
      this.off = [];
      this.pointer = [0, 0];
      this.shift = [0, 0];
      this.scroll = 0;
      this.time = 0;
      this.build();
      this.fit();
      this.still = reduced.matches && !this.options.force;
      const off = { mobile: 767, tablet: 991 }[this.c.off];
      if (off && !this.options.force && matchMedia(`(max-width:${off}px)`).matches) this.still = true;
      root.classList.add('is-ready');
      if (this.still) this.poster();
      else {
        this.seek(0);
        if (!this.options.manual) this.listen();
      }
    }

    on(target, name, fn, opts) {
      target.addEventListener(name, fn, opts);
      this.off.push(() => target.removeEventListener(name, fn, opts));
    }

    /** I browser senza tan() e atan2() ricevono la scala da qui. */
    fit() {
      if (CSS.supports('scale', 'tan(atan2(1px,1px))')) return;
      const set = () => {
        const css = getComputedStyle(this.root);
        this.root.style.setProperty('--ad-kw', this.root.clientWidth / num(css.getPropertyValue('--ad-w'), 1200));
        this.root.style.setProperty('--ad-kh', this.root.clientHeight / num(css.getPropertyValue('--ad-h'), 600));
      };
      const watch = new ResizeObserver(set);
      watch.observe(this.root);
      this.off.push(() => watch.disconnect());
      set();
    }

    build() {
      this.layers = [];
      this.loops = [];
      let end = 0;
      const configs = this.options.layers;
      for (const el of this.stage.children) {
        const c = configs ? configs(el) : el.dataset.adLayer && parse(el.dataset.adLayer);
        if (!c) continue;
        const layer = { el, c, anims: [], from: 0, until: Infinity, depth: num(c.depth, 0) };
        const start = Math.max(0, num(c.start, 0));
        if (PRESETS[c.in]) {
          const dur = Math.max(0.01, num(c.dur, 0.8));
          this.enter(layer, start, dur);
          layer.from = start;
          layer.shown = start + dur;
          end = Math.max(end, start + dur);
        }
        if (PRESETS[c.out]) {
          const at = Math.max(0, num(c.end, 3)), dur = Math.max(0.01, num(c.outDur, 0.6));
          this.leave(layer, at, dur);
          layer.until = at + dur;
          end = Math.max(end, at + dur);
        }
        if (c.morph) {
          const path = el.querySelector('path') || (el.matches('path') ? el : null);
          const set = path && morpher(path, c.morph);
          if (set) {
            layer.morph = { set, at: Math.max(0, num(c.morphStart, 0)), dur: Math.max(0.05, num(c.morphDur, 1.5)), loop: !!c.morphLoop };
            if (!c.morphLoop) end = Math.max(end, layer.morph.at + layer.morph.dur);
          }
        }
        if (c.loop) this.loop(layer);
        this.layers.push(layer);
      }
      this.total = Math.max(num(this.c.total, 0), end, 0.01);
    }

    /** Ingresso: dal modello allo stato normale, che il browser ricava da solo. */
    enter(layer, at, dur) {
      const v = values(layer.c.in, layer.c, 'f');
      const timing = { duration: dur * 1000, fill: 'backwards' };
      const easing = ease(layer.c.ease);
      const add = (el, frames) => { const a = el.animate(frames, timing); a.pause(); layer.anims.push({ a, at }); };
      if (v.draw) {
        for (const shape of shapes(layer.el)) {
          let long = 0;
          try { long = Math.ceil(shape.getTotalLength()) + 1; } catch (e) { /* forma senza misura */ }
          if (!long) continue;
          const fill = getComputedStyle(shape).fillOpacity;
          add(shape, [
            { offset: 0, strokeDasharray: `${long}px ${long}px`, strokeDashoffset: long + 'px', easing },
            { offset: 1, strokeDasharray: `${long}px ${long}px`, strokeDashoffset: '0px' },
          ]);
          add(shape, [{ offset: 0, fillOpacity: 0 }, { offset: 0.65, fillOpacity: 0 }, { offset: 1, fillOpacity: fill }]);
        }
      }
      const from = frame(v);
      const clip = from.clipPath;
      delete from.clipPath;
      if (Object.keys(from).length) add(layer.el, [{ offset: 0, easing, ...from }]);
      if (clip) add(layer.el, [{ clipPath: clip, easing }, { clipPath: 'inset(0)' }]);
    }

    leave(layer, at, dur) {
      const v = values(layer.c.out, layer.c, 't');
      const timing = { duration: dur * 1000, fill: 'forwards' };
      const add = (frames) => { const a = layer.el.animate(frames, timing); a.pause(); layer.anims.push({ a, at }); };
      if (v.draw) v.o = 0;
      const to = frame(v);
      const clip = to.clipPath;
      delete to.clipPath;
      // L'uscita accelera: è lo specchio della curva d'ingresso.
      const easing = EASES.slow;
      if (Object.keys(to).length) add([{ offset: 0, easing }, { offset: 1, ...to }]);
      if (clip) add([{ clipPath: 'inset(0)', easing }, { clipPath: clip }]);
    }

    /** Ciclo proprio del livello: indipendente dalla linea del tempo, usa `transform`. */
    loop(layer) {
      const c = layer.c, amount = (d) => num(c.loopAmt, d);
      const kinds = {
        float: () => ['translateY(0px)', `translateY(${-amount(16)}px)`],
        sway: () => ['translateX(0px)', `translateX(${amount(16)}px)`],
        pulse: () => ['scale(1)', `scale(${1 + amount(8) / 100})`],
        swing: () => [`rotate(${-amount(6)}deg)`, `rotate(${amount(6)}deg)`],
        rotate: () => ['rotate(0deg)', `rotate(${amount(360) < 0 ? -360 : 360}deg)`],
      };
      if (!kinds[c.loop]) return;
      const turn = c.loop === 'rotate';
      const a = layer.el.animate(kinds[c.loop]().map((transform) => ({ transform })), {
        duration: Math.max(0.1, num(c.loopDur, turn ? 20 : 3)) * 1000,
        iterations: Infinity,
        direction: turn ? 'normal' : 'alternate',
        easing: turn ? 'linear' : 'ease-in-out',
        composite: 'add',
      });
      a.pause();
      this.loops.push(a);
    }

    /** Porta la scena all'istante `t` (secondi). */
    seek(t) {
      this.time = t;
      for (const layer of this.layers) {
        for (const { a, at } of layer.anims) a.currentTime = (t - at) * 1000;
        const m = layer.morph;
        if (m && !m.loop) m.set(smooth(clamp((t - m.at) / m.dur, 0, 1)));
        // Un livello non ancora entrato, o già uscito, non deve coprire i clic.
        const away = t < layer.from || t >= layer.until;
        if (away !== layer.away) {
          layer.away = away;
          layer.el.style.pointerEvents = away ? 'none' : '';
          layer.el.inert = t >= layer.until;
        }
      }
      if (this.onTime) this.onTime(t);
    }

    /** Fermo immagine: l'istante in cui si vedono più livelli insieme. */
    poster() {
      let best = [-1, 0];
      for (const at of [...this.layers.map((l) => l.shown || 0), this.total]) {
        const seen = this.layers.filter((l) => at >= (l.shown || 0) && at < l.until - num(l.c.outDur, 0.6)).length;
        if (seen > best[0] || (seen === best[0] && at > best[1])) best = [seen, at];
      }
      this.seek(best[1]);
    }

    listen() {
      const c = this.c;
      let trigger = c.trigger || 'view';
      if (trigger === 'hover' && matchMedia('(hover: none)').matches) trigger = 'view';
      this.trigger = trigger;
      this.visible = false;
      const watch = new IntersectionObserver((entries) => {
        this.visible = entries[entries.length - 1].isIntersecting;
        this.update();
      });
      watch.observe(this.root);
      this.off.push(() => watch.disconnect());

      if (trigger === 'load') this.play(num(c.delay, 0));
      if (trigger === 'view') {
        // Parte quando la scena è entrata davvero nello schermo, non al primo pixel.
        const start = new IntersectionObserver((entries) => {
          if (!entries.some((e) => e.isIntersecting)) return;
          start.disconnect();
          this.play(num(c.delay, 0));
        }, { rootMargin: '-20% 0px' });
        const near = new IntersectionObserver((entries) => {
          // Una scena troppo bassa o a fondo pagina può non raggiungere mai la fascia centrale.
          if (entries.some((e) => e.intersectionRatio > 0.95)) { near.disconnect(); if (!this.playing && !this.elapsed) { start.disconnect(); this.play(num(c.delay, 0)); } }
        }, { threshold: [0.96] });
        start.observe(this.root);
        near.observe(this.root);
        this.off.push(() => { start.disconnect(); near.disconnect(); });
      }
      if (trigger === 'click') {
        const go = (e) => { if (!e.target.closest('a,button,input,select,textarea,label')) this.play(0); };
        this.root.tabIndex = 0;
        this.on(this.root, 'click', go);
        this.on(this.root, 'keydown', (e) => { if (e.target === this.root && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); this.play(0); } });
      }
      if (trigger === 'hover') {
        this.on(this.root, 'pointerenter', () => this.toward(1));
        this.on(this.root, 'pointerleave', () => this.toward(-1));
        this.on(this.root, 'focusin', () => this.toward(1));
        this.on(this.root, 'focusout', () => this.toward(-1));
      }
      if (trigger === 'scroll') {
        this.scrub = true;
        const measure = () => { this.docTop = this.root.getBoundingClientRect().top + scrollY; };
        measure();
        this.on(window, 'resize', measure);
        this.on(window, 'load', measure);
      }
      if (c.hoverPause && trigger !== 'hover' && trigger !== 'scroll') {
        this.on(this.root, 'pointerenter', () => { this.held = true; this.update(); });
        this.on(this.root, 'pointerleave', () => { this.held = false; this.update(); });
      }
      this.motion();
      if (c.pauseBtn) this.root.append((this.bar = controls([pauseButton(() => { this.stopped = !this.stopped; this.update(); return this.stopped; }, c.labels)])));
      this.update();
    }

    /** Profondità: spostamento con il mouse e con lo scorrimento. */
    motion() {
      if (this.c.mouse && matchMedia('(hover: hover)').matches) {
        this.on(this.root, 'pointermove', (e) => {
          const r = this.root.getBoundingClientRect();
          this.pointer = [((e.clientX - r.left) / r.width - 0.5) * 2, ((e.clientY - r.top) / r.height - 0.5) * 2];
        });
        this.on(this.root, 'pointerleave', () => { this.pointer = [0, 0]; });
      }
      this.deep = (this.c.mouse || this.c.parallax) && this.layers.some((l) => l.depth);
    }

    play(delay) {
      this.elapsed = -(delay || 0);
      this.dir = 1;
      this.playing = true;
      if (delay) this.seek(0);
      this.update();
    }
    resume() { this.playing = true; this.update(); }
    pause() { this.playing = false; this.update(); }
    toward(dir) { this.dir = dir; this.elapsed = clamp(this.elapsed, 0, this.total); this.playing = true; this.update(); }

    /** Decide se la scena deve muoversi adesso. Fuori dallo schermo si ferma tutto. */
    update() {
      const awake = (this.visible || this.options.manual) && !this.held && !this.stopped && !this.asleep;
      for (const a of this.loops) if (awake) a.play(); else a.pause();
      run(this, awake && (this.playing || this.scrub || this.deep || this.layers.some((l) => l.morph && l.morph.loop)));
    }

    tick(dt) {
      if (this.scrub) {
        const h = this.root.offsetHeight, vh = innerHeight;
        const first = Math.min(vh * 0.9, this.docTop);
        const last = this.docTop < vh * 0.5 ? first - h : (vh - h) / 2;
        const goal = clamp((first - (this.docTop - scrollY)) / (first - last || 1), 0, 1) * this.total;
        const next = Math.abs(goal - this.time) < 0.002 ? goal : this.time + (goal - this.time) * Math.min(1, dt * 9);
        if (next !== this.time) this.seek(next);
      } else if (this.playing) {
        this.elapsed += dt * this.dir;
        if (this.dir < 0 && this.elapsed <= 0) { this.elapsed = 0; this.playing = false; }
        const repeat = this.options.once || this.trigger === 'hover' ? 0 : num(this.c.repeat, 0);
        const now = position(Math.max(0, this.elapsed), this.total, repeat, Math.max(0, num(this.c.gap, 0)), this.c.yoyo);
        this.seek(now.t);
        if (now.done && this.dir > 0) {
          this.playing = false;
          this.update();
          if (this.onEnd) this.onEnd();
        } else if (!this.playing) this.update();
      }
      this.wave = (this.wave || 0) + dt;
      for (const { morph: m } of this.layers) {
        if (m && m.loop) m.set(smooth(1 - Math.abs(((this.wave / m.dur) % 2) - 1)));
      }
      if (this.deep) {
        const r = this.c.parallax ? this.root.getBoundingClientRect() : null;
        const scroll = r ? clamp((r.top + r.height / 2 - innerHeight / 2) / innerHeight, -1, 1) : 0;
        const k = Math.min(1, dt * 7);
        this.shift[0] += (this.pointer[0] - this.shift[0]) * k;
        this.shift[1] += (this.pointer[1] - this.shift[1]) * k;
        for (const l of this.layers) {
          if (l.depth) l.el.style.translate = `${(-this.shift[0] * l.depth * 4).toFixed(2)}px ${(-this.shift[1] * l.depth * 4 + scroll * l.depth * 20).toFixed(2)}px`;
        }
      }
    }

    /** Toglie tutto e lascia i livelli come li descrive il CSS. */
    destroy() {
      run(this, false);
      this.off.forEach((fn) => fn());
      this.loops.forEach((a) => a.cancel());
      for (const l of this.layers) {
        l.anims.forEach(({ a }) => a.cancel());
        if (l.morph) l.morph.set(0);
        l.el.style.pointerEvents = '';
        if (l.depth) l.el.style.translate = '';
        l.el.inert = false;
      }
      if (this.bar) this.bar.remove();
    }
  }

  /* ---------- Comandi ---------- */

  const ICONS = { prev: 'M10 3 5 8l5 5', next: 'm6 3 5 5-5 5', pause: 'M5.5 3v10M10.5 3v10', play: 'M5 3l8 5-8 5z' };
  const TEXT = { prev: 'Precedente', next: 'Successiva', pause: 'Ferma', play: 'Riprendi', go: 'Scena %d' };
  function button(icon, label, fn) {
    const b = document.createElement('button');
    b.type = 'button';
    b.setAttribute('aria-label', label);
    if (icon) b.innerHTML = `<svg viewBox="0 0 16 16" aria-hidden="true"><path d="${ICONS[icon]}"/></svg>`;
    b.addEventListener('click', fn);
    return b;
  }
  function pauseButton(toggle, labels) {
    const l = { ...TEXT, ...labels };
    const b = button('pause', l.pause, () => {
      const icon = toggle() ? 'play' : 'pause';
      b.setAttribute('aria-label', l[icon]);
      b.querySelector('path').setAttribute('d', ICONS[icon]);
    });
    return b;
  }
  function controls(buttons) {
    const bar = document.createElement('div');
    bar.className = 'ad-scene-controls';
    bar.append(...buttons);
    return bar;
  }

  /* ---------- Più scene che si alternano ---------- */

  class Sequence {
    constructor(root) {
      this.root = root;
      this.c = parse(root.dataset.adScenes);
      this.track = root.querySelector('.ad-scenes-track');
      this.scenes = [...this.track.children].filter((el) => el.classList.contains('ad-scene')).map((el) => new Scene(el, { manual: true, once: true }));
      root.classList.add('is-ready');
      if (!this.scenes.length) return;
      this.still = this.scenes[0].still;
      this.auto = !this.still && !this.c.manual;
      this.scenes.forEach((s) => { s.asleep = true; if (!s.still) s.motion(); s.onEnd = () => this.wait(); });
      const l = { ...TEXT, ...this.c.labels };
      if (this.scenes.length > 1) {
        const items = [];
        if (!this.c.noArrows) items.push(button('prev', l.prev, () => this.go(this.index - 1)));
        if (!this.c.noDots) this.dots = this.scenes.map((_, i) => { const b = button('', l.go.replace('%d', i + 1), () => this.go(i)); b.className = 'ad-dot'; return b; });
        items.push(...(this.dots || []));
        if (!this.c.noArrows) items.push(button('next', l.next, () => this.go(this.index + 1)));
        if (this.auto) items.push(pauseButton(() => { this.stopped = !this.stopped; this.update(); return this.stopped; }, this.c.labels));
        if (items.length) root.append(controls(items));
        this.swipe();
      }
      this.show(0);
      new IntersectionObserver((entries) => { this.visible = entries[entries.length - 1].isIntersecting; this.update(); }, { threshold: 0.15 }).observe(root);
      if (this.c.hoverPause) {
        root.addEventListener('pointerenter', () => { this.held = true; this.update(); });
        root.addEventListener('pointerleave', () => { this.held = false; this.update(); });
      }
      root.addEventListener('focusin', (e) => { if (e.target.matches(':focus-visible')) { this.focused = true; this.update(); } });
      root.addEventListener('focusout', () => { this.focused = false; this.update(); });
    }

    get current() { return this.scenes[this.index]; }

    show(i) {
      this.index = i;
      this.scenes.forEach((s, n) => {
        s.root.classList.toggle('is-current', n === i);
        s.root.inert = n !== i;
        s.asleep = n !== i;
        if (n !== i) s.pause();
      });
      (this.dots || []).forEach((d, n) => (n === i ? d.setAttribute('aria-current', 'true') : d.removeAttribute('aria-current')));
      this.left = Infinity;
      if (!this.still) this.current.play(0);
      this.update();
    }

    go(i) {
      const n = this.scenes.length, next = (i + n) % n, old = this.current;
      if (next === this.index) return;
      const forward = i > this.index;
      this.show(next);
      const now = this.current;
      const fx = this.still ? 'none' : this.c.fx || 'fade';
      if (fx === 'none') return;
      old.root.classList.add('is-leaving');
      const timing = { duration: num(this.c.speed, 0.7) * 1000, easing: EASES.inout };
      const side = forward ? 100 : -100;
      const out = old.root.animate(fx === 'slide' ? [{ translate: '0' }, { translate: -side + '%' }] : [{ opacity: 1 }, { opacity: 1 }], timing);
      now.root.animate(fx === 'slide' ? [{ translate: side + '%' }, { translate: '0' }] : [{ opacity: 0 }, { opacity: 1 }], timing);
      const clear = () => old.root.classList.remove('is-leaving');
      out.onfinish = clear;
      out.oncancel = clear;
    }

    /** La scena è finita: resta ferma il tempo scelto, poi tocca alla prossima. */
    wait() { this.left = num(this.c.hold, 3); this.update(); }
    tick(dt) {
      this.left -= dt;
      if (this.left > 0) return;
      this.left = Infinity;
      const last = this.index === this.scenes.length - 1;
      if (last && this.c.once) this.update(); else this.go(this.index + 1);
    }
    update() {
      const awake = this.visible && !this.stopped;
      const calm = this.held || this.focused;
      this.current.asleep = !awake || !!this.held;
      this.current.update();
      run(this, this.auto && this.scenes.length > 1 && awake && !calm && this.left !== Infinity);
    }
    swipe() {
      let start = null;
      this.track.addEventListener('touchstart', (e) => { start = [e.touches[0].clientX, e.touches[0].clientY]; }, { passive: true });
      this.track.addEventListener('touchend', (e) => {
        if (!start) return;
        const x = e.changedTouches[0].clientX - start[0], y = e.changedTouches[0].clientY - start[1];
        start = null;
        if (Math.abs(x) > 50 && Math.abs(x) > Math.abs(y) * 1.5) this.go(this.index + (x < 0 ? 1 : -1));
      }, { passive: true });
    }
  }

  function init(scope) {
    const root = scope || document;
    root.querySelectorAll('.ad-scenes[data-ad-scenes]:not(.is-ready)').forEach((el) => new Sequence(el));
    root.querySelectorAll('.ad-scene[data-ad-scene]:not(.is-ready)').forEach((el) => { el.adScene = new Scene(el); });
  }

  window.adScene = { Scene, init, position };
  if (document.documentElement.hasAttribute('data-ad-scene-editor')) return;
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
  else init();
  // Contenuti caricati dopo (popup e query di Bricks).
  document.addEventListener('bricks/ajax/nodes_added', () => init());
})();
