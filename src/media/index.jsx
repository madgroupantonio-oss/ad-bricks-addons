// Pannello "Immagini WebP e video WebM" e riquadro che converte i video appena caricati.
import { bytes, saved } from './size.js';

const { useState, useEffect, useRef, createRoot } = wp.element;
const D = window.AD_MEDIA;
const api = (path, options = {}) => wp.apiFetch({ path: `/ad-addons/v1/media/${path}`, ...options });

const WHY = {
  https: 'Per convertire i video il sito deve essere aperto in https.',
  browser: 'Questo browser non sa creare video WebM. Apri questa pagina con Chrome o Edge sul computer.',
};

const load = () => import(D.converter);

/** Converte un video e manda il risultato al sito, a pezzi. */
async function run(video, signal, onProgress) {
  const { convert } = await load();
  const blob = await convert({ url: video.url, size: video.size, quality: D.quality, height: D.height, signal, onProgress: (p) => onProgress(p * 0.95) });
  if (!blob) return api(`videos/${video.id}?state=none`, { method: 'POST' });
  let answer;
  for (let offset = 0; offset < blob.size; offset += D.chunk) {
    if (signal.aborted) throw new Error('stop');
    const last = offset + D.chunk >= blob.size;
    answer = await api(`videos/${video.id}?offset=${offset}${last ? '&last=1' : ''}`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/octet-stream' },
      body: blob.slice(offset, offset + D.chunk),
    });
    onProgress(0.95 + (0.05 * offset) / blob.size);
  }
  return answer;
}

/** Coda dei video: uno per volta, con avviso se si lascia la pagina. */
function useQueue(onDone) {
  const [state, setState] = useState({}); // id: { step: wait | run | done | none | error, p, before, after }
  const queue = useRef([]);
  const job = useRef(null);
  const set = (id, value) => setState((all) => ({ ...all, [id]: value }));

  const next = async () => {
    const video = queue.current.shift();
    if (!video) return;
    const control = new AbortController();
    job.current = { video, control };
    set(video.id, { step: 'run', p: 0 });
    try {
      const answer = await run(video, control.signal, (p) => set(video.id, { step: 'run', p }));
      set(video.id, { ...answer, step: answer.state });
    } catch (e) {
      set(video.id, control.signal.aborted ? undefined : { step: 'error', text: e.code ? e.message : '' });
    }
    job.current = null;
    onDone?.();
    next();
  };
  const add = (videos) => {
    const fresh = videos.filter((v) => job.current?.video.id !== v.id && !queue.current.some((q) => q.id === v.id));
    queue.current.push(...fresh);
    fresh.forEach((v) => set(v.id, { step: 'wait' }));
    if (!job.current) next();
  };
  const stop = () => {
    queue.current.forEach((v) => set(v.id, undefined));
    queue.current = [];
    job.current?.control.abort();
  };
  const busy = Object.values(state).some((s) => s && ['wait', 'run'].includes(s.step));

  useEffect(() => {
    if (!busy) return undefined;
    const warn = (e) => e.preventDefault();
    window.addEventListener('beforeunload', warn);
    return () => window.removeEventListener('beforeunload', warn);
  }, [busy]);

  return { state, add, stop, busy };
}

const percent = (p) => `${Math.round(p * 100)}%`;

function Outcome({ s }) {
  if (!s) return null;
  if (s.step === 'wait') return 'In attesa';
  if (s.step === 'run') return `Conversione ${percent(s.p)}`;
  if (s.step === 'done') return `Fatto: da ${bytes(s.before)} a ${bytes(s.after)}`;
  if (s.step === 'none') return 'Resta l\'originale: la copia peserebbe di più.';
  return s.text || 'Non riuscita: questo browser non legge il formato del video. Sul sito resta l\'originale.';
}

const Bar = ({ value, label }) => (
  <div className="ad-media-bar" role="progressbar" aria-label={label} aria-valuemin="0" aria-valuemax="100" aria-valuenow={Math.round(value * 100)}>
    <i style={{ width: percent(value) }} />
  </div>
);

