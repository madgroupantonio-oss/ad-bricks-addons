import test from 'node:test';
import assert from 'node:assert/strict';
import { slots, sentence, textOn } from './recur.js';

const rule = (r) => ({ start: '2027-01-09', freq: 'week', days: [], monthMode: 'date', ends: 'count', count: 3, until: '', ...r });

test('settimana, giorno, mese', () => {
  assert.deepEqual(slots(rule({ days: [6] })), ['2027-01-09', '2027-01-16', '2027-01-23']);
  assert.deepEqual(slots(rule({ days: [2, 4] })), ['2027-01-12', '2027-01-14', '2027-01-19']);
  assert.deepEqual(slots(rule({ freq: 'day', count: 2 })), ['2027-01-09', '2027-01-10']);
  assert.deepEqual(slots(rule({ freq: 'month' })), ['2027-01-09', '2027-02-09', '2027-03-09']);
  assert.deepEqual(slots(rule({ freq: 'month', monthMode: 'weekday' })), ['2027-01-09', '2027-02-13', '2027-03-13']);
});

test('il 31 salta i mesi corti, il quinto sabato diventa l\'ultimo', () => {
  assert.deepEqual(slots(rule({ start: '2027-01-31', freq: 'month' })), ['2027-01-31', '2027-03-31', '2027-05-31']);
  assert.deepEqual(slots(rule({ start: '2027-01-30', freq: 'month', monthMode: 'weekday' })), ['2027-01-30', '2027-02-27', '2027-03-27']);
});

test('fino a una data, limiti e valori mancanti', () => {
  assert.equal(slots(rule({ days: [6], ends: 'until', until: '2027-02-06' })).length, 5);
  assert.deepEqual(slots(rule({ ends: 'until' })), ['2027-01-09']);
  assert.equal(slots(rule({ freq: 'day', count: 99999 })).length, 366);
  assert.deepEqual(slots(rule({ start: '' })), []);
});

test('frase e contrasto', () => {
  assert.equal(sentence(rule({ days: [6], count: 12 })), 'Ogni sabato, per 12 date');
  assert.equal(sentence(rule({ freq: 'month', monthMode: 'weekday' })), 'Ogni secondo sabato del mese, per 3 date');
  assert.equal(textOn('#F6D500'), '#12171A');
  assert.equal(textOn('#C91F1F'), '#FFFFFF');
});

test('date scelte a mano', () => {
  assert.deepEqual(slots(rule({ freq: 'list', list: ['2027-03-01', '2027-01-20', '2027-01-20'] })), ['2027-01-09', '2027-01-20', '2027-03-01']);
  assert.equal(sentence(rule({ freq: 'list', list: ['2027-03-01'] })), '2 date scelte a mano');
});
