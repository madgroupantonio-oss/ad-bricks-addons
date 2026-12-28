## Scala progressiva

Ingrandisce o riduce tutta la pagina in base alla larghezza della finestra, così il layout mantiene le proporzioni.

1. In **Larghezza di riferimento** metti la larghezza su cui progetti. Con 1920, una finestra da 1536 px mostra la pagina all'80%.
2. **Scala minima** e **Scala massima** mettono un limite. Con massima 1 la pagina non si ingrandisce mai.
3. Se i testi diventano piccoli, alza **Aumento dei font**.

All'inizio il modulo lavora solo da 992 px in su e sui dispositivi con mouse. Le altre voci correggono altezze in vh, caroselli e lightbox: lasciale come sono, a meno che qualcosa non torni.

### Solo sugli schermi ingranditi

Molti portatili Windows ingrandiscono tutto al 125%, e il sito sembra troppo grande. Per ridurlo solo lì:

1. In **Quando si applica** scegli **Solo con un certo ingrandimento dello schermo**.
2. In **Ingrandimento dello schermo** lascia 125.
3. In **Scala con quell'ingrandimento** scegli di quanto ridurre. Con 0.75 la pagina scende al 75%.

Con ogni altro schermo la pagina resta com'è. Conta anche lo zoom del browser: un visitatore che lo porta al 125% vede la pagina ridotta.

### Testi

- **I testi restano della loro dimensione**: si riducono spazi e immagini, non i testi.
- **Titoli sulle stesse righe**: se un titolo ingrandito va a capo più volte di come l'hai progettato, si riduce quanto basta.

Se nel sito c'è già uno snippet che fa lo zoom, disattivalo quando accendi il modulo: insieme danno misure sbagliate. Tienilo da parte finché non hai controllato le pagine. Per vedere una pagina senza scala aggiungi `?ad-scale=off` all'indirizzo.
