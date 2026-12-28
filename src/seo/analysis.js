// Analisi SEO e leggibilità sull'HTML già generato dalla pagina. Nessuna dipendenza dal DOM
// tranne extract(), così il resto si prova con `npm test`.

export function normalize(text) {
  return (text || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
}

// Toglie la desinenza: "sito web" trova anche "siti web", "logo" anche "loghi".
const stem = (word) => (word.length > 3 ? word.replace(/[aeiou]+$/, '').replace(/([cg])h$/, '$1') : word);
const STOP = new Set('a ad al allo alla ai agli alle con col da dal dalla dei degli del della delle di e ed gli i il in la le lo nel nella nei negli per su sul sulla tra fra un una uno the of and'.split(' '));

export function stems(text) {
  return normalize(text).split(' ').filter((w) => w && !STOP.has(w)).map(stem);
}

// Quante volte la frase compare, con le parole vicine e in ordine.
export function countPhrase(text, phrase) {
  const words = stems(text), target = stems(phrase);
  if (!target.length) return 0;
  let n = 0;
  for (let i = 0; i <= words.length - target.length; i++) {
    if (target.every((t, k) => words[i + k] === t)) n++;
  }
  return n;
}

// Tutte le parole presenti, anche lontane: basta per titoli, indirizzo e primo paragrafo.
export function hasWords(text, phrase) {
  const words = new Set(stems(text)), target = stems(phrase);
  return target.length > 0 && target.every((t) => words.has(t));
}

export function sentences(text) {
  return text.split(/(?<=[.!?…])\s+|\n+/).map((s) => s.trim()).filter((s) => /[a-zà-ù]/i.test(s));
}

const wordsOf = (text) => text.match(/[\p{L}\p{N}]+/gu) || [];

// Indice Gulpease: 0-100, tarato sull'italiano.
export function gulpease(text) {
  const words = wordsOf(text), letters = words.join('').length, n = sentences(text).length;
  if (words.length < 20 || !n) return null;
  return Math.max(0, Math.min(100, Math.round(89 + (300 * n - 10 * letters) / words.length)));
}

// Legge il documento HTML della pagina, senza menu, testata e piè di pagina.
export function extract(doc, url) {
  const root = doc.querySelector('#brx-content') || doc.querySelector('main') || doc.body;
  const copy = root.cloneNode(true);
  copy.querySelectorAll('script,style,noscript,template,nav,header#brx-header,footer#brx-footer,#wpadminbar').forEach((n) => n.remove());
  const blocks = [...copy.querySelectorAll('h1,h2,h3,h4,h5,h6,p,li,blockquote,td,figcaption,dt,dd,.brxe-text-basic,.brxe-heading')]
    .filter((n) => !n.querySelector('p,li,h1,h2,h3,h4,h5,h6'));
  const clean = (n) => n.textContent.replace(/\s+/g, ' ').trim();
  const text = blocks.length ? blocks.map(clean).filter(Boolean).join('\n') : clean(copy);
  const host = new URL(url).host;
  const links = [...copy.querySelectorAll('a[href]')].map((a) => {
    try { return new URL(a.getAttribute('href'), url); } catch { return null; }
  }).filter((l) => l && /^http/.test(l.protocol));
  return {
    text,
    headings: [...copy.querySelectorAll('h1,h2,h3,h4,h5,h6')].map((h) => ({ level: +h.tagName[1], text: clean(h) })),
    firstParagraph: clean([...copy.querySelectorAll('p,.brxe-text-basic')].find((p) => wordsOf(p.textContent).length > 8) || copy).slice(0, 600),
    // alt="" è corretto per le immagini decorative: si segnala solo quando l'attributo manca.
    images: [...copy.querySelectorAll('img')].map((i) => ({ src: i.getAttribute('src') || '', alt: i.getAttribute('alt') })),
    internal: links.filter((l) => l.host === host && l.pathname !== new URL(url).pathname).map((l) => l.origin + l.pathname),
    external: links.filter((l) => l.host !== host).length,
  };
}

const check = (state, label, help) => ({ state, label, help });

export function analyzeSeo({ item, page, title, desc }) {
  const out = [], key = item.keyword, words = wordsOf(page.text).length;
  const h1 = page.headings.filter((h) => h.level === 1);
  if (key) {
    const has = (text) => hasWords(text, key);
    out.push(has(title) ? check('ok', 'La frase chiave è nel titolo') : check('bad', 'Manca la frase chiave nel titolo'));
    out.push(has(desc) ? check('ok', 'La frase chiave è nella descrizione') : check('warn', 'Manca la frase chiave nella descrizione'));
    out.push(h1.some((h) => has(h.text)) ? check('ok', 'La frase chiave è nel titolo principale della pagina (H1)') : check('warn', 'Manca la frase chiave nel titolo principale della pagina (H1)'));
    out.push(has(page.firstParagraph) ? check('ok', 'La frase chiave è nel primo paragrafo') : check('warn', 'Manca la frase chiave nel primo paragrafo'));
    const slug = decodeURIComponent((item.url || '').replace(/^https?:\/\/[^/]+/, '').replace(/\?.*$/, ''));
    if (slug.length > 1) out.push(has(slug) ? check('ok', "La frase chiave è nell'indirizzo") : check('warn', "Manca la frase chiave nell'indirizzo", 'Se la pagina è già pubblicata, cambiarlo richiede un redirect.'));
    const n = countPhrase(page.text, key), density = words ? (n * stems(key).length * 100) / words : 0;
    if (!n) out.push(check('bad', 'La frase chiave non compare mai nel testo'));
    else if (n > 2 && density > 4) out.push(check('warn', `La frase chiave si ripete troppo: ${n} volte su ${words} parole`));
    else out.push(check('ok', `La frase chiave compare ${n} ${n === 1 ? 'volta' : 'volte'} nel testo`));
    const related = (item.related || '').split(/[\n,]+/).map((r) => r.trim()).filter(Boolean);
    const missing = related.filter((r) => !countPhrase(page.text, r));
    if (related.length) out.push(missing.length ? check('warn', 'Correlate che non compaiono nel testo: ' + missing.join(', ')) : check('ok', 'Tutte le frasi correlate compaiono nel testo'));
  } else {
    out.push(check('warn', 'Scrivi una frase chiave per avere i controlli completi'));
  }
  out.push(h1.length === 1 ? check('ok', 'Un solo titolo principale (H1)') : check(h1.length ? 'warn' : 'bad', h1.length ? `Ci sono ${h1.length} titoli H1: ne basta uno` : 'Manca il titolo principale (H1)'));
  const jump = page.headings.find((h, i) => i && h.level > page.headings[i - 1].level + 1);
  if (jump) out.push(check('warn', `I titoli saltano un livello prima di "${jump.text.slice(0, 50)}"`));
  const noAlt = page.images.filter((i) => i.alt === null).length, emptyAlt = page.images.filter((i) => i.alt === '').length;
  if (page.images.length) {
    out.push(noAlt ? check('bad', `${noAlt} ${noAlt === 1 ? 'immagine' : 'immagini'} senza testo alternativo`)
      : emptyAlt ? check('warn', `${emptyAlt} ${emptyAlt === 1 ? 'immagine ha' : 'immagini hanno'} il testo alternativo vuoto`, 'Va bene solo se sono decorative.')
        : check('ok', 'Tutte le immagini hanno un testo alternativo'));
  }
  out.push(page.internal.length ? check('ok', `${page.internal.length} link verso altre pagine del sito`) : check('warn', 'Nessun link verso altre pagine del sito'));
  out.push(words >= 300 ? check('ok', `${words} parole`) : check('warn', `Solo ${words} parole`, 'Per una pagina che deve farsi trovare conviene superare le 300.'));
  return out;
}

export function analyzeReading(page) {
  const list = sentences(page.text), score = gulpease(page.text), out = [];
  if (score === null) return { score, checks: [check('warn', "C'è troppo poco testo per misurare la leggibilità")] };
  out.push(score >= 60 ? check('ok', `Leggibilità ${score} su 100: facile per chi ha la licenza media`)
    : score >= 40 ? check('warn', `Leggibilità ${score} su 100: facile solo per chi ha il diploma`)
      : check('bad', `Leggibilità ${score} su 100: difficile`));
  const long = list.filter((s) => wordsOf(s).length > 25);
  const share = Math.round((long.length * 100) / list.length);
  out.push(share > 25 ? check('warn', `${share}% di frasi con più di 25 parole`, 'La più lunga: "' + long.sort((a, b) => b.length - a.length)[0].slice(0, 120) + '…"') : check('ok', 'Le frasi hanno una lunghezza giusta'));
  const h2 = page.headings.filter((h) => h.level > 1).length;
  if (wordsOf(page.text).length > 350 && !h2) out.push(check('warn', 'Il testo è lungo e non ha sottotitoli'));
  return { score, checks: out };
}

// Pagine di cui il testo parla già, ma senza un link.
export function suggestLinks(item, page, all) {
  const linked = new Set(page.internal.map((u) => u.replace(/\/$/, '')));
  return all.filter((o) => o.id !== item.id && o.status === 'publish' && !o.noindex && !linked.has((o.url || '').replace(/\/$/, '')))
    .map((o) => ({ item: o, phrase: [o.keyword, ...(o.related || '').split(/[\n,]+/), o.name].map((p) => (p || '').trim()).find((p) => normalize(p).length > 3 && countPhrase(page.text, p)) }))
    .filter((s) => s.phrase).slice(0, 6);
}

// Contenuti che puntano alla stessa frase chiave principale.
export function conflicts(items) {
  const groups = new Map();
  items.filter((i) => i.keyword && !i.noindex).forEach((i) => {
    const k = stems(i.keyword).sort().join(' ');
    if (k) groups.set(k, [...(groups.get(k) || []), i]);
  });
  return [...groups.values()].filter((g) => g.length > 1);
}
