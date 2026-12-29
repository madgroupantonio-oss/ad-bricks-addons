// Misure e peso dei video convertiti.

const even = (n) => Math.max(2, Math.round(n / 2) * 2);

/** Riduce il lato più corto a `max` senza deformare e senza ingrandire. 0 = come l'originale. */
export function fit(width, height, max) {
  const scale = max ? Math.min(1, max / Math.min(width, height)) : 1;
  return { width: even(width * scale), height: even(height * scale) };
}

const RATE = { low: 1500000, medium: 2500000, high: 4500000 }; // bit al secondo a 1080p

/** Bit al secondo: quelli giusti per la misura, ma sempre meno dell'originale o la copia non serve. */
export function videoBitrate({ width, height }, quality, source) {
  const wanted = (RATE[quality] || RATE.medium) * ((width * height) / 2073600) ** 0.75;
  return Math.max(100000, Math.round(Math.min(wanted, source * 0.7)));
}

/** Byte in KB, MB o GB, all'italiana. */
export function bytes(n) {
  const units = ['B', 'KB', 'MB', 'GB'];
  const i = n ? Math.min(3, Math.floor(Math.log(n) / Math.log(1024))) : 0;
  return `${(n / 1024 ** i).toLocaleString('it-IT', { maximumFractionDigits: i > 1 ? 1 : 0 })} ${units[i]}`;
}

export const saved = (before, after) => (before ? Math.round(100 - (100 * after) / before) : 0);
