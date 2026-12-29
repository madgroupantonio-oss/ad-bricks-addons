// Compila i pannelli React da src/ a modules/<nome>/build/. Uso: npm run build
// React è quello di WordPress (wp.element): non viene incluso nel plugin.
import { build } from 'esbuild';
import { existsSync } from 'node:fs';

const panels = ['seo', 'events', 'scene', 'translate', 'media'].filter((name) => existsSync(`src/${name}/index.jsx`));

await build({
  entryPoints: Object.fromEntries(panels.map((name) => [`${name}/build/${name}`, `src/${name}/index.jsx`])),
  outdir: 'modules',
  bundle: true,
  minify: true,
  target: 'es2020',
  jsxFactory: 'wp.element.createElement',
  jsxFragment: 'wp.element.Fragment',
  logLevel: 'info',
});

// Il convertitore dei video è un modulo a parte: il pannello lo carica solo quando serve.
await build({
  entryPoints: ['src/media/video.js'],
  outfile: 'modules/media/build/video.js',
  bundle: true,
  minify: true,
  format: 'esm',
  target: 'es2021',
  legalComments: 'inline',
  logLevel: 'info',
});
