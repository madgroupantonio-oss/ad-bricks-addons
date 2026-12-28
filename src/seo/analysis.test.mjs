import test from 'node:test';
import assert from 'node:assert/strict';
import { countPhrase, gulpease, conflicts, analyzeFields, analyzePage, analyzeReading, suggestLinks, sentences, light, orphans, brokenLinks } from './analysis.js';

test('trova la frase al plurale, con accenti e articoli', () => {
  assert.equal(countPhrase('Realizziamo siti web a Napoli. Il sito web è pronto.', 'sito web'), 2);
  assert.equal(countPhrase('La qualità della stampa', 'qualita stampa'), 1);
  assert.equal(countPhrase('web e poi sito', 'sito web'), 0);
  assert.equal(countPhrase('testo', ''), 0);
});

test('Gulpease distingue un testo semplice da uno difficile', () => {
  const easy = 'Il cane corre nel prato. Il sole è alto. Marco beve un caffè. La casa è bella e grande. Noi andiamo al mare oggi.';
  const hard = "L'implementazione dell'infrastruttura organizzativa interdipartimentale presuppone un'approfondita consapevolezza metodologica relativamente alle problematiche amministrative precedentemente evidenziate nell'ambito della documentazione istituzionale.";
  assert.ok(gulpease(easy) > 70);
  assert.ok(gulpease(hard) < 40);
  assert.equal(gulpease('Poche parole.'), null);
});

test('la cannibalizzazione ignora ordine, plurale e pagine nascoste', () => {
  const items = [{ id: 1, keyword: 'Sito web' }, { id: 2, keyword: 'siti web' }, { id: 3, keyword: 'web sito', noindex: '1' }, { id: 4, keyword: 'logo' }, { id: 5, keyword: '' }];
  assert.deepEqual(conflicts(items).map((g) => g.map((i) => i.id)), [[1, 2]]);
});

test('analisi e suggerimenti di link', () => {
  const page = { text: 'Creiamo loghi e siti web.\nParla con noi.', headings: [{ level: 1, text: 'Siti web' }, { level: 3, text: 'Salto' }], firstParagraph: 'Creiamo siti web', images: [{ alt: null }], internal: [], external: [] };
  const states = analyzePage({ item: { keyword: 'sito web', url: 'https://x.it/siti-web/' }, page });
  assert.ok(states.some((c) => c.state === 'bad' && c.id === 'alt'));
  assert.ok(states.some((c) => c.state === 'ok' && c.id === 'key-slug'));
  assert.ok(states.some((c) => c.id === 'levels' && c.state === 'warn'));
  const links = suggestLinks({ id: 1 }, page, [{ id: 1, name: 'Siti web', status: 'publish' }, { id: 2, name: 'Logo', keyword: 'loghi', status: 'publish', url: 'https://x.it/logo/' }]);
  assert.deepEqual(links.map((l) => l.item.id), [2]);
  assert.equal(analyzeReading(page).score, null);
  assert.equal(sentences('Uno. Due! Tre?\nQuattro').length, 4);
});

test('i suggerimenti diventano verdi quando li applichi', () => {
  const state = (list, id) => (list.find((c) => c.id === id) || {}).state;
  const before = analyzeFields({ item: { keyword: 'sito web' }, title: 'Chi siamo', desc: '', width: 300 });
  assert.equal(state(before, 'key-title'), 'bad');
  assert.equal(state(before, 'desc'), 'bad');
  const after = analyzeFields({ item: { keyword: 'sito web' }, title: 'Siti web a Napoli', desc: 'Progettiamo il tuo sito web a Napoli, dalla prima idea alla pubblicazione, con testi curati.', width: 300 });
  assert.ok(after.every((c) => c.state === 'ok' && c.label.includes('Yeah!')));
  const page = { text: '', headings: [], firstParagraph: '', images: [], internal: [], external: [] };
  assert.equal(state(analyzePage({ item: {}, page }), 'external'), 'warn');
  assert.equal(state(analyzePage({ item: {}, page: { ...page, external: ['https://a.it/'] } }), 'external'), 'ok');
});

test('semaforo', () => {
  const list = (s) => s.split('').map((c, i) => ({ id: i, state: { o: 'ok', w: 'warn', b: 'bad' }[c] }));
  assert.equal(light([]), '');
  assert.equal(light(list('ooooooooow')), 'ok');
  assert.equal(light(list('ooooooooob')), 'warn');
  assert.equal(light(list('oooobbb')), 'bad');
  assert.equal(light([...list('ooooooooo'), { id: 'key', state: 'warn' }]), 'warn');
});

test('pagine isolate e link rotti', () => {
  const items = [1, 2, 3].map((id) => ({ id, status: 'publish', url: `https://x.it/p${id}/`, front: id === 1 }));
  const scans = { 1: { internal: ['https://x.it/p2'], links: ['https://x.it/p2', 'https://x.it/p3/', 'https://b.it/no'] }, 3: { internal: ['https://x.it/p3/'], links: ['https://b.it/no', 'https://c.it/'] } };
  assert.deepEqual(orphans(items, scans).map((o) => [o.item.id, o.menu]), [[3, true]]);
  const broken = brokenLinks(items, scans, { 'https://b.it/no': 404, 'https://c.it/': 200, 'https://x.it/p2': 200 });
  assert.deepEqual(broken.map((b) => [b.code, b.pages.length]), [[404, 2]]);
});
