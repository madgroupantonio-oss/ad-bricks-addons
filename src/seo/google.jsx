// Scheda "Google": dati di Search Console.
const { useState, useEffect } = wp.element;
const api = (path, data, method) => wp.apiFetch({ path: '/ad-addons/v1/seo/google' + path, ...(data || method ? { method: method || 'POST', data } : {}) });
const num = (n) => n.toLocaleString('it-IT');
const place = (n) => n.toLocaleString('it-IT', { maximumFractionDigits: 1 });

/** Chiave per riconoscere la stessa pagina, scritta da WordPress o da Google. */
export function pathOf(url) {
  try { return decodeURIComponent(new URL(url).pathname).replace(/\/+$/, '').toLowerCase() || '/'; } catch { return ''; }
}
/** Le pagine di Google arrivano per indirizzo intero: si raccolgono per percorso. */
export function byPath(state) {
  const pages = {};
  Object.entries(state.pages).forEach(([url, p]) => {
    const key = url.startsWith('/') ? url : pathOf(url);
    // A parità di pagina vale la versione con più visualizzazioni (con parametri, con o senza barra).
    if (!pages[key] || p[1] > pages[key][1]) pages[key] = p;
  });
  return { ...state, pages };
}

export function Queries({ rows }) {
  return (
    <div className="ad-seo-block">
      <h3>Ricerche che portano qui da Google</h3>
      {rows.length ? <table className="ad-table"><thead><tr><th>Ricerca</th><th>Clic</th><th>Visualizzazioni</th><th>Posizione media</th></tr></thead>
        <tbody>{rows.slice(0, 10).map((q) => <tr key={q[0]}><th scope="row">{q[0]}</th><td>{num(q[1])}</td><td>{num(q[2])}</td><td>{place(q[3])}</td></tr>)}</tbody></table> : <p>Google non mostra le singole ricerche quando sono poche.</p>}
    </div>
  );
}

function Connect({ onDone }) {
  const [key, setKey] = useState('');
  const [state, setState] = useState('');
  const mail = (() => { try { return JSON.parse(key).client_email || ''; } catch { return ''; } })();
  const read = (e) => { const f = e.target.files[0]; if (f) f.text().then(setKey); };
  const send = () => { setState('wait'); api('', { key }).then(onDone, (e) => setState(e.message)); };
  const link = (href, text) => <a href={href} target="_blank" rel="noreferrer">{text}</a>;
  return (
    <section className="ad-card">
      <h2>Collega Search Console</h2>
      <p>Vedrai per quali ricerche compaiono le tue pagine, con clic e posizione. È gratis e si fa una volta per sito; la stessa chiave va bene per tutti i tuoi siti.</p>
      <ol className="ad-steps">
        <li>In Google Cloud crea un progetto e {link('https://console.cloud.google.com/apis/library/searchconsole.googleapis.com', 'attiva l\'API Search Console')}.</li>
        <li>Nello stesso progetto {link('https://console.cloud.google.com/iam-admin/serviceaccounts', 'crea un account di servizio')}, senza ruoli. Aprilo, vai su Chiavi e crea una chiave JSON: si scarica un file.</li>
        <li>Scegli qui il file. La chiave resta in questo sito e non entra nelle esportazioni.<br /><input type="file" accept=".json,application/json" aria-label="File della chiave JSON" onChange={read} /></li>
        <li>In {link('https://search.google.com/search-console/users', 'Search Console, Utenti e autorizzazioni')}, aggiungi {mail ? <code>{mail}</code> : 'l\'email dell\'account di servizio'} con autorizzazione limitata.</li>
      </ol>
      <button type="button" className="ad-btn ad-btn-primary" disabled={!mail || state === 'wait'} onClick={send}>{state === 'wait' ? 'Provo il collegamento…' : 'Collega'}</button>
      {state && state !== 'wait' ? <p role="alert" className="ad-error">{state}</p> : null}
    </section>
  );
}

