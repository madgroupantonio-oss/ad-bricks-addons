// Pannelli SEO: elenco con modifica in massa, e riquadro nella modifica di un contenuto.
import { analyzeFields, analyzePage, analyzeReading, conflicts, extract, light, readSchema, stems, suggestLinks, TITLE_MAX, DESC_MAX } from './analysis.js';
import { byPath, Google, pathOf, Queries } from './google.jsx';
import { Images } from './images.jsx';
import { Links } from './links.jsx';
import { Redirects } from './redirects.jsx';
import { Rivals } from './rivals.jsx';
import { Schema } from './schema.jsx';

const { useState, useEffect, useMemo, useRef, createRoot } = wp.element;
const CONFIG = window.AD_SEO;
const api = (path, data) => wp.apiFetch({ path: '/ad-addons/v1/seo' + path, ...(data ? { method: 'POST', data } : {}) });

const canvas = document.createElement('canvas').getContext('2d');
function titleWidth(text) {
  canvas.font = '20px Arial';
  return Math.round(canvas.measureText(text).width);
}
function cutTitle(text) {
  if (titleWidth(text) <= TITLE_MAX) return text;
  let cut = text;
  while (cut && titleWidth(cut + ' …') > TITLE_MAX) cut = cut.slice(0, -1);
  return cut.replace(/\s+\S*$/, '') + ' …';
}

function Meter({ value, max, unit }) {
  const state = !value ? 'empty' : value > max ? 'over' : value < max * 0.45 ? 'short' : 'ok';
  const text = { empty: 'Vuoto', over: 'Troppo lungo', short: 'Corto', ok: 'Lunghezza giusta' }[state];
  return (
    <div className={'ad-meter is-' + state}>
      <span className="ad-meter-bar"><span style={{ width: Math.min(100, (value / max) * 100) + '%' }} /></span>
      <span>{text}{value ? ` · ${value} di ${max} ${unit}` : ''}</span>
    </div>
  );
}

