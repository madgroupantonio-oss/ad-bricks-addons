// Pannello Scene: elenco ed editor con anteprima, linea del tempo e proprietà dei livelli.
import { SAMPLE, blank, layer as newLayer, moveTo, value, withValue, startMobile, endOf } from './model.js';

const { useState, useEffect, useMemo, useRef, createRoot } = wp.element;
const C = window.AD_SCENE_ADMIN;
const TYPES = { text: 'Testo', image: 'Immagine', svg: 'SVG', shape: 'Forma' };
const DEVICES = { '': ['Computer', 1280], t: ['Tablet', 820], m: ['Telefono', 390] };

const api = (path, data, method) => wp.apiFetch({ path: '/ad-addons/v1/' + path, ...(data || method ? { method: method || 'POST', data } : {}) });
const link = (id) => `${C.url}&scena=${id}`;
const round = (n, step = 1) => Math.round(n / step) * step;
const tidy = (n) => +n.toFixed(2);

function Message({ value: m }) {
  return <div role="status" aria-live="polite">{m ? <p className={m.error ? 'ad-error' : 'ad-okay'}>{m.text}</p> : null}</div>;
}

function Copy({ id }) {
  const [done, setDone] = useState(false);
  const code = `[ad_scene id="${id}"]`;
  const copy = async () => {
    try { await navigator.clipboard.writeText(code); } catch (e) { prompt('Copia questo codice:', code); return; }
    setDone(true);
    setTimeout(() => setDone(false), 2000);
  };
  return <button type="button" className="ad-btn ad-sc-code" onClick={copy}><code>{code}</code> {done ? 'Copiato' : 'Copia'}</button>;
}

/* ---------- Elenco ---------- */

function List() {
  const [trash, setTrash] = useState(false);
  const [rows, setRows] = useState(null);
  const [message, setMessage] = useState(null);
  const fail = (e) => setMessage({ error: true, text: e.message });
  const load = () => api('scenes' + (trash ? '?view=trash' : '')).then(setRows, fail);
  useEffect(() => { setRows(null); load(); }, [trash]);
  const act = (promise, text) => promise.then(() => { setMessage({ text }); load(); }, fail);
  return (
    <div className="ad-panel-wide">
      <header className="ad-sc-head"><h1>{trash ? 'Scene nel cestino' : 'Scene'}</h1>{trash ? null : <a className="ad-btn ad-btn-primary" href={link('nuova')}>Nuova scena</a>}</header>
      <p className="ad-intro">Incolla il codice di una scena in una pagina, con qualsiasi tema. Con più numeri separati da una virgola le scene si alternano: <code>[ad_scene id="1,2" hold="4"]</code>.</p>
      <Message value={message} />
      {!rows ? <p>Carico le scene…</p> : (
        <div className="ad-card">
          {rows.map((s) => (
            <article className="ad-sc-row" key={s.id}>
              <div><h2>{trash ? s.title : <a href={link(s.id)}>{s.title}</a>}</h2><p>{s.layers} {s.layers === 1 ? 'livello' : 'livelli'} · {s.date}</p></div>
              {trash
                ? <button type="button" className="ad-link" onClick={() => act(api(`scenes/${s.id}/restore`, {}), 'Scena ripristinata.')}>Ripristina</button>
                : <>
                  <Copy id={s.id} />
                  <button type="button" className="ad-link" onClick={() => act(api(`scenes/${s.id}/duplicate`, {}), 'Copia creata.')}>Duplica</button>
                  <button type="button" className="ad-link" onClick={() => confirm(`Sposto "${s.title}" nel cestino? Sparisce dalle pagine dove l'hai messa.`) && act(api('scenes/' + s.id, null, 'DELETE'), 'Scena nel cestino.')}>Cestina</button>
                </>}
            </article>
          ))}
          {rows.length ? null : <p className="ad-empty">{trash ? 'Il cestino è vuoto.' : 'Non ci sono ancora scene.'}</p>}
        </div>
      )}
      <p><button type="button" className="ad-link" onClick={() => setTrash(!trash)}>{trash ? 'Torna alle scene' : 'Cestino'}</button></p>
    </div>
  );
}

/* ---------- Campi ---------- */