export function Google({ items, data, setData, onOpen }) {
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [limit, setLimit] = useState(30);
  const refresh = () => { setBusy(true); setError(''); api('/refresh', {}).then((d) => { setData(byPath(d)); setBusy(false); }, (e) => { setError(e.message); setBusy(false); }); };
  useEffect(() => { if (data && data.connected && data.old) refresh(); }, [!data]);
  if (!data) return <p>Carico i dati…</p>;
  if (!data.connected) return window.AD_SEO.canImport ? <Connect onDone={(d) => setData(byPath(d))} /> : <section className="ad-card"><p>Search Console non è collegata: può farlo un amministratore.</p></section>;

  const known = new Map(items.filter((i) => i.status === 'publish').map((i) => [pathOf(i.url), i]));
  const pages = Object.entries(data.pages).sort((a, b) => b[1][0] - a[1][0] || b[1][1] - a[1][1]);
  const near = pages.flatMap(([path, p]) => p[3].filter((q) => q[3] > 10 && q[3] <= 20 && q[2] >= 10).map((q) => [path, ...q])).sort((a, b) => b[3] - a[3]).slice(0, 20);
  const name = (path) => { const i = known.get(path); return i ? <button type="button" className="ad-link" onClick={() => onOpen(i.id)}>{i.name}</button> : path; };
  const off = () => confirm('Scollego Search Console e cancello la chiave da questo sito?') && api('', null, 'DELETE').then(setData, (e) => setError(e.message));
  return (
    <>
      {error ? <p role="alert" className="ad-error">{error}</p> : null}
      <section className="ad-card">
        <div className="ad-line"><h2>Dal {data.from} al {data.to}</h2><span><button type="button" className="ad-btn" disabled={busy} onClick={refresh}>{busy ? 'Aggiorno…' : 'Aggiorna'}</button>{window.AD_SEO.canImport ? <> <button type="button" className="ad-link" onClick={off}>Scollega</button></> : null}</span></div>
        <p>Dati di Search Console per {data.property.replace('sc-domain:', '')}. Le pagine hanno avuto {num(pages.reduce((s, [, p]) => s + p[0], 0))} clic e {num(pages.reduce((s, [, p]) => s + p[1], 0))} visualizzazioni.</p>
      </section>
      <section className="ad-card">
        <h2>Vicine alla prima pagina</h2>
        <p>Ricerche in cui sei tra la posizione 11 e la 20. Migliorare queste pagine è il modo più rapido per avere più clic.</p>
        {near.length ? <table className="ad-table"><thead><tr><th>Ricerca</th><th>Pagina</th><th>Visualizzazioni</th><th>Posizione media</th></tr></thead>
          <tbody>{near.map(([path, q, , views, pos]) => <tr key={path + q}><th scope="row">{q}</th><td data-label="Pagina">{name(path)}</td><td data-label="Visualizzazioni">{num(views)}</td><td data-label="Posizione media">{place(pos)}</td></tr>)}</tbody></table> : <p className="ad-empty">Per ora nessuna.</p>}
      </section>
      <section className="ad-card">
        <h2>Pagine</h2>
        {pages.length ? <table className="ad-table"><thead><tr><th>Pagina</th><th>Ricerche principali</th><th>Clic</th><th>Visualizzazioni</th><th>Posizione media</th></tr></thead>
          <tbody>{pages.slice(0, limit).map(([path, p]) => <tr key={path}><th scope="row">{name(path)}</th><td data-label="Ricerche">{p[3].slice(0, 3).map((q) => q[0]).join(', ')}</td><td data-label="Clic">{num(p[0])}</td><td data-label="Visualizzazioni">{num(p[1])}</td><td data-label="Posizione media">{place(p[2])}</td></tr>)}</tbody></table> : <p className="ad-empty">Google non ha ancora mostrato pagine di questo sito.</p>}
        {pages.length > limit ? <button type="button" className="ad-btn" onClick={() => setLimit(limit + 50)}>Mostra altre ({pages.length - limit})</button> : null}
      </section>
    </>
  );
}
