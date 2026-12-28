// Scheda "Immagini": testi alternativi in massa.
const { useState, useEffect } = wp.element;
const api = (path, data) => wp.apiFetch({ path: '/ad-addons/v1/seo/images' + path, ...(data ? { method: 'POST', data } : {}) });

export function Images() {
  const [view, setView] = useState('missing');
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);
  const [data, setData] = useState(null);
  const [edits, setEdits] = useState({});
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState(null);
  const load = () => api(`?view=${view}&page=${page}&search=${encodeURIComponent(search)}`).then(setData, (e) => setMessage({ error: true, text: e.message }));
  useEffect(() => { const t = setTimeout(load, search ? 300 : 0); return () => clearTimeout(t); }, [view, page, search]);
  const count = Object.keys(edits).length;
  useEffect(() => {
    if (!count) return undefined;
    const warn = (e) => e.preventDefault();
    addEventListener('beforeunload', warn);
    return () => removeEventListener('beforeunload', warn);
  }, [!count]);
  const edit = (i, v) => setEdits((all) => ({ ...all, [i.id]: { id: i.id, alt: i.alt, decorative: i.decorative, ...all[i.id], ...v } }));
  const save = async () => {
    setBusy(true);
    try {
      const { count: n } = await api('', { items: Object.values(edits) });
      setEdits({});
      setMessage({ text: n === 1 ? 'Un\'immagine sistemata, Yeah!' : `${n} immagini sistemate, Yeah!` });
      await load();
    } catch (e) { setMessage({ error: true, text: e.message }); }
    setBusy(false);
  };
  const go = (fn) => { fn(); setPage(1); };
  return (
    <>
      <p className="ad-intro">Descrivi cosa si vede, come al telefono a chi non può guardarla. Lo leggono Google e chi usa un lettore di schermo. Vale anche per le pagine già scritte.</p>
      <div className="ad-filters">
        <label>Cerca<input type="search" value={search} onChange={(e) => go(() => setSearch(e.target.value))} /></label>
        <label>Mostra<select value={view} onChange={(e) => go(() => setView(e.target.value))}><option value="missing">Senza testo alternativo</option><option value="all">Tutte</option></select></label>
      </div>
      <div role="status" aria-live="polite">{message ? <p className={message.error ? 'ad-error' : 'ad-okay'}>{message.text}</p> : null}</div>
      {!data ? <p>Carico le immagini…</p> : (
        <div className="ad-card">
          {data.total ? <p>{data.total} {data.total === 1 ? 'immagine' : 'immagini'}</p> : null}
          <ul className="ad-images">
            {data.items.map((i) => {
              const v = edits[i.id] || i;
              return (
                <li key={i.id}>
                  <a href={i.full} target="_blank" rel="noreferrer" aria-label={'Apri ' + i.file}><img src={i.thumb} alt="" loading="lazy" /></a>
                  <div>
                    <label htmlFor={'ad-alt-' + i.id}>Testo alternativo</label>
                    <textarea id={'ad-alt-' + i.id} rows="2" value={v.alt} disabled={!i.canEdit || v.decorative} onChange={(e) => edit(i, { alt: e.target.value.replace(/\n/g, ' ') })} />
                    <label className="ad-small-check"><input type="checkbox" checked={v.decorative} disabled={!i.canEdit} onChange={(e) => edit(i, { decorative: e.target.checked, ...(e.target.checked ? { alt: '' } : {}) })} /> È solo decorativa</label>
                    <small>{i.file}{i.page ? ` · caricata in "${i.page}"` : ''}</small>
                  </div>
                </li>
              );
            })}
          </ul>
          {data.items.length ? null : <p className="ad-okay">{view === 'missing' && !search ? 'Tutte le immagini hanno la loro descrizione, Yeah!' : 'Nessuna immagine trovata.'}</p>}
          {data.pages > 1 ? <p className="ad-line"><button type="button" className="ad-btn" disabled={page < 2 || !!count} onClick={() => setPage(page - 1)}>Precedenti</button><span>Pagina {page} di {data.pages}{count ? ': salva prima di cambiarla' : ''}</span><button type="button" className="ad-btn" disabled={page >= data.pages || !!count} onClick={() => setPage(page + 1)}>Successive</button></p> : null}
        </div>
      )}
      {count ? <div className="ad-savebar"><button type="button" className="ad-btn ad-btn-primary" disabled={busy} onClick={save}>{busy ? 'Salvo…' : `Salva ${count} ${count === 1 ? 'immagine' : 'immagini'}`}</button> <button type="button" className="ad-btn" disabled={busy} onClick={() => setEdits({})}>Annulla</button></div> : null}
    </>
  );
}
