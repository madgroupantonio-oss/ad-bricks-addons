// Pannelli SEO: elenco con modifica in massa, e riquadro nella modifica di un contenuto.
import { analyzeReading, analyzeSeo, conflicts, extract, stems, suggestLinks } from './analysis.js';

const { useState, useEffect, useMemo, useRef, createRoot } = wp.element;
const CONFIG = window.AD_SEO;
const api = (path, data) => wp.apiFetch({ path: '/ad-addons/v1/seo' + path, ...(data ? { method: 'POST', data } : {}) });

const TITLE_MAX = 580; // pixel in un risultato di Google su desktop
const DESC_MAX = 155;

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

function Checks({ list }) {
  const words = { ok: 'Bene', warn: 'Da migliorare', bad: 'Problema' };
  const order = { bad: 0, warn: 1, ok: 2 };
  return (
    <ul className="ad-checks">
      {[...list].sort((a, b) => order[a.state] - order[b.state]).map((c) => (
        <li key={c.label} className={'is-' + c.state}><strong>{words[c.state]}</strong><span>{c.label}{c.help ? <small>{c.help}</small> : null}</span></li>
      ))}
    </ul>
  );
}

async function loadPage(item) {
  // Stessa origine e utente collegato: funziona anche con le bozze.
  const response = await fetch(item.url, { credentials: 'same-origin', cache: 'no-store' });
  if (!response.ok) throw new Error('La pagina ha risposto con errore ' + response.status + '.');
  const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
  return extract(doc, response.url);
}

function Analysis({ item, all }) {
  const [page, setPage] = useState(null);
  const [state, setState] = useState('');
  const run = () => {
    setState('loading');
    loadPage(item).then((p) => { setPage(p); setState(''); }, (e) => setState(e.message || 'Impossibile leggere la pagina.'));
  };
  if (!page) {
    return (
      <div className="ad-seo-block">
        <h3>Analisi della pagina</h3>
        <p>Legge la pagina come la vedono i visitatori, compresi i contenuti di Bricks. Salva prima le modifiche.</p>
        <button type="button" className="ad-btn" onClick={run} disabled={state === 'loading'}>{state === 'loading' ? 'Sto leggendo…' : 'Analizza'}</button>
        {state && state !== 'loading' ? <p role="alert" className="ad-error">{state}</p> : null}
      </div>
    );
  }
  const seo = analyzeSeo({ item, page, title: item.title || item.autoTitle, desc: item.desc }), reading = analyzeReading(page), links = suggestLinks(item, page, all);
  return (
    <div className="ad-seo-block">
      <h3>Frase chiave e struttura</h3>
      <Checks list={seo} />
      <h3>Leggibilità</h3>
      <Checks list={reading.checks} />
      {links.length ? <><h3>Link interni consigliati</h3><ul className="ad-links">{links.map((l) => <li key={l.item.id}>Il testo parla di “{l.phrase}”: collega <a href={l.item.url} target="_blank" rel="noreferrer">{l.item.name}</a></li>)}</ul></> : null}
      <button type="button" className="ad-btn" onClick={run} disabled={state === 'loading'}>{state === 'loading' ? 'Sto leggendo…' : 'Ripeti l\'analisi'}</button>
    </div>
  );
}

