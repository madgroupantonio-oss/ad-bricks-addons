import { test } from 'node:test';
import assert from 'node:assert/strict';
import { bytes, fit, saved, videoBitrate } from './size.js';

test('riduce il lato corto, anche in verticale, e non ingrandisce', () => {
  assert.deepEqual(fit(3840, 2160, 1080), { width: 1920, height: 1080 });
  assert.deepEqual(fit(2160, 3840, 1080), { width: 1080, height: 1920 });
  assert.deepEqual(fit(640, 360, 1080), { width: 640, height: 360 });
  assert.deepEqual(fit(1921, 1081, 0), { width: 1922, height: 1082 });
});

test('il WebM ha sempre meno bit dell\'originale', () => {
  assert.equal(videoBitrate({ width: 1920, height: 1080 }, 'medium', 8000000), 2500000);
  assert.equal(videoBitrate({ width: 1920, height: 1080 }, 'medium', 1000000), 700000);
  assert.ok(videoBitrate({ width: 1280, height: 720 }, 'medium', 8000000) < 1500000);
});

test('pesi e percentuali', () => {
  assert.equal(bytes(0), '0 B');
  assert.equal(bytes(1572864), '1,5 MB');
  assert.equal(saved(200, 50), 75);
  assert.equal(saved(0, 0), 0);
});
