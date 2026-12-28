// Pannello Traduzioni: stato di ogni contenuto per lingua, traduzione e revisione. Le lingue sono in langs.jsx.
import { Setup, Languages, Menus, Templates, Strings, call } from './langs.jsx';
const { useState, useEffect, useMemo, useRef, createRoot } = wp.element;
const CONFIG = window.AD_TRANSLATE;
const api = (path, data) => wp.apiFetch({ path: '/ad-addons/v1/translate' + path, ...(data ? { method: 'POST', data } : {}) });
const num = (n) => n.toLocaleString('it-IT');
const STATES = { none: 'Da tradurre', draft: 'Da rivedere', pending: 'Novità da rivedere', old: 'Originale cambiato', done: 'Online', manual: 'Scritta a mano' };
const TODO = ['none', 'old'];

function Review({ item, lang, name, onClose, onSaved }) {
  const ref = useRef();
  const [data, setData] = useState(null);
  const [texts, setTexts] = useState({});
  const [error, setError] = useState('');
  const [saving, setSaving] = useState('');
  const [only, setOnly] = useState(false);
  const start = useRef('{}');
  const path = `/${item.id}/${lang}`;
  useEffect(() => {
    ref.current.showModal();
    api(path).then((d) => {
      const list = Object.fromEntries(d.rows.map((r) => [r.path, r.to]));
      start.current = JSON.stringify(list);
      setData(d);
      setTexts(list);
      setOnly(d.rows.some((r) => r.fresh));
    }, (e) => setError(e.message));
  }, []);
  const dirty = data && JSON.stringify(texts) !== start.current;
  const close = () => (!dirty || confirm('Chiudo senza salvare le tue correzioni?')) && onClose();
  const save = (publish) => {
    setSaving(publish ? 'publish' : 'save');
    setError('');
    api(path, { texts, publish }).then((fresh) => onSaved(fresh, publish || data.status === 'publish' ? `“${item.name}” è online in ${name}, Yeah!` : 'Bozza salvata.'), (e) => { setError(e.message); setSaving(''); });
  };
  const rows = data ? data.rows.filter((r) => !only || r.fresh) : [];
  const online = data && data.status === 'publish';
  return (
    <dialog ref={ref} className="ad-dialog ad-review" onCancel={(e) => { e.preventDefault(); close(); }} aria-label={`Rivedi ${item.name} in ${name}`}>
      <header><h2>{item.name} · {name}</h2><button type="button" className="ad-btn" onClick={close}>Chiudi</button></header>
      <div>
        {!data && !error ? <p>Carico i testi…</p> : null}
        {data ? <p>{online ? 'Questa pagina è già online: cambia solo quando salvi.' : 'La traduzione è in bozza.'} <a href={data.url} target="_blank" rel="noreferrer">{online ? 'Apri la pagina' : 'Anteprima'}</a>{data.rows.some((r) => r.marks) ? '. Lascia i segni come <1> attorno alle stesse parole: rimettono link e grassetti.' : ''}</p> : null}
        {data && data.rows.some((r) => r.fresh) ? <label className="ad-only"><input type="checkbox" checked={only} onChange={(e) => setOnly(e.target.checked)} />Mostra solo i testi cambiati</label> : null}
        {rows.map((r, i) => (
          <div key={r.path}>
            {i && rows[i - 1].group === r.group ? null : <h3>{r.group}</h3>}
            <div className="ad-pair">
              <p id={'from-' + r.path}>{r.from}</p>
              <textarea rows={Math.min(8, Math.ceil(r.from.length / 48) + 1)} lang={lang} aria-labelledby={'from-' + r.path} value={texts[r.path] || ''} onChange={(e) => setTexts({ ...texts, [r.path]: e.target.value })} />
            </div>
          </div>
        ))}
      </div>
      <footer>
        {error ? <p role="alert" className="ad-error">{error}</p> : null}
        {data ? <span>
          <button type="button" className="ad-btn ad-btn-primary" disabled={!!saving} onClick={() => save(true)}>{saving === 'publish' ? 'Pubblico…' : online ? 'Aggiorna la pagina online' : 'Salva e pubblica'}</button>
          {online ? null : <button type="button" className="ad-btn" disabled={!!saving} onClick={() => save(false)}>{saving === 'save' ? 'Salvo…' : 'Salva bozza'}</button>}
        </span> : null}
      </footer>
    </dialog>
  );
}