function Summary({ stats, noun }) {
  if (!stats.done) return null;
  return <p>{stats.done.toLocaleString('it-IT')} {stats.done === 1 ? noun[0] : noun[1]}: da {bytes(stats.before)} a <strong>{bytes(stats.after)}</strong> (−{saved(stats.before, stats.after)}%).</p>;
}

function Images({ stats, setStats }) {
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const total = useRef(0);
  const go = useRef(false);
  const { todo } = stats;

  const start = async () => {
    total.current = todo;
    go.current = true;
    setBusy(true);
    setError('');
    let left = todo, stuck = 0;
    while (go.current && left > 0 && stuck < 3) {
      try {
        const all = await api('images', { method: 'POST' });
        stuck = all.images.todo < left ? 0 : stuck + 1;
        left = all.images.todo;
        setStats(all);
      } catch (e) {
        // Una foto troppo grande può fermare il server: al secondo tentativo viene saltata.
        stuck += 1;
        if (stuck === 3) setError(e.message || 'Il server non risponde.');
      }
    }
    go.current = false;
    setBusy(false);
  };

  return (
    <section className="ad-card">
      <h2>Immagini in WebP</h2>
      {!D.canWebp && <p className="ad-why">Questo server non sa creare file WebP: chiedi all'hosting di attivare WebP in GD o Imagick. Intanto il sito usa gli originali.</p>}
      <Summary stats={stats} noun={['immagine convertita', 'immagini convertite']} />
      {!busy && <p>{todo ? `${todo.toLocaleString('it-IT')} ancora da convertire.` : 'Tutte le immagini della libreria sono a posto.'}</p>}
      {busy && <><Bar value={total.current ? 1 - todo / total.current : 0} label="Immagini convertite" /><p role="status">Ne restano {todo.toLocaleString('it-IT')}. Se chiudi la pagina, riprendi poi da qui.</p></>}
      {error && <p className="ad-why" role="alert">Mi sono fermato: {error} Riprova tra poco.</p>}
      <div className="ad-media-actions">
        {busy
          ? <button type="button" className="ad-btn" onClick={() => { go.current = false; }}>Ferma</button>
          : todo > 0 && D.canWebp && <button type="button" className="ad-btn ad-btn-primary" onClick={start}>Converti le immagini</button>}
      </div>
    </section>
  );
}

function Videos({ stats, reload }) {
  const [videos, setVideos] = useState([]);
  const [why, setWhy] = useState('');
  const { state, add, stop, busy } = useQueue(reload);
  useEffect(() => {
    api('videos').then(setVideos, () => {});
    load().then((m) => m.unsupported()).then(setWhy, () => setWhy('browser'));
  }, []);
  const open = videos.filter((v) => !['done', 'none', 'wait', 'run'].includes(state[v.id]?.step));

  return (
    <section className="ad-card">
      <h2>Video in WebM</h2>
      <Summary stats={stats} noun={['video convertito', 'video convertiti']} />
      {!videos.length && <p>{stats.done ? 'Nessun altro video da convertire.' : 'Nessun video MP4 o MOV da convertire nella libreria.'}</p>}
      {videos.length > 0 && why && <p className="ad-why">{WHY[why]}</p>}
      {videos.length > 0 && !why && <p>La conversione la fa questo computer e può durare quanto il video o di più. Lascia aperta la pagina.</p>}
      {videos.length > 0 && (
        <ul className="ad-media-list">
          {videos.map((v) => (
            <li key={v.id}>
              <span className="ad-media-name">{v.name} <small>{bytes(v.size)}</small></span>
              <span className="ad-media-state"><Outcome s={state[v.id]} /></span>
              {state[v.id]?.step === 'run' && <Bar value={state[v.id].p} label={v.name} />}
            </li>
          ))}
        </ul>
      )}
      <div className="ad-media-actions">
        {busy && <button type="button" className="ad-btn" onClick={stop}>Ferma</button>}
        {!busy && !why && open.length > 0 && <button type="button" className="ad-btn ad-btn-primary" onClick={() => add(open)}>{open.length === 1 ? 'Converti il video' : `Converti i ${open.length} video`}</button>}
      </div>
    </section>
  );
}

function Undo({ stats, setStats }) {
  const [step, setStep] = useState('');
  const [error, setError] = useState('');
  if (!stats.images.done && !stats.videos.done && !step) return null;
  const remove = async () => {
    setStep('busy');
    try {
      let all;
      do {
        all = await api('remove', { method: 'POST' });
        setStats(all);
      } while (all.left > 0);
      window.location.reload();
    } catch (e) {
      setError(e.message);
      setStep('');
    }
  };
  return (
    <section className="ad-card">
      <h2>Elimina le copie</h2>
      <p>Cancella i file WebP e WebM creati dal plugin e libera spazio. Gli originali non si toccano e il sito torna a usarli.</p>
      {error && <p className="ad-why" role="alert">{error}</p>}
      <div className="ad-media-actions">
        {!step && <button type="button" className="ad-btn" onClick={() => setStep('ask')}>Elimina le copie</button>}
        {step === 'ask' && <><button type="button" className="ad-btn ad-btn-primary" onClick={remove}>Sì, elimina</button><button type="button" className="ad-btn" onClick={() => setStep('')}>Annulla</button></>}
        {step === 'busy' && <p role="status">Elimino le copie…</p>}
      </div>
    </section>
  );
}

function Panel() {
  const [stats, setStats] = useState(null);
  const [error, setError] = useState('');
  const reload = () => api('stats').then(setStats, (e) => setError(e.message));
  useEffect(() => { reload(); }, []);
  if (error) return <section className="ad-card"><p className="ad-why" role="alert">{error}</p></section>;
  if (!stats) return <section className="ad-card"><p role="status">Leggo la libreria…</p></section>;
  return <><Images stats={stats.images} setStats={setStats} /><Videos stats={stats.videos} reload={reload} /><Undo stats={stats} setStats={setStats} /></>;
}

/** Dopo ogni caricamento, da qualunque schermata, controlla se è arrivato un video. */
function Uploads() {
  const [videos, setVideos] = useState([]);
  const [why, setWhy] = useState('');
  const { state, add, stop, busy } = useQueue();
  const seen = useRef(new Set());

  useEffect(() => {
    let timer;
    const check = async () => {
      const fresh = (await api('videos?recent=1').catch(() => [])).filter((v) => !seen.current.has(v.id));
      if (!fresh.length) return;
      fresh.forEach((v) => seen.current.add(v.id));
      setVideos((all) => [...all, ...fresh]);
      const reason = await load().then((m) => m.unsupported()).catch(() => 'browser');
      setWhy(reason);
      if (!reason) add(fresh);
    };
    const observer = new PerformanceObserver((list) => {
      if (list.getEntries().some((e) => /async-upload\.php|wp(\/|%2F)v2(\/|%2F)media/i.test(e.name) && !/ad-addons/.test(e.name))) {
        clearTimeout(timer);
        timer = setTimeout(check, 1200);
      }
    });
    observer.observe({ type: 'resource' });
    if (/media-new\.php|upload\.php/.test(window.location.pathname)) check();
    return () => observer.disconnect();
  }, []);

  if (!videos.length) return null;
  return (
    <aside className="ad-media-toast ad-panel" aria-label="Conversione dei video">
      <h2>Video in WebM</h2>
      {why ? <p>{WHY[why]} Intanto sul sito va l'originale.</p> : busy && <p>Lascia aperta questa pagina fino alla fine.</p>}
      {!why && (
        <ul className="ad-media-list">
          {videos.map((v) => (
            <li key={v.id}>
              <span className="ad-media-name">{v.name}</span>
              <span className="ad-media-state">{state[v.id] ? <Outcome s={state[v.id]} /> : 'Fermato'}</span>
              {state[v.id]?.step === 'run' && <Bar value={state[v.id].p} label={v.name} />}
            </li>
          ))}
        </ul>
      )}
      <button type="button" className="ad-btn" onClick={() => (busy ? stop() : setVideos([]))}>{busy ? 'Ferma' : 'Chiudi'}</button>
    </aside>
  );
}

wp.domReady(() => {
  const panel = document.getElementById('ad-media-app');
  if (panel) createRoot(panel).render(<Panel />);
  else if (D.auto) {
    const box = document.body.appendChild(document.createElement('div'));
    createRoot(box).render(<Uploads />);
  }
});
