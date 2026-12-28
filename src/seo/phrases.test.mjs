import test from 'node:test';
import assert from 'node:assert/strict';
import { profile, match, missing } from './phrases.js';

const page = (url, title, h1, h2 = [], text = '') => ({ url, title, desc: '', headings: [{ level: 1, text: h1 }, ...h2.map((t) => ({ level: 2, text: t }))], text });
const A = [
  page('https://a.it/', 'Studio Alfa | Grafica a Napoli', 'Benvenuti da Studio Alfa'),
  page('https://a.it/siti-web', 'Realizzazione siti web | Studio Alfa', 'Siti web su misura', ['Quanto costa un sito']),
  page('https://a.it/logo', 'Creazione logo aziendale | Studio Alfa', 'Il tuo logo aziendale'),
  page('https://a.it/chi-siamo', 'Chi siamo | Studio Alfa', 'Chi siamo'),
  page('https://a.it/stampa', 'Stampa biglietti da visita | Studio Alfa', 'Biglietti da visita'),
];
const B = [
  page('https://b.it/', 'Beta Web', 'Agenzia web'),
  page('https://b.it/creazione-siti', 'Creazione sito web a Roma – Beta Web', 'Sito web professionale', ['Sito web e SEO locale']),
  page('https://b.it/logo-design', 'Logo design – Beta Web', 'Logo aziendale'),
  page('https://b.it/fotografia', 'Fotografia di prodotto – Beta Web', 'Fotografia di prodotto', ['Foto per e-commerce']),
  page('https://b.it/contatti', 'Contatti – Beta Web', 'Contatti'),
];

test('le frasi non contengono il nome del sito né parole vuote in coda', () => {
  const own = profile(A);
  assert.ok(own.every((p) => p.phrases.every((f) => !/studio|alfa/.test(f))), JSON.stringify(own.map((p) => p.phrases)));
  assert.ok(own[1].phrases.some((f) => f.includes('siti web')), JSON.stringify(own[1].phrases));
  assert.ok(own[2].phrases.includes('logo aziendale'), JSON.stringify(own[2].phrases));
});

test('abbina le pagine simili e trova gli argomenti che ha solo il competitor', () => {
  const own = profile(A), rival = profile(B);
  const { rows, only } = match(own, rival);
  assert.equal(rows[1].rival.url, 'https://b.it/creazione-siti');
  assert.equal(rows[2].rival.url, 'https://b.it/logo-design');
  assert.equal(rows[4].rival, null);
  assert.ok(only.some((p) => p.url.endsWith('/fotografia')));
  assert.ok(!only.some((p) => p.url.endsWith('/logo-design')));
  assert.ok(missing(own[1], rows[1].rival).length);
});
