// Pannello Eventi: elenco, modifica di un evento, prenotazioni.
import { EventsManager } from './em.jsx';
import { slots, sentence, nthLabel, dayName, textOn } from './recur.js';

const { useState, useEffect, useMemo, useRef, createRoot } = wp.element;
const C = window.AD_EVENTS_ADMIN;
const PALETTE = [['#A6B644', 'Oliva'], ['#C91F1F', 'Rosso'], ['#F6D500', 'Giallo'], ['#007F96', 'Verde acqua'], ['#E5368A', 'Rosa'], ['#2F6FDE', 'Blu'], ['#F28C28', 'Arancio'], ['#1F2A30', 'Antracite']];
const DAYS = [['L', 'Lunedì'], ['M', 'Martedì'], ['M', 'Mercoledì'], ['G', 'Giovedì'], ['V', 'Venerdì'], ['S', 'Sabato'], ['D', 'Domenica']];

const api = (path, data, method) => wp.apiFetch({ path: '/ad-addons/v1/' + path, ...(data || method ? { method: method || 'POST', data } : {}) });
const link = (args) => C.url + Object.entries(args).map(([k, v]) => `&${k}=${encodeURIComponent(v)}`).join('');
const say = (date, options) => new Date(date + 'T00:00:00Z').toLocaleDateString('it-IT', { timeZone: 'UTC', ...options });
const short = (date) => say(date, { weekday: 'short', day: 'numeric', month: 'short' });

function Message({ value }) {
  return <div role="status" aria-live="polite">{value ? <p className={value.error ? 'ad-error' : 'ad-okay'}>{value.text}</p> : null}</div>;
}

function Tabs({ current }) {
  return (
    <nav className="ad-tabs" aria-label="Sezioni degli eventi">
      <a href={C.url} aria-current={current === 'list' ? 'page' : undefined}>Eventi</a>
      {C.bookings ? <a href={link({ vista: 'prenotazioni' })} aria-current={current === 'bookings' ? 'page' : undefined}>Prenotazioni</a> : null}
      {C.em ? <a href={link({ vista: 'events-manager' })} aria-current={current === 'em' ? 'page' : undefined}>Da Events Manager</a> : null}
      {C.settings ? <a href={C.settings}>Impostazioni</a> : null}
    </nav>
  );
}

/* ---------- Elenco ---------- */

function List() {
  const [view, setView] = useState('future');
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);
  const [data, setData] = useState(null);
  const [message, setMessage] = useState(null);
  const load = () => api(`events?view=${view}&page=${page}&search=${encodeURIComponent(search)}`).then(setData, (e) => setMessage({ error: true, text: e.message }));
  useEffect(() => { const t = setTimeout(load, search ? 300 : 0); return () => clearTimeout(t); }, [view, page, search]);
  const act = (promise, text) => promise.then(() => { setMessage({ text }); load(); }, (e) => setMessage({ error: true, text: e.message }));
  const pickView = (v) => { setView(v); setPage(1); };
  return (
    <div className="ad-panel-wide">
      <header className="ad-ev-head"><h1>Eventi</h1><a className="ad-btn ad-btn-primary" href={link({ evento: 'nuovo' })}>Nuovo evento</a></header>
      <Tabs current="list" />
      <Message value={message} />
      <div className="ad-ev-tools">
        <Segments label="Quali eventi" value={view} onChange={pickView} options={[['future', 'In programma'], ['past', 'Passati'], ['draft', 'Bozze'], ['trash', 'Cestino']]} />
        <label>Cerca<input type="search" value={search} onChange={(e) => { setSearch(e.target.value); setPage(1); }} /></label>
      </div>
      {!data ? <p>Carico gli eventi…</p> : (
        <div className="ad-card">
          {data.items.map((o) => (
            <article className="ad-ev-row" key={o.id}>
              <span className="ad-ev-dot" style={{ background: o.color || '#fff' }} />
              <div className="ad-ev-row-text">
                <h2><a href={view === 'trash' ? undefined : o.edit ? link({ evento: o.id }) : o.url} target={o.edit ? undefined : '_blank'} rel="noreferrer">{o.title || '(senza titolo)'}</a>{o.badge ? <span className="ad-ev-tag">{o.badge}</span> : null}</h2>
                <p>{o.when || 'Senza data'}{o.repeats && view === 'future' ? ` · ${o.left} ${o.left === 1 ? 'data rimasta' : 'date rimaste'}` : ''}{o.category ? ' · ' + o.category : ''}{o.site ? ' · Creato da ' + o.site : ''}</p>
              </div>
              {o.booking || o.booked ? <a href={link({ vista: 'prenotazioni', evento: o.id })}>{o.booked} {o.booked === 1 ? 'posto prenotato' : 'posti prenotati'}</a> : null}
              <div className="ad-ev-row-actions">
                {view === 'trash' ? null : <a href={o.url} target="_blank" rel="noreferrer">Vedi</a>}
                {view === 'trash' ? <button type="button" className="ad-link" onClick={() => act(api(`events/${o.id}/restore`, {}), 'Evento recuperato: lo trovi nelle bozze.')}>Recupera</button> : o.edit ? <><button type="button" className="ad-link" onClick={() => act(api(`events/${o.id}/duplicate`, {}), 'Copia creata: la trovi nelle bozze.')}>Duplica</button>
                <button type="button" className="ad-link" onClick={() => confirm(C.net ? `Sposto "${o.title}" nel cestino? Sparisce da tutti i siti.` : `Sposto "${o.title}" nel cestino?`) && act(api('events/' + o.id, null, 'DELETE'), 'Evento nel cestino.')}>Cestina</button></> : null}
              </div>
            </article>
          ))}
          {data.items.length ? null : <p className="ad-empty">{search ? 'Nessun evento con questo nome.' : view === 'future' ? 'Non ci sono eventi in programma.' : 'Qui non c\'è nulla.'}</p>}
          {data.pages > 1 ? <p className="ad-ev-pages"><button type="button" className="ad-btn" disabled={page < 2} onClick={() => setPage(page - 1)}>Precedenti</button> Pagina {page} di {data.pages} <button type="button" className="ad-btn" disabled={page >= data.pages} onClick={() => setPage(page + 1)}>Successivi</button></p> : null}
        </div>
      )}
      {view === 'trash' && C.trash ? <p><a href={C.trash}>Elimina gli eventi per sempre</a></p> : null}
      {C.net && C.net.site !== C.net.main ? <p>Qui vedi gli eventi di questo sito e quelli arrivati dagli altri, che si modificano dal sito che li ha creati.</p> : null}
    </div>
  );
}

