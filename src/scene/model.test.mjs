import test from 'node:test';
import assert from 'node:assert/strict';
import { SAMPLE, blank, layer, value, withValue, moveTo, startMobile, endOf } from './model.js';

test('i valori mancanti vengono dal dispositivo più grande', () => {
  let l = layer('text', blank(), { x: 100 });
  assert.equal(value(l, 'm', 'x'), 100);
  l = withValue(l, 't', 'x', 50);
  assert.equal(value(l, 'm', 'x'), 50);
  assert.equal(value(l, '', 'x'), 100);
  l = withValue(l, 'm', 'x', 0);
  assert.equal(value(l, 'm', 'x'), 0);
  assert.equal(value(withValue(l, 'm', 'x', ''), 'm', 'x'), 50);
});

test('allineamento alla scena', () => {
  const l = layer('shape', blank());
  const moved = moveTo(l, '', blank(), 1, 0.5);
  assert.deepEqual([moved.x, moved.y], [1000, 200]);
});

test('disposizione per telefono in proporzione, testi leggibili', () => {
  const data = startMobile(SAMPLE(), 'm');
  assert.deepEqual(data.set.m, { w: 390, h: 195 });
  assert.equal(data.layers[0].m.x, Math.round(700 * 390 / 1200));
  assert.ok(data.layers.every((l) => l.m.s === undefined || l.m.s >= 16));
  assert.equal(data.layers[0].x, 700);
});

test('durata totale', () => {
  const data = blank();
  assert.equal(endOf(data), 0.01);
  data.layers = [{ c: { in: 'fade', start: 1, dur: 2 } }, { c: { out: 'fade' } }, { c: { morph: 'M0 0', morphLoop: 1 } }];
  assert.equal(endOf(data), 3.6);
  data.set.c.total = 8;
  assert.equal(endOf(data), 8);
});
