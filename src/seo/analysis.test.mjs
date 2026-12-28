import test from 'node:test';
import assert from 'node:assert/strict';
import { countPhrase, gulpease, conflicts, analyzeSeo, analyzeReading, suggestLinks, sentences } from './analysis.js';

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
  const page = { text: 'Creiamo loghi e siti web.\nParla con noi.', headings: [{ level: 1, text: 'Siti web' }, { level: 3, text: 'Salto' }], firstParagraph: 'Creiamo siti web', images: [{ alt: null }], internal: [], external: 0 };
  const states = analyzeSeo({ item: { keyword: 'sito web', url: 'https://x.it/siti-web/' }, page, title: 'Siti web', desc: '' });
  assert.ok(states.some((c) => c.state === 'bad' && c.label.includes('senza testo alternativo')));
  assert.ok(states.some((c) => c.state === 'ok' && c.label.includes("nell'indirizzo")));
  assert.ok(states.some((c) => c.label.includes('saltano un livello')));
  const links = suggestLinks({ id: 1 }, page, [{ id: 1, name: 'Siti web', status: 'publish' }, { id: 2, name: 'Logo', keyword: 'loghi', status: 'publish', url: 'https://x.it/logo/' }]);
  assert.deepEqual(links.map((l) => l.item.id), [2]);
  assert.equal(analyzeReading(page).score, null);
  assert.equal(sentences('Uno. Due! Tre?\nQuattro').length, 4);
});
