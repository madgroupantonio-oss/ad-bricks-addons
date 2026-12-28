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
  const linksIn = (node) => [...node.querySelectorAll('a[href]')].filter((a) => !a.closest('#wpadminbar')).map((a) => {
    try { return new URL(a.getAttribute('href'), url); } catch { return null; }
  }).filter((l) => l && /^http/.test(l.protocol));
  const unique = (list) => [...new Set(list)];
  const links = linksIn(copy);
  return {
    text,
    headings: [...copy.querySelectorAll('h1,h2,h3,h4,h5,h6')].map((h) => ({ level: +h.tagName[1], text: clean(h) })),
    firstParagraph: clean([...copy.querySelectorAll('p,.brxe-text-basic')].find((p) => wordsOf(p.textContent).length > 8) || copy).slice(0, 600),
    // alt="" è corretto per le immagini decorative: si segnala solo quando l'attributo manca.
    images: [...copy.querySelectorAll('img')].map((i) => ({ src: i.getAttribute('src') || '', alt: i.getAttribute('alt') })),
    internal: links.filter((l) => l.host === host && l.pathname !== new URL(url).pathname).map((l) => l.origin + l.pathname),
    external: links.filter((l) => l.host !== host).map((l) => l.origin + l.pathname + l.search),
    // Tutti i link della pagina, menu compresi: servono a trovare quelli rotti e le pagine isolate.
    everywhere: unique(linksIn(doc).map((l) => l.origin + l.pathname + l.search)),
    paragraphs: [...copy.querySelectorAll('p')].map((p) => wordsOf(p.textContent).length),
  };
}

// Ogni controllo dice cosa fare; quando è a posto diventa un complimento.
const check = (id, state, label, help) => ({ id, state, label, help });
const some = (n, one, many) => (n === 1 ? one : many).replace('%d', n);

export const TITLE_MAX = 580; // pixel in un risultato di Google su desktop
export const DESC_MAX = 155;

/** Controlli che dipendono solo dai campi: si aggiornano mentre scrivi. */
export function analyzeFields({ item, title, desc, width, rivals = [] }) {
  const out = [], key = (item.keyword || '').trim();
  if (!key) out.push(check('key', 'warn', 'Scegli la frase chiave: è quella che le persone scrivono su Google per trovare questa pagina.'));
  else {
    out.push(rivals.length
      ? check('key', 'bad', `Cambia frase chiave: la usa già "${rivals[0].name}", e le due pagine si fanno concorrenza.`)
      : check('key', 'ok', 'Frase chiave tutta per questa pagina, Yeah!'));
    out.push(hasWords(title, key) ? check('key-title', 'ok', 'Frase chiave nel titolo, Yeah!') : check('key-title', 'bad', 'Metti la frase chiave nel titolo, meglio se all\'inizio.'));
  }
  if (width) {
    out.push(width > TITLE_MAX ? check('title', 'warn', 'Accorcia il titolo: su Google viene tagliato.')
      : width < TITLE_MAX * 0.45 ? check('title', 'warn', 'Allunga il titolo: c\'è ancora spazio per dire cosa offre la pagina.')
        : check('title', 'ok', 'Titolo della misura giusta, Yeah!'));
  }
  const long = (desc || '').length;
  out.push(!long ? check('desc', 'bad', 'Scrivi la descrizione: senza, Google pesca un pezzo a caso della pagina.')
    : long > DESC_MAX ? check('desc', 'warn', 'Accorcia la descrizione: la fine non si vede.')
      : long < 70 ? check('desc', 'warn', 'Allunga la descrizione: hai spazio per convincere a cliccare.')
        : check('desc', 'ok', 'Descrizione della misura giusta, Yeah!'));
  if (key && long) out.push(hasWords(desc, key) ? check('key-desc', 'ok', 'Frase chiave nella descrizione, Yeah!') : check('key-desc', 'warn', 'Metti la frase chiave anche nella descrizione: Google la mostra in grassetto.'));
  return out;
}

/** I dati strutturali della pagina, che sono salvati come testo JSON. */
export function readSchema(text) {
  try { return JSON.parse(text) || {}; } catch { return {}; }
}