let ids = 0;
function Field({ label, help, children }) {
  const [id] = useState(() => 'ad-sc-' + ++ids);
  return <div className="ad-sc-field"><label htmlFor={id}>{label}</label>{children(id)}{help ? <p>{help}</p> : null}</div>;
}
function Num({ label, value: v, onChange, help, ...rest }) {
  // Il testo resta com'è mentre si scrive: "0." e "-" non sono ancora numeri.
  const [text, setText] = useState(null);
  return (
    <Field label={label} help={help}>{(id) => (
      <input id={id} type="number" step="any" {...rest} value={text !== null ? text : v ?? ''}
        onChange={(e) => { setText(e.target.value); onChange(e.target.value === '' ? '' : +e.target.value); }} onBlur={() => setText(null)} />
    )}</Field>
  );
}
function Text({ label, value: v, onChange, help, area, ...rest }) {
  const Tag = area ? 'textarea' : 'input';
  return <Field label={label} help={help}>{(id) => <Tag id={id} type={area ? undefined : 'text'} {...rest} value={v || ''} onChange={(e) => onChange(e.target.value)} />}</Field>;
}
function Select({ label, value: v, onChange, options, help }) {
  return <Field label={label} help={help}>{(id) => <select id={id} value={v ?? ''} onChange={(e) => onChange(e.target.value)}>{options.map(([k, text]) => <option key={k} value={k}>{text}</option>)}</select>}</Field>;
}
function Check({ label, value: v, onChange, help }) {
  const [id] = useState(() => 'ad-sc-' + ++ids);
  return <div className="ad-sc-check"><input id={id} type="checkbox" checked={!!v} onChange={(e) => onChange(e.target.checked ? 1 : 0)} /><label htmlFor={id}>{label}{help ? <small>{help}</small> : null}</label></div>;
}
function Color({ label, value: v, onChange }) {
  return (
    <Field label={label} help="Esadecimale, rgb() o var(--nome).">{(id) => (
      <span className="ad-sc-color"><input type="color" aria-label={label + ': scegli'} value={/^#[0-9a-f]{6}$/i.test(v || '') ? v : '#000000'} onChange={(e) => onChange(e.target.value)} /><input id={id} type="text" value={v || ''} placeholder="Nessuno" onChange={(e) => onChange(e.target.value)} /></span>
    )}</Field>
  );
}
function Media({ label, id, images, onPick, onClear }) {
  const open = () => {
    const frame = wp.media({ multiple: false, library: { type: 'image' } });
    frame.on('select', () => { const i = frame.state().get('selection').first().toJSON(); onPick(i.id, ((i.sizes && i.sizes.thumbnail) || i).url, i); });
    frame.open();
  };
  return <div className="ad-sc-field"><span className="ad-sc-label">{label}</span><div className="ad-sc-media">{id ? <img src={images[id] || ''} alt="" /> : null}<button type="button" className="ad-btn" onClick={open}>{id ? 'Cambia' : 'Scegli'}</button>{id ? <button type="button" className="ad-link" onClick={onClear}>Togli</button> : null}</div></div>;
}

/** Campi creati dall'elenco di options.php, gli stessi che si vedono in Bricks. */
function Options({ options, values, onChange }) {
  const shown = ([key, o]) => {
    const when = o[2];
    if (!when) return true;
    const current = values[when[0]] ?? '';
    return Array.isArray(when[2]) ? !when[2].includes(current) : current !== when[2];
  };
  return Object.entries(options).filter(shown).map(([key, o]) => {
    const props = { label: o[1], value: values[key], help: o.desc, onChange: (v) => onChange(key, v) };
    let field;
    if (o[0] === 'select') field = <Select {...props} options={[['', o[3]], ...Object.entries(o[4]).filter(([k]) => !(key === 'trigger' && k === 'view') && !(key === 'ease' && k === 'soft'))]} />;
    else if (o[0] === 'checkbox') field = <Check {...props} />;
    else if (o[0] === 'path') field = <Text {...props} area rows="3" placeholder={o[3]} />;
    else field = <Num {...props} placeholder={o[3]} {...(o[4] || {})} step="any" />;
    return <div key={key} className={o[0] === 'number' ? 'is-half' : ''}>{o.head ? <h3>{o.head}</h3> : null}{field}</div>;
  });
}

/* ---------- Editor ---------- */

function Editor({ id }) {
  const [item, setItem] = useState(null);
  const [message, setMessage] = useState(null);
  useEffect(() => {
    if (id === 'nuova') setItem({ id: 0, title: '', data: null, images: {} });
    else api('scenes/' + id).then(setItem, (e) => setMessage({ error: true, text: e.message }));
  }, []);
  if (!item) return message ? <Message value={message} /> : <p>Carico la scena…</p>;
  if (!item.data) {
    const start = (data) => setItem({ ...item, data });
    return (
      <div className="ad-panel-wide">
        <header className="ad-sc-head"><h1>Nuova scena</h1></header>
        <div className="ad-sc-start">
          <button type="button" className="ad-card" onClick={() => start(blank())}><strong>Vuota</strong><span>Aggiungi tu i livelli.</span></button>
          <button type="button" className="ad-card" onClick={() => start(SAMPLE())}><strong>Da un esempio</strong><span>Forme, un testo e un SVG già animati, da modificare per capire come funziona.</span></button>
        </div>
        <p><a href={C.url}>Torna alle scene</a></p>
      </div>
    );
  }
  return <Workbench item={item} />;
}

function Workbench({ item }) {
  const [saved, setSaved] = useState(item.id);
  const [title, setTitle] = useState(item.title);
  const [data, setData] = useState(item.data);
  const [images, setImages] = useState(item.images || {});
  const [picked, setPicked] = useState(null);
  const [device, setDevice] = useState('');
  const [dirty, setDirty] = useState(!item.id);
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState(null);
  const [time, setTime] = useState(() => endOf(item.data)); // Si apre sulla fine, dove i livelli ci sono tutti.
  const [playing, setPlaying] = useState(false);
  const past = useRef([]);
  const last = useRef(0);
  const stage = useRef(null);

  // Le modifiche ravvicinate contano come una sola per "Annulla".
  const change = (next) => {
    const now = Date.now();
    if (now - last.current > 600) past.current = [...past.current.slice(-49), data];
    last.current = now;
    setData(next);
    setDirty(true);
  };
  const undo = () => {
    if (!past.current.length) return;
    setData(past.current.pop());
    last.current = 0;
    setDirty(true);
  };
  const setLayer = (i, layer) => change({ ...data, layers: data.layers.map((l, n) => (n === i ? layer : l)) });
  const index = data.layers.findIndex((l) => l.id === picked);
  const total = useMemo(() => endOf(data), [data]);

  useEffect(() => {
    const leave = (e) => { if (dirty) e.preventDefault(); };
    addEventListener('beforeunload', leave);
    return () => removeEventListener('beforeunload', leave);
  }, [dirty]);

  const save = () => {
    setBusy(true);
    setMessage(null);
    api('scenes' + (saved ? '/' + saved : ''), { title, data }).then((r) => {
      if (!saved) history.replaceState(null, '', link(r.id));
      setSaved(r.id);
      setTitle(r.title);
      setDirty(false);
      setMessage({ text: 'Scena salvata.' });
    }, (e) => setMessage({ error: true, text: e.message })).then(() => setBusy(false));
  };
  const keys = (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key === 's') { e.preventDefault(); if (!busy) save(); }
    if ((e.ctrlKey || e.metaKey) && e.key === 'z' && !e.target.matches('input,textarea')) { e.preventDefault(); undo(); }
  };

  const add = (type) => { const l = newLayer(type, data); const next = { ...data, layers: [...data.layers, l] }; change(next); setPicked(l.id); setPlaying(false); setTime(endOf(next)); };
  const seek = (t) => { setPlaying(false); setTime(t); stage.current?.seek(t); };

  return (
    <div onKeyDown={keys}>
      <div className="ad-sc-bar">
        <a href={C.url} aria-label="Torna alle scene">←</a>
        <input type="text" aria-label="Nome della scena" placeholder="Nome della scena" value={title} onChange={(e) => { setTitle(e.target.value); setDirty(true); setMessage(null); }} />
        <span className="ad-sc-state">{dirty ? 'Da salvare' : 'Salvata'}</span>
        <button type="button" className="ad-btn" onClick={undo} disabled={!past.current.length}>Annulla modifica</button>
        {saved ? <Copy id={saved} /> : null}
        <button type="button" className="ad-btn ad-btn-primary" onClick={save} disabled={busy}>{busy ? 'Salvo…' : 'Salva'}</button>
      </div>
      <Message value={message} />
      <div className="ad-sc-layout">
        <main>
          <div className="ad-sc-tools">
            <div className="ad-seg" role="group" aria-label="Dispositivo">{Object.entries(DEVICES).map(([k, [text]]) => <button type="button" key={k} aria-pressed={k === device} onClick={() => setDevice(k)}>{text}</button>)}</div>
            <div className="ad-seg" role="group" aria-label="Aggiungi un livello">{Object.entries(TYPES).map(([k, text]) => <button type="button" key={k} onClick={() => add(k)}>+ {text}</button>)}</div>
          </div>
          <Stage ref={stage} data={data} device={device} picked={picked} onPick={setPicked} onTime={setTime} onEnd={() => setPlaying(false)} time={time} playing={playing}
            onMove={(layerId, x, y) => { const i = data.layers.findIndex((l) => l.id === layerId); setLayer(i, withValue(withValue(data.layers[i], device, 'x', x), device, 'y', y)); }} />
          <Timeline data={data} total={total} time={time} playing={playing} picked={picked} onPick={setPicked} onSeek={seek} onChange={change}
            onPlay={() => { if (playing) { setPlaying(false); stage.current?.pause(); } else { setPlaying(true); stage.current?.play(time >= total - 0.01 ? 0 : time); } }} />
        </main>
        <aside className="ad-card">
          {index < 0
            ? <SceneFields data={data} device={device} change={change} images={images} setImages={setImages} />
            : <LayerFields key={picked + device} layer={data.layers[index]} device={device} data={data} images={images} setImages={setImages} onChange={(l) => setLayer(index, l)} onClose={() => setPicked(null)} />}
        </aside>
      </div>
    </div>
  );
}