function Contents({ onService, toLanguages }) {
  const [data, setData] = useState(null);
  const [message, setMessage] = useState(null);
  const [lang, setLang] = useState('');
  const [type, setType] = useState('');
  const [filter, setFilter] = useState('');
  const [search, setSearch] = useState('');
  const [work, setWork] = useState(null);
  const [open, setOpen] = useState(0);
  const [limit, setLimit] = useState(50);
  const stop = useRef(false);
  useEffect(() => { api('').then((d) => { setData(d); setLang(CONFIG.lang in d.langs ? CONFIG.lang : Object.keys(d.langs)[0]); onService(d.service.ready); }, (e) => setMessage({ error: true, text: 'Impossibile leggere i contenuti: ' + e.message })); }, []);
  const put = (item, used) => setData((d) => ({ ...d, used: used === undefined ? d.used : used, items: d.items.map((i) => (i.id === item.id ? item : i)) }));
  const visible = useMemo(() => {
    if (!data) return [];
    const q = search.trim().toLowerCase();
    return data.items.filter((i) => (!type || i.type === type) && (!q || i.name.toLowerCase().includes(q)) && (!filter || (filter === 'review' ? ['draft', 'pending'] : [filter]).includes(i.langs[lang].state)));
  }, [data, type, filter, search, lang]);
  if (!data) return message ? <p role="alert" className="ad-error">{message.text}</p> : <p>Carico i contenuti…</p>;

  const name = data.langs[lang].name;
  const todo = visible.filter((i) => TODO.includes(i.langs[lang].state));
  const chars = todo.reduce((s, i) => s + i.langs[lang].chars, 0);
  const left = data.limit ? Math.max(0, data.limit - data.used) : Infinity;
  const run = async (list) => {
    stop.current = false;
    setMessage(null);
    let done = 0;
    const failed = [];
    let fatal = '';
    for (const item of list) {
      if (stop.current || fatal) break;
      setWork({ done, total: list.length, name: item.name });
      for (let tries = 0; !stop.current;) {
        try {
          const r = await api(`/${item.id}/${lang}/run`, {});
          tries = 0;
          if (r.item) { put(r.item, r.used); done++; break; }
          setData((d) => ({ ...d, used: r.used }));
        } catch (e) {
          // Troppe richieste insieme: si aspetta e si riprova da dove si era arrivati.
          if (e.code === 'ad_translate_slow' && tries < 4) { await new Promise((ok) => { setTimeout(ok, 5000 * 2 ** tries); }); tries++; continue; }
          if (list.length === 1 || /^ad_translate/.test(e.code || '')) fatal = e.message;
          else failed.push(item.name);
          break;
        }
      }
    }
    setWork(null);
    const text = `${done === 1 ? '1 contenuto tradotto' : `${done} contenuti tradotti`} in ${name}`;
    if (fatal) setMessage({ error: true, text: (done ? text + '. ' : '') + fatal });
    else if (failed.length) setMessage({ error: true, text: `${text}. Non riusciti: ${failed.join(', ')}.` });
    else setMessage({ text: stop.current ? `Fermato: ${text}.` : `${text}, Yeah! Ora rileggi e pubblica.` });
  };
  const runAll = () => confirm(`Traduco ${todo.length} ${todo.length === 1 ? 'contenuto' : 'contenuti'} in ${name}: circa ${num(chars)} caratteri. Procedo?`) && run(todo);
  const current = data.items.find((i) => i.id === open);

  return (
    <div>
      {data.service.ready ? null : <p className="ad-warn">Manca la chiave per {data.service.name}. {CONFIG.settings ? <a href={CONFIG.settings}>Aggiungila nelle impostazioni</a> : 'La aggiunge un amministratore'}.</p>}
      {data.lost ? <p className="ad-warn">{data.lost >= 100 ? 'Molti contenuti non hanno' : data.lost === 1 ? '1 contenuto non ha' : `${data.lost} contenuti non hanno`} ancora una lingua, quindi qui non {data.lost === 1 ? 'compare' : 'compaiono'}. {CONFIG.polylang ? <a href={CONFIG.polylang}>Assegnala in Polylang</a> : toLanguages ? <button type="button" className="ad-link" onClick={toLanguages}>Assegnala in Lingue</button> : null}</p> : null}
      <div className="ad-line ad-quota"><p>{data.service.name}: {num(data.used)}{data.limit ? ` di ${num(data.limit)}` : ''} caratteri usati questo mese da questo sito.</p>{CONFIG.settings ? <a href={CONFIG.settings}>Impostazioni e glossario</a> : null}</div>
      <div role="status" aria-live="polite">{message ? <p className={message.error ? 'ad-error' : 'ad-okay'}>{message.text}</p> : null}</div>
      {work ? <div className="ad-progress"><progress max={work.total} value={work.done} aria-label="Traduzione" /><span>{work.done + 1} di {work.total}: {work.name}</span><button type="button" className="ad-link" onClick={() => { stop.current = true; }}>Ferma</button></div> : null}
      <div className="ad-filters">
        <label>Lingua<select value={lang} disabled={!!work} onChange={(e) => { setLang(e.target.value); setMessage(null); }}>{Object.entries(data.langs).map(([k, l]) => <option key={k} value={k}>{l.name}</option>)}</select></label>
        <label>Cerca<input type="search" value={search} onChange={(e) => setSearch(e.target.value)} /></label>
        <label>Tipo<select value={type} onChange={(e) => setType(e.target.value)}><option value="">Tutti</option>{Object.entries(data.types).map(([k, v]) => <option key={k} value={k}>{v}</option>)}</select></label>
        <label>Mostra<select value={filter} onChange={(e) => setFilter(e.target.value)}><option value="">Tutto</option><option value="none">Da tradurre</option><option value="review">Da rivedere</option><option value="old">Originale cambiato</option><option value="done">Online</option><option value="manual">Scritte a mano</option></select></label>
        <button type="button" className="ad-btn ad-btn-primary" disabled={!todo.length || !!work || !data.service.ready} onClick={runAll}>{todo.length ? 'Traduci ' : 'Tutto tradotto'}{todo.length ? (todo.length === 1 ? 'il contenuto che manca' : `i ${todo.length} che mancano`) : ''}</button>
      </div>
      {todo.length && chars > left ? <p className="ad-warn">Servono circa {num(chars)} caratteri e questo mese ne restano {num(left)}: mi fermerò prima della fine, e potrai riprendere il mese prossimo.</p> : null}
      <section className="ad-card">
        {visible.slice(0, limit).map((i) => {
          const l = i.langs[lang], review = ['draft', 'pending', 'done'].includes(l.state);
          return (
            <div className="ad-line ad-item" key={i.id}>
              <div><strong>{i.name || '(senza titolo)'}</strong><small>{data.types[i.type]}{i.status === 'publish' ? '' : ' · originale in bozza'}</small></div>
              <em className={'ad-state is-' + l.state}>{STATES[l.state]}</em>
              <span>
                {TODO.includes(l.state) ? <button type="button" className="ad-link" disabled={!!work || !data.service.ready} onClick={() => run([i])}>{l.state === 'old' ? 'Aggiorna' : 'Traduci'}<small>circa {num(l.chars)} caratteri</small></button> : null}
                {review ? <button type="button" className="ad-link" disabled={!!work} onClick={() => setOpen(i.id)}>{l.state === 'done' ? 'Correggi' : 'Rivedi'}</button> : null}
                {l.url ? <a href={l.url} target="_blank" rel="noreferrer">Apri</a> : null}
              </span>
            </div>
          );
        })}
        {visible.length ? null : <p className="ad-empty">Nessun contenuto con questi filtri.</p>}
        {visible.length > limit ? <button type="button" className="ad-btn" onClick={() => setLimit(limit + 50)}>Mostra altri ({visible.length - limit})</button> : null}
      </section>
      {current ? <Review key={open + lang} item={current} lang={lang} name={name} onClose={() => setOpen(0)} onSaved={(fresh, text) => { put(fresh); setOpen(0); setMessage({ text }); }} /> : null}
    </div>
  );
}