/* ---------- Prenotazioni ---------- */

function Bookings({ event }) {
  const [list, setList] = useState(null);
  const [search, setSearch] = useState('');
  const [message, setMessage] = useState(null);
  const load = () => api('event-bookings' + (event ? '?event=' + event : '')).then(setList, (e) => setMessage({ error: true, text: e.message }));
  useEffect(() => { load(); }, []);
  const act = (b, action, text) => api('event-bookings/' + b.id, { action }).then(() => { setMessage({ text }); load(); }, (e) => setMessage({ error: true, text: e.message }));
  const q = search.trim().toLowerCase();
  const rows = (list || []).filter((b) => !q || [b.name, b.email, b.event].join(' ').toLowerCase().includes(q));
  const seats = rows.filter((b) => b.status === 'confirmed').reduce((n, b) => n + b.seats, 0);
  return (
    <div className="ad-panel-wide">
      <header className="ad-ev-head"><h1>Prenotazioni</h1>{list && list.length ? <a className="ad-btn" href={C.csv + (event ? '&event=' + event : '')}>Scarica per Excel</a> : null}</header>
      <Tabs current="bookings" />
      <Message value={message} />
      {event ? <p><a href={link({ vista: 'prenotazioni' })}>Mostra quelle di tutti gli eventi</a></p> : null}
      {!list ? <p>Carico le prenotazioni…</p> : (
        <>
          <div className="ad-ev-tools"><label>Cerca<input type="search" value={search} onChange={(e) => setSearch(e.target.value)} /></label><p>{seats} {seats === 1 ? 'posto confermato' : 'posti confermati'}</p></div>
          <div className="ad-card">
            {rows.map((b) => (
              <article className="ad-ev-row" key={b.id}>
                <div className="ad-ev-row-text">
                  <h2>{b.name}<span className="ad-ev-tag">{b.seats} {b.seats === 1 ? 'posto' : 'posti'}</span>{b.status === 'confirmed' ? null : <span className="ad-ev-tag is-off">Annullata</span>}</h2>
                  <p>{b.event} · {b.date}</p>
                  <p><a href={'mailto:' + b.email}>{b.email}</a>{b.phone ? ' · ' + b.phone : ''} · inviata il {b.created}</p>
                  {b.note ? <p className="ad-ev-quote">{b.note}</p> : null}
                </div>
                <div className="ad-ev-row-actions">
                  {b.status === 'confirmed'
                    ? <button type="button" className="ad-link" onClick={() => confirm(`Annullo la prenotazione di ${b.name}? I posti tornano liberi. ${b.name} non riceve nessuna email.`) && act(b, 'cancelled', 'Prenotazione annullata.')}>Annulla</button>
                    : <><button type="button" className="ad-link" onClick={() => act(b, 'confirmed', 'Prenotazione ripristinata.')}>Ripristina</button><button type="button" className="ad-link" onClick={() => confirm('Cancello per sempre i dati di questa prenotazione?') && act(b, 'delete', 'Prenotazione cancellata.')}>Elimina</button></>}
                </div>
              </article>
            ))}
            {rows.length ? null : <p className="ad-empty">Non ci sono prenotazioni.</p>}
          </div>
        </>
      )}
    </div>
  );
}

/* ---------- Pezzi della schermata di modifica ---------- */

function Segments({ label, value, onChange, options }) {
  return <div className="ad-seg" role="group" aria-label={label}>{options.map(([v, text]) => <button type="button" key={v} aria-pressed={v === value} onClick={() => onChange(v)}>{text}</button>)}</div>;
}
function Switch({ id, checked, onChange, children }) {
  return <div className="ad-ev-switch"><input type="checkbox" role="switch" className="ad-switch" id={id} checked={checked} onChange={(e) => onChange(e.target.checked ? '1' : '')} /><label htmlFor={id}>{children}</label></div>;
}
function Field({ id, label, help, children }) {
  return <div className="ad-ev-field"><label htmlFor={id}>{label}</label>{children}{help ? <p>{help}</p> : null}</div>;
}
function Section({ title, text, children }) {
  return <section className="ad-ev-section"><div><h2>{title}</h2><p>{text}</p></div><div className="ad-ev-fields">{children}</div></section>;
}
function pickMedia(multiple, done) {
  const frame = wp.media({ multiple: multiple ? 'add' : false, library: { type: 'image' } });
  frame.on('select', () => done(frame.state().get('selection').toJSON().map((i) => ({ id: i.id, alt: i.alt, url: ((i.sizes && (multiple ? i.sizes.thumbnail : i.sizes.large)) || i).url }))));
  frame.open();
}