/** Anteprima: una pagina vera del sito dentro un riquadro, così caratteri e colori sono quelli del tema. */
const Stage = wp.element.forwardRef(function Stage({ data, device, picked, onPick, onMove, onTime, onEnd, time, playing }, ref) {
  const frame = useRef(null);
  const box = useRef(null);
  const engine = useRef(null);
  const now = useRef({});
  now.current = { picked, onPick, onMove, onTime, onEnd, time, playing, data, device };
  const [ready, setReady] = useState(false);
  const [size, setSize] = useState({ k: 1, h: 300 });
  const [error, setError] = useState('');
  const width = DEVICES[device][1];
  const doc = () => frame.current?.contentDocument;

  const measure = () => {
    const root = doc()?.querySelector('.ad-scene');
    if (!root || !box.current) return;
    setSize({ k: Math.min(1, box.current.clientWidth / width), h: Math.max(60, root.offsetHeight) });
  };
  useEffect(() => {
    const watch = new ResizeObserver(measure);
    watch.observe(box.current);
    measure();
    return () => watch.disconnect();
  }, [width]);

  const mark = () => doc()?.querySelectorAll('.ad-l').forEach((el) => el.classList.toggle('is-picked', el.dataset.id === now.current.picked));
  useEffect(mark, [picked]);

  // Il disegno lo fa il server, lo stesso che si vedrà sul sito.
  useEffect(() => {
    if (!ready) return;
    let old = false;
    const t = setTimeout(() => api('scene-preview', { data }).then(({ html }) => {
      if (old || !doc()) return;
      setError('');
      engine.current?.destroy();
      doc().getElementById('ad-preview').innerHTML = html;
      const win = frame.current.contentWindow;
      const scene = new win.adScene.Scene(doc().querySelector('.ad-scene'), { manual: true, once: true, force: true });
      engine.current = scene;
      scene.onTime = (at) => now.current.onTime(at);
      scene.onEnd = () => now.current.onEnd();
      const at = Math.min(now.current.time, scene.total);
      if (now.current.playing) { scene.play(0); scene.elapsed = at; } else { scene.asleep = true; scene.seek(at); }
      mark();
      measure();
    }, (e) => !old && setError(e.message)), 180);
    return () => { old = true; clearTimeout(t); };
  }, [data, ready]);
  useEffect(() => { const t = setTimeout(measure, 60); return () => clearTimeout(t); }, [device]);

  wp.element.useImperativeHandle(ref, () => ({
    // Da ferma si fermano anche i movimenti continui, così si lavora con calma.
    seek: (t) => { const s = engine.current; if (s) { s.asleep = true; s.pause(); s.seek(t); } },
    pause: () => { const s = engine.current; if (s) { s.asleep = true; s.pause(); } },
    play: (from) => { const s = engine.current; if (s) { s.asleep = false; s.play(0); s.elapsed = from; } },
  }));

  const loaded = () => {
    const d = doc();
    if (!d || !frame.current.contentWindow.adScene) { setError('L\'anteprima non si apre: un altro plugin blocca la pagina o la reindirizza.'); return; }
    d.addEventListener('click', (e) => e.preventDefault());
    d.addEventListener('dragstart', (e) => e.preventDefault());
    d.addEventListener('pointerdown', (e) => {
      // Un livello trasparente non deve rubare la presa a quello che si vede sotto.
      const hit = d.elementsFromPoint(e.clientX, e.clientY).map((el) => el.closest('.ad-l')).filter(Boolean);
      const el = hit.find((h) => h.dataset.id === now.current.picked) || hit[0];
      now.current.onPick(el ? el.dataset.id : null);
      if (!el) return;
      const { device: dev, data: all } = now.current;
      const l = all.layers.find((n) => n.id === el.dataset.id);
      if (!l) return;
      const k = d.querySelector('.ad-stage').getBoundingClientRect().width / d.querySelector('.ad-stage').offsetWidth;
      const from = [value(l, dev, 'x') || 0, value(l, dev, 'y') || 0];
      let to = null;
      const move = (m) => {
        const dx = (m.clientX - e.clientX) / k, dy = (m.clientY - e.clientY) / k;
        if (!to && Math.hypot(dx, dy) < 4) return;
        to = [round(from[0] + dx), round(from[1] + dy)];
        el.style.setProperty('--ad-x', to[0] + 'px');
        el.style.setProperty('--ad-y', to[1] + 'px');
      };
      const up = () => {
        d.removeEventListener('pointermove', move);
        d.removeEventListener('pointerup', up);
        d.removeEventListener('pointercancel', up);
        if (to) now.current.onMove(l.id, to[0], to[1]);
      };
      d.addEventListener('pointermove', move);
      d.addEventListener('pointerup', up);
      d.addEventListener('pointercancel', up);
    });
    setReady(true);
  };

  return (
    <div className="ad-sc-stage" ref={box} style={{ height: size.h * size.k }}>
      {error ? <p className="ad-error" role="alert">{error}</p> : null}
      <iframe ref={frame} title="Anteprima della scena" src={C.preview} onLoad={loaded} style={{ width, height: size.h, transform: `translateX(-50%) scale(${size.k})` }} />
    </div>
  );
});

