// Dati strutturali scritti a mano per una pagina: servizio, prodotto o domande frequenti.
import { readSchema } from './analysis.js';

const TYPES = { '': 'Nessuno in più', Service: 'Servizio', Product: 'Prodotto', FAQPage: 'Domande frequenti' };
const HELP = {
  '': 'Attività, briciole e articoli ci sono già da soli.',
  Service: 'Per la pagina di un servizio. I campi vuoti non vengono pubblicati.',
  Product: 'Scrivi solo dati veri e visibili nella pagina. Google mostra prezzo e stelle solo se il prezzo o le recensioni ci sono davvero.',
  FAQPage: 'Google non mostra più le domande frequenti nei risultati. Questi dati aiutano solo altri strumenti a leggere la pagina.',
};

export function Schema({ value, set, idPrefix, name, pageName }) {
  const data = readSchema(value), type = data.type || '', faq = data.faq && data.faq.length ? data.faq : [['', '']];
  const save = (v) => set(JSON.stringify({ ...data, ...v }));
  const field = (key, label, more = {}) => (
    <div className="ad-seo-field" key={key}>
      <label htmlFor={idPrefix + 's-' + key}>{label}</label>
      <input type="text" id={idPrefix + 's-' + key} value={data[key] || ''} onChange={(e) => save({ [key]: e.target.value })} {...more} />
    </div>
  );
  const pair = (i, n, text) => save({ faq: faq.map((p, k) => (k === i ? (n ? [p[0], text] : [text, p[1]]) : p)) });
  return (
    <>
      {name ? <input type="hidden" name={name} value={value} /> : null}
      <div className="ad-seo-field">
        <label htmlFor={idPrefix + 's-type'}>Questa pagina presenta</label>
        <select id={idPrefix + 's-type'} value={type} onChange={(e) => (e.target.value ? save({ type: e.target.value }) : set(''))}>{Object.entries(TYPES).map(([k, v]) => <option key={k} value={k}>{v}</option>)}</select>
        <p>{HELP[type]}</p>
      </div>
      {type === 'Service' || type === 'Product' ? field('name', 'Nome', { placeholder: pageName }) : null}
      {type === 'Service' ? field('area', 'Zone servite, separate da virgola') : null}
      {type === 'Product' ? <>{field('brand', 'Marca')}{field('sku', 'Codice prodotto')}</> : null}
      {type === 'Service' || type === 'Product' ? field('price', 'Prezzo in euro', { inputMode: 'decimal' }) : null}
      {type === 'Product' ? <>
        <div className="ad-seo-field">
          <label htmlFor={idPrefix + 's-stock'}>Disponibilità</label>
          <select id={idPrefix + 's-stock'} value={data.stock || ''} onChange={(e) => save({ stock: e.target.value })}><option value="">Non indicata</option><option value="InStock">Disponibile</option><option value="OutOfStock">Esaurito</option><option value="PreOrder">In prenotazione</option></select>
        </div>
        {field('rating', 'Voto medio delle recensioni, da 1 a 5', { inputMode: 'decimal' })}
        {field('reviews', 'Numero di recensioni', { inputMode: 'numeric' })}
      </> : null}
      {type === 'FAQPage' ? <>
        {faq.map((p, i) => (
          <div className="ad-seo-field" key={i}>
            <label htmlFor={idPrefix + 'q' + i}>Domanda {i + 1}</label>
            <input type="text" id={idPrefix + 'q' + i} value={p[0]} onChange={(e) => pair(i, 0, e.target.value)} />
            <label htmlFor={idPrefix + 'a' + i} style={{ marginTop: 10 }}>Risposta {i + 1}</label>
            <textarea rows="3" id={idPrefix + 'a' + i} value={p[1]} onChange={(e) => pair(i, 1, e.target.value)} />
            {faq.length > 1 ? <button type="button" className="ad-link" aria-label={'Togli la domanda ' + (i + 1)} onClick={() => save({ faq: faq.filter((_, k) => k !== i) })}>Togli</button> : null}
          </div>
        ))}
        <button type="button" className="ad-btn" onClick={() => save({ faq: [...faq, ['', '']] })}>Aggiungi domanda</button>
      </> : null}
    </>
  );
}
