# SupermegaYeah toolkit

Tutto ciò che ho sempre desiderato dai plugin WordPress, racchiuso in un unico kit.

Il nome tecnico resta `ad-bricks-addons` (cartella, repository, impostazioni salvate): cambiarlo fermerebbe gli aggiornamenti.

## Moduli
- `scale`: scala progressiva della pagina (zoom in proporzione alla larghezza), con correzione dei font.
- `gsap`: animazioni da menu a tendina negli elementi Bricks, con la stessa sintassi `data-animate` di SNN Child.
- `text`: testi animati.
- `lenis`: smooth scroll.
- `seo`: meta, dati strutturali, sitemap, analisi dei testi e modifica in massa.
- `media`: copie WebP di JPG e PNG (GD o Imagick) e WebM dei video (WebCodecs, nel browser), messe nelle pagine senza toccare gli originali.
- `events`: eventi, ricorrenze, prenotazioni, mappa, layout ed elenchi con la categoria automatica.
- `scene`: composizioni a livelli animate, con editor proprio ed elementi per Bricks.
- `translate`: sito in più lingue (indirizzi, menu, selettore, hreflang) e traduzioni con Google, DeepL o AI. Dati compatibili con Polylang.
- `maintenance`: modalità manutenzione.

I moduli sono spenti di default. Si accendono da SupermegaYeah toolkit, nel menu di WordPress.

## Installazione
Plugin > Aggiungi nuovo > Carica plugin, poi SupermegaYeah toolkit nel menu di WordPress.

## Pannelli React
Il sorgente è in `src/`, il risultato compilato in `modules/<nome>/build` e va messo nel commit.
`npm install`, poi `npm run build` e `npm test`.

## Guida
Il testo è in `src/guide/`, un file per modulo; `npm run build` crea `includes/guide.html`, che va messo nel commit. Va aggiornato a ogni versione, insieme alla versione inglese in `src/guide/en/` (`includes/guide-en.html`).

## Inglese
I testi si scrivono in italiano nel codice, quelli PHP dentro `__()`. L'inglese sta in `src/lang/en.json`, `"italiano": "inglese"`; `null` vuol dire uguale. `npm run build` si ferma con l'elenco dei testi senza traduzione e crea `includes/lang-en.php` e i pannelli `*.en.js`, che vanno messi nel commit.

## Aggiungere un modulo
1. Crea `modules/<nome>/<nome>.php` e, se ha impostazioni, `modules/<nome>/fields.php` che restituisce l'elenco dei campi.
2. In `includes/modules.php` aggiungi `<nome>` all'elenco e la sua descrizione.

## Librerie
- GSAP e ScrollTrigger: non sono inclusi, si usa la copia di SNN Child.
- Lenis 1.3 (MIT): in `modules/lenis/vendor`.
- Mediabunny 1.66 (MPL-2.0), non modificata: dentro `modules/media/build/video.js`. Sorgente: https://github.com/Vanilagy/mediabunny
- Leaflet 1.9 (BSD-2): in `modules/events/vendor`. Mappe e indirizzi di OpenStreetMap.

## Pubblicare una versione
1. Aggiorna il numero in `ad-bricks-addons.php` (intestazione e costante) e aggiungi la sezione in `CHANGELOG.md`.
2. Carica le modifiche su `main`, poi su GitHub apri Actions > Pubblica versione > Run workflow. GitHub crea tag e zip, e i siti vedono l'aggiornamento entro circa 12 ore.
