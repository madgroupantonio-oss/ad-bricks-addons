// Crea includes/lang-en.php, i testi PHP in inglese, da src/lang/en.json. Uso: npm run build (serve PHP).
import { execFileSync } from 'node:child_process';
import { readFileSync, writeFileSync } from 'node:fs';

const words = JSON.parse(readFileSync('src/lang/en.json', 'utf8'));
const used = JSON.parse(execFileSync('php', ['bin/texts.php'], { encoding: 'utf8' }));
const missing = used.filter((text) => !(text in words));
if (missing.length) {
  console.error('Testi PHP senza traduzione in src/lang/en.json (null = uguale):\n' + JSON.stringify(missing, null, 2));
  process.exit(1);
}
const quote = (text) => (/\n/.test(text) ? `"${text.replace(/[\\"$]/g, '\\$&').replace(/\n/g, '\\n')}"` : `'${text.replace(/[\\']/g, '\\$&')}'`);
const rows = used.filter((text) => words[text] !== null).map((text) => `\t${quote(text)} => ${quote(words[text])},`);
writeFileSync('includes/lang-en.php', `<?php
/**
 * Testi del plugin: italiano => inglese.
 * Creato da npm run build: le traduzioni si cambiano in src/lang/en.json.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
${rows.join('\n')}
);
`);
console.log(`includes/lang-en.php: ${rows.length} testi`);