/** Controlli sulla pagina pubblicata. */
export function analyzePage({ item, page }) {
  const out = [], key = (item.keyword || '').trim(), words = wordsOf(page.text).length;
  const h1 = page.headings.filter((h) => h.level === 1);
  if (key) {
    const has = (text) => hasWords(text, key);
    if (h1.length) out.push(h1.some((h) => has(h.text)) ? check('key-h1', 'ok', 'Frase chiave nel titolo grande della pagina, Yeah!') : check('key-h1', 'warn', 'Metti la frase chiave nel titolo grande della pagina (H1).'));
    out.push(has(page.firstParagraph) ? check('key-first', 'ok', 'Frase chiave già nelle prime righe, Yeah!') : check('key-first', 'warn', 'Usa la frase chiave nel primo paragrafo: chi arriva capisce subito di essere nel posto giusto.'));
    const slug = decodeURIComponent((item.url || '').replace(/^https?:\/\/[^/]+/, '').replace(/\?.*$/, ''));
    if (slug.length > 1) out.push(has(slug) ? check('key-slug', 'ok', 'Frase chiave nell\'indirizzo, Yeah!') : check('key-slug', 'warn', 'Metti la frase chiave nell\'indirizzo della pagina.', 'Se la pagina è già pubblicata, il redirect dal vecchio indirizzo si crea da solo.'));
    const n = countPhrase(page.text, key), density = words ? (n * stems(key).length * 100) / words : 0;
    if (!n) out.push(check('key-text', 'bad', 'Usa la frase chiave nel testo: adesso non c\'è mai.'));
    else if (n > 2 && density > 4) out.push(check('key-text', 'warn', `Togli qualche ripetizione della frase chiave: è ${n} volte su ${words} parole.`, 'Usa sinonimi e frasi correlate.'));
    else out.push(check('key-text', 'ok', some(n, 'Frase chiave presente nel testo, Yeah!', 'Frase chiave usata %d volte, senza esagerare. Yeah!')));
    const h2 = page.headings.filter((h) => h.level === 2);
    if (h2.length) out.push(h2.some((h) => has(h.text) || (item.related || '').split(/[\n,]+/).some((r) => r.trim() && hasWords(h.text, r))) ? check('key-h2', 'ok', 'Frase chiave o una correlata anche nei sottotitoli, Yeah!') : check('key-h2', 'warn', 'Metti la frase chiave, o una correlata, in almeno un sottotitolo.'));
    const related = (item.related || '').split(/[\n,]+/).map((r) => r.trim()).filter(Boolean);
    const missing = related.filter((r) => !countPhrase(page.text, r));
    if (related.length) out.push(missing.length ? check('related', 'warn', 'Usa nel testo anche: ' + missing.join(', ') + '.') : check('related', 'ok', 'Frasi correlate tutte nel testo, Yeah!'));
  }
  out.push(h1.length === 1 ? check('h1', 'ok', 'Un solo titolo grande, Yeah!')
    : h1.length ? check('h1', 'warn', `Tieni un solo titolo grande (H1): adesso sono ${h1.length}.`, 'Gli altri possono diventare H2.')
      : check('h1', 'bad', 'Aggiungi il titolo grande della pagina (H1).'));
  const jump = page.headings.find((h, i) => i && h.level > page.headings[i - 1].level + 1);
  if (page.headings.length > 1) out.push(jump ? check('levels', 'warn', `Sistema i livelli dei titoli: prima di "${jump.text.slice(0, 50)}" ne manca uno.`) : check('levels', 'ok', 'Titoli in ordine, senza salti. Yeah!'));
  if (page.images.length) {
    const noAlt = page.images.filter((i) => i.alt === null).length, empty = page.images.filter((i) => i.alt === '').length;
    out.push(noAlt ? check('alt', 'bad', some(noAlt, 'Descrivi l\'immagine senza testo alternativo.', 'Descrivi le %d immagini senza testo alternativo.'), 'Le trovi tutte nella scheda Immagini.')
      : empty ? check('alt', 'warn', some(empty, 'Un\'immagine ha il testo alternativo vuoto: descrivila, se non è decorativa.', '%d immagini hanno il testo alternativo vuoto: descrivile, se non sono decorative.'))
        : check('alt', 'ok', 'Tutte le immagini hanno la loro descrizione, Yeah!'));
  }
  out.push(page.internal.length ? check('internal', 'ok', some(new Set(page.internal).size, 'Vedo un link a un\'altra pagina del sito, Yeah!', 'Vedo link a %d pagine del sito, Yeah!')) : check('internal', 'warn', 'Collega almeno un\'altra pagina del sito.'));
  out.push(page.external.length ? check('external', 'ok', 'Vedo link in uscita, Yeah!') : check('external', 'warn', 'Non ci sono link in uscita: aggiungine uno verso un sito autorevole.'));
  out.push(words >= 300 ? check('words', 'ok', `${words} parole: c'è sostanza, Yeah!`) : check('words', 'warn', `Scrivi ancora un po': ci sono ${words} parole.`, 'Per una pagina che deve farsi trovare conviene superare le 300.'));
  const faq = readSchema(item.schema).faq || [];
  if (faq.length) {
    const text = normalize(page.text), hidden = faq.filter(([q]) => q && !text.includes(normalize(q)));
    out.push(hidden.length ? check('faq', 'bad', `Scrivi nella pagina anche la domanda "${hidden[0][0]}": Google vuole che i dati strutturali corrispondano a quello che si legge.`) : check('faq', 'ok', 'Domande frequenti visibili nella pagina, Yeah!'));
  }
  return out;
}

