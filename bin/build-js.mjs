// Compila i pannelli React da src/ a modules/<nome>/build/. Uso: npm run build
// React è quello di WordPress (wp.element): non viene incluso nel plugin.
// Di ogni pannello escono due file: <nome>.js in italiano e <nome>.en.js in inglese, con i testi di src/lang/en.json.
import { build } from 'esbuild';
import { existsSync, readFileSync } from 'node:fs';
import { relative } from 'node:path';
import { translate } from './texts.mjs';

const panels = ['seo', 'events', 'scene', 'translate', 'media'].filter((name) => existsSync(`src/${name}/index.jsx`));
const words = JSON.parse(readFileSync('src/lang/en.json', 'utf8'));
const missing = new Set();

const english = {
  name: 'english',
  setup(b) {
    b.onLoad({ filter: /[\\/]src[\\/].*\.jsx?$/ }, ({ path }) => ({
      contents: translate(readFileSync(path, 'utf8'), relative('.', path), words, missing),
      loader: path.endsWith('x') ? 'jsx' : 'js',
    }));
  },
};

for (const [end, plugins] of [['', []], ['.en', [english]]]) {
  await build({
    entryPoints: Object.fromEntries(panels.map((name) => [`${name}/build/${name}${end}`, `src/${name}/index.jsx`])),
    outdir: 'modules',
    bundle: true,
    minify: true,
    target: 'es2020',
    jsxFactory: 'wp.element.createElement',
    jsxFragment: 'wp.element.Fragment',
    logLevel: 'info',
    plugins,
  });
}
if (missing.size) {
  console.error('Testi dei pannelli senza traduzione in src/lang/en.json (null = uguale):\n' + JSON.stringify([...missing], null, 2));
  process.exit(1);
}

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
