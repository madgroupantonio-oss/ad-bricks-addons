## Immagini WebP e video WebM

Crea una copia più leggera delle immagini (WebP) e dei video (WebM) e la mette nelle pagine al posto dell'originale. Fa tutto dentro il sito, senza servizi esterni e senza limiti.

Gli originali restano nella libreria con il loro nome. Pagine, gallerie e modelli di Bricks non cambiano: se spegni il modulo, il sito torna a usare gli originali.

### Immagini

- Le immagini nuove si convertono da sole quando le carichi. Vale per JPG e PNG, in tutte le dimensioni create da WordPress.
- Per quelle già presenti apri **SupermegaYeah toolkit > Pannello**, scheda **Immagini WebP e video WebM**, e premi **Converti le immagini**. Se chiudi la pagina, la prossima volta riprende da dove era.
- Se la copia pesa più dell'originale, o cambierebbe i colori, resta l'originale.
- Se cambi **Qualità WebP**, le copie già fatte restano come sono. Per rifarle premi **Elimina le copie** e converti di nuovo.

Il risparmio dipende dalle immagini. Il pannello mostra il peso prima e dopo.

### Video

I video li converte il browser di chi li carica, perché quasi nessun hosting può farlo. Servono Chrome o Edge su un computer, e il sito in https.

1. Carica un video MP4, M4V o MOV come sempre.
2. In basso a destra compare **Video in WebM** con l'avanzamento.
3. Lascia aperta la pagina fino a **Fatto**. Se la chiudi, il video resta da convertire.

Dopo il caricamento da un'altra parte, per esempio dall'editor di Bricks, la conversione non parte da sola. In quel caso, e per i video già presenti, usa il pulsante **Converti il video** nella scheda del modulo.

Nella pagina il WebM va per primo e l'originale resta come riserva: chi ha un browser vecchio vede il video di prima. I video di YouTube e Vimeo non c'entrano.

> La conversione può durare quanto il video o di più, e usa molto il processore. Per i video lunghi conviene YouTube o Vimeo.

### Escludere un file

Nella libreria apri il file e spunta **Non convertire**, per esempio per un logo che in WebP perde nitidezza. Lì vedi anche quanto pesa la copia.

### Cosa resta com'è

Le immagini per la condivisione sui social, l'icona del sito e i link per scaricare un file usano sempre l'originale. GIF, SVG e AVIF non si toccano.

### Spazio e cache

- Le copie occupano spazio in più sul server, perché gli originali restano. **Elimina le copie** le cancella tutte.
- Se una pagina mostra ancora le immagini vecchie, svuota la cache del sito.
- Se il sito usa già un altro plugin che crea WebP, tieni acceso solo uno dei due.