function Snippet({ title, desc, url }) {
  const path = (url || CONFIG.home).replace(/^https?:\/\//, '').replace(/\?.*$/, '').replace(/\/$/, '').split('/').map(decodeURIComponent).join(' › ');
  return (
    <div className="ad-snippet" aria-label="Anteprima nei risultati di ricerca">
      <span className="ad-snippet-site">{CONFIG.site}</span>
      <span className="ad-snippet-url">{path}</span>
      <span className="ad-snippet-title">{cutTitle(title)}</span>
      <span className="ad-snippet-desc">{desc ? (desc.length > DESC_MAX + 5 ? desc.slice(0, DESC_MAX).replace(/\s+\S*$/, '') + ' …' : desc) : 'Senza descrizione Google sceglie da solo un pezzo della pagina.'}</span>
    </div>
  );
}

const STATES = { ok: 'verde', warn: 'arancione', bad: 'rosso', '': 'da analizzare' };
export function Light({ state, label }) {
  return <span className={'ad-light is-' + (state || 'none')}>{label}<small>{STATES[state || '']}</small></span>;
}

/** Prima le cose da fare, poi quelle a posto. Quelle appena sistemate si fanno notare. */
function Checks({ list }) {
  const known = useRef({});
  const words = { ok: 'Fatto', warn: 'Da migliorare', bad: 'Da fare' };
  const order = { bad: 0, warn: 1, ok: 2 };
  const won = (c) => c.state === 'ok' && known.current[c.id] && known.current[c.id] !== 'ok';
  useEffect(() => { list.forEach((c) => { if (c.state !== 'ok' || !known.current[c.id]) known.current[c.id] = c.state; }); });
  return (
    <ul className="ad-checks">
      {[...list].sort((a, b) => order[a.state] - order[b.state]).map((c) => (
        <li key={c.id} className={'is-' + c.state + (won(c) ? ' is-won' : '')}><i aria-hidden="true">{c.state === 'ok' ? '✓' : ''}</i><span><span className="screen-reader-text">{words[c.state]}: </span>{c.label}{c.help ? <small>{c.help}</small> : null}</span></li>
      ))}
    </ul>
  );
}

export async function loadPage(item) {
  // Stessa origine e utente collegato: funziona anche con le bozze.
  const response = await fetch(item.url, { credentials: 'same-origin', cache: 'no-store' });
  if (!response.ok) throw new Error('La pagina ha risposto con errore ' + response.status + '.');
  const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
  return extract(doc, response.url);
}

/** Salva l'esito, così i semafori compaiono anche negli elenchi. */
export function saveScan(item, page, rivals) {
  const seo = seoChecks(item, page, rivals), reading = analyzeReading(page).checks;
  return api(`/${item.id}/scan`, {
    s: light(seo), r: light(reading), todo: [...seo, ...reading].filter((c) => c.state !== 'ok').length,
    internal: page.internal, links: page.everywhere,
  });
}
function seoChecks(item, page, rivals) {
  const title = item.title || item.autoTitle;
  return [...analyzeFields({ item, title, desc: item.desc || item.autoDesc, width: titleWidth(title), rivals }), ...(page ? analyzePage({ item, page }) : [])];
}
export function rivalsOf(item, all) {
  const own = stems(item.keyword || '').sort().join(' ');
  return own ? all.filter((o) => o.id !== item.id && (o.lang || '') === (item.lang || '') && !o.noindex && stems(o.keyword || '').sort().join(' ') === own) : [];
}

function Analysis({ item, all, rivals, saved, onLight }) {
  const [page, setPage] = useState(null);
  const [state, setState] = useState('');
  const fresh = item.status === 'auto-draft';
  const latest = useRef();
  latest.current = { item, rivals, saved };
  const run = () => {
    setState('loading');
    return loadPage(latest.current.item).then((p) => {
      setPage(p);
      setState('');
      const now = latest.current;
      // Il semaforo salvato deve parlare della pagina salvata, non di quella che stai scrivendo.
      if (now.item.canEdit && same(now.item, now.saved)) saveScan(now.item, p, now.rivals).then((l) => onLight && onLight(l), (e) => setState('Pagina letta, ma il semaforo non è stato salvato: ' + e.message));
    }, (e) => setState(e.message || 'Impossibile leggere la pagina.'));
  };
  useEffect(() => { if (!fresh) run(); }, [saved]);
  const seo = seoChecks(item, page, rivals), reading = page ? analyzeReading(page) : null, links = page ? suggestLinks(item, page, all) : [];
  const left = [...seo, ...(reading ? reading.checks : [])].filter((c) => c.state !== 'ok').length;
  return (
    <div className="ad-seo-block">
      <div className="ad-lights" role="status">
        <Light state={page ? light(seo) : ''} label="SEO" /><Light state={reading ? light(reading.checks) : ''} label="Leggibilità" />
        <strong>{!page ? (state === 'loading' ? 'Sto leggendo la pagina…' : '') : left ? `${left} ${left === 1 ? 'cosa' : 'cose'} da sistemare` : 'Tutto a posto, SupermegaYeah!'}</strong>
      </div>
      <h3>Cosa fare per la SEO</h3>
      <Checks list={seo} />
      {reading ? <><h3>Cosa fare per la leggibilità</h3><Checks list={reading.checks} /></> : null}
      {links.length ? <><h3>Link interni consigliati</h3><ul className="ad-links">{links.map((l) => <li key={l.item.id}>Il testo parla di “{l.phrase}”: collega <a href={l.item.url} target="_blank" rel="noreferrer">{l.item.name}</a></li>)}</ul></> : null}
      {!fresh && !same(item, saved) ? <p>Hai modifiche non salvate: i semafori negli elenchi si aggiornano quando salvi.</p> : null}
      {fresh ? <p>Salva la bozza per controllare anche testo, immagini e link.</p> : <>
        <button type="button" className="ad-btn" onClick={run} disabled={state === 'loading'}>{state === 'loading' ? 'Sto leggendo…' : 'Ricontrolla la pagina'}</button>
        <p>Titolo, descrizione e frase chiave si aggiornano mentre scrivi. Per testo, immagini e link salva la pagina e ricontrolla.</p>
      </>}
      {state && state !== 'loading' ? <p role="alert" className="ad-error">{state}</p> : null}
    </div>
  );
}

function Editor({ item, set, all, idPrefix, name, saved, onLight, found }) {
  const title = item.title || item.autoTitle;
  const rivals = useMemo(() => rivalsOf(item, all), [item.keyword, all]);
  // Funzione e non componente: altrimenti il campo perde il cursore a ogni lettera.
  const field = (key, label, { help, after, area, type, placeholder } = {}) => {
    const id = idPrefix + key, props = {
      id, value: item[key] || '', placeholder, name: name && (item[key] || '') !== (saved[key] || '') ? `ad_seo[${key}]` : undefined,
      'aria-describedby': help ? id + '-help' : undefined, onChange: (e) => set({ [key]: e.target.value }),
    };
    return (
      <div className="ad-seo-field" key={key}>
        <label htmlFor={id}>{label}</label>
        {area ? <textarea rows="3" {...props} /> : <input type={type || 'text'} {...props} />}
        {after}
        {help ? <p id={id + '-help'}>{help}</p> : null}
      </div>
    );
  };
  const pickImage = () => {
    const frame = wp.media({ multiple: false, library: { type: 'image' } });
    frame.on('select', () => set({ og_image: frame.state().get('selection').first().toJSON().url }));
    frame.open();
  };
  return (
    <div className="ad-seo-editor">
      <Snippet title={title} desc={item.desc || item.autoDesc} url={item.url} />
      {field('keyword', 'Frase chiave principale', {
        after: rivals.length ? <p className="ad-warn" role="status">La usa già: {rivals.map((r, i) => <span key={r.id}>{i ? ', ' : ''}<a href={r.edit} target="_blank" rel="noreferrer">{r.name}</a></span>)}. Le due pagine si fanno concorrenza tra loro.</p> : null,
      })}
      {field('related', 'Frasi correlate e sinonimi', { area: true, help: 'Una per riga.' })}
      {field('title', 'Titolo', { placeholder: item.autoTitle, after: <Meter value={titleWidth(title)} max={TITLE_MAX} unit="px" /> })}
      {field('desc', 'Descrizione', { area: true, placeholder: item.autoDesc, after: <Meter value={(item.desc || '').length} max={DESC_MAX} unit="caratteri" /> })}
      <details>
        <summary>Condivisione e opzioni avanzate</summary>
        {field('og_title', 'Titolo per i social', { placeholder: title })}
        {field('og_desc', 'Descrizione per i social', { area: true, placeholder: item.desc })}
        {field('og_image', 'Immagine per i social', { type: 'url', help: 'Vuoto = immagine in evidenza.', after: <button type="button" className="ad-btn" onClick={pickImage}>Scegli immagine</button> })}
        {field('canonical', 'Indirizzo canonico', { type: 'url', placeholder: item.url, help: 'Solo se questa pagina è la copia di un\'altra.' })}
        <div className="ad-seo-check">
          {name && !!item.noindex !== !!saved.noindex ? <input type="hidden" name="ad_seo[noindex]" value={item.noindex ? '1' : ''} /> : null}
          <input type="checkbox" role="switch" className="ad-switch" id={idPrefix + 'noindex'} checked={!!item.noindex} onChange={(e) => set({ noindex: e.target.checked ? '1' : '' })} />
          <label htmlFor={idPrefix + 'noindex'}>Nascondi ai motori di ricerca</label>
        </div>
      </details>
      <details open={!!readSchema(item.schema).type || undefined}>
        <summary>Dati strutturali della pagina</summary>
        <Schema value={item.schema || ''} set={(schema) => set({ schema })} idPrefix={idPrefix} name={name && (item.schema || '') !== (saved.schema || '') ? 'ad_seo[schema]' : undefined} pageName={item.name} />
      </details>
      {found ? <Queries rows={found[3]} /> : null}
      <Analysis item={item} all={all} rivals={rivals} saved={saved} onLight={onLight} />
    </div>
  );
}

function Box({ initial }) {
  const [item, setItem] = useState(initial);
  const [saved, setSaved] = useState(initial);
  const [all, setAll] = useState([]);
  const latest = useRef();
  latest.current = item;
  useEffect(() => { api('').then(setAll, () => {}); }, []);
  // Nell'editor di WordPress la pagina si salva senza ricaricare: a salvataggio finito si riprende
  // il contenuto salvato, e da lì riparte l'analisi.
  useEffect(() => {
    const data = window.wp.data, post = data && data.select('core/edit-post');
    if (!post || !post.isSavingMetaBoxes || !document.body.classList.contains('block-editor-page')) return undefined;
    let busy = false, sent = null;
    return data.subscribe(() => {
      const editor = data.select('core/editor'), saving = (post.isSavingMetaBoxes() || editor.isSavingPost()) && !editor.isAutosavingPost();
      if (saving && !busy) sent = latest.current;
      if (busy && !saving) {
        const before = sent;
        api('/' + initial.id).then((fresh) => {
          // Quello che hai scritto mentre salvava resta.
          setItem((now) => ({ ...fresh, ...changes(now, before) }));
          setSaved(fresh);
        }, () => {});
      }
      busy = saving;
    });
  }, []);
  return <Editor item={item} all={all} idPrefix="ad-seo-field-" name saved={saved} set={(v) => setItem((i) => ({ ...i, ...v }))} />;
}

const FIELDS = ['title', 'desc', 'keyword', 'related', 'canonical', 'noindex', 'og_title', 'og_desc', 'og_image', 'schema'];
const pick = (item) => Object.fromEntries(FIELDS.map((f) => [f, item[f] || '']));
/** Solo i campi cambiati: così non si sovrascrive quello che altri hanno salvato nel frattempo. */
const changes = (item, saved) => Object.fromEntries(Object.entries(pick(item)).filter(([f, v]) => v !== (saved[f] || '')));
const same = (a, b) => !!a && !!b && FIELDS.every((f) => (a[f] || '') === (b[f] || ''));

function Dialog({ item, set, all, onClose, onSave, saving, saved, onLight, found }) {
  const ref = useRef();
  useEffect(() => { ref.current.showModal(); }, []);
  return (
    <dialog ref={ref} className="ad-dialog" onClose={onClose} aria-label={'SEO di ' + item.name}>
      <header><h2>{item.name}</h2><button type="button" className="ad-btn" onClick={() => ref.current.close()}>Chiudi</button></header>
      <Editor item={item} set={set} all={all} idPrefix="ad-dlg-" saved={saved} onLight={onLight} found={found} />
      <footer><button type="button" className="ad-btn ad-btn-primary" onClick={onSave} disabled={saving}>{saving ? 'Salvo…' : 'Salva'}</button></footer>
    </dialog>
  );
}

/** Il peggiore dei due semafori; vuoto se l'analisi manca o è vecchia. */
const stateOf = (l) => (!l || l.old ? '' : ['bad', 'warn', 'ok'].find((s) => l.s === s || l.r === s) || '');

function App() {
  const [saved, setSaved] = useState(null);
  const [items, setItems] = useState([]);
  const [tab, setTab] = useState('list');
  const [type, setType] = useState('');
  const [filter, setFilter] = useState('');
  const [search, setSearch] = useState('');
  const [open, setOpen] = useState(0);
  const [saving, setSaving] = useState(false);
  const [message, setMessage] = useState(null);
  const [limit, setLimit] = useState(50);
  const [scan, setScan] = useState(null);
  const stop = useRef(false);
  const [redirect, setRedirect] = useState('');
  const [google, setGoogle] = useState(null);

  const load = () => api('').then((list) => { setSaved(list); setItems(list); return list; }, (e) => setMessage({ error: true, text: 'Impossibile leggere i contenuti: ' + e.message }));
  // Le pagine mai lette, o cambiate dopo l'ultima lettura, si analizzano da sole.
  useEffect(() => { api('/google').then((d) => setGoogle(byPath(d)), () => {}); load().then((list) => { const todo = (list || []).filter((i) => i.canEdit && i.status === 'publish' && !stateOf(i.light)).slice(0, 60); if (todo.length) analyze(todo, list, true); }); return () => { stop.current = true; }; }, []);

  const set = (id, v) => setItems((list) => list.map((i) => (i.id === id ? { ...i, ...v } : i)));
  const before = useMemo(() => new Map((saved || []).map((i) => [i.id, i])), [saved]);
  const changed = useMemo(() => items.filter((i) => before.has(i.id) && !same(i, before.get(i.id))), [items, before]);
  const groups = useMemo(() => conflicts(items), [items]);

  // Tornando su questa scheda si riprende quello che è cambiato altrove, senza perdere le modifiche in corso.
  useEffect(() => {
    const back = () => {
      if (document.hidden || scan || saving) return;
      api('').then((list) => {
        setSaved(list);
        setItems((now) => { const mine = new Map(now.map((i) => [i.id, i])); return list.map((i) => (mine.has(i.id) && before.has(i.id) ? { ...i, ...changes(mine.get(i.id), before.get(i.id)) } : i)); });
      }, () => {});
    };
    document.addEventListener('visibilitychange', back);
    return () => document.removeEventListener('visibilitychange', back);
  }, [before, scan, saving]);

  useEffect(() => {
    if (!changed.length) return undefined;
    const warn = (e) => e.preventDefault();
    addEventListener('beforeunload', warn);
    return () => removeEventListener('beforeunload', warn);
  }, [changed.length]);

  const save = async (list) => {
    setSaving(true);
    const done = [], failed = [];
    for (const item of list) {
      try { done.push(await api('/' + item.id, changes(item, before.get(item.id)))); } catch { failed.push(item.name); }
    }
    const fresh = new Map(done.map((i) => [i.id, i])), merge = (l) => l.map((i) => fresh.get(i.id) || i);
    setSaved(merge);
    setItems(merge);
    setSaving(false);
    setMessage(failed.length ? { error: true, text: 'Non salvati: ' + failed.join(', ') } : { text: done.length === 1 ? 'Modifica salvata.' : `${done.length} contenuti salvati.` });
    if (done.length > 1) analyze(done.filter((i) => i.canEdit));
    return !failed.length;
  };
  const setLight = (id, l) => { const put = (list) => list.map((i) => (i.id === id ? { ...i, light: l } : i)); setSaved(put); setItems(put); };
  /** Legge le pagine una dopo l'altra, tre alla volta, e salva semafori e link. */
  const analyze = async (list, all = saved, quiet = false) => {
    const queue = [...list], failed = [];
    stop.current = false;
    let done = 0;
    setMessage(null);
    setScan({ done, total: list.length });
    const work = async () => {
      while (queue.length && !stop.current) {
        const item = queue.shift();
        try { setLight(item.id, await saveScan(item, await loadPage(item), rivalsOf(item, all))); } catch { failed.push(item.name); }
        setScan({ done: ++done, total: list.length });
      }
    };
    await Promise.all([work(), work(), work()]);
    setScan(null);
    if (!quiet) setMessage(failed.length ? { error: true, text: 'Pagine che non si aprono: ' + failed.slice(0, 10).join(', ') + (failed.length > 10 ? ` e altre ${failed.length - 10}` : '') + '.' } : { text: stop.current ? 'Analisi fermata.' : 'Analisi finita, Yeah!' });
  };
  const runImport = async () => {
    if (!confirm('Copio titoli, descrizioni e frasi chiave da Yoast, Rank Math e SNN nei campi ancora vuoti. I dati originali restano dove sono. Procedo?')) return;
    try {
      const { count } = await wp.apiFetch({ path: '/ad-addons/v1/seo/import', method: 'POST' });
      await load();
      setMessage({ text: count ? `Dati copiati in ${count} contenuti.` : 'Non c\'era nulla da copiare.' });
    } catch (e) { setMessage({ error: true, text: e.message }); }
  };

  if (!saved) return message ? <p role="alert" className="ad-error">{message.text}</p> : <p>Carico i contenuti…</p>;

  const q = search.trim().toLowerCase();
  const visible = items.filter((i) => (!type || i.type === type) && (!CONFIG.lang || i.lang === CONFIG.lang)
    && (!q || (i.name + ' ' + i.keyword + ' ' + i.title).toLowerCase().includes(q))
    && (!filter || (filter === 'nodesc' && !before.get(i.id).desc) || (filter === 'nokey' && !before.get(i.id).keyword) || (filter === 'notitle' && !before.get(i.id).title) || (filter === 'hidden' && i.noindex) || (['bad', 'warn', 'ok'].includes(filter) && stateOf(i.light) === filter) || (filter === 'old' && !stateOf(i.light))));
  const current = items.find((i) => i.id === open);

  return (
    <div>
      <nav className="ad-tabs" aria-label="Sezioni SEO">
        <button type="button" aria-current={tab === 'list' ? 'page' : undefined} onClick={() => setTab('list')}>Tutti i contenuti</button>
        <button type="button" aria-current={tab === 'conflicts' ? 'page' : undefined} onClick={() => setTab('conflicts')}>Cannibalizzazione{groups.length ? ` (${groups.length})` : ''}</button>
        {[['google', 'Google'], ['rivals', 'Competitor'], ['links', 'Link'], ['images', 'Immagini'], ...(CONFIG.canImport ? [['redirects', 'Redirect e 404']] : [])].map(([k, text]) => <button type="button" key={k} aria-current={tab === k ? 'page' : undefined} onClick={() => { setTab(k); setRedirect(''); setMessage(null); }}>{text}</button>)}
        {CONFIG.settings ? <a href={CONFIG.settings}>Impostazioni</a> : null}
      </nav>
      <div role="status" aria-live="polite">{message ? <p className={message.error ? 'ad-error' : 'ad-okay'}>{message.text}</p> : null}</div>

      {scan ? <div className="ad-progress"><progress max={scan.total} value={scan.done} aria-label="Analisi delle pagine" /><span>{scan.done} di {scan.total} pagine</span><button type="button" className="ad-link" onClick={() => { stop.current = true; }}>Ferma</button></div> : null}

      {tab === 'links' ? <Links items={saved} scanning={!!scan} onScan={analyze} onRedirect={CONFIG.canImport ? (path) => { setRedirect(path); setTab('redirects'); } : null} onOpen={setOpen} />
        : tab === 'google' ? <Google items={saved} data={google} setData={setGoogle} onOpen={setOpen} />
        : tab === 'rivals' ? <Rivals items={saved} google={google} onOpen={setOpen} />
        : tab === 'images' ? <Images />
        : tab === 'redirects' ? <Redirects items={saved} start={redirect} />
        : tab === 'conflicts' ? (
        <section className="ad-card">
          <h2>Pagine che si fanno concorrenza</h2>
          <p>Più pagine con la stessa frase chiave confondono Google, che ne sceglie una al posto tuo. Dai a ognuna una frase diversa, oppure uniscile.</p>
          {groups.length ? groups.map((g) => (
            <div className="ad-group" key={g[0].id}>
              <h3>{g[0].keyword}</h3>
              <ul>{g.map((i) => <li key={i.id}><button type="button" className="ad-link" onClick={() => setOpen(i.id)}>{i.name}</button><small>{CONFIG.types[i.type]}{i.status === 'publish' ? '' : ' · bozza'}</small></li>)}</ul>
            </div>
          )) : <p className="ad-okay">Nessuna frase chiave ripetuta.</p>}
        </section>
      ) : (
        <>
          <div className="ad-filters">
            <label>Cerca<input type="search" value={search} onChange={(e) => setSearch(e.target.value)} /></label>
            <label>Tipo<select value={type} onChange={(e) => setType(e.target.value)}><option value="">Tutti</option>{Object.entries(CONFIG.types).map(([k, v]) => <option key={k} value={k}>{v}</option>)}</select></label>
            <label>Mostra<select value={filter} onChange={(e) => setFilter(e.target.value)}><option value="">Tutto</option><option value="nokey">Senza frase chiave</option><option value="notitle">Senza titolo scritto</option><option value="nodesc">Senza descrizione</option><option value="hidden">Nascosti ai motori</option><option value="bad">Con semaforo rosso</option><option value="warn">Con semaforo arancione</option><option value="ok">Tutti verdi</option><option value="old">Da analizzare</option></select></label>
            <button type="button" className="ad-btn" disabled={!!scan || !!changed.length} onClick={() => analyze(visible.filter((i) => i.canEdit))}>{visible.length === items.length ? 'Analizza tutto' : `Analizza ${visible.length === 1 ? 'questo' : 'questi ' + visible.length}`}</button>
            {CONFIG.canImport ? <button type="button" className="ad-btn" onClick={runImport}>Copia da Yoast, Rank Math o SNN</button> : null}
          </div>
          <div className="ad-card ad-bulk">
            <table>
              <thead><tr><th>Contenuto</th><th>Frase chiave</th><th>Titolo</th><th>Descrizione</th></tr></thead>
              <tbody>{visible.slice(0, limit).map((i) => (
                <tr key={i.id} className={same(i, before.get(i.id)) ? '' : 'is-changed'}>
                  <th scope="row"><button type="button" className="ad-link" onClick={() => setOpen(i.id)}>{i.name || '(senza titolo)'}</button><small>{CONFIG.types[i.type]}{i.status === 'publish' ? '' : ' · bozza'}{i.noindex ? ' · nascosto' : ''}</small><Light state={i.light && !i.light.old ? i.light.s : ''} label="SEO" /><Light state={i.light && !i.light.old ? i.light.r : ''} label="Leggibilità" /></th>
                  <td data-label="Frase chiave"><input type="text" aria-label={'Frase chiave di ' + i.name} value={i.keyword} disabled={!i.canEdit} onChange={(e) => set(i.id, { keyword: e.target.value })} /></td>
                  <td data-label="Titolo"><textarea rows="2" aria-label={'Titolo di ' + i.name} value={i.title} placeholder={i.autoTitle} disabled={!i.canEdit} onChange={(e) => set(i.id, { title: e.target.value.replace(/\n/g, ' ') })} />{i.title ? <Meter value={titleWidth(i.title)} max={TITLE_MAX} unit="px" /> : null}</td>
                  <td data-label="Descrizione"><textarea rows="2" aria-label={'Descrizione di ' + i.name} value={i.desc} disabled={!i.canEdit} onChange={(e) => set(i.id, { desc: e.target.value.replace(/\n/g, ' ') })} />{i.desc ? <Meter value={i.desc.length} max={DESC_MAX} unit="caratteri" /> : null}</td>
                </tr>
              ))}</tbody>
            </table>
            {visible.length ? null : <p className="ad-empty">Nessun contenuto con questi filtri.</p>}
            {visible.length > limit ? <button type="button" className="ad-btn" onClick={() => setLimit(limit + 50)}>Mostra altri ({visible.length - limit})</button> : null}
          </div>
          {changed.length ? <div className="ad-savebar"><button type="button" className="ad-btn ad-btn-primary" disabled={saving} onClick={() => save(changed)}>{saving ? 'Salvo…' : `Salva ${changed.length} ${changed.length === 1 ? 'modifica' : 'modifiche'}`}</button> <button type="button" className="ad-btn" disabled={saving} onClick={() => setItems(saved)}>Annulla</button></div> : null}
        </>
      )}
      {current ? <Dialog key={open} item={current} saved={before.get(open)} found={google && google.pages[pathOf(current.url)]} onLight={(l) => setLight(open, l)} all={items} set={(v) => set(open, v)} saving={saving} onClose={() => setOpen(0)} onSave={() => save([current])} /> : null}
    </div>
  );
}

wp.domReady(() => {
  const app = document.getElementById('ad-seo-app'), box = document.getElementById('ad-seo-box');
  if (app) createRoot(app).render(<App />);
  if (box) createRoot(box).render(<Box initial={JSON.parse(box.dataset.item)} />);
});
