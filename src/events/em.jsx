// Passaggio da Events Manager: cosa c'è, importazione, controlli, ritorno.
const { useState, useEffect } = wp.element;
const n = (count, one, many) => `${count.toLocaleString('it-IT')} ${count === 1 ? one : many}`;

function Links({ items }) {
  const [all, setAll] = useState(false);
  if (!items || !items.length) return null;
  return <ul className="ad-em-links">{(all ? items : items.slice(0, 5)).map((l, i) => <li key={i}>{l.url ? <a href={l.url}>{l.name || '(senza titolo)'}</a> : l.name}</li>)}{items.length > 5 && !all ? <li><button type="button" className="ad-link" onClick={() => setAll(true)}>Mostra tutti ({items.length})</button></li> : null}</ul>;
}

export function EventsManager({ Tabs, Message, api, home }) {
  const [plan, setPlan] = useState(null);
  const [message, setMessage] = useState(null);
  const [work, setWork] = useState(null);
  const [short, setShort] = useState(null);
  const fail = (e) => { setWork(null); setMessage({ error: true, text: e.message }); };
  useEffect(() => { api('events-em').then(setPlan, fail); }, []);

  const run = async () => {
    setMessage(null);
    setWork({ done: plan.count.done, total: plan.count.events });
    try {
      for (let r = {}; !r.finished;) {
        const before = r.done;
        r = await api('events-em', { action: 'run', nocountry });
        if (!r.finished && r.done === before) throw new Error('L\'importazione non va avanti. Ricarica la pagina e riprova.');
        setWork(r);
      }
      setPlan(await api('events-em'));
      setWork(null);
      setMessage({ text: 'Importazione finita, Yeah! Ora controlla e poi disattiva Events Manager.' });
    } catch (e) { fail(e); }
  };
  const repair = async () => {
    setMessage(null);
    setWork({ repair: true });
    try {
      let fixed = 0;
      for (let r = {}; !r.finished;) {
        r = await api('events-em', { action: 'repair', nocountry });
        if (!r.finished && !r.fixed) throw new Error('La correzione non va avanti. Ricarica la pagina e riprova.');
        fixed += r.fixed;
      }
      setPlan(await api('events-em'));
      setWork(null);
      setMessage({ text: `${n(fixed, 'evento corretto', 'eventi corretti')}, Yeah!` });
    } catch (e) { fail(e); }
  };
  const findMap = async () => {
    setMessage(null);
    let done = 0, found = 0;
    const total = plan.nomap;
    try {
      for (let left = total; left > 0;) {
        setWork({ map: true, total, done });
        const r = await api('events-em', { action: 'map' });
        found += r.found; done += 1; left = r.left;
        if (left > 0) await new Promise((ok) => setTimeout(ok, 1100));
      }
      setPlan(await api('events-em'));
      setWork(null);
      setMessage({ text: `Trovati ${found} indirizzi su ${total}. Gli altri si sistemano a mano nell'evento, con "Trova sulla mappa".` });
    } catch (e) { fail(e); }
  };
  const undo = () => {
    if (!confirm('Sposto nel cestino gli eventi e i modelli creati dall\'importazione, con le modifiche e le prenotazioni arrivate dopo. Gli originali di Events Manager restano. Procedo?')) return;
    api('events-em', { action: 'undo' }).then((r) => { setPlan(r); setMessage({ text: 'Importazione annullata. Gli eventi importati sono nel cestino.' }); }, fail);
  };

  const c = plan && plan.count;
  const nocountry = short === null ? !!(plan && plan.nocountry) : short;
  const fix = plan ? plan.repair : { places: 0, times: 0, country: 0, check: [] };
  const todo = fix.places + fix.times + (nocountry ? fix.country : 0);
  const country = (id) => <p className="ad-ev-switch"><input type="checkbox" role="switch" className="ad-switch" id={id} checked={nocountry} disabled={!!work} onChange={(e) => setShort(e.target.checked)} /><label htmlFor={id}>Lascia il paese fuori dagli indirizzi ({plan.country.join(', ')})</label></p>;
  const left = c ? c.events - c.done : 0;
  const things = c ? [
    n(c.events, 'evento', 'eventi') + (c.series ? `, di cui ${n(c.series, 'si ripete', 'si ripetono')}` : '') + ` (${n(c.dates, 'data', 'date')} in tutto)`,
    c.cats || c.tags ? [c.cats ? n(c.cats, 'categoria', 'categorie') : '', c.tags ? n(c.tags, 'tag', 'tag') : ''].filter(Boolean).join(' e ') : '',
    c.places ? n(c.places, 'luogo', 'luoghi') + ', con indirizzo e mappa dentro ogni evento' : '',
    c.bookings ? n(c.bookings, 'prenotazione', 'prenotazioni') : '',
    c.fields.length ? 'Campi in più: ' + c.fields.join(', ') : '',
    'Immagini, testi SEO, campi personalizzati, autore e lingua',
  ].filter(Boolean) : [];

  return (
    <div className="ad-panel-wide">
      <header className="ad-ev-head"><h1>Da Events Manager</h1></header>
      <Tabs current="em" />
      <Message value={message} />
      {!plan ? (message ? null : <p>Leggo gli eventi…</p>) : <>
        <section className="ad-card">
          <h2>1. Importa</h2>
          <p>Gli eventi vengono copiati qui. Gli originali non cambiano, quindi puoi sempre tornare indietro. Nessuna email parte.</p>
          <ul className="ad-em-list">{things.map((t) => <li key={t}>{t}</li>)}</ul>
          {plan.templates.length ? <><h3 className="ad-em-sub">Modelli di Bricks</h3><p>Di questi modelli si crea una copia per i nuovi eventi, con le stesse impostazioni. L'originale resta.</p><Links items={plan.templates} /></> : null}
          {plan.country.length && left ? country('ad-em-country') : null}
          {work && !work.map && !work.repair ? <div className="ad-em-work" role="status"><progress max={work.total || 1} value={work.done} aria-label="Importazione" /><span>{work.done} di {work.total}</span></div> : null}
          <p className="ad-actions">
            {left || !plan.finished ? <button type="button" className="ad-btn ad-btn-primary" disabled={!!work} onClick={run}>{work && !work.map && !work.repair ? 'Importo…' : c.done ? `Importa ${n(left, 'evento che manca', 'eventi che mancano')}` : 'Importa tutto'}</button> : <strong>{n(c.done, 'evento importato', 'eventi importati')}</strong>}
            {c.done && !work ? <button type="button" className="ad-link" onClick={undo}>Annulla l'importazione</button> : null}
          </p>
        </section>

        {c.done && (fix.places || fix.times || fix.country || fix.check.length) ? <section className="ad-card">
          <h2>Correggi gli eventi importati</h2>
          <p>Gli eventi restano gli stessi, con pagine e modelli. Quello che hai cambiato a mano non si tocca.</p>
          {fix.places || fix.times ? <ul className="ad-em-list">
            {fix.places ? <li>{n(fix.places, 'evento ha', 'eventi hanno')} una barra di troppo davanti all'apostrofo nel luogo</li> : null}
            {fix.times ? <li>{n(fix.times, 'evento segnato', 'eventi segnati')} "tutto il giorno" ma con un orario in Events Manager</li> : null}
          </ul> : null}
          {fix.country ? country('ad-em-country-fix') : null}
          {fix.places || fix.times || fix.country ? <p className="ad-actions"><button type="button" className="ad-btn ad-btn-primary" disabled={!!work || !todo} onClick={repair}>{work && work.repair ? 'Correggo…' : 'Correggi gli eventi importati'}</button></p> : null}
          {fix.check.length ? <><p>In Events Manager hanno un orario, ma qui li hai cambiati a mano. Controlla se l'orario serve:</p><Links items={fix.check} /></> : null}
        </section> : null}

        {plan.notes.length ? <section className="ad-card"><h2>Da sapere</h2>{plan.notes.map((note, i) => <div className="ad-em-note" key={i}><p>{note.text}</p><Links items={note.links} /></div>)}</section> : null}

        {plan.finished ? <section className="ad-card">
          <h2>2. Controlla</h2>
          <p><a href={home}>Guarda gli eventi</a>{plan.example ? <> e <a href={plan.example} target="_blank" rel="noreferrer">apri una pagina di prova</a></> : null}. {plan.active ? 'Finché Events Manager è attivo stanno a un indirizzo provvisorio, nascosto ai motori di ricerca.' : ''}</p>
          {plan.copies.length ? <><p>Copie dei modelli da controllare in Bricks:</p><Links items={plan.copies} /></> : null}
          {plan.nomap || (work && work.map) ? <><p>{n(plan.nomap, 'indirizzo non ha', 'indirizzi non hanno')} ancora il segnaposto. Posso cercarli su OpenStreetMap, uno al secondo: riceve solo gli indirizzi dei luoghi.</p>{work && work.map ? <div className="ad-em-work" role="status"><progress max={work.total} value={work.done} aria-label="Ricerca degli indirizzi" /><span>{work.done} di {work.total}</span></div> : null}<p><button type="button" className="ad-btn" disabled={!!work} onClick={findMap}>Trova gli indirizzi sulla mappa</button></p></> : null}
          <h2 className="ad-em-step">3. Disattiva Events Manager</h2>
          {plan.active ? <p>Quando tutto è a posto, disattivalo in <a href={plan.plugins}>Plugin</a>. Non eliminarlo subito: da quel momento i nuovi eventi prendono gli indirizzi di prima, che cominciano con <code>/{plan.slug}/</code>. Per tornare indietro basta riattivarlo.</p>
            : <p>Fatto, Yeah! Gli eventi hanno gli indirizzi di prima, che cominciano con <code>/{plan.slug}/</code>, e i link alle singole date portano all'evento giusto. Per tornare indietro riattiva Events Manager.</p>}
        </section> : null}
      </>}
    </div>
  );
}
