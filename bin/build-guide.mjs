// Trasforma src/guide/*.md in includes/guide.html, la pagina "Guida" del plugin. Uso: npm run build
import { readdirSync, readFileSync, writeFileSync } from 'node:fs';

const esc = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
const inline = (s) => s.split(/(`[^`]+`)/).map((part, i) => (i % 2 ? `<code>${esc(part.slice(1, -1))}</code>` : esc(part)
  .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
  .replace(/\[([^\]]+)\]\((https:[^)\s]+)\)/g, '<a href="$2" target="_blank" rel="noopener">$1</a>')
  .replace(/\[([^\]]+)\]\((#[^)\s]+)\)/g, '<a href="$2">$1</a>'))).join('');
const slug = (s) => s.normalize('NFD').replace(/[^\w\s-]/g, '').trim().toLowerCase().replace(/\s+/g, '-');

function convert(text, id) {
  const out = [], index = [];
  let title = '';
  for (const block of text.trim().split(/\n{2,}/)) {
    const lines = block.split('\n');
    const head = block.match(/^(#{2,4}) (.+)$/);
    const cells = (line) => line.replace(/^\||\|$/g, '').split('|').map((c) => inline(c.trim()));
    if (head) {
      const level = head[1].length, name = level === 2 ? id : `${id}-${slug(head[2])}`;
      if (level === 2) title = head[2];
      if (level === 3) index.push(`<li><a href="#${name}">${inline(head[2])}</a></li>`);
      out.push(`<h${level} id="${name}">${inline(head[2])}</h${level}>`);
    } else if (lines[0].startsWith('|')) {
      const [top, , ...rows] = lines;
      const labels = cells(top);
      out.push(`<table><thead><tr>${labels.map((c) => `<th scope="col">${c}</th>`).join('')}</tr></thead><tbody>${rows.map((r) => `<tr>${cells(r).map((c, i) => `<td data-label="${labels[i].replace(/<[^>]+>/g, '')}">${c}</td>`).join('')}</tr>`).join('')}</tbody></table>`);
    } else if (/^(- |\d+\. )/.test(block)) {
      const tag = block.startsWith('- ') ? 'ul' : 'ol';
      out.push(`<${tag}>${lines.map((l) => `<li>${inline(l.replace(/^(- |\d+\. )/, ''))}</li>`).join('')}</${tag}>`);
    } else if (block.startsWith('> ')) out.push(`<p class="ad-warn">${inline(lines.map((l) => l.slice(2)).join(' '))}</p>`);
    else out.push(`<p>${inline(lines.join(' '))}</p>`);
  }
  const sub = index.length ? `<details><summary><a href="#${id}">${inline(title)}</a></summary><ul>${index.join('')}</ul></details>` : `<a href="#${id}">${inline(title)}</a>`;
  return { index: `<li>${sub}</li>`, body: `<section class="ad-card">\n${out.join('\n')}\n</section>` };
}

function guide(dir, out, label) {
  const parts = readdirSync(dir).filter((f) => f.endsWith('.md')).sort().map((f) => convert(readFileSync(`${dir}/${f}`, 'utf8'), f.replace(/^\d+-|\.md$/g, '')));
  writeFileSync(out, `<nav class="ad-guide-index" aria-label="${label}"><ul>${parts.map((p) => p.index).join('')}</ul></nav>\n<div class="ad-guide-text">\n${parts.map((p) => p.body).join('\n')}\n</div>\n`);
  return parts.length;
}

// Le due lingue hanno gli stessi capitoli, con gli stessi nomi di file: i link ai moduli valgono per entrambe.
if (guide('src/guide', 'includes/guide.html', 'Indice della guida') !== guide('src/guide/en', 'includes/guide-en.html', 'Guide contents')) {
  console.error('Alla guida inglese (src/guide/en) manca un capitolo.');
  process.exit(1);
}
