// Scheda "Competitor": le nostre pagine accanto a quelle simili di un altro sito.
import { extract } from './analysis.js';
import { pathOf } from './google.jsx';
import { loadPage } from './index.jsx';
import { match, missing, profile } from './phrases.js';

const { useState, useEffect, useMemo, useRef } = wp.element;
const api = (path, data, method) => wp.apiFetch({ path: '/ad-addons/v1/seo/rivals' + path, ...(data || method ? { method: method || 'POST', data } : {}) });
const wait = (s) => new Promise((done) => { setTimeout(done, s * 1000); });

/** Legge l'HTML del competitor senza eseguirlo; testata e piè di pagina non contano. */
function readRival({ url, html }) {
  const doc = new DOMParser().parseFromString(html, 'text/html');
  const meta = (name) => (doc.querySelector(`meta[name="${name}" i]`) || { content: '' }).content;
  if (/noindex/i.test(meta('robots'))) return null;
  doc.querySelectorAll('body>header,body>footer,footer,.site-header,.site-footer,#header,#footer,aside,form,dialog,[class*="cookie" i],[id*="cookie" i]').forEach((n) => { if (n !== doc.body && !n.querySelector('main')) n.remove(); });
  return { ...extract(doc, url), url, title: doc.title.trim(), desc: meta('description') };
}

