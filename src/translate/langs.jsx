// Schede Lingue, Menu e Testi del sito.
const { useState, useEffect, useRef } = wp.element;
export const call = (path, data) => wp.apiFetch({ path: '/ad-addons/v1/lang' + path, ...(data ? { method: 'POST', data } : {}) });

const Flag = ({ base, code }) => (code ? <img src={base + code + '.svg'} alt="" width="21" height="14" onError={(e) => { e.target.style.visibility = 'hidden'; }} /> : null);

/** Nome in italiano, per trovare "inglese" o "coreano" anche se la lingua si scrive da sé in un altro modo. */
let names;
const known = (l) => {
  try {
    names = names || new Intl.DisplayNames(['it'], { type: 'language' });
    return names.of(l.locale.split('_').slice(0, 2).join('-'));
  } catch (e) { return ''; }
};
const title = (l) => { const it = known(l); return it && !it.toLowerCase().startsWith(l.name.toLowerCase()) ? `${l.name} (${it})` : l.name; };
const fail = (setMessage) => (e) => setMessage({ error: true, text: e.message });
const missing = (list) => (list && list.length ? ` Non ho potuto scaricare i file di WordPress per ${list.join(', ')}: date e scritte del tema restano in inglese finché non li aggiungi.` : '');

/** Prima volta: lingua principale e altre lingue, in un passo solo. */
export function Setup({ state, onDone }) {
  const start = state.catalog.some((l) => l.locale === state.locale) ? state.locale : 'it_IT';
  const [main, setMain] = useState(start);
  const [others, setOthers] = useState([]);
  const [search, setSearch] = useState('');
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState(null);
  const q = search.trim().toLowerCase();
  const shown = state.catalog.filter((l) => l.locale !== main && (others.includes(l.locale) || (q ? (title(l) + ' ' + l.locale).toLowerCase().includes(q) : true)));
  const save = () => {
    setBusy(true);
    setMessage(null);
    call('/setup', { main, others: others.filter((o) => o !== main) }).then((d) => call('').then((fresh) => onDone(fresh, `Lingue pronte, Yeah! Ora traduci e pubblica la home: senza, una lingua non compare nel selettore.${missing(d.missing)}`)), (e) => { setBusy(false); fail(setMessage)(e); });
  };
  return (
    <section className="ad-card">
      <h2>Scegli le lingue del sito</h2>
      <p>Le pagine che hai già prendono la lingua principale e i loro indirizzi non cambiano. Le altre lingue stanno in una cartella, per esempio /en/.</p>
      {message ? <p role="alert" className="ad-error">{message.text}</p> : null}
      <div className="ad-field"><div className="ad-field-label"><label htmlFor="ad-main">Lingua principale</label></div>
        <select id="ad-main" value={main} onChange={(e) => setMain(e.target.value)}>{state.catalog.map((l) => <option key={l.locale} value={l.locale}>{title(l)}</option>)}</select></div>
      <div className="ad-field"><div className="ad-field-label"><label htmlFor="ad-find">Altre lingue</label></div>
        <div>
          <input id="ad-find" type="search" placeholder="Cerca una lingua" value={search} onChange={(e) => setSearch(e.target.value)} />
          <div className="ad-langs" role="group" aria-label="Altre lingue">{shown.map((l) => <label key={l.locale}><input type="checkbox" checked={others.includes(l.locale)} onChange={(e) => setOthers(e.target.checked ? [...others, l.locale] : others.filter((o) => o !== l.locale))} /><Flag base={state.flags} code={l.flag} /><span>{l.name} <small>{title(l) === l.name ? '' : known(l)}</small></span></label>)}{shown.length ? null : <p>Nessuna lingua con questo nome.</p>}</div>
        </div></div>
      <p className="ad-actions"><button type="button" className="ad-btn ad-btn-primary" disabled={busy || !others.some((o) => o !== main)} onClick={save}>{busy ? 'Preparo le lingue…' : 'Crea le lingue'}</button></p>
    </section>
  );
}