function TextEditor({ value, onChange }) {
  const change = useRef(onChange);
  change.current = onChange;
  useEffect(() => {
    const id = 'ad-ev-content';
    wp.oldEditor.initialize(id, {
      quicktags: true,
      mediaButtons: false,
      tinymce: { wpautop: true, height: 220, toolbar1: 'formatselect,bold,italic,bullist,numlist,link,undo,redo', setup: (ed) => ed.on('change keyup undo redo', () => { change.current(wp.oldEditor.getContent(id)); }) },
    });
    return () => wp.oldEditor.remove(id);
  }, []);
  return <textarea id="ad-ev-content" rows="8" defaultValue={value} onChange={(e) => onChange(e.target.value)} />;
}

function PinMap({ lat, lng, onMove }) {
  const box = useRef(), map = useRef(), pin = useRef(), move = useRef(onMove);
  move.current = onMove;
  useEffect(() => {
    L.Icon.Default.imagePath = C.images;
    map.current = L.map(box.current, { scrollWheelZoom: false });
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' }).addTo(map.current);
    map.current.setView([+lat, +lng], 16);
    pin.current = L.marker([+lat, +lng], { draggable: true, alt: 'Segnaposto da trascinare' }).addTo(map.current);
    pin.current.on('dragend', () => { const p = pin.current.getLatLng(); move.current(p.lat.toFixed(6), p.lng.toFixed(6)); });
    return () => map.current.remove();
  }, []);
  useEffect(() => {
    const p = pin.current.getLatLng();
    if (p.lat.toFixed(6) !== (+lat).toFixed(6) || p.lng.toFixed(6) !== (+lng).toFixed(6)) { pin.current.setLatLng([+lat, +lng]); map.current.setView([+lat, +lng], 16); }
  }, [lat, lng]);
  return <div className="ad-ev-map" ref={box} />;
}

function Gallery({ items, onChange }) {
  const [drag, setDrag] = useState(-1);
  const move = (from, to) => { if (to < 0 || to >= items.length || from === to) return; const next = [...items]; next.splice(to, 0, next.splice(from, 1)[0]); onChange(next); };
  return (
    <div>
      <ul className="ad-ev-gallery">
        {items.map((g, i) => (
          <li key={g.id} draggable onDragStart={() => setDrag(i)} onDragOver={(e) => e.preventDefault()} onDrop={(e) => { e.preventDefault(); move(drag, i); }}>
            <img src={g.url} alt={g.alt || ''} />
            <span><button type="button" aria-label={`Sposta prima l'immagine ${i + 1}`} disabled={!i} onClick={() => move(i, i - 1)}>←</button><button type="button" aria-label={`Sposta dopo l'immagine ${i + 1}`} disabled={i === items.length - 1} onClick={() => move(i, i + 1)}>→</button><button type="button" aria-label={`Togli l'immagine ${i + 1}`} onClick={() => onChange(items.filter((x) => x !== g))}>×</button></span>
          </li>
        ))}
        <li><button type="button" className="ad-ev-add" onClick={() => pickMedia(true, (list) => onChange([...items, ...list.filter((n) => !items.some((g) => g.id === n.id))]))}>Aggiungi immagini</button></li>
      </ul>
      {items.length > 1 ? <p>Trascina le immagini per riordinarle.</p> : null}
    </div>
  );
}

function Categories({ cats, setCats, value, onChange, onError }) {
  const [adding, setAdding] = useState(false);
  const [name, setName] = useState('');
  const current = cats.find((c) => c.id === value[0]);
  const save = (data) => api('event-cats', data).then((r) => { setCats(r.cats); return r.id; }, (e) => { onError(e.message); });
  const timer = useRef();
  const color = (hex) => {
    setCats(cats.map((c) => (c.id === current.id ? { ...c, color: hex } : c)));
    clearTimeout(timer.current);
    timer.current = setTimeout(() => save({ id: current.id, color: hex }), 400);
  };
  const add = () => { if (name.trim()) save({ name: name.trim(), color: PALETTE[cats.length % PALETTE.length][0] }).then((id) => { if (id) { onChange([id]); setName(''); setAdding(false); } }); };
  const remove = () => {
    if (!confirm(`Elimino la categoria "${current.name}"? ${current.count ? `La usano ${current.count} eventi, che restano senza categoria.` : 'Nessun evento la usa.'}`)) return;
    api('event-cats/' + current.id, null, 'DELETE').then((r) => { setCats(r.cats); onChange([]); }, (e) => onError(e.message));
  };
  const rename = () => { const next = prompt('Nuovo nome della categoria', current.name); if (next && next.trim()) save({ id: current.id, name: next.trim() }); };
  return (
    <>
      <div className="ad-ev-field"><span className="ad-ev-label">Categoria</span>
        <div className="ad-seg is-cats" role="group" aria-label="Categoria">
          {cats.map((c) => <button type="button" key={c.id} aria-pressed={c.id === value[0]} onClick={() => onChange(c.id === value[0] ? [] : [c.id])}><span className="ad-ev-dot" style={{ background: c.color }} />{c.name}</button>)}
          {adding || !C.cats ? null : <button type="button" onClick={() => setAdding(true)}>Nuova categoria</button>}
        </div>
        {adding ? <div className="ad-ev-inline"><input type="text" aria-label="Nome della nuova categoria" autoFocus value={name} onChange={(e) => setName(e.target.value)} onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); add(); } }} /><button type="button" className="ad-btn" onClick={add}>Aggiungi</button><button type="button" className="ad-link" onClick={() => setAdding(false)}>Annulla</button></div> : null}
      </div>
      {current && C.cats ? (
        <div className="ad-ev-field"><span className="ad-ev-label">Colore della categoria {current.name}</span>
          <div className="ad-ev-swatches">
            {PALETTE.map(([hex, label]) => <button type="button" key={hex} aria-label={label} aria-pressed={hex === current.color} style={{ background: hex }} onClick={() => color(hex)} />)}
            <label className="ad-ev-custom">Altro colore<input type="color" value={current.color} onChange={(e) => color(e.target.value.toUpperCase())} /></label>
          </div>
          <p>Vale per tutti gli eventi della categoria. Il testo sopra passa da solo a bianco o nero.</p>
          <p><button type="button" className="ad-link" onClick={rename}>Rinomina</button> <button type="button" className="ad-link" onClick={remove}>Elimina</button></p>
        </div>
      ) : null}
    </>
  );
}

