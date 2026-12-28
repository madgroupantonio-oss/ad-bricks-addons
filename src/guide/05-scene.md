## Scene a livelli

Una scena è una composizione animata: immagini, testi, SVG e forme che entrano, si muovono ed escono su una linea del tempo.

### Creare una scena

1. Apri **Scene > Nuova scena** e scegli **Da un esempio** per vedere come funziona, o **Vuota**.
2. Aggiungi i livelli con **+ Testo**, **+ Immagine**, **+ SVG** e **+ Forma**, poi trascinali nell'anteprima.
3. Clicca un livello per aprirne le proprietà: **Contenuto**, **Posizione**, **Movimento**.
4. Nella linea del tempo trascina i blocchi per cambiare inizio e durata. Il livello più in alto nella lista è quello davanti.
5. Scegli **Telefono** e premi **Disponi i livelli per telefono**. Senza, la scena del computer viene solo rimpicciolita e i testi piccoli diventano difficili da leggere.
6. Premi **Salva**.

Per cambiare quando parte la scena, clicca fuori dai livelli: a destra compaiono le opzioni della scena. Se si muove senza fine, accendi **Mostra un pulsante per fermarla**.

### Metterla in una pagina

- Una scena: `[ad_scene id="1"]`. Il codice esatto si copia dall'elenco delle scene.
- Più scene che si alternano: `[ad_scene id="1,2" hold="4" fx="slide"]`. `hold` sono i secondi di pausa, `fx` può essere `fade`, `slide` o `none`.

Se cestini una scena, sparisce anche dalle pagine dove l'hai messa.

In Bricks puoi costruirla nell'editor con **SupermegaYeah Scena**. Ogni elemento messo direttamente dentro è un livello, e i suoi tempi stanno nel gruppo **SupermegaYeah Livello**. **SupermegaYeah Scene in sequenza** contiene più scene e le alterna.