function Editor({ item, set, all, idPrefix, name }) {
  const title = item.title || item.autoTitle;
  const rivals = useMemo(() => {
    const own = stems(item.keyword || '').sort().join(' ');
    return own ? all.filter((o) => o.id !== item.id && !o.noindex && stems(o.keyword || '').sort().join(' ') === own) : [];
  }, [item.keyword, all]);
  // Funzione e non componente: altrimenti il campo perde il cursore a ogni lettera.
  const field = (key, label, { help, after, area, type, placeholder } = {}) => {
    const id = idPrefix + key, props = {
      id, value: item[key] || '', placeholder, name: name ? `ad_seo[${key}]` : undefined,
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
      <Snippet title={title} desc={item.desc} url={item.url} />
      {field('keyword', 'Frase chiave principale', {
        after: rivals.length ? <p className="ad-warn" role="status">La usa già: {rivals.map((r, i) => <span key={r.id}>{i ? ', ' : ''}<a href={r.edit} target="_blank" rel="noreferrer">{r.name}</a></span>)}. Le due pagine si fanno concorrenza tra loro.</p> : null,
      })}
      {field('related', 'Frasi correlate e sinonimi', { area: true, help: 'Una per riga.' })}
      {field('title', 'Titolo', { placeholder: item.autoTitle, after: <Meter value={titleWidth(title)} max={TITLE_MAX} unit="px" /> })}
      {field('desc', 'Descrizione', { area: true, after: <Meter value={(item.desc || '').length} max={DESC_MAX} unit="caratteri" /> })}
      <details>
        <summary>Condivisione e opzioni avanzate</summary>
        {field('og_title', 'Titolo per i social', { placeholder: title })}
        {field('og_desc', 'Descrizione per i social', { area: true, placeholder: item.desc })}
        {field('og_image', 'Immagine per i social', { type: 'url', help: 'Vuoto = immagine in evidenza.', after: <button type="button" className="ad-btn" onClick={pickImage}>Scegli immagine</button> })}
        {field('canonical', 'Indirizzo canonico', { type: 'url', placeholder: item.url, help: 'Solo se questa pagina è la copia di un\'altra.' })}
        <div className="ad-seo-check">
          {name ? <input type="hidden" name="ad_seo[noindex]" value={item.noindex ? '1' : ''} /> : null}
          <input type="checkbox" role="switch" className="ad-switch" id={idPrefix + 'noindex'} checked={!!item.noindex} onChange={(e) => set({ noindex: e.target.checked ? '1' : '' })} />
          <label htmlFor={idPrefix + 'noindex'}>Nascondi ai motori di ricerca</label>
        </div>
      </details>
      <Analysis item={item} all={all} />
    </div>
  );
}

function Box({ initial }) {
  const [item, setItem] = useState(initial);
  const [all, setAll] = useState([]);
  useEffect(() => { api('').then(setAll, () => {}); }, []);
  return <Editor item={item} all={all} idPrefix="ad-seo-field-" name set={(v) => setItem((i) => ({ ...i, ...v }))} />;
}

const FIELDS = ['title', 'desc', 'keyword', 'related', 'canonical', 'noindex', 'og_title', 'og_desc', 'og_image'];
const pick = (item) => Object.fromEntries(FIELDS.map((f) => [f, item[f] || '']));
const same = (a, b) => FIELDS.every((f) => (a[f] || '') === (b[f] || ''));

function Dialog({ item, set, all, onClose, onSave, saving }) {
  const ref = useRef();
  useEffect(() => { ref.current.showModal(); }, []);
  return (
    <dialog ref={ref} className="ad-dialog" onClose={onClose} aria-label={'SEO di ' + item.name}>
      <header><h2>{item.name}</h2><button type="button" className="ad-btn" onClick={() => ref.current.close()}>Chiudi</button></header>
      <Editor item={item} set={set} all={all} idPrefix="ad-dlg-" />
      <footer><button type="button" className="ad-btn ad-btn-primary" onClick={onSave} disabled={saving}>{saving ? 'Salvo…' : 'Salva'}</button></footer>
    </dialog>
  );
}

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

  const load = () => api('').then((list) => { setSaved(list); setItems(list); }, (e) => setMessage({ error: true, text: 'Impossibile leggere i contenuti: ' + e.message }));
  useEffect(() => { load(); }, []);

  const set = (id, v) => setItems((list) => list.map((i) => (i.id === id ? { ...i, ...v } : i)));
  const before = useMemo(() => new Map((saved || []).map((i) => [i.id, i])), [saved]);
  const changed = useMemo(() => items.filter((i) => before.has(i.id) && !same(i, before.get(i.id))), [items, before]);
  const groups = useMemo(() => conflicts(items), [items]);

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
      try { done.push(await api('/' + item.id, pick(item))); } catch { failed.push(item.name); }
    }
    const fresh = new Map(done.map((i) => [i.id, i])), merge = (l) => l.map((i) => fresh.get(i.id) || i);
    setSaved(merge);
    setItems(merge);
    setSaving(false);
    setMessage(failed.length ? { error: true, text: 'Non salvati: ' + failed.join(', ') } : { text: done.length === 1 ? 'Modifica salvata.' : `${done.length} contenuti salvati.` });
    return !failed.length;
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
  const visible = items.filter((i) => (!type || i.type === type)
    && (!q || (i.name + ' ' + i.keyword + ' ' + i.title).toLowerCase().includes(q))
    && (!filter || (filter === 'nodesc' && !before.get(i.id).desc) || (filter === 'nokey' && !before.get(i.id).keyword) || (filter === 'notitle' && !before.get(i.id).title) || (filter === 'hidden' && i.noindex)));
  const current = items.find((i) => i.id === open);

  return (
    <div>
      <nav className="ad-tabs" aria-label="Sezioni SEO">
        <button type="button" aria-current={tab === 'list' ? 'page' : undefined} onClick={() => setTab('list')}>Tutti i contenuti</button>
        <button type="button" aria-current={tab === 'conflicts' ? 'page' : undefined} onClick={() => setTab('conflicts')}>Cannibalizzazione{groups.length ? ` (${groups.length})` : ''}</button>
        {CONFIG.settings ? <a href={CONFIG.settings}>Impostazioni</a> : null}
      </nav>
      <div role="status" aria-live="polite">{message ? <p className={message.error ? 'ad-error' : 'ad-okay'}>{message.text}</p> : null}</div>

      {tab === 'conflicts' ? (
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
            <label>Mostra<select value={filter} onChange={(e) => setFilter(e.target.value)}><option value="">Tutto</option><option value="nokey">Senza frase chiave</option><option value="notitle">Senza titolo scritto</option><option value="nodesc">Senza descrizione</option><option value="hidden">Nascosti ai motori</option></select></label>
            {CONFIG.canImport ? <button type="button" className="ad-btn" onClick={runImport}>Copia da Yoast, Rank Math o SNN</button> : null}
          </div>
          <div className="ad-card ad-bulk">
            <table>
              <thead><tr><th>Contenuto</th><th>Frase chiave</th><th>Titolo</th><th>Descrizione</th></tr></thead>
              <tbody>{visible.slice(0, limit).map((i) => (
                <tr key={i.id} className={same(i, before.get(i.id)) ? '' : 'is-changed'}>
                  <th scope="row"><button type="button" className="ad-link" onClick={() => setOpen(i.id)}>{i.name || '(senza titolo)'}</button><small>{CONFIG.types[i.type]}{i.status === 'publish' ? '' : ' · bozza'}{i.noindex ? ' · nascosto' : ''}</small></th>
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
      {current ? <Dialog key={open} item={current} all={items} set={(v) => set(open, v)} saving={saving} onClose={() => setOpen(0)} onSave={async () => { if (await save([current])) setOpen(0); }} /> : null}
    </div>
  );
}

wp.domReady(() => {
  const app = document.getElementById('ad-seo-app'), box = document.getElementById('ad-seo-box');
  if (app) createRoot(app).render(<App />);
  if (box) createRoot(box).render(<Box initial={JSON.parse(box.dataset.item)} />);
});