/** In quali siti della rete si vede l'evento. Tutti accesi vale anche per i siti che si aggiungeranno. */
function ShowOn({ item, change }) {
  const on = (id) => id === item.site || item.sites === 'all' || item.sites.includes(id);
  const toggle = (id) => {
    const next = C.net.sites.map(([x]) => x).filter((x) => (x === id ? !on(x) : on(x)));
    change({ sites: next.length === C.net.sites.length ? 'all' : next });
  };
  return (
    <Section title="Mostra su" text="I siti dove compare l'evento. Una modifica vale subito per tutti.">
      <div className="ad-ev-sites" role="group" aria-label="Mostra su">
        {C.net.sites.map(([id, name]) => <div className="ad-ev-switch" key={id}><input type="checkbox" role="switch" className="ad-switch" id={'ad-site-' + id} checked={on(id)} disabled={id === item.site} onChange={() => toggle(id)} /><label htmlFor={'ad-site-' + id}>{name}{id === item.site ? ' (il sito che lo ha creato)' : ''}</label></div>)}
      </div>
    </Section>
  );
}

/** Le date già salvate: ognuna si sposta, si annulla o si toglie da sola. */
function Dates({ item, allDay, dirty, onSaved, onError }) {
  const [open, setOpen] = useState(0);
  const [draft, setDraft] = useState({});
  const [all, setAll] = useState(false);
  const upcoming = item.dates.filter((d) => !d.past), past = item.dates.length - upcoming.length;
  const list = all ? item.dates : upcoming.slice(0, 8);
  const save = (d, data) => api(`events/${item.id}/dates/${d.id}`, data).then((r) => { onSaved(r); setOpen(0); }, (e) => onError(e.message));
  const label = (d) => { const s = C.statuses.find((x) => x[0] === d.status); return [d.status === 'removed' ? 'Tolta' : s && s[1], d.edited ? 'Orario cambiato' : '', d.seats !== '' ? d.seats + ' posti' : '', d.booked ? d.booked + ' prenotati' : ''].filter(Boolean).join(' · '); };
  const type = allDay ? 'date' : 'datetime-local', cut = (v) => (allDay ? v.slice(0, 10) : v);
  return (
    <div className="ad-ev-dates">
      <h3>Date una per una</h3>
      <p>{dirty ? 'Salva l\'evento prima di cambiare una singola data.' : 'Quello che cambi qui vale solo per quella data.'}</p>
      <ul>{list.map((d) => (
        <li key={d.id} className={d.status === 'removed' || d.past ? 'is-off' : ''}>
          <span><strong>{say(d.start.slice(0, 10), { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' })}</strong>{allDay ? '' : ', ' + d.start.slice(11)}{label(d) ? <small>{label(d)}</small> : null}</span>
          {open === d.id ? null : <button type="button" className="ad-link" disabled={dirty} onClick={() => { setOpen(d.id); setDraft({ start: d.start, end: d.end, status: d.status, seats: d.seats }); }}>Modifica</button>}
          {open === d.id ? (
            <div className="ad-ev-date-form">
              <Field id="ad-d-start" label="Inizio"><input id="ad-d-start" type={type} value={cut(draft.start)} onChange={(e) => setDraft({ ...draft, start: allDay ? e.target.value + 'T00:00' : e.target.value })} /></Field>
              <Field id="ad-d-end" label="Fine"><input id="ad-d-end" type={type} value={cut(draft.end)} onChange={(e) => setDraft({ ...draft, end: allDay ? e.target.value + 'T23:59' : e.target.value })} /></Field>
              <Field id="ad-d-status" label="Stato"><select id="ad-d-status" value={draft.status} onChange={(e) => setDraft({ ...draft, status: e.target.value })}><option value="">Come l'evento</option>{C.statuses.map(([v, t]) => <option key={v} value={v}>{t}</option>)}<option value="removed">Togli questa data</option></select></Field>
              {C.net ? null : <Field id="ad-d-seats" label="Posti"><input id="ad-d-seats" type="number" min="0" placeholder="Come l'evento" value={draft.seats} onChange={(e) => setDraft({ ...draft, seats: e.target.value })} /></Field>}
              <p><button type="button" className="ad-btn ad-btn-primary" onClick={() => save(d, draft)}>Salva la data</button> <button type="button" className="ad-btn" onClick={() => setOpen(0)}>Chiudi</button> <button type="button" className="ad-link" onClick={() => save(d, { reset: true })}>Riporta come l'evento</button></p>
            </div>
          ) : null}
        </li>
      ))}</ul>
      {!all && (past || upcoming.length > 8) ? <button type="button" className="ad-btn" onClick={() => setAll(true)}>Mostra tutte le {item.dates.length} date</button> : null}
    </div>
  );
}

/** Date di un evento che si ripete senza una regola. */
function PickDates({ start, list, onChange }) {
  const [value, setValue] = useState('');
  const others = list.filter((d) => d !== start);
  const add = () => { if (value) { onChange([...new Set([...others, value])].sort()); setValue(''); } };
  return (
    <div className="ad-ev-field"><label htmlFor="ad-pick">Altre date</label>
      <div className="ad-ev-inline"><input id="ad-pick" type="date" value={value} onChange={(e) => setValue(e.target.value)} onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); add(); } }} /><button type="button" className="ad-btn" disabled={!value} onClick={add}>Aggiungi</button></div>
      {others.length ? <ul className="ad-ev-picked">{others.map((d) => <li key={d}>{say(d, { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' })} <button type="button" className="ad-link" aria-label={'Togli ' + d} onClick={() => onChange(others.filter((x) => x !== d))}>Togli</button></li>)}</ul> : null}
    </div>
  );
}

function CustomFields({ fields, setFields, meta, set, onError }) {
  const [label, setLabel] = useState('');
  const [type, setType] = useState('text');
  const save = (list) => api('event-fields', { fields: list }).then((r) => { setFields(r.fields); setLabel(''); }, (e) => onError(e.message));
  return (
    <>
      {fields.map((f) => {
        const key = 'ad_event_x_' + f.key, id = 'ad-x-' + f.key;
        return (
          <Field key={f.key} id={id} label={f.label} help={<>Tag per Bricks: <code>{`{ad_event_x_${f.key}}`}</code>{C.manage ? <> <button type="button" className="ad-link" onClick={() => { const n = prompt('Nuova etichetta. Il tag non cambia.', f.label); if (n && n.trim()) save(fields.map((x) => (x === f ? { ...x, label: n.trim() } : x))); }}>Rinomina</button> <button type="button" className="ad-link" onClick={() => confirm(`Tolgo il campo "${f.label}" da tutti gli eventi?`) && save(fields.filter((x) => x !== f))}>Togli</button></> : null}</>}>
            {f.type === 'textarea' ? <textarea id={id} rows="3" value={meta[key] || ''} onChange={(e) => set({ [key]: e.target.value })} /> : <input id={id} type={f.type} value={meta[key] || ''} onChange={(e) => set({ [key]: e.target.value })} />}
          </Field>
        );
      })}
      {C.manage ? (
        <div className="ad-ev-inline">
          <input type="text" aria-label="Etichetta del nuovo campo" placeholder="Per esempio: Età minima" value={label} onChange={(e) => setLabel(e.target.value)} />
          <select aria-label="Tipo del nuovo campo" value={type} onChange={(e) => setType(e.target.value)}><option value="text">Testo breve</option><option value="textarea">Testo lungo</option><option value="url">Link</option></select>
          <button type="button" className="ad-btn" disabled={!label.trim()} onClick={() => save([...fields, { label: label.trim(), type }])}>Aggiungi campo</button>
        </div>
      ) : null}
    </>
  );
}

function Preview({ item, cat }) {
  const m = item.meta, color = cat ? cat.color : '#1F2A30', text = textOn(color), first = slots(ruleOf(m))[0] || m.ad_event_start_date;
  const status = C.statuses.find((s) => s[0] === m.ad_event_status);
  const online = m.ad_event_mode === 'online' || m.ad_event_status === 'online', soldOut = m.ad_event_booking && m.ad_event_seats === '0';
  const badge = { background: text, color };
  const title = item.title || 'Titolo dell\'evento';
  return (
    <aside className="ad-ev-preview">
      <h2>Come appare nelle card</h2>
      <div className="ad-ev-sample" style={{ background: color, color: text }}>
        <strong>{first ? say(first, { day: 'numeric', month: 'long' }) : 'Data da scegliere'}</strong>
        <span>{online ? 'Evento online' : m.ad_event_place || 'Luogo da indicare'}</span>
        {first ? <span className="ad-ev-sample-day">{dayName(first)}</span> : null}
        <span className="ad-ev-sample-title">{title}</span>
        <span className="ad-ev-sample-badges">{status && status[0] !== 'scheduled' ? <b style={badge}>{status[1]}</b> : null}{soldOut ? <b style={badge}>Esaurito</b> : null}</span>
        <span className="ad-ev-sample-button">{m.ad_event_booking && !soldOut && ['scheduled', 'online'].includes(m.ad_event_status) ? 'Prenota' : 'Dettaglio'}</span>
      </div>
      <div className="ad-ev-sample-row"><p>Nel calendario e negli elenchi</p><strong><span className="ad-ev-dot" style={{ background: color }} />{title}</strong>{cat ? <p>{cat.name}</p> : null}</div>
    </aside>
  );
}

const ruleOf = (m) => ({ start: m.ad_event_start_date, freq: m.ad_event_freq, days: (m.ad_event_days || '').split(',').map(Number).filter(Boolean), monthMode: m.ad_event_month_mode, ends: m.ad_event_ends, count: m.ad_event_count, until: m.ad_event_until, list: (m.ad_event_list || '').split(',').filter(Boolean) });

const DEFAULTS = {
  ad_event_freq: 'none', ad_event_month_mode: 'date', ad_event_ends: 'count', ad_event_count: '12', ad_event_mode: 'person', ad_event_status: 'scheduled', ad_event_reminder: '24', ad_event_close: '0',
};
// Un evento nuovo si vede in tutti i siti della rete, con la categoria di questo.
const EMPTY = { ...(C.net ? { site: C.net.site, sites: 'all' } : {}), id: 0, title: '', content: '', status: 'draft', cats: C.net && C.net.cat ? [C.net.cat] : [], cover: null, gallery: [], dates: [], meta: DEFAULTS, url: '', preview: '' };
// I valori mancanti di un evento importato da altrove non devono rompere i menu.
const withDefaults = (item) => ({ ...item, meta: { ...item.meta, ...Object.fromEntries(Object.entries(DEFAULTS).filter(([k]) => !item.meta[k])) } });

/* ---------- Modifica ---------- */

function EventEditor({ id }) {
  const [item, setItem] = useState(id ? null : EMPTY);
  const [cats, setCats] = useState([]);
  const [fields, setFields] = useState(C.fields);
  const [dirty, setDirty] = useState(false);
  const [busy, setBusy] = useState('');
  const [message, setMessage] = useState(null);
  const [geo, setGeo] = useState('');
  const error = (text) => setMessage({ error: true, text });
  useEffect(() => {
    if (id) api('events/' + id).then((r) => setItem(withDefaults(r)), (e) => error(e.message));
    api('event-cats').then(setCats, (e) => error(e.message));
  }, []);
  useEffect(() => {
    if (!dirty) return undefined;
    const warn = (e) => e.preventDefault();
    addEventListener('beforeunload', warn);
    return () => removeEventListener('beforeunload', warn);
  }, [dirty]);

  if (!item) return <><p><a href={C.url}>Eventi</a></p><Message value={message} />{message ? null : <p>Carico l'evento…</p>}</>;

  const m = item.meta;
  const change = (values) => { setItem((i) => ({ ...i, ...values })); setDirty(true); };
  const set = (values) => { setItem((i) => ({ ...i, meta: { ...i.meta, ...values } })); setDirty(true); };
  const input = (key, props) => <input id={key} value={m[key] || ''} onChange={(e) => set({ [key]: e.target.value })} {...props} />;
  const select = (key, options) => <select id={key} value={m[key] || ''} onChange={(e) => set({ [key]: e.target.value })}>{options.map(([v, t]) => <option key={v} value={v}>{t}</option>)}</select>;

  const setStart = (value) => {
    // La fine segue l'inizio e mantiene la durata in giorni.
    const old = m.ad_event_start_date, end = m.ad_event_end_date, days = old && end > old && value ? (Date.parse(end) - Date.parse(old)) / 864e5 : 0;
    set({ ad_event_start_date: value, ad_event_end_date: value ? new Date(Date.parse(value) + days * 864e5).toISOString().slice(0, 10) : '' });
  };
  const save = async (status, then) => {
    setBusy(status || 'save');
    setMessage(null);
    try {
      const saved = withDefaults(await api('events' + (item.id ? '/' + item.id : ''), {
        title: item.title, content: item.content, cats: item.cats, tags: item.tags || '', cover: item.cover, sites: item.sites, status: status || item.status, meta: { ...m, ad_event_gallery: item.gallery.map((g) => g.id).join(',') },
      }));
      setItem(saved);
      setDirty(false);
      if (!item.id) history.replaceState(null, '', link({ evento: saved.id }));
      setMessage({ text: saved.status === 'publish' ? (item.status === 'publish' ? 'Evento aggiornato.' : 'Evento pubblicato.') : saved.status === 'pending' ? 'Evento inviato per la revisione.' : 'Bozza salvata.' });
      if (then) then(saved);
    } catch (e) { error(e.message); }
    setBusy('');
  };
  const preview = () => {
    const tab = window.open('', '_blank');
    const go = (saved) => { if (tab) tab.location = saved.url || saved.preview; };
    if (dirty || !item.id) save('', go); else go(item);
  };
  const find = () => {
    const q = m.ad_event_address || m.ad_event_place;
    if (!q) return;
    setGeo('Cerco la posizione…');
    api('event-geocode?q=' + encodeURIComponent(q)).then((r) => { set({ ad_event_lat: String(r.lat), ad_event_lng: String(r.lng) }); setGeo('Posizione trovata. Trascina il segnaposto per correggerla.'); }, (e) => setGeo(e.message));
  };

  const rule = ruleOf(m), next = slots(rule), repeats = m.ad_event_freq !== 'none', published = item.status === 'publish';
  const cat = cats.find((c) => c.id === item.cats[0]);
  const days = rule.days;
  return (
    <div>
      <header className="ad-ev-bar">
        <p><a href={C.url}>Eventi</a> / <strong>{item.id ? item.title || '(senza titolo)' : 'Nuovo evento'}</strong>{item.id ? <span className="ad-ev-tag">{published ? 'Pubblicato' : 'Bozza'}</span> : null}</p>
        <div>
          <button type="button" className="ad-btn" disabled={!!busy} onClick={preview}>{published && !dirty ? 'Vedi' : 'Anteprima'}</button>
          <button type="button" className="ad-btn" disabled={!!busy} onClick={() => save('draft')}>{busy === 'draft' ? 'Salvo…' : published ? 'Riporta in bozza' : 'Salva bozza'}</button>
          <button type="button" className="ad-btn ad-btn-primary" disabled={!!busy} onClick={() => save('publish')}>{busy === 'publish' ? 'Salvo…' : published ? 'Aggiorna' : 'Pubblica'}</button>
        </div>
      </header>
      <Message value={message} />
      <div className="ad-ev-layout">
        <main>
          <div className="ad-ev-cover">
            {item.cover ? <img src={item.cover.url} alt={item.cover.alt || ''} /> : null}
            <div><button type="button" className="ad-btn" onClick={() => pickMedia(false, (list) => change({ cover: list[0] }))}>{item.cover ? 'Cambia copertina' : 'Scegli la copertina'}</button>{item.cover ? <button type="button" className="ad-btn" onClick={() => change({ cover: null })}>Togli</button> : null}</div>
          </div>
          <div className="ad-ev-main">
            <input type="text" className="ad-ev-name" aria-label="Titolo dell'evento" placeholder="Titolo dell'evento" value={item.title} onChange={(e) => change({ title: e.target.value })} />

            <Section title="Quando" text="Data, orario e ripetizione. Per le ricorrenze ogni data diventa una riga a sé negli elenchi.">
              <Switch id="ad_event_all_day" checked={!!m.ad_event_all_day} onChange={(v) => set({ ad_event_all_day: v })}>Tutto il giorno</Switch>
              <div className="ad-ev-two">
                <Field id="ad_event_start_date" label="Inizio">{input('ad_event_start_date', { type: 'date', onChange: (e) => setStart(e.target.value) })}</Field>
                {m.ad_event_all_day ? null : <Field id="ad_event_start_time" label="Ora di inizio">{input('ad_event_start_time', { type: 'time' })}</Field>}
                <Field id="ad_event_end_date" label="Fine">{input('ad_event_end_date', { type: 'date', min: m.ad_event_start_date })}</Field>
                {m.ad_event_all_day ? null : <Field id="ad_event_end_time" label="Ora di fine (facoltativa)">{input('ad_event_end_time', { type: 'time' })}</Field>}
              </div>
              <Field id="ad_event_freq" label="Ripetizione">{select('ad_event_freq', [['none', 'Non si ripete'], ['day', 'Ogni giorno'], ['week', 'Ogni settimana'], ['month', 'Ogni mese'], ['list', 'In date scelte da me']])}</Field>
              {m.ad_event_freq === 'week' ? <div className="ad-ev-field"><span className="ad-ev-label">Nei giorni</span><div className="ad-ev-days">{DAYS.map(([letter, name], i) => <button type="button" key={name} aria-label={name} aria-pressed={days.includes(i + 1)} onClick={() => set({ ad_event_days: (days.includes(i + 1) ? days.filter((d) => d !== i + 1) : [...days, i + 1].sort()).join(',') })}>{letter}</button>)}</div></div> : null}
              {m.ad_event_freq === 'month' && m.ad_event_start_date ? <Field id="ad_event_month_mode" label="In quale giorno">{select('ad_event_month_mode', [['date', 'Il giorno ' + +m.ad_event_start_date.slice(8)], ['weekday', 'Il ' + nthLabel(m.ad_event_start_date)]])}</Field> : null}
              {m.ad_event_freq === 'list' ? <PickDates start={m.ad_event_start_date} list={rule.list} onChange={(list) => set({ ad_event_list: list.join(',') })} /> : null}
              {repeats && m.ad_event_freq !== 'list' ? <div className="ad-ev-two"><Field id="ad_event_ends" label="Termina">{select('ad_event_ends', [['count', 'Dopo un numero di date'], ['until', 'In un giorno preciso']])}</Field>{m.ad_event_ends === 'until' ? <Field id="ad_event_until" label="Ultimo giorno">{input('ad_event_until', { type: 'date', min: m.ad_event_start_date })}</Field> : <Field id="ad_event_count" label="Quante date">{input('ad_event_count', { type: 'number', min: 1, max: 366 })}</Field>}</div> : null}
              {repeats && m.ad_event_start_date ? <div className="ad-ev-summary"><strong>{sentence(rule)}</strong><p>{next.slice(0, 4).map(short).join(' · ')}{next.length > 4 ? ` · e altre ${next.length - 4}` : ''}</p></div> : null}
              {item.dates.length ? <Dates item={item} allDay={!!m.ad_event_all_day} dirty={dirty} onError={error} onSaved={(r) => { setItem(withDefaults(r)); setMessage({ text: 'Data aggiornata.' }); }} /> : null}
            </Section>

            <Section title="Dove" text="Scrivi l'indirizzo e trova la posizione sulla mappa. Puoi correggerla a mano.">
              <Segments label="Dove si svolge" value={m.ad_event_mode} onChange={(v) => set({ ad_event_mode: v })} options={[['person', 'Di persona'], ['online', 'Online'], ['both', 'Entrambi']]} />
              {m.ad_event_mode === 'online' ? null : <>
                <Field id="ad_event_place" label="Nome del luogo">{input('ad_event_place', { type: 'text' })}</Field>
                <Field id="ad_event_address" label="Indirizzo"><div className="ad-ev-inline">{input('ad_event_address', { type: 'text', onKeyDown: (e) => { if (e.key === 'Enter') { e.preventDefault(); find(); } } })}<button type="button" className="ad-btn" onClick={find} disabled={!m.ad_event_address && !m.ad_event_place}>Trova sulla mappa</button></div></Field>
                {m.ad_event_lat && m.ad_event_lng ? <><PinMap lat={m.ad_event_lat} lng={m.ad_event_lng} onMove={(lat, lng) => { set({ ad_event_lat: lat, ad_event_lng: lng }); setGeo('Segnaposto spostato.'); }} /><p role="status">{geo} <button type="button" className="ad-link" onClick={() => { set({ ad_event_lat: '', ad_event_lng: '' }); setGeo(''); }}>Togli la mappa</button></p></> : <div className="ad-ev-nomap" role="status">{geo || 'La mappa compare quando trovi l\'indirizzo.'}</div>}
              </>}
              {m.ad_event_mode !== 'person' || m.ad_event_status === 'online' ? <Field id="ad_event_link" label="Link per partecipare online" help={m.ad_event_booking ? 'Lo riceve per email solo chi prenota.' : 'Si vede nella pagina dell\'evento.'}>{input('ad_event_link', { type: 'url', placeholder: 'https://' })}</Field> : null}
            </Section>

            <Section title="Dettagli" text="Descrizione, categoria e colore, stato e visibilità nello slider.">
              <div className="ad-ev-field"><label htmlFor="ad-ev-content">Descrizione</label><TextEditor value={item.content} onChange={(content) => { if (content !== item.content) change({ content }); }} /></div>
              <Categories cats={cats} setCats={setCats} value={item.cats} onChange={(v) => change({ cats: v })} onError={error} />
              <Field id="ad-ev-tags" label="Tag (facoltativi)" help="Separati da una virgola."><input id="ad-ev-tags" type="text" value={item.tags || ''} onChange={(e) => change({ tags: e.target.value })} /></Field>
              <Field id="ad_event_price" label="Prezzo (facoltativo)" help="Solo informativo: qui non si paga.">{input('ad_event_price', { type: 'text' })}</Field>
              <div className="ad-ev-field"><span className="ad-ev-label">Stato</span><Segments label="Stato" value={m.ad_event_status} onChange={(v) => set({ ad_event_status: v })} options={C.statuses} /></div>
              <Switch id="ad_event_featured" checked={!!m.ad_event_featured} onChange={(v) => set({ ad_event_featured: v })}>In evidenza: compare nello slider</Switch>
            </Section>

            <Section title="Galleria" text="Le immagini compaiono nella pagina dell'evento e si richiamano in Bricks con il tag della galleria."><Gallery items={item.gallery} onChange={(gallery) => change({ gallery })} /></Section>

            {C.net ? <ShowOn item={item} change={change} /> : <Section title="Prenotazione" text="Posti disponibili e promemoria automatico via email.">
              <Switch id="ad_event_booking" checked={!!m.ad_event_booking} onChange={(v) => set({ ad_event_booking: v })}>Consenti le prenotazioni</Switch>
              {m.ad_event_booking ? <>
                <div className="ad-ev-two">
                  <Field id="ad_event_seats" label="Posti disponibili" help="Per ogni data. Vuoto = senza limite.">{input('ad_event_seats', { type: 'number', min: 0 })}</Field>
                  <Field id="ad_event_reminder" label="Promemoria via email">{select('ad_event_reminder', [['24', '24 ore prima'], ['48', '48 ore prima'], ['168', 'Una settimana prima'], ['0', 'Nessuno']])}</Field>
                  <Field id="ad_event_close" label="Chiudi le prenotazioni">{select('ad_event_close', [['0', 'All\'inizio dell\'evento'], ['1', '1 ora prima'], ['24', '24 ore prima'], ['48', '48 ore prima']])}</Field>
                </div>
                <p>Quando i posti arrivano a zero, nelle card compare da solo il badge Esaurito.</p>
              </> : null}
            </Section>}

            {fields.length || C.manage ? <Section title="Campi in più" text="Informazioni che ti servono in tutti gli eventi. Ognuna ha il suo tag per Bricks."><CustomFields fields={fields} setFields={setFields} meta={m} set={set} onError={error} /></Section> : null}
          </div>
        </main>
        <Preview item={item} cat={cat} />
      </div>
    </div>
  );
}

wp.domReady(() => {
  const root = document.getElementById('ad-events-app'), query = new URLSearchParams(location.search), event = query.get('evento');
  if (!root) return;
  createRoot(root).render(query.get('vista') === 'events-manager' && C.em ? <EventsManager Tabs={Tabs} Message={Message} api={api} home={C.url} /> : query.get('vista') === 'prenotazioni' && C.bookings ? <Bookings event={parseInt(event, 10) || 0} /> : event ? <EventEditor id={parseInt(event, 10) || 0} /> : <List />);
});
