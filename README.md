# AD Bricks Addons

Plugin unico con gli add-on per Bricks / SNN Child.

## Moduli
- `scale`: scala progressiva della pagina (zoom in proporzione alla larghezza), con correzione dei font.

I moduli sono spenti di default. Si accendono da Impostazioni > AD Addons.

## Installazione
Plugin > Aggiungi nuovo > Carica plugin, poi Impostazioni > AD Addons.

## Aggiungere un modulo
1. Crea `modules/<nome>/<nome>.php` e registra i suoi campi con il filtro `ad_addons_fields`.
2. In `includes/modules.php` aggiungi `<nome>` all'elenco e la sua descrizione.

## Pubblicare una versione
1. Aggiorna il numero in `ad-bricks-addons.php` (intestazione e costante) e aggiungi la sezione in `CHANGELOG.md`.
2. Carica le modifiche su `main`, poi su GitHub apri Actions > Pubblica versione > Run workflow. GitHub crea tag e zip, e i siti vedono l'aggiornamento entro circa 12 ore.