/** Aggiunta e modifica di una lingua. */
function Edit({ state, lang, onClose, onDone }) {
  const ref = useRef();
  const [data, setData] = useState(lang || { name: '', slug: '', locale: '', flag: '', rtl: false });
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  useEffect(() => { ref.current.showModal(); }, []);
  const set = (key) => (e) => setData({ ...data, [key]: e.target.type === 'checkbox' ? e.target.checked : e.target.value });
  const pick = (locale) => {
    const l = state.catalog.find((c) => c.locale === locale);
    if (l) setData({ ...l, slug: state.langs.some((x) => x.slug === l.slug) ? l.locale.toLowerCase().replace('_', '-') : l.slug });
  };
  const save = (e) => {
    e.preventDefault();
    if (lang && data.slug !== lang.slug && !confirm(`Gli indirizzi passano da /${lang.slug}/ a /${data.slug}/ e quelli vecchi smettono di funzionare. Procedo?`)) return;
    setBusy(true);
    call('/language', { ...data, old: lang ? lang.slug : '' }).then((d) => onDone(d, (lang ? 'Lingua aggiornata.' : `${data.name} aggiunta, Yeah!`) + missing(d.missing)), (err) => { setBusy(false); setError(err.message); });
  };
  return (
    <dialog ref={ref} className="ad-dialog" onCancel={(e) => { e.preventDefault(); onClose(); }} aria-labelledby="ad-lang-title">
      <header><h2 id="ad-lang-title">{lang ? lang.name : 'Aggiungi una lingua'}</h2><button type="button" className="ad-btn" onClick={onClose}>Chiudi</button></header>
      <form onSubmit={save} id="ad-lang-form">
        {lang ? null : <div className="ad-field"><div className="ad-field-label"><label htmlFor="ad-pick">Lingua</label></div><select id="ad-pick" value={data.locale} onChange={(e) => pick(e.target.value)}><option value="">Scegli…</option>{state.catalog.filter((c) => !state.langs.some((l) => l.locale === c.locale)).map((c) => <option key={c.locale} value={c.locale}>{title(c)}</option>)}</select></div>}
        <div className="ad-field"><div className="ad-field-label"><label htmlFor="ad-l-name">Nome nel selettore</label></div><input id="ad-l-name" type="text" required value={data.name} onChange={set('name')} /></div>
        <div className="ad-field"><div className="ad-field-label"><label htmlFor="ad-l-slug">Codice nell'indirizzo</label></div><div><input id="ad-l-slug" type="text" required pattern="[a-z][a-z0-9_\-]+" value={data.slug} onChange={set('slug')} /><p>Per esempio "en" per /en/. Lettere minuscole, numeri e trattini.</p></div></div>
        <div className="ad-field"><div className="ad-field-label"><label htmlFor="ad-l-locale">Locale di WordPress</label></div><input id="ad-l-locale" type="text" required value={data.locale} onChange={set('locale')} /></div>
        <div className="ad-field"><div className="ad-field-label"><label htmlFor="ad-l-flag">Bandiera</label></div><select id="ad-l-flag" value={data.flag} onChange={set('flag')}><option value="">Nessuna</option>{[...new Set(state.catalog.map((c) => c.flag).concat(data.flag || []))].sort().map((f) => <option key={f} value={f}>{f.toUpperCase()}</option>)}</select></div>
        <label className="ad-only"><input type="checkbox" checked={data.rtl} onChange={set('rtl')} />Si scrive da destra a sinistra</label>
      </form>
      <footer>{error ? <p role="alert" className="ad-error">{error}</p> : <span />}<button type="submit" form="ad-lang-form" className="ad-btn ad-btn-primary" disabled={busy}>{busy ? 'Salvo…' : 'Salva'}</button></footer>
    </dialog>
  );
}

function Checks({ items, value, onChange }) {
  return <div className="ad-checks">{Object.entries(items).map(([k, name]) => <label key={k}><input type="checkbox" checked={value.includes(k)} onChange={(e) => onChange(e.target.checked ? [...value, k] : value.filter((v) => v !== k))} />{name}</label>)}</div>;
}