const TABS = { contenuti: 'Contenuti', lingue: 'Lingue', menu: 'Menu', modelli: 'Header e footer', testi: 'Testi del sito' };

function App() {
  const [state, setState] = useState(null);
  const [message, setMessage] = useState(null);
  const [service, setService] = useState(CONFIG.service);
  const [tab, setTab] = useState(() => (location.hash.slice(1) in TABS ? location.hash.slice(1) : 'contenuti'));
  useEffect(() => { if (CONFIG.own) call('').then(setState, (e) => setMessage({ error: true, text: 'Impossibile leggere le lingue: ' + e.message })); }, []);
  if (!CONFIG.own) return <Contents onService={setService} />;
  const go = (key) => { setTab(key); setMessage(null); history.replaceState(null, '', '#' + key); window.scrollTo(0, 0); };
  const note = <div role="status" aria-live="polite">{message ? <p className={message.error ? 'ad-error' : 'ad-okay'}>{message.text}</p> : null}</div>;
  if (!state) return message ? note : <p>Carico le lingue…</p>;
  if (state.langs.length < 2) {
    return <div>{note}{state.langs.length ? <Languages state={state} setState={setState} setMessage={setMessage} /> : <Setup state={state} onDone={(d, text) => { setState(d); setMessage({ text }); setTab('lingue'); }} />}</div>;
  }
  return (
    <div>
      <nav className="ad-tabs" aria-label="Sezioni">{Object.entries(TABS).filter(([k]) => k !== 'modelli' || state.templates).map(([k, name]) => <a key={k} href={'#' + k} aria-current={tab === k ? 'page' : undefined} onClick={(e) => { e.preventDefault(); go(k); }}>{name}</a>)}</nav>
      {note}
      {tab === 'contenuti' ? <Contents onService={setService} toLanguages={() => go('lingue')} /> : null}
      {tab === 'lingue' ? <Languages state={state} setState={setState} setMessage={setMessage} /> : null}
      {tab === 'menu' ? <Menus state={state} setState={setState} setMessage={setMessage} /> : null}
      {tab === 'modelli' && state.templates ? <Templates state={state} /> : null}
      {tab === 'testi' ? <Strings state={state} service={service} setMessage={setMessage} /> : null}
    </div>
  );
}

wp.domReady(() => {
  const root = document.getElementById('ad-translate-app');
  if (root) createRoot(root).render(<App />);
});
