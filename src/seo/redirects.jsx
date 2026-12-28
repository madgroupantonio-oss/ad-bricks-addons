// Scheda "Redirect e 404".
const { useState, useEffect, useRef } = wp.element;
const api = (path, data, method) => wp.apiFetch({ path: '/ad-addons/v1/seo/' + path, ...(data || method ? { method: method || 'POST', data } : {}) });
const CODES = { 301: 'Per sempre (301)', 302: 'Per ora (302)', 410: 'Pagina tolta, senza nuova pagina (410)' };
const empty = { id: 0, source: '', target: '', code: 301 };

export function Redirects({ items, start }) {
  const [data, setData] = useState(null);
  const [form, setForm] = useState({ ...empty, source: start || '' });
  const [message, setMessage] = useState(null);
  const [search, setSearch] = useState('');
  const first = useRef(), second = useRef();
  const fail = (e) => setMessage({ error: true, text: e.message });
  useEffect(() => { api('redirects').then(setData, fail); }, []);
  useEffect(() => { if (data && start) second.current.focus(); }, [!data]);
  const save = (e) => {
    e.preventDefault();
    api('redirects' + (form.id ? '/' + form.id : ''), { source: form.source, target: form.target, code: form.code }).then((d) => { setData(d); setForm(empty); setMessage({ text: 'Redirect salvato: il vecchio indirizzo ora porta al posto giusto, Yeah!' }); }, fail);
  };
  const edit = (r) => { setForm({ id: r.id, source: r.source, target: r.target, code: r.code }); setMessage(null); first.current.scrollIntoView({ block: 'center' }); (r.id ? first : second).current.focus(); };
  const remove = (list, r, text) => api(`${list}/${r.id}`, null, 'DELETE').then((d) => { setData(d); setMessage({ text }); }, fail);
  if (!data) return message ? <p role="alert" className="ad-error">{message.text}</p> : <p>Carico i redirect…</p>;
  const q = search.trim().toLowerCase();
  const rows = data.redirects.filter((r) => !q || (r.source + ' ' + r.target).toLowerCase().includes(q));
  const pages = items.filter((i) => i.status === 'publish');
  return (
    <>
      <div role="status" aria-live="polite">{message ? <p className={message.error ? 'ad-error' : 'ad-okay'}>{message.text}</p> : null}</div>
      <section className="ad-card">
        <h2>{form.id ? 'Modifica il redirect' : 'Nuovo redirect'}</h2>
        <p>Quando cambi l'indirizzo di una pagina pubblicata il redirect si crea da solo. Qui aggiungi gli altri. Con un asterisco alla fine, come /blog/*, sposti un'intera sezione.</p>
        <form className="ad-redirect" onSubmit={save}>
          <label>Vecchio indirizzo<input ref={first} type="text" required value={form.source} placeholder="/vecchia-pagina/" onChange={(e) => setForm({ ...form, source: e.target.value })} /></label>
          {+form.code === 410 ? null : <label>Nuovo indirizzo<input ref={second} type="text" required list="ad-pages" value={form.target} placeholder="Cerca una pagina o incolla un indirizzo" onChange={(e) => setForm({ ...form, target: e.target.value })} /></label>}
          <datalist id="ad-pages">{pages.map((i) => <option key={i.id} value={i.url.replace(window.AD_SEO.home, '/')}>{i.name}</option>)}</datalist>
          <label>Tipo<select value={form.code} onChange={(e) => setForm({ ...form, code: +e.target.value })}>{Object.entries(CODES).map(([k, text]) => <option key={k} value={k}>{text}</option>)}</select></label>
          <div><button type="submit" className="ad-btn ad-btn-primary">Salva redirect</button>{form.id || form.source ? <button type="button" className="ad-btn" onClick={() => setForm(empty)}>Annulla</button> : null}</div>
        </form>
      </section>
      <section className="ad-card">
        <h2>Pagine non trovate</h2>
        <p>Indirizzi che i visitatori hanno cercato e che non esistono. Se c'è una pagina adatta, mandaceli.</p>
        {data.missing.map((m) => (
          <div className="ad-line ad-item" key={m.id}>
            <div><strong>{m.path}</strong><small>{m.hits} {m.hits === 1 ? 'volta' : 'volte'}, ultima il {m.last_at}{m.referrer ? ` · da ${m.referrer}` : ''}</small></div>
            <span><button type="button" className="ad-link" onClick={() => edit({ ...empty, source: m.path })}>Crea redirect</button><button type="button" className="ad-link" onClick={() => remove('missing', m, 'Tolta dall\'elenco.')}>Ignora</button></span>
          </div>
        ))}
        {data.missing.length ? null : <p className="ad-okay">Nessuna pagina non trovata, Yeah!</p>}
      </section>
      <section className="ad-card">
        <div className="ad-line"><h2>Redirect attivi</h2>{data.redirects.length > 8 ? <input type="search" aria-label="Cerca nei redirect" placeholder="Cerca" value={search} onChange={(e) => setSearch(e.target.value)} /> : null}</div>
        {rows.map((r) => (
          <div className="ad-line ad-item" key={r.id}>
            <div><strong>{r.source}</strong><span>{r.code === 410 ? 'Pagina tolta' : <>porta a {r.target}</>}</span><small>{r.auto ? 'Automatico' : 'Scritto a mano'}{r.code === 302 ? ', per ora' : ''} · {r.hits ? `usato ${r.hits} ${r.hits === 1 ? 'volta' : 'volte'}, ultima il ${r.last_at}` : 'mai usato'}</small></div>
            <span><button type="button" className="ad-link" onClick={() => edit(r)}>Modifica</button><button type="button" className="ad-link" onClick={() => confirm(`Tolgo il redirect da ${r.source}? Chi apre quell'indirizzo vedrà una pagina non trovata.`) && remove('redirects', r, 'Redirect tolto.')}>Elimina</button></span>
          </div>
        ))}
        {rows.length ? null : <p className="ad-empty">{q ? 'Nessun redirect con questo testo.' : 'Non ci sono ancora redirect.'}</p>}
      </section>
    </>
  );
}
