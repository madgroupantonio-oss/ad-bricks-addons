// Converte un video in WebM (VP9 e Opus) dentro il browser, con i suoi codec. Si carica solo quando serve.
// Mediabunny (MPL-2.0), non modificata: https://github.com/Vanilagy/mediabunny
import { BufferTarget, Conversion, Input, MP4, Output, QTFF, Quality, UrlSource, WebMOutputFormat, canEncodeVideo } from 'mediabunny';
import { fit, videoBitrate } from './size.js';

/** Perché questo browser non può convertire, o stringa vuota. */
export async function unsupported() {
  if (!window.isSecureContext) return 'https';
  if (!window.VideoEncoder || !window.VideoDecoder) return 'browser';
  return (await canEncodeVideo('vp9', { width: 1280, height: 720 })) ? '' : 'browser';
}

/**
 * Restituisce il WebM, oppure null se non conviene (peserebbe quanto l'originale o di più).
 * Lancia un errore se il video non si può leggere per intero: mai una copia senza audio o tagliata.
 */
export async function convert({ url, size, quality, height, signal, onProgress }) {
  const input = new Input({ source: new UrlSource(url, { requestInit: { credentials: 'same-origin' } }), formats: [MP4, QTFF] });
  try {
    const track = await input.getPrimaryVideoTrack();
    if (!track) throw new Error('no-video');
    const box = fit(await track.getDisplayWidth(), await track.getDisplayHeight(), height);
    const seconds = await input.computeDuration();
    const target = new BufferTarget();
    const conversion = await Conversion.init({
      input,
      output: new Output({ format: new WebMOutputFormat(), target }),
      video: { codec: 'vp9', ...box, fit: 'fill', quality: new Quality({ bitrate: videoBitrate(box, quality, (size * 8) / seconds) }), forceTranscode: true, allowTransformationMetadata: false },
      audio: { codec: 'opus', quality: new Quality({ bitrate: 96000 }) },
      showWarnings: false,
    });
    const lost = conversion.discardedTracks.filter((t) => ['video', 'audio'].includes(t.track.type));
    if (!conversion.isValid || lost.length) throw new Error(lost[0]?.reason || 'invalid');
    conversion.onProgress = onProgress;
    const stop = () => conversion.cancel();
    signal?.addEventListener('abort', stop);
    if (signal?.aborted) stop();
    try {
      await conversion.execute();
    } finally {
      signal?.removeEventListener('abort', stop);
    }
    return target.buffer.byteLength < size ? new Blob([target.buffer], { type: 'video/webm' }) : null;
  } finally {
    input.dispose();
  }
}
