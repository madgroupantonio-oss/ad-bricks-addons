// Date di una ricorrenza, per l'anteprima mentre si scrive. La stessa logica in PHP
// è ad_events_slots() in modules/events/dates.php: vanno cambiate insieme.
const MAX = 366, DAY = 864e5;
const iso = (d) => d.toISOString().slice(0, 10);
const weekday = (d) => d.getUTCDay() || 7; // 1 = lunedì

export function slots({ start, freq, days, monthMode, ends, count, until, list }) {
  if (!/^\d{4}-\d\d-\d\d$/.test(start || '')) return [];
  if (freq === 'list') return [...new Set([start, ...(list || [])])].sort().slice(0, MAX);
  if (!freq || freq === 'none' || (ends === 'until' && !until)) return [start];
  const first = new Date(start + 'T00:00:00Z'), out = [];
  const max = ends === 'until' ? MAX : Math.min(MAX, Math.max(1, parseInt(count, 10) || 0));
  const limit = ends === 'until' ? until : '';
  if (freq === 'month') {
    const number = first.getUTCDate(), nth = Math.ceil(number / 7);
    for (let m = 0; m < 1200 && out.length < max; m++) {
      const month = new Date(Date.UTC(first.getUTCFullYear(), first.getUTCMonth() + m, 1));
      const last = new Date(Date.UTC(month.getUTCFullYear(), month.getUTCMonth() + 1, 0)).getUTCDate();
      let day = number;
      if (monthMode === 'weekday') {
        day = 1 + ((weekday(first) - weekday(month) + 7) % 7) + 7 * (nth - 1);
        if (day > last) day -= 7;
      }
      if (day > last) continue;
      const slot = iso(month).slice(0, 8) + String(day).padStart(2, '0');
      if (limit && slot > limit) break;
      out.push(slot);
    }
    return out;
  }
  const on = days && days.length ? days : [weekday(first)];
  for (let i = 0; i < 7 * MAX && out.length < max; i++) {
    const d = new Date(first.getTime() + i * DAY), slot = iso(d);
    if (limit && slot > limit) break;
    if (freq === 'day' || on.includes(weekday(d))) out.push(slot);
  }
  return out;
}

const NTH = ['primo', 'secondo', 'terzo', 'quarto', 'ultimo'];
const fmt = (date, options) => new Date(date + 'T00:00:00Z').toLocaleDateString('it-IT', { timeZone: 'UTC', ...options });
export const dayName = (date) => fmt(date, { weekday: 'long' });
export const nthLabel = (date) => {
  const name = dayName(date);
  return (name === 'domenica' ? NTH[Math.ceil(+date.slice(8) / 7) - 1].replace(/o$/, 'a') : NTH[Math.ceil(+date.slice(8) / 7) - 1]) + ' ' + name + ' del mese';
};

// "Ogni sabato, per 12 date"
export function sentence(rule) {
  if (!rule.freq || rule.freq === 'none') return "L'evento non si ripete";
  if (rule.freq === 'list') { const n = slots(rule).length; return n === 1 ? 'Una sola data: aggiungi le altre' : `${n} date scelte a mano`; }
  const names = ['lunedì', 'martedì', 'mercoledì', 'giovedì', 'venerdì', 'sabato', 'domenica'];
  const list = (rule.days && rule.days.length ? rule.days : [weekday(new Date(rule.start + 'T00:00:00Z'))]).map((d) => names[d - 1]);
  const what = rule.freq === 'day' ? 'Ogni giorno'
    : rule.freq === 'week' ? 'Ogni ' + (list.length > 1 ? list.slice(0, -1).join(', ') + ' e ' + list[list.length - 1] : list[0])
      : rule.monthMode === 'weekday' ? 'Ogni ' + nthLabel(rule.start) : 'Ogni mese il giorno ' + +rule.start.slice(8);
  const n = slots(rule).length;
  return what + (rule.ends === 'until' && rule.until ? ', fino al ' + fmt(rule.until, { day: 'numeric', month: 'long', year: 'numeric' }) + ` (${n} ${n === 1 ? 'data' : 'date'})` : `, per ${n} ${n === 1 ? 'data' : 'date'}`);
}

const lum = (hex) => [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255)
  .map((v) => (v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4)).reduce((s, v, i) => s + v * [0.2126, 0.7152, 0.0722][i], 0);
export const textOn = (hex) => (1.05 / (lum(hex) + 0.05) >= (lum(hex) + 0.05) / 0.0583 ? '#FFFFFF' : '#12171A');