/* ---------- Linea del tempo ---------- */

function Timeline({ data, total, time, playing, picked, onPick, onSeek, onPlay, onChange }) {
  const span = Math.max(total, 1);
  const layers = data.layers;
  const put = (i, layer) => onChange({ ...data, layers: layers.map((l, n) => (n === i ? layer : l)) });
  const pct = (n) => (Math.min(n, span) / span) * 100 + '%';

  const grab = (e, i, mode) => {
    e.preventDefault();
    e.stopPropagation();
    onPick(layers[i].id);
    const track = e.currentTarget.closest('.ad-sc-track').clientWidth;
    const c = layers[i].c, x = e.clientX;
    const start = +(c.start || 0), dur = +(c.dur || 0.8), end = +(c.end ?? 3), outDur = +(c.outDur || 0.6);
    let latest = null;
    const move = (m) => {
      const d = ((m.clientX - x) / track) * span;
      const next = { ...c };
      if (mode === 'in') next.start = tidy(Math.max(0, round(start + d, 0.1)));
      if (mode === 'dur') next.dur = tidy(Math.max(0.1, round(dur + d, 0.1)));
      if (mode === 'out') next.end = tidy(Math.max(0, round(end + d, 0.1)));
      if (mode === 'outDur') next.outDur = tidy(Math.max(0.1, round(outDur + d, 0.1)));
      if (JSON.stringify(next) === latest) return;
      latest = JSON.stringify(next);
      put(i, { ...layers[i], c: next });
    };
    const up = () => { removeEventListener('pointermove', move); removeEventListener('pointerup', up); removeEventListener('pointercancel', up); };
    addEventListener('pointermove', move);
    addEventListener('pointerup', up);
    addEventListener('pointercancel', up);
  };
  const shift = (i, by) => { const j = i + by; if (j < 0 || j >= layers.length) return; const next = [...layers]; [next[i], next[j]] = [next[j], next[i]]; onChange({ ...data, layers: next }); };
  const copy = (i) => { const l = { ...layers[i], id: newLayer('text', data).id, name: (layers[i].name || '') + ' (copia)', x: (layers[i].x || 0) + 20, y: (layers[i].y || 0) + 20 }; onChange({ ...data, layers: [...layers.slice(0, i + 1), l, ...layers.slice(i + 1)] }); onPick(l.id); };

  return (
    <section className="ad-card ad-sc-time" aria-label="Linea del tempo">
      <div className="ad-sc-play">
        <button type="button" className="ad-btn ad-btn-primary" onClick={onPlay}>{playing ? 'Pausa' : 'Play'}</button>
        <input type="range" aria-label="Istante" min="0" max={total} step="0.01" value={Math.min(time, total)} onChange={(e) => onSeek(+e.target.value)} />
        <output>{time.toFixed(1)} / {total.toFixed(1)} s</output>
      </div>
      {/* Il livello più in alto nella lista è quello davanti. */}
      {[...layers.keys()].reverse().map((i) => {
        const l = layers[i], c = l.c, name = l.name || TYPES[l.type];
        return (
          <div className={'ad-sc-line' + (l.id === picked ? ' is-picked' : '')} key={l.id}>
            <button type="button" className="ad-sc-name" aria-pressed={l.id === picked} onClick={() => onPick(l.id)}>{name}</button>
            <div className="ad-sc-track">
              <i style={{ left: pct(c.in ? +(c.start || 0) : 0), right: `calc(100% - ${pct(c.out ? +(c.end ?? 3) : span)})` }} />
              {c.in ? <b title="Ingresso" style={{ left: pct(+(c.start || 0)), width: pct(+(c.dur || 0.8)) }} onPointerDown={(e) => grab(e, i, 'in')}><span onPointerDown={(e) => grab(e, i, 'dur')} /></b> : null}
              {c.out ? <b className="is-out" title="Uscita" style={{ left: pct(+(c.end ?? 3)), width: pct(+(c.outDur || 0.6)) }} onPointerDown={(e) => grab(e, i, 'out')}><span onPointerDown={(e) => grab(e, i, 'outDur')} /></b> : null}
              <em style={{ left: pct(time) }} />
            </div>
            <span className="ad-sc-acts">
              <button type="button" aria-label={`Porta avanti ${name}`} title="Porta avanti" disabled={i === layers.length - 1} onClick={() => shift(i, 1)}>↑</button>
              <button type="button" aria-label={`Porta indietro ${name}`} title="Porta indietro" disabled={!i} onClick={() => shift(i, -1)}>↓</button>
              <button type="button" aria-label={`Duplica ${name}`} title="Duplica" onClick={() => copy(i)}>⧉</button>
              <button type="button" aria-label={`Elimina ${name}`} title="Elimina" onClick={() => { onChange({ ...data, layers: layers.filter((_, n) => n !== i) }); if (l.id === picked) onPick(null); }}>×</button>
            </span>
          </div>
        );
      })}
      {layers.length ? null : <p className="ad-empty">Aggiungi il primo livello con i pulsanti sopra l'anteprima.</p>}
    </section>
  );
}

/* ---------- Proprietà ---------- */

function SceneFields({ data, device, change, images, setImages }) {
  const s = data.set;
  const put = (key, v) => change({ ...data, set: { ...s, [key]: v } });
  const own = device ? s[device] : s;
  const size = (key, v) => (device ? put(device, { ...s[device], [key]: v }) : put(key, v));
  return (
    <>
      <h2>Scena</h2>
      <p>Clicca un livello nell'anteprima o nella linea del tempo per modificarlo.</p>
      {device && !own ? (
        <div className="ad-sc-note"><p>Su questo dispositivo la scena è quella del computer, rimpicciolita. I testi piccoli possono diventare illeggibili.</p><button type="button" className="ad-btn" onClick={() => change(startMobile(data, device))}>Disponi i livelli per {DEVICES[device][0].toLowerCase()}</button></div>
      ) : (
        <div className="ad-sc-two"><Num label="Larghezza (px)" min="50" value={own.w} onChange={(v) => size('w', v)} /><Num label="Altezza (px)" min="20" value={own.h} onChange={(v) => size('h', v)} /></div>
      )}
      <Text label="Altezza sulla pagina" placeholder="In proporzione" value={s['height' + device]} onChange={(v) => put('height' + device, v)} help="Vuota segue le proporzioni. Ad esempio 100svh per lo schermo intero, o 500px." />
      <Select label="Se le proporzioni sono diverse" value={s.cover ? '1' : ''} onChange={(v) => put('cover', v ? 1 : 0)} options={[['', 'Mostra tutta la scena'], ['1', 'Riempi, tagliando i bordi']]} />
      <Color label="Sfondo" value={s.bg} onChange={(v) => put('bg', v)} />
      <Media label="Immagine di sfondo" id={s.image} images={images} onPick={(id, url) => { setImages({ ...images, [id]: url }); put('image', id); }} onClear={() => put('image', 0)} />
      <Check label="I livelli possono uscire dai bordi" value={s.show} onChange={(v) => put('show', v)} />
      <Text label="Descrizione per chi usa un lettore di schermo" value={s.label} onChange={(v) => put('label', v)} />
      <h3>Tempo e movimento</h3>
      <div className="ad-sc-options"><Options options={C.scene} values={s.c} onChange={(k, v) => put('c', { ...s.c, [k]: v })} /></div>
    </>
  );
}

function LayerFields({ layer: l, device, data, images, setImages, onChange, onClose }) {
  const [tab, setTab] = useState('content');
  const put = (key, v) => onChange({ ...l, [key]: v });
  const at = (key, v) => onChange(withValue(l, device, key, v));
  const num = (label, key, rest) => <Num label={label} value={value(l, device, key)} onChange={(v) => at(key, v)} {...rest} />;
  const hidden = device ? !!(l[device] && l[device].hide) : !!l.hide;
  const side = (x, y) => onChange(moveTo(l, device, data, x, y));
  return (
    <>
      <header className="ad-sc-side"><h2>{l.name || TYPES[l.type]}</h2><button type="button" className="ad-link" onClick={onClose}>Opzioni della scena</button></header>
      <div className="ad-seg" role="group" aria-label="Proprietà">{[['content', 'Contenuto'], ['place', 'Posizione'], ['move', 'Movimento']].map(([k, text]) => <button type="button" key={k} aria-pressed={k === tab} onClick={() => setTab(k)}>{text}</button>)}</div>
      {tab === 'content' ? (
        <>
          <Text label="Nome del livello" value={l.name} onChange={(v) => put('name', v)} help="Lo vedi solo qui." />
          {l.type === 'text' ? (
            <>
              <Text label="Testo" area rows="3" value={l.text} onChange={(v) => put('text', v)} help="Puoi usare <strong> e <em>." />
              <div className="ad-sc-two">
                <Select label="Tipo" value={l.tag} onChange={(v) => put('tag', v)} options={[['p', 'Paragrafo'], ['h1', 'Titolo H1'], ['h2', 'Titolo H2'], ['h3', 'Titolo H3'], ['h4', 'Titolo H4']]} />
                {num('Grandezza (px)', 's', { min: 1 })}
                <Select label="Peso" value={l.weight} onChange={(v) => put('weight', v)} options={[['', 'Del tema'], ...[300, 400, 500, 600, 700, 800, 900].map((w) => [w, w])]} />
                <Num label="Interlinea" value={l.lead} min="0.5" max="4" placeholder="1.15" onChange={(v) => put('lead', v)} />
                <Select label="Allineamento" value={l.align} onChange={(v) => put('align', v)} options={[['', 'Sinistra'], ['center', 'Centro'], ['right', 'Destra']]} />
                <Num label="Spazio interno (px)" value={l.pad} min="0" onChange={(v) => put('pad', v)} />
              </div>
              <Text label="Carattere" value={l.font} placeholder="Del tema" onChange={(v) => put('font', v)} help="Il nome di un carattere già caricato dal sito." />
              <Color label="Colore del testo" value={l.color} onChange={(v) => put('color', v)} />
            </>
          ) : null}
          {l.type === 'image' ? (
            <>
              <Media label="Immagine" id={l.image} images={images} onPick={(id, url, i) => { setImages({ ...images, [id]: url }); onChange({ ...l, image: id, ...(l.h || !i.width ? {} : { h: round(((l.w || 400) * i.height) / i.width) }) }); }} onClear={() => put('image', 0)} />
              <Text label="Testo alternativo" value={l.alt} onChange={(v) => put('alt', v)} help="Vuoto usa quello della libreria media." />
              <Select label="Adattamento" value={l.fit} onChange={(v) => put('fit', v)} options={[['cover', 'Riempi il riquadro'], ['contain', 'Mostra tutta']]} />
            </>
          ) : null}
          {l.type === 'svg' ? <><Text label="Codice SVG" area rows="8" spellCheck={false} value={l.svg} onChange={(v) => put('svg', v)} help="Per il disegno del tracciato servono linee con stroke." /><Color label="Colore (currentColor)" value={l.color} onChange={(v) => put('color', v)} /></> : null}
          {l.type === 'shape' ? <Select label="Forma" value={l.shape} onChange={(v) => put('shape', v)} options={[['rect', 'Rettangolo'], ['ellipse', 'Cerchio o ellisse']]} /> : null}
          {l.type !== 'svg' ? <Color label={l.type === 'shape' ? 'Colore' : 'Sfondo'} value={l.fill} onChange={(v) => put('fill', v)} /> : null}
          {l.type !== 'svg' && l.shape !== 'ellipse' ? <Num label="Angoli arrotondati (px)" min="0" value={l.radius} onChange={(v) => put('radius', v)} /> : null}
          <Num label="Opacità (da 0 a 1)" min="0" max="1" value={l.alpha} placeholder="1" onChange={(v) => put('alpha', v)} />
          <Text label="Link" value={l.link} placeholder="https://" onChange={(v) => put('link', v)} />
          {l.link ? <Check label="Apri in una nuova scheda" value={l.blank} onChange={(v) => put('blank', v)} /> : null}
        </>
      ) : null}
      {tab === 'place' ? (
        <>
          {device ? <p>I valori valgono solo per {DEVICES[device][0].toLowerCase()}. Se svuoti un campo torna quello del dispositivo più grande.</p> : null}
          <div className="ad-sc-two">{num('Da sinistra (px)', 'x')}{num('Dall\'alto (px)', 'y')}{num('Larghezza (px)', 'w', { min: 0, placeholder: 'Automatica' })}{num('Altezza (px)', 'h', { min: 0, placeholder: 'Automatica' })}</div>
          <div className="ad-sc-field"><span className="ad-sc-label">Allinea alla scena</span><div className="ad-sc-align">
            {[['Sinistra', 0], ['Centro', 0.5], ['Destra', 1]].map(([t, n]) => <button type="button" className="ad-btn" key={t} disabled={n && !value(l, device, 'w')} onClick={() => side(n, null)}>{t}</button>)}
            {[['In alto', 0], ['A metà', 0.5], ['In basso', 1]].map(([t, n]) => <button type="button" className="ad-btn" key={t} disabled={n && !value(l, device, 'h')} onClick={() => side(null, n)}>{t}</button>)}
          </div><p>Centro, destra, metà e basso servono larghezza e altezza scritte.</p></div>
          <Num label="Rotazione (gradi)" value={l.r} onChange={(v) => put('r', v)} />
          <Check label={`Nascondi su ${DEVICES[device][0].toLowerCase()}`} value={hidden} onChange={(v) => (device ? onChange({ ...l, [device]: { ...l[device], hide: v } }) : put('hide', v))} />
        </>
      ) : null}
      {tab === 'move' ? <div className="ad-sc-options"><Options options={C.layer} values={l.c} onChange={(k, v) => put('c', { ...l.c, [k]: v })} /></div> : null}
    </>
  );
}

wp.domReady(() => {
  const id = new URLSearchParams(location.search).get('scena');
  createRoot(document.getElementById('ad-scenes-app')).render(id ? <Editor id={id} /> : <List />);
});