export function Languages({ state, setState, setMessage }) {
  const [edit, setEdit] = useState(null);
  const [form, setForm] = useState(state.options);
  const [busy, setBusy] = useState('');
  const [report, setReport] = useState(null);
  const set = (key, value) => setForm((f) => ({ ...f, [key]: value }));
  const done = (text) => (d) => { setState(d); setForm(d.options); setBusy(''); setEdit(null); setMessage({ text }); };
  const oops = (e) => { setBusy(''); fail(setMessage)(e); };
  const send = (data, text) => { setBusy('save'); setMessage(null); return call('/options', data).then(done(text), (e) => {
    if (e.code === 'ad_lang_domain' && confirm(e.message + '\n\nSalvo lo stesso?')) return call('/options', { ...data, force: true }).then(done(text), oops);
    return e.code === 'ad_lang_domain' ? setBusy('') : oops(e);
  }); };
  const move = (i, by) => { const order = state.langs.map((l) => l.slug); order.splice(i + by, 0, order.splice(i, 1)[0]); send({ order }, 'Ordine salvato.'); };
  const main = (l) => confirm(`${l.name} diventa la lingua principale. ${form.mode === 'dir' && form.hide_default ? 'Cambiano gli indirizzi di tutte le pagine: fallo solo su un sito nuovo.' : 'Le pagine senza traduzione usano questa lingua.'} Procedo?`) && send({ default: l.slug }, `${l.name} è la lingua principale.`);
  const remove = (l) => confirm(`Tolgo ${l.name}?${!l.posts ? '' : ` ${l.posts === 1 ? 'Il suo contenuto resta' : `I suoi ${l.posts} contenuti restano`} nel sito, senza lingua e senza collegamento agli originali.`}`) && (setBusy('save'), call('/remove', { slug: l.slug }).then(done(`${l.name} tolta.`), oops));
  const assign = () => { setBusy('assign'); const step = () => call('/assign', {}).then((d) => (d.lost && d.lost < last ? (last = d.lost, step()) : call('').then(done('Fatto: ogni contenuto ha la sua lingua.')))); let last = Infinity; step().catch(oops); };
  const back = () => { setBusy('polylang'); call('/polylang', {}).then((d) => { setBusy(''); setReport(d); }, oops); };
  const sameHost = state.home.replace(/^https?:\/\/(www\.)?/, '');
  const dirty = JSON.stringify(form) !== JSON.stringify(state.options);
  return (
    <div>
      {state.lost ? <p className="ad-warn">{state.lost === 1 ? '1 contenuto o categoria non ha' : `${state.lost} contenuti e categorie non hanno`} una lingua e {state.lost === 1 ? 'compare' : 'compaiono'} in tutte. <button type="button" className="ad-link" disabled={!!busy} onClick={assign}>{busy === 'assign' ? 'Assegno…' : 'Assegna la lingua principale'}</button></p> : null}
      <section className="ad-card">
        <div className="ad-line"><h2>Lingue</h2><button type="button" className="ad-btn" onClick={() => setEdit('new')}>Aggiungi una lingua</button></div>
        {state.langs.map((l, i) => (
          <div className="ad-line ad-item" key={l.slug}>
            <div><strong><Flag base={state.flags} code={l.flag} /> {l.name}{l.slug === state.default ? ' · principale' : ''}</strong><small>{l.home ? <a href={l.home} target="_blank" rel="noreferrer">{l.home.replace(/^https?:\/\//, '')}</a> : l.slug} · {l.posts === 1 ? '1 contenuto' : `${l.posts} contenuti`}{l.pack ? '' : ' · mancano i file di WordPress per questa lingua'}</small>{l.hidden ? <p className="ad-warn">{l.hidden.text} {l.hidden.url ? <a href={l.hidden.url}>{l.hidden.action}</a> : null}</p> : null}</div>
            <span>
              {i ? <button type="button" className="ad-link" disabled={!!busy} aria-label={`Sposta ${l.name} più in alto`} onClick={() => move(i, -1)}>Su</button> : null}
              {i < state.langs.length - 1 ? <button type="button" className="ad-link" disabled={!!busy} aria-label={`Sposta ${l.name} più in basso`} onClick={() => move(i, 1)}>Giù</button> : null}
              <button type="button" className="ad-link" onClick={() => setEdit(l)} aria-label={`Modifica ${l.name}`}>Modifica</button>
              {l.slug === state.default ? null : <button type="button" className="ad-link" disabled={!!busy} onClick={() => main(l)} aria-label={`Rendi principale ${l.name}`}>Rendi principale</button>}
              {l.slug === state.default ? null : <button type="button" className="ad-link" disabled={!!busy} onClick={() => remove(l)} aria-label={`Togli ${l.name}`}>Togli</button>}
            </span>
          </div>
        ))}
      </section>
      <section className="ad-card">
        <h2>Indirizzi</h2>
        {state.pretty ? null : <p className="ad-warn">I permalink sono spenti, quindi la lingua compare come ?lang=en. <a href={state.permalinks}>Scegli una struttura dei permalink</a> per avere /en/.</p>}
        <div className="ad-field"><div className="ad-field-label" id="ad-mode">Dove sta la lingua</div><div role="radiogroup" aria-labelledby="ad-mode" className="ad-checks">
          <label><input type="radio" name="mode" checked={form.mode === 'dir'} onChange={() => set('mode', 'dir')} />In una cartella: {sameHost}/en/</label>
          <label><input type="radio" name="mode" checked={form.mode === 'domain'} onChange={() => setForm({ ...form, mode: 'domain', domains: { ...Object.fromEntries(state.langs.filter((l) => l.slug !== state.default).map((l) => [l.slug, state.home.replace(/:\/\/(www\.)?/, `://${l.slug}.`)])), ...form.domains } })} />In un dominio o sottodominio per lingua: en.{sameHost}</label>
        </div></div>
        {form.mode === 'domain' ? state.langs.filter((l) => l.slug !== state.default).map((l) => <div className="ad-field" key={l.slug}><div className="ad-field-label"><label htmlFor={'dom-' + l.slug}>Dominio per {l.name}</label></div><input id={'dom-' + l.slug} type="url" value={form.domains[l.slug] || ''} onChange={(e) => set('domains', { ...form.domains, [l.slug]: e.target.value })} /></div>) : (
          <div className="ad-row"><div className="ad-row-text"><label htmlFor="ad-hide">Lingua principale senza cartella</label><p>Se la spegni, anche le pagine principali prendono la cartella, per esempio /it/. Gli indirizzi vecchi portano ai nuovi.</p></div><input id="ad-hide" type="checkbox" role="switch" className="ad-switch" checked={form.hide_default} onChange={(e) => set('hide_default', e.target.checked)} /></div>
        )}
        <div className="ad-row"><div className="ad-row-text"><label htmlFor="ad-browser">Apri la home nella lingua del browser</label><p>Solo alla prima visita. Usa un cookie tecnico che ricorda la lingua. Se hai una cache delle pagine, escludi la home.</p></div><input id="ad-browser" type="checkbox" role="switch" className="ad-switch" checked={form.browser} onChange={(e) => set('browser', e.target.checked)} /></div>
      </section>
      <section className="ad-card">
        <h2>Cosa si traduce</h2>
        <p>Pagine, articoli, categorie, tag, eventi e modelli di Bricks si traducono sempre.</p>
        {Object.keys(state.types).length ? <div className="ad-field"><div className="ad-field-label">Altri contenuti</div><Checks items={state.types} value={form.types} onChange={(v) => set('types', v)} /></div> : null}
        {Object.keys(state.taxonomies).length ? <div className="ad-field"><div className="ad-field-label">Altre categorie</div><Checks items={state.taxonomies} value={form.taxonomies} onChange={(v) => set('taxonomies', v)} /></div> : null}
        <div className="ad-field"><div className="ad-field-label">Da tenere uguale in tutte le lingue<p>Se lo cambi in una lingua, cambia anche nelle altre.</p></div><div><Checks items={state.sync} value={form.sync} onChange={(v) => set('sync', v)} /></div></div>
        <div className="ad-field"><div className="ad-field-label"><label htmlFor="ad-metas">Campi personalizzati da tenere uguali</label></div><div><textarea id="ad-metas" rows="3" value={form.sync_meta} onChange={(e) => set('sync_meta', e.target.value)} /><p>I nomi dei campi, uno per riga: per esempio il prezzo.</p></div></div>
      </section>
      <div className="ad-savebar"><button type="button" className="ad-btn ad-btn-primary" disabled={!!busy || !dirty} onClick={() => send(form, 'Impostazioni salvate.')}>{busy === 'save' ? 'Salvo…' : 'Salva'}</button></div>
      <section className="ad-card">
        <h2>Passare a Polylang</h2>
        <p>Lingue, traduzioni e testi sono già salvati come li vuole Polylang. Manca solo un menu per ogni lingua, che questo pulsante crea. Il sito non cambia finché non attivi Polylang.</p>
        <p className="ad-actions"><button type="button" className="ad-btn" disabled={!!busy} onClick={back}>{busy === 'polylang' ? 'Preparo…' : 'Prepara il passaggio'}</button></p>
        {report ? <p className="ad-okay" role="status">{report.menus.length ? `Menu creati: ${report.menus.join(', ')}. ` : 'I menu erano già pronti. '}Ora puoi installare e attivare Polylang: da quel momento le lingue le gestisce lui.</p> : null}
      </section>
      {edit ? <Edit state={state} lang={edit === 'new' ? null : edit} onClose={() => setEdit(null)} onDone={(d, text) => done(text)(d)} /> : null}
    </div>
  );
}

export function Menus({ state, setState, setMessage }) {
  const start = Object.fromEntries(state.menus.map((m) => [m.id, m.to]));
  const [map, setMap] = useState(start);
  const [busy, setBusy] = useState(false);
  const used = new Set(Object.values(map).flatMap((to) => Object.values(to).map(Number)));
  const rows = state.menus.filter((m) => !used.has(m.id));
  const save = () => { setBusy(true); call('/options', { menus: map }).then((d) => { setState(d); setBusy(false); setMessage({ text: 'Menu salvati.' }); }, (e) => { setBusy(false); fail(setMessage)(e); }); };
  return (
    <section className="ad-card">
      <h2>Menu</h2>
      <p>Basta un menu solo. Nelle altre lingue ogni voce porta alla pagina tradotta e ne prende il titolo; le pagine senza traduzione online non compaiono. Le voci con un nome scritto da te si traducono in "Testi del sito".</p>
      {rows.length ? rows.map((m) => (
        <div className="ad-field" key={m.id}><div className="ad-field-label"><strong>{m.name}</strong></div><div className="ad-checks">
          {state.langs.filter((l) => l.slug !== state.default).map((l) => <label key={l.slug} className="ad-stack">{l.name}<select value={(map[m.id] || {})[l.slug] || 0} onChange={(e) => setMap({ ...map, [m.id]: { ...map[m.id], [l.slug]: Number(e.target.value) } })}><option value="0">Automatico</option>{state.menus.filter((o) => o.id !== m.id).map((o) => <option key={o.id} value={o.id}>{o.name}</option>)}</select></label>)}
        </div></div>
      )) : <p className="ad-empty">Non ci sono ancora menu. Creane uno in Aspetto &gt; Menu.</p>}
      {rows.length ? <p className="ad-actions"><button type="button" className="ad-btn ad-btn-primary" disabled={busy || JSON.stringify(map) === JSON.stringify(start)} onClick={save}>{busy ? 'Salvo…' : 'Salva'}</button></p> : null}
    </section>
  );
}

export function Templates({ state }) {
  // L'originale fa da riserva solo se è nella lingua principale ed è online.
  const word = (t, v) => (v.state === 'done' ? 'Online' : v.state === 'draft' ? 'In bozza' : t.langs[state.default].state === 'done' ? "Usa l'originale" : 'Manca');
  return (
    <section className="ad-card">
      <h2>Header, footer e altri modelli</h2>
      <p>Se nell'header c'è solo un menu di WordPress non serve una copia: le voci si traducono da sole. Se ci sono testi, pulsanti o link scritti da te, crea la versione nell'altra lingua, traducila e pubblicala. Finché non è online si vede l'originale.</p>
      {state.templates.length ? state.templates.map((t) => (
        <div className="ad-line ad-item" key={t.id}>
          <div><strong>{t.name || '(senza titolo)'}</strong><small>{t.kind}</small></div>
          <span className="ad-versions">{Object.keys(t.langs).length ? state.langs.map((l) => {
            const v = t.langs[l.slug];
            return <span key={l.slug}>{l.name}: <em className={'ad-state is-' + v.state}>{word(t, v)}</em> <a href={v.url} aria-label={`${v.state === 'none' ? 'Crea' : 'Modifica'} ${t.name} in ${l.name}`}>{v.state === 'none' ? 'Crea' : 'Modifica'}</a></span>;
          }) : <span>Senza lingua: si vede in tutte. <a href={t.edit}>Modifica</a></span>}</span>
        </div>
      )) : <p className="ad-empty">Non ci sono ancora modelli. Creane uno in Bricks &gt; Template.</p>}
    </section>
  );
}

export function Strings({ state, service, setMessage }) {
  const targets = state.langs.filter((l) => l.slug !== state.default);
  const [lang, setLang] = useState(targets[0].slug);
  const [rows, setRows] = useState(null);
  const [edits, setEdits] = useState({});
  const [only, setOnly] = useState(false);
  const [search, setSearch] = useState('');
  const [busy, setBusy] = useState('');
  const load = (code) => call('/strings?lang=' + code).then((d) => { setRows(d.rows); setEdits({}); }, fail(setMessage));
  useEffect(() => { setRows(null); load(lang); }, [lang]);
  const count = Object.keys(edits).length;
  const keep = () => !count || confirm('Hai testi non salvati. Li perdo?');
  const save = () => { setBusy('save'); return call('/strings', { lang, rows: Object.entries(edits) }).then((d) => { setRows(d.rows); setEdits({}); setBusy(''); setMessage({ text: 'Testi salvati.' }); }, (e) => { setBusy(''); fail(setMessage)(e); }); };
  const empty = (rows || []).filter((r) => !r.to && !r.format);
  const run = async () => {
    if (!keep()) return;
    setBusy('run');
    setMessage(null);
    try {
      for (let left = 1; left > 0;) ({ left } = await call('/strings/run', { lang }));
      setMessage({ text: 'Testi tradotti, Yeah! Rileggili: sono già online.' });
    } catch (e) { fail(setMessage)(e); }
    await load(lang);
    setBusy('');
  };
  const q = search.trim().toLowerCase();
  const shown = (rows || []).filter((r) => (!only || !r.to || r.from in edits) && (!q || (r.from + ' ' + r.to).toLowerCase().includes(q)));
  return (
    <div>
      <div className="ad-filters">
        <label>Lingua<select value={lang} disabled={!!busy} onChange={(e) => keep() && setLang(e.target.value)}>{targets.map((l) => <option key={l.slug} value={l.slug}>{l.name}</option>)}</select></label>
        <label>Cerca<input type="search" value={search} onChange={(e) => setSearch(e.target.value)} /></label>
        <label className="ad-inline"><input type="checkbox" checked={only} onChange={(e) => setOnly(e.target.checked)} />Solo quelli da tradurre</label>
        <button type="button" className="ad-btn" disabled={!!busy || !empty.length || !service} onClick={run}>{busy === 'run' ? 'Traduco…' : empty.length ? `Traduci ${empty.length === 1 ? 'quello che manca' : `i ${empty.length} che mancano`}` : 'Tutto tradotto'}</button>
      </div>
      <section className="ad-card">
        <h2>Testi del sito</h2>
        <p>Nome e motto del sito, voci di menu, widget, email degli eventi, scene e scritte del plugin. Un campo vuoto mostra il testo originale. Le scritte del plugin compaiono qui dopo che qualcuno le ha viste su una pagina tradotta.</p>
        {rows ? null : <p>Carico i testi…</p>}
        {shown.map((r, i) => (
          <div key={r.from}>
            {i && shown[i - 1].group === r.group ? null : <h3>{r.group}</h3>}
            <div className="ad-pair"><p id={'s-' + i}>{r.from}{r.format ? <small>Formato della data o dell'ora: in inglese, per esempio, "F j, Y".</small> : null}</p>
              <textarea rows={Math.min(8, Math.ceil(r.from.length / 48))} lang={lang} aria-labelledby={'s-' + i} value={r.from in edits ? edits[r.from] : r.to} onChange={(e) => { const next = { ...edits, [r.from]: e.target.value }; if (e.target.value === r.to) delete next[r.from]; setEdits(next); }} /></div>
          </div>
        ))}
        {rows && !shown.length ? <p className="ad-empty">Nessun testo con questi filtri.</p> : null}
      </section>
      <div className="ad-savebar"><button type="button" className="ad-btn ad-btn-primary" disabled={!count || !!busy} onClick={save}>{busy === 'save' ? 'Salvo…' : count > 1 ? `Salva ${count} testi` : 'Salva'}</button></div>
    </div>
  );
}
