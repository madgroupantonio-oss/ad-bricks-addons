// Testi dei pannelli React: li trova nel sorgente e, per la build inglese, li sostituisce.
// Il sorgente resta in italiano; le traduzioni stanno in src/lang/en.json.
import { parse } from '@babel/parser';

// Posizioni in cui una stringa è codice, non testo da leggere.
const ATTRS = /^(className|type|key|id|htmlFor|name|value|href|target|rel|role|lang|method|accept|autoComplete|inputMode|viewBox|d|fill|stroke.*|step|min|max|data-(?!label$).*|style|xmlns|slot|scope|dir|preload|aria-(live|current|hidden|controls|labelledby|describedby|haspopup|pressed|expanded|busy|invalid|atomic|sort|autocomplete))$/;
const CALLS = /^(querySelector(All)?|getElementById|closest|matches|includes|startsWith|endsWith|indexOf|split|replace|replaceAll|match|test|getAttribute|setAttribute|removeAttribute|hasAttribute|addEventListener|removeEventListener|createElement|setTab|go|normalize|padStart|scrollIntoView|localeCompare|classList|add|has|get|dispatchEvent)$/;

/** Una stringa sembra un testo se contiene una parola vera. */
const readable = (s) => /\p{L}{2}|^\s+[aeè]\s|^\s*[aeè]\s+$/u.test(s);

/** Parole minuscole senza spazi: quasi sempre codice. Se sono testo si aggiungono a en.json, senza che la build lo chieda. */
const codeLike = (s) => /^[a-z0-9_\-./:#?&={}%,()[\]$*]+$/.test(s) || /^(ad-|is-)/.test(s);

/** Come fa React: le righe di un testo JSX si uniscono con uno spazio. */
const jsxText = (raw) => raw.split('\n').map((l, i, all) => l.replace(i ? /^[ \t]+/ : /^$/, '').replace(i < all.length - 1 ? /[ \t]+$/ : /^$/, '')).filter(Boolean).join(' ');

/** Tutti i testi di un file: chiave, posizione e come riscriverli. */
export function texts(code, file) {
  const ast = parse(code, { sourceType: 'module', plugins: ['jsx'] });
  const out = [];
  // "data" e "date" sono testo solo in coppia (1 data, 2 date): da sola "date" è anche codice. Il plurale ha la chiave "data|date".
  const pair = (node, parent, field) => {
    const before = parent.type === 'ConditionalExpression' && field === 'alternate' ? parent.consequent : parent.type === 'CallExpression' ? parent.arguments[parent.arguments.indexOf(node) - 1] : null;
    return before && before.type === 'StringLiteral' && codeLike(node.value) && codeLike(before.value) ? `${before.value}|${node.value}` : node.value;
  };
  const add = (node, kind, key) => { if (readable(key.replace(/\{\d+\}/g, ''))) out.push({ start: node.start, end: node.end, kind, key, node, file }); };
  const visit = (node, parent, field) => {
    if (!node || typeof node.type !== 'string') return;
    if (node.type === 'ImportDeclaration' || node.type === 'ExportAllDeclaration') return;
    if (node.type === 'JSXAttribute' && ATTRS.test(node.name.name || '') && node.name.name !== 'value') return;
    if (node.type === 'JSXAttribute' && node.name.name === 'value' && node.value && node.value.type === 'StringLiteral') return;
    if (node.type === 'CallExpression') {
      const name = node.callee.property ? node.callee.property.name : node.callee.name;
      if (CALLS.test(name || '')) {
        visit(node.callee, node, 'callee');
        node.arguments.forEach((a) => { if (!/^(StringLiteral|TemplateLiteral)$/.test(a.type)) visit(a, node, 'arguments'); });
        return;
      }
    }
    if (node.type === 'JSXText') add(node, 'jsx', jsxText(node.value));
    else if (node.type === 'StringLiteral') {
      const code = (parent.type === 'BinaryExpression' && /^(===?|!==?|in)$/.test(parent.operator)) || ((parent.type === 'ObjectProperty' || parent.type === 'ObjectMethod') && field === 'key') || (/MemberExpression$/.test(parent.type)) || parent.type === 'SwitchCase';
      if (!code) add(node, parent.type === 'JSXAttribute' ? 'attr' : 'string', pair(node, parent, field));
    } else if (node.type === 'TemplateLiteral') {
      if (!(parent.type === 'BinaryExpression' && /^[!=]==?$/.test(parent.operator))) add(node, 'template', node.quasis.map((q, i) => q.value.cooked + (i < node.expressions.length ? `{${i}}` : '')).join(''));
    }
    for (const [k, v] of Object.entries(node)) {
      if (k === 'loc' || k === 'extra' || /Comments$/.test(k)) continue;
      if (Array.isArray(v)) v.forEach((c) => c && visit(c, node, k));
      else if (v && typeof v.type === 'string') visit(v, node, k);
    }
  };
  visit(ast.program, {}, '');
  return out;
}

/** Riscrive il file con i testi tradotti. `missing` riceve quelli che mancano. */
export function translate(code, file, words, missing) {
  const found = texts(code, file);
  const render = (from, to) => {
    let out = '', at = from;
    for (const t of found.filter((f) => f.start >= from && f.end <= to).sort((a, b) => a.start - b.start || b.end - a.end)) {
      if (t.start < at) continue; // Dentro un testo già riscritto.
      const word = words[t.key];
      if (word === undefined || word === null) {
        if (word === undefined && !codeLike(t.key) && !t.key.split('|').every(codeLike)) missing.add(t.key);
        if (t.kind !== 'template') continue;
        // Il modello resta, ma i testi dentro le sue espressioni si traducono.
        for (const e of t.node.expressions) { out += code.slice(at, e.start) + render(e.start, e.end); at = e.end; }
        continue;
      }
      out += code.slice(at, t.start);
      if (t.kind === 'template') {
        const parts = word.split(/\{(\d+)\}/);
        const used = parts.filter((_, i) => i % 2).map(Number);
        if (used.some((n) => !t.node.expressions[n])) throw new Error(`${file}: segnaposto sbagliato in "${word}"`);
        out += '`' + parts.map((p, i) => (i % 2 ? '${' + render(t.node.expressions[p].start, t.node.expressions[p].end) + '}' : p.replace(/[`\\]|\$\{/g, '\\$&'))).join('') + '`';
      } else out += t.kind === 'string' ? JSON.stringify(word) : t.kind === 'attr' ? `{${JSON.stringify(word)}}` : `{${JSON.stringify(word)}}`;
      at = t.end;
    }
    return out + code.slice(at, to);
  };
  return render(0, code.length);
}
