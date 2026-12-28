// Scheda "Link": link rotti e pagine isolate, dai link raccolti durante l'analisi.
import { brokenLinks, orphans } from './analysis.js';

const { useState, useEffect, useMemo, useRef } = wp.element;
const api = (data) => wp.apiFetch({ path: '/ad-addons/v1/seo/links', ...(data ? { method: 'POST', data } : {}) });

const WHY = { 0: 'Non risponde', 401: 'Chiede una password', 403: 'Rifiuta i controlli automatici', 404: 'Pagina non trovata', 405: 'Rifiuta i controlli automatici', 410: 'Pagina tolta', 429: 'Rifiuta i controlli automatici', 500: 'Errore del sito', 503: 'Non disponibile ora', 999: 'Rifiuta i controlli automatici' };

export function Links({ items, scanning, onScan, onRedirect, onOpen }) {
  const [data, setData] = useState(null);
  const [work, setWork] = useState(null);
  const [error, setError] = useState('');
  const stop = useRef(false);
  const load = () => api().then(setData, (e) => setError(e.message));
  useEffect(() => { if (!scanning) load(); return () => { stop.current = true; }; }, [scanning]);
  const live = items.filter((i) => i.status === 'publish' && i.canEdit);
  const missing = live.filter((i) => !i.light || i.light.old);
  // Le bozze contengono link di anteprima: contano solo le pagine che si vedono sul sito.
  const shown = useMemo(() => items.filter((i) => i.status === 'publish'), [items]);
  const broken = useMemo(() => (data ? brokenLinks(shown, data.scans, data.results) : []), [data, items]);
  const alone = useMemo(() => (data ? orphans(items, data.scans) : []), [data, items]);
  if (!data) return error ? <p role="alert" className="ad-error">{error}</p> : <p>Carico i link…</p>;

  const urls = [...new Set(shown.flatMap((i) => (data.scans[i.id] || {}).links || []))];
  const check = async () => {
    stop.current = false;
    setError('');
    const here = urls.filter((u) => u.startsWith(location.origin + '/') && !/\/wp-(admin|login)/.test(u)), away = urls.filter((u) => !u.startsWith(location.origin + '/'));
    const total = here.length + away.length, found = {};
    let done = 0;
    const tick = (n) => { done += n; setWork({ done, total }); };
    tick(0);
    const pool = (list, size, fn) => { const queue = [...list]; return Promise.all(Array.from({ length: size }, async () => { while (queue.length && !stop.current) await fn(queue.shift()); })); };
    try {
      await pool(here, 4, async (url) => {
        try { found[url] = (await fetch(url, { method: 'HEAD', credentials: 'omit', cache: 'no-store' })).status; } catch { found[url] = 0; }
        tick(1);
      });
      const known = Object.entries(found);
      while (known.length) await api({ known: Object.fromEntries(known.splice(0, 150)) });
      const groups = [];
      while (away.length) groups.push(away.splice(0, 3));
      await pool(groups, 2, async (group) => { await api({ urls: group }); tick(group.length); });
    } catch (e) { setError(e.message); }
    setWork(null);
    load();
  };
  const checked = urls.filter((u) => data.results[u] !== undefined).length;

  return (
    <>
      {error ? <p role="alert" className="ad-error">{error}</p> : null}
      {missing.length ? <div className="ad-warn ad-line"><span>{missing.length === live.length ? 'Prima serve l\'analisi delle pagine: raccoglie i link.' : `${missing.length} ${missing.length === 1 ? 'pagina è cambiata o non è stata analizzata' : 'pagine sono cambiate o non sono state analizzate'}: i risultati qui sotto possono essere incompleti.`}</span><button type="button" className="ad-btn" disabled={scanning} onClick={() => onScan(missing)}>Analizza</button></div> : null}
      <section className="ad-card">
        <div className="ad-line"><h2>Link rotti</h2><button type="button" className="ad-btn ad-btn-primary" disabled={!urls.length || !!work} onClick={check}>{work ? `${work.done} di ${work.total}…` : `Controlla ${urls.length} link`}</button></div>
        <p>Prova uno per uno i link delle pagine, menu compresi. Con molti link ci vuole qualche minuto: tieni aperta questa scheda.</p>
        {broken.map((b) => (
          <div className="ad-group" key={b.url}>
            <h3><a href={b.url} target="_blank" rel="noreferrer">{b.url.replace(location.origin, '')}</a></h3>
            <p className={b.unsure ? '' : 'is-bad'}>{WHY[b.code] || 'Errore'}{b.code ? ` (${b.code})` : ''}{b.unsure ? '. Aprilo tu per sapere se funziona.' : ''}</p>
            <ul>{b.pages.slice(0, 5).map((i) => <li key={i.id}>In <a href={i.edit}>{i.name}</a></li>)}{b.pages.length > 5 ? <li>e in altre {b.pages.length - 5} pagine</li> : null}</ul>
            {onRedirect && b.url.startsWith(location.origin) && !b.url.includes('?') && [404, 410].includes(b.code) ? <button type="button" className="ad-link" onClick={() => onRedirect(b.url.replace(location.origin, ''))}>Crea un redirect</button> : null}
          </div>
        ))}
        {checked && !broken.length ? <p className="ad-okay">{checked} link controllati, funzionano tutti. Yeah!</p> : null}
      </section>
      <section className="ad-card">
        <h2>Pagine isolate</h2>
        <p>Pagine che nessun testo del sito collega. Google le trova meno e le considera meno importanti: aggiungi un link da una pagina che parla di un argomento vicino.</p>
        {alone.length ? <ul className="ad-plain">{alone.map(({ item, menu }) => <li key={item.id}><button type="button" className="ad-link" onClick={() => onOpen(item.id)}>{item.name || '(senza titolo)'}</button><small>{menu ? 'Collegata solo da menu, elenchi o piè di pagina' : 'Nessun link da altre pagine'}</small></li>)}</ul>
          : missing.length ? null : <p className="ad-okay">Ogni pagina ha almeno un link da un'altra. Yeah!</p>}
      </section>
    </>
  );
}