export function Rivals({ items, google, onOpen }) {
  const [saved, setSaved] = useState(null);
  const [current, setCurrent] = useState('');
  const [form, setForm] = useState({ domain: '', limit: 50 });
  const [work, setWork] = useState(null);
  const [message, setMessage] = useState(null);
  const [only, setOnly] = useState('');
  const stop = useRef(false);
  const fail = (e) => setMessage({ error: true, text: e.message });
  const show = (list, name) => { setSaved(list); setCurrent(name || Object.keys(list).pop() || ''); };
  useEffect(() => { api('').then(show, fail); return () => { stop.current = true; }; }, []);
  const live = items.filter((i) => i.status === 'publish' && !i.noindex);

  const run = async (domain, limit) => {
    stop.current = false;
    setMessage(null);
    setWork({ text: 'Cerco le pagine del competitor…' });
    try {
      const list = await api('/start', { domain, limit: +limit }), theirs = [], ours = [];
      let skipped = 0, strikes = 0;
      for (let i = 0; i < list.urls.length && !stop.current; i++) {
        setWork({ text: `Leggo ${list.domain}`, done: i, total: list.urls.length });
        const page = await api('/page', { url: list.urls[i] }), read = page.html ? readRival(page) : null;
        if (read) theirs.push(read); else skipped++;
        // Se il sito chiede di rallentare o rifiuta di continuo, ci si ferma.
        strikes = [429, 403, 503].includes(page.skip) ? strikes + 1 : 0;
        if (strikes > 2) break;
        if (i < list.urls.length - 1) await wait(list.delay);
      }
      if (stop.current) { setWork(null); setMessage({ text: 'Confronto fermato: non ho salvato nulla.' }); return; }
      if (!theirs.length) throw new Error('Il sito rifiuta le letture automatiche, quindi non posso confrontarlo.');
      const queue = live.slice(0, 200), total = queue.length;
      let done = 0;
      const next = async () => {
        while (queue.length && !stop.current) {
          const item = queue.shift();
          try { ours.push({ ...(await loadPage(item)), url: item.url, title: item.title || item.autoTitle, desc: item.desc || item.autoDesc }); } catch { /* una pagina che non si apre non entra nel confronto */ }
          setWork({ text: 'Leggo le tue pagine', done: ++done, total });
        }
      };
      await Promise.all([next(), next(), next()]);
      if (stop.current) { setWork(null); return; }
      const result = await api('', { domain: list.domain, total: list.total, pages: profile(theirs), own: profile(ours) });
      show(result, list.domain);
      setForm({ ...form, domain: '' });
      setMessage({ text: `Confronto pronto: ${theirs.length} pagine di ${list.domain}${skipped ? `, ${skipped} saltate` : ''}${strikes > 2 ? '. Mi sono fermato prima perché il sito ha iniziato a rifiutare le letture' : ''}.` });
    } catch (e) { fail(e); }
    setWork(null);
  };

  const rival = saved && saved[current];
  const result = useMemo(() => (rival ? match(rival.own, rival.pages) : null), [rival]);
  const byUrl = useMemo(() => new Map(items.map((i) => [pathOf(i.url), i])), [items]);
  /** Le nostre frasi: prima quelle vere di Google, poi quelle scelte, poi quelle ricavate dal testo. */
  const ourPhrases = (page) => {
    const path = pathOf(page.url), found = google && google.pages[path], item = byUrl.get(path);
    if (found && found[3].length) return { from: 'da Search Console', list: found[3].slice(0, 4).map((q) => `${q[0]} (posizione ${Math.round(q[3])})`) };
    if (item && item.keyword) return { from: 'scelte da te', list: [item.keyword, ...item.related.split(/[\n,]+/)].map((k) => k.trim()).filter(Boolean).slice(0, 4) };
    return { from: 'ricavate dal testo', list: page.phrases };
  };
  if (!saved) return message ? <p role="alert" className="ad-error">{message.text}</p> : <p>Carico i confronti…</p>;
  const rows = result ? result.rows.filter((r) => !only || (only === 'pair') === !!r.rival).sort((a, b) => b.score - a.score) : [];
  const drop = () => confirm(`Cancello il confronto con ${current}?`) && api('/' + current, null, 'DELETE').then(show, fail);
  const out = (p) => <a href={p.url} target="_blank" rel="noreferrer nofollow">{p.title || p.url}</a>;

  return (
    <>
      <section className="ad-card">
        <h2>Confronta con un competitor</h2>
        <p>Leggo le sue pagine pubbliche, una al secondo o più piano se il sito lo chiede, e le metto accanto alle tue. Tieni aperta questa pagina fino alla fine.</p>
        <form className="ad-redirect" onSubmit={(e) => { e.preventDefault(); run(form.domain, form.limit); }}>
          <label>Sito del competitor<input type="text" required placeholder="nomesito.it" autoCapitalize="none" spellCheck="false" value={form.domain} onChange={(e) => setForm({ ...form, domain: e.target.value })} /></label>
          <label>Quante pagine leggere<select value={form.limit} onChange={(e) => setForm({ ...form, limit: e.target.value })}><option value="50">50</option><option value="100">100</option><option value="200">200</option></select></label>
          <div><button type="submit" className="ad-btn ad-btn-primary" disabled={!!work}>Confronta</button></div>
        </form>
        {work ? <div className="ad-progress"><progress max={work.total} value={work.total ? work.done : undefined} aria-label={work.text} /><span>{work.text}{work.total ? `: ${work.done} di ${work.total}` : ''}</span><button type="button" className="ad-link" onClick={() => { stop.current = true; }}>Ferma</button></div> : null}
        <div role="status" aria-live="polite">{message ? <p className={message.error ? 'ad-error' : 'ad-okay'}>{message.text}</p> : null}</div>
      </section>
      {rival ? <>
        <section className="ad-card">
          <div className="ad-line">
            <h2>Tu e {current}</h2>
            <span>{Object.keys(saved).length > 1 ? <select aria-label="Competitor" value={current} onChange={(e) => setCurrent(e.target.value)}>{Object.keys(saved).map((d) => <option key={d}>{d}</option>)}</select> : null} <button type="button" className="ad-btn" disabled={!!work} onClick={() => run(current, Math.max(50, rival.pages.length))}>Rileggi</button> {window.AD_SEO.canImport ? <button type="button" className="ad-link" onClick={drop}>Cancella</button> : null}</span>
          </div>
          <p>Lette {rival.pages.length} pagine{rival.total > rival.pages.length ? ` su ${rival.total}` : ''} il {rival.date}. <strong>Le frasi del competitor sono quelle su cui punta</strong>, ricavate da titoli e testi: la sua posizione su Google non è un dato pubblico. In evidenza quelle che nella tua pagina mancano.</p>
          <div className="ad-filters"><label>Mostra<select value={only} onChange={(e) => setOnly(e.target.value)}><option value="">Tutte le tue pagine</option><option value="pair">Con una pagina simile</option><option value="none">Senza pagina simile</option></select></label></div>
          <table className="ad-table ad-versus">
            <thead><tr><th>La tua pagina</th><th>Le tue frasi</th><th>Pagina simile di {current}</th><th>Su cosa punta</th></tr></thead>
            <tbody>{rows.map(({ page, rival: other }) => {
              const own = ourPhrases(page), item = byUrl.get(pathOf(page.url)), lack = other ? missing(page, other) : [];
              return (
                <tr key={page.url}>
                  <th scope="row">{item ? <button type="button" className="ad-link" onClick={() => onOpen(item.id)}>{item.name}</button> : page.title}</th>
                  <td data-label="Le tue frasi">{own.list.length ? <><ul>{own.list.map((f) => <li key={f}>{f}</li>)}</ul><small>{own.from}</small></> : '–'}</td>
                  <td data-label={'Pagina simile di ' + current}>{other ? out(other) : <span className="ad-soft">Nessuna</span>}</td>
                  <td data-label="Su cosa punta">{other ? <ul>{other.phrases.map((f) => <li key={f}>{lack.includes(f) ? <mark>{f}<span className="screen-reader-text"> (ti manca)</span></mark> : f}</li>)}</ul> : null}</td>
                </tr>
              );
            })}</tbody>
          </table>
          {rows.length ? null : <p className="ad-empty">Nessuna pagina con questo filtro.</p>}
        </section>
        <section className="ad-card">
          <h2>Argomenti che ha solo {current}</h2>
          <p>Pagine del competitor che non somigliano a nessuna delle tue. Se l'argomento ti riguarda, può valere una pagina nuova.</p>
          {result.only.length ? <ul className="ad-plain">{result.only.map((p) => <li key={p.url}><strong>{p.phrases.join(', ')}</strong><small>{out(p)}</small></li>)}</ul> : <p className="ad-okay">Copri già tutti i suoi argomenti, Yeah!</p>}
        </section>
      </> : null}
    </>
  );
}
