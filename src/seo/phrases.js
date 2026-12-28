// Ricava da una pagina le frasi su cui punta, e abbina le pagine di due siti. Senza AI e senza posizioni inventate.
import { normalize, stems } from './analysis.js';

const STOP = new Set(('a ad agli ai al all alla alle allo anche avere abbiamo che chi ci come con cosa cui da dai dal dall dalla dalle dallo dei degli del dell della delle dello di dove due e ed era essere gli ha hai hanno ho i il in io l la le lei li lo loro lui ma mi mia mio molto ne negli nei nel nell nella nelle nello noi non nostra nostre nostri nostro o ogni oppure per perche piu poi puo quale quando quanto quella quello questa queste questi questo qui se sei senza si sia siamo sono sta su sua sue sugli sui sul sull sulla sulle suo tra tu tua tue tuo tuoi tutte tutti tutto un una uno vi voi vostra vostro c d s t n un è '
  + 'the of and to for in on with your our you we is are be by from at an as or it this that '
  + 'home pagina scopri leggi contatti contattaci clicca scrivi chiama va vai altro click here read more').split(' '));

// Dentro una frase stanno solo le parole che legano un nome all'altro: "biglietti da visita", non "titolo molto lungo".
const LINKS = new Set('a ad al alla alle ai agli allo con da dal dalla dei degli del della delle dello dell di e in nel nella per su sul sulla of and for to in'.split(' '));
const tokens = (text) => (text || '').toLowerCase().match(/[\p{L}\p{N}]+/gu) || [];
const usable = (w) => w.length > 1 && !STOP.has(w) && !STOP.has(normalize(w)) && !/^\d+$/.test(w);

/** Sequenze di 1-5 parole che non cominciano e non finiscono con una parola vuota. */
function grams(text, max = 5) {
  const out = [];
  for (const piece of (text || '').split(/[|–—·:;,.!?()[\]"“”«»/\n]+| - /)) {
    const words = tokens(piece);
    for (let i = 0; i < words.length; i++) {
      if (!usable(words[i])) continue;
      for (let n = 1; n <= max && i + n <= words.length; n++) {
        const last = words[i + n - 1];
        if (usable(last)) out.push(words.slice(i, i + n));
        else if (!LINKS.has(last)) break;
      }
    }
  }
  return out;
}
const keyOf = (words) => stems(words.join(' ')).join(' ');

/** Parti della pagina utili al confronto, con quanto contano. */
export function parts(page) {
  let slug = '';
  try { slug = decodeURIComponent(new URL(page.url).pathname).split('/').filter(Boolean).pop() || ''; } catch { /* indirizzo non valido */ }
  return [
    [page.title, 5], [(page.headings.find((h) => h.level === 1) || {}).text, 5], [slug.replace(/[-_]+/g, ' ').replace(/\.\w+$/, ''), 3], [page.desc, 2],
    ...page.headings.filter((h) => h.level === 2).slice(0, 15).map((h) => [h.text, 1.5]),
  ].filter(([text]) => text);
}

/**
 * Frasi e parole importanti di ogni pagina di un sito.
 * Quello che sta quasi ovunque (nome del sito, inviti a scrivere) viene scartato.
 */
export function profile(pages) {
  const raw = pages.map((page) => {
    const scores = new Map();
    const add = (words, weight) => {
      const key = keyOf(words);
      if (!key) return;
      const now = scores.get(key) || { score: 0, forms: new Map(), size: words.filter(usable).length, strong: false };
      now.score += weight;
      if (weight >= 1.5) now.strong = true;
      const form = words.join(' ');
      now.forms.set(form, (now.forms.get(form) || 0) + weight);
      scores.set(key, now);
    };
    for (const [text, weight] of parts(page)) for (const g of grams(text)) add(g, weight);
    const body = new Map();
    for (const g of grams((page.text || '').slice(0, 20000), 3)) { const k = keyOf(g); if (k) body.set(k, [(body.get(k) || [0])[0] + 1, g]); }
    for (const [, [count, g]] of body) if (count > 1) add(g, Math.min(6, count) * 0.4);
    return scores;
  });
  const spread = new Map();
  for (const scores of raw) for (const [key, s] of scores) if (s.strong) spread.set(key, (spread.get(key) || 0) + 1);
  const common = (key) => pages.length > 4 && spread.get(key) / pages.length > 0.5;
  // Una frase che contiene il nome del sito non è un argomento.
  const brand = new Set([...spread.keys()].filter((k) => !k.includes(' ') && common(k)));
  const best = (forms) => [...forms].sort((a, b) => b[1] - a[1])[0][0];

  return pages.map((page, i) => {
    const list = [...raw[i]].filter(([key]) => !common(key) && !key.split(' ').some((w) => brand.has(w)));
    const ranked = list.filter(([, s]) => s.strong).map(([key, s]) => ({ key, single: s.size === 1, text: best(s.forms), score: s.score * [0, 0.55, 1.25, 1.4, 1.2, 0.8][s.size] })).sort((a, b) => a.single - b.single || b.score - a.score);
    const phrases = [];
    for (const p of ranked) {
      // Una parola da sola dice poco: solo se non c'è di meglio.
      if (p.single && phrases.length) break;
      const words = p.key.split(' ');
      // Niente doppioni: "sito web" non serve se c'è già "sito web napoli", e nemmeno "sito web roma".
      if (phrases.some((q) => { const other = q.key.split(' '), both = words.filter((w) => other.includes(w)).length; return both === other.length || both >= words.length / 2; })) continue;
      phrases.push(p);
      if (phrases.length === 4) break;
    }
    const terms = Object.fromEntries(list.filter(([key]) => !key.includes(' ')).sort((a, b) => b[1].score - a[1].score).slice(0, 40).map(([key, s]) => [key, +s.score.toFixed(2)]));
    return { url: page.url, title: page.title || '', phrases: phrases.map((p) => p.text), terms };
  });
}

/** Somiglianza tra pagine (coseno sui pesi, con le parole rare che contano di più). */
export function match(own, rival, least = 0.16) {
  const all = [...own, ...rival], seen = new Map();
  for (const p of all) for (const t of Object.keys(p.terms)) seen.set(t, (seen.get(t) || 0) + 1);
  const vector = (p) => {
    const v = Object.entries(p.terms).map(([t, w]) => [t, Math.sqrt(w) * Math.log(1 + all.length / seen.get(t))]);
    const size = Math.hypot(...v.map(([, w]) => w)) || 1;
    return new Map(v.map(([t, w]) => [t, w / size]));
  };
  const a = own.map(vector), b = rival.map(vector);
  const near = (x, y) => { let s = 0; for (const [t, w] of x) s += w * (y.get(t) || 0); return s; };
  const table = a.map((x) => b.map((y) => near(x, y)));
  const rows = own.map((page, i) => {
    let j = -1;
    table[i].forEach((s, n) => { if (s >= least && (j < 0 || s > table[i][j])) j = n; });
    return { page, rival: j < 0 ? null : rival[j], score: j < 0 ? 0 : table[i][j] };
  });
  const only = rival.filter((_, j) => !own.some((__, i) => table[i][j] >= least) && rival[j].phrases.length);
  return { rows, only };
}

/** Frasi della pagina del competitor che nella nostra non ci sono. */
export function missing(own, rival) {
  const words = new Set(Object.keys(own.terms));
  return rival.phrases.filter((p) => stems(p).some((w) => !words.has(w)));
}