export function analyzeReading(page) {
  const list = sentences(page.text), score = gulpease(page.text), out = [];
  if (score === null) return { score, checks: [check('ease', 'warn', 'Aggiungi del testo: è troppo poco per misurare la leggibilità.')] };
  out.push(score >= 60 ? check('ease', 'ok', `Si legge in un attimo, Yeah! Leggibilità ${score} su 100.`)
    : score >= 40 ? check('ease', 'warn', `Usa parole più corte e semplici. Leggibilità ${score} su 100: scorre solo per chi ha il diploma.`)
      : check('ease', 'bad', `Semplifica il testo: è difficile. Leggibilità ${score} su 100.`));
  const long = list.filter((s) => wordsOf(s).length > 25);
  const share = Math.round((long.length * 100) / list.length);
  out.push(share > 25 ? check('sentences', share > 50 ? 'bad' : 'warn', `Spezza le frasi lunghe: il ${share}% supera le 25 parole.`, 'La più lunga: "' + long.sort((a, b) => b.length - a.length)[0].slice(0, 120) + '…"') : check('sentences', 'ok', 'Frasi corte al punto giusto, Yeah!'));
  const heavy = (page.paragraphs || []).filter((n) => n > 120).length;
  if ((page.paragraphs || []).length) out.push(heavy ? check('paragraphs', 'warn', some(heavy, 'Dividi il paragrafo con più di 120 parole.', 'Dividi i %d paragrafi con più di 120 parole.')) : check('paragraphs', 'ok', 'Paragrafi ariosi, Yeah!'));
  if (wordsOf(page.text).length > 350) out.push(page.headings.some((h) => h.level > 1) ? check('subheads', 'ok', 'I sottotitoli aiutano a orientarsi, Yeah!') : check('subheads', 'warn', 'Aggiungi qualche sottotitolo: il testo è lungo.'));
  return { score, checks: out };
}

/** Un solo semaforo da più controlli. Senza frase chiave il verde non arriva. */
export function light(checks) {
  if (!checks.length) return '';
  const bad = checks.filter((c) => c.state === 'bad').length, warn = checks.filter((c) => c.state === 'warn').length;
  const points = 1 - (bad + warn * 0.5) / checks.length;
  if (bad > 2 || points < 0.5) return 'bad';
  if (bad || points < 0.8 || checks.some((c) => c.id === 'key' && c.state !== 'ok')) return 'warn';
  return 'ok';
}

export const cleanUrl = (url) => { try { const u = new URL(url); return (u.origin + decodeURIComponent(u.pathname)).replace(/\/+$/, '').toLowerCase(); } catch { return ''; } };

/** Pagine che nessun'altra collega: del tutto, o solo dal menu e dal piè di pagina. */
export function orphans(items, scans) {
  const text = new Map(), any = new Map();
  for (const [id, scan] of Object.entries(scans)) {
    for (const [list, map] of [[scan.internal, text], [scan.links, any]]) {
      for (const url of new Set((list || []).map(cleanUrl))) map.set(url, new Set([...(map.get(url) || []), id]));
    }
  }
  const from = (map, item) => [...(map.get(cleanUrl(item.url)) || [])].some((id) => +id !== item.id);
  return items.filter((i) => i.status === 'publish' && !i.noindex && !i.front && !from(text, i)).map((i) => ({ item: i, menu: from(any, i) }))
    .sort((a, b) => a.menu - b.menu);
}

/** Link che rispondono con un errore, con le pagine dove si trovano. */
export function brokenLinks(items, scans, results) {
  const out = new Map();
  for (const item of items) {
    for (const url of (scans[item.id] || {}).links || []) {
      const code = results[url];
      if (code === undefined || (code >= 200 && code < 400)) continue;
      if (!out.has(url)) out.set(url, { url, code, unsure: [401, 403, 405, 429, 503, 999].includes(code), pages: [] });
      out.get(url).pages.push(item);
    }
  }
  return [...out.values()].sort((a, b) => a.unsure - b.unsure || b.pages.length - a.pages.length);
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
    // La stessa parola in due lingue non fa concorrenza.
    const key = (i.lang || '') + ':' + k;
    if (k) groups.set(key, [...(groups.get(key) || []), i]);
  });
  return [...groups.values()].filter((g) => g.length > 1);
}
