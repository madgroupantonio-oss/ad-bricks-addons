// Dati di una scena, senza interfaccia: si provano con npm test.
const newId = () => 'l' + Math.random().toString(36).slice(2, 9);

const base = () => ({ w: 1200, h: 600, cover: 0, show: 0, bg: '', image: 0, label: '', c: {} });
export const blank = () => ({ set: base(), layers: [] });

const defaults = {
  text: { text: 'Testo', tag: 'p', s: 40, weight: '', align: '', font: '', lead: '', pad: '', w: 400 },
  image: { image: 0, alt: '', fit: 'cover', w: 400, h: 300 },
  svg: { svg: '', w: 300, h: 300 },
  shape: { shape: 'rect', fill: '#0A8FA8', w: 200, h: 200 },
};

export function layer(type, data, extra = {}) {
  const n = data.layers.length;
  return { id: newId(), type, name: '', link: '', blank: 0, alpha: '', color: '', fill: '', radius: '', hide: 0, x: 60 + (n % 6) * 30, y: 60 + (n % 6) * 30, c: { in: 'fade', start: Math.min(n, 10) * 0.2, dur: 0.8 }, ...defaults[type], ...extra };
}

/** Esempio di partenza: solo forme e un testo da cambiare. */
export function SAMPLE() {
  const data = { set: { ...base(), bg: '#F3F1EA', c: { mouse: 1 } }, layers: [] };
  const add = (type, extra) => data.layers.push(layer(type, data, extra));
  add('shape', { name: 'Cerchio grande', shape: 'ellipse', fill: '#0A8FA8', x: 700, y: 90, w: 420, h: 420, c: { in: 'grow', dur: 1.2, ease: 'strong', loop: 'float', loopDur: 4, depth: 2 } });
  add('shape', { name: 'Quadrato', fill: '#F6D500', radius: 16, x: 640, y: 350, w: 150, h: 150, c: { in: 'turn', start: 0.5, dur: 1, ease: 'back', loop: 'swing', loopDur: 5, depth: 5 } });
  add('svg', { name: 'Linea disegnata', color: '#12171A', x: 90, y: 330, w: 360, h: 60, svg: '<svg viewBox="0 0 360 60" fill="none" stroke="currentColor" stroke-width="6" stroke-linecap="round"><path d="M6 34C60 4 90 58 140 32S230 6 270 32s60 14 84-6"/></svg>', c: { in: 'draw', start: 1.3, dur: 1.2, ease: 'inout' } });
  add('text', { name: 'Titolo', text: 'Il tuo titolo', tag: 'h2', s: 84, weight: 700, color: '#12171A', x: 90, y: 200, w: 560, c: { in: 'left', start: 0.7, dur: 0.9, ease: 'strong' } });
  return data;
}

const chain = { '': [''], t: ['t', ''], m: ['m', 't', ''] };
const own = (l, device) => (device ? l[device] || {} : l);

/** Valore su un dispositivo: se manca vale quello del più grande. */
export function value(l, device, key) {
  for (const d of chain[device]) {
    const v = own(l, d)[key];
    if (v !== undefined && v !== '') return v;
  }
  return '';
}

export function withValue(l, device, key, v) {
  if (!device) return { ...l, [key]: v };
  return { ...l, [device]: { ...l[device], [key]: v } };
}

const sizeOf = (data, device) => { for (const d of chain[device]) { const s = d ? data.set[d] : data.set; if (s && s.w) return s; } return data.set; };

/** Allinea alla scena: 0 inizio, 0.5 centro, 1 fine; null lascia com'è. */
export function moveTo(l, device, data, x, y) {
  const s = sizeOf(data, device);
  if (x !== null) l = withValue(l, device, 'x', Math.round((s.w - (+value(l, device, 'w') || 0)) * x));
  if (y !== null) l = withValue(l, device, 'y', Math.round((s.h - (+value(l, device, 'h') || 0)) * y));
  return l;
}

/** Prima disposizione per un dispositivo più piccolo: tutto in proporzione, testi mai sotto 16 px. */
export function startMobile(data, device) {
  const big = sizeOf(data, device);
  const w = device === 'm' ? 390 : 820;
  const k = w / big.w;
  const px = (l, key) => { const v = value(l, device, key); return v === '' ? {} : { [key]: Math.round(v * k) }; };
  return {
    set: { ...data.set, [device]: { w, h: Math.round(big.h * k) } },
    layers: data.layers.map((l) => {
      const s = value(l, device, 's');
      return { ...l, [device]: { ...l[device], ...px(l, 'x'), ...px(l, 'y'), ...px(l, 'w'), ...px(l, 'h'), ...(s === '' ? {} : { s: Math.max(16, Math.round(s * k)) }) } };
    }),
  };
}

/** Durata della linea del tempo, con le stesse regole di scene.js. */
export function endOf(data) {
  let end = 0;
  for (const { c } of data.layers) {
    if (c.in) end = Math.max(end, +(c.start || 0) + +(c.dur || 0.8));
    if (c.out) end = Math.max(end, +(c.end === undefined || c.end === '' ? 3 : c.end) + +(c.outDur || 0.6));
    if (c.morph && !c.morphLoop) end = Math.max(end, +(c.morphStart || 0) + +(c.morphDur || 1.5));
  }
  return Math.max(+(data.set.c.total || 0), end, 0.01);
}
