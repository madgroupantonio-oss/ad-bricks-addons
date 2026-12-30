## Eventi

Gli eventi si creano dal menu **Eventi > Nuovo evento** e si mostrano nel sito con un elemento di Bricks o con un codice.

### Creare un evento

1. Scrivi il titolo e scegli la copertina.
2. In **Quando** metti data e ora. Se si ripete, scegli ogni giorno, settimana o mese e quando termina. Se le date non seguono una regola, scegli **In date scelte da me** e aggiungile una per una.
3. In **Dove** scegli Di persona, Online o Entrambi. Scrivi l'indirizzo e premi **Trova sulla mappa**, poi correggi il segnaposto se serve.
4. In **Dettagli** scrivi la descrizione e scegli categoria, tag, prezzo e stato. **In evidenza** serve per lo slider.
5. Se servono, aggiungi la galleria e accendi **Consenti le prenotazioni**.
6. Premi **Pubblica**.

Il colore appartiene alla categoria: cambiarlo cambia tutti gli eventi di quella categoria. Il prezzo è solo informativo, il plugin non incassa pagamenti.

Titolo SEO e descrizione di un evento si compilano da **SupermegaYeah toolkit > SEO**.

### Cambiare una sola data

Salva l'evento, poi vai in **Date una per una** e premi **Modifica** accanto alla data. Puoi spostarla, cambiarne i posti, annullarla o toglierla. Una data con prenotazioni non si può togliere: segnala come annullata.

Se annulli o sposti una data, il plugin non avvisa chi ha prenotato: scrivi tu ai partecipanti.

### Chi può gestire gli eventi

Per far lavorare qualcuno solo sugli eventi, vai in **Utenti**, apri la persona e scegli il ruolo **Gestore eventi**. Dopo l'accesso arriva direttamente agli eventi e nel menu trova solo **Eventi** e il suo profilo.

- Può creare, pubblicare, modificare e cestinare gli eventi del sito, e caricare immagini.
- Non vede pagine, articoli, impostazioni, prenotazioni e il pannello del toolkit.
- Usa le categorie che ci sono, senza crearne o cambiarle.

Amministratori ed editor lavorano sugli eventi come prima.

### Recuperare un evento cestinato

In **Eventi** premi **Cestino**, poi **Recupera**. L'evento torna tra le bozze: ricontrollalo e pubblicalo.

### Eventi di rete

Serve a chi ha più siti nello stesso multisito di WordPress. Un evento pubblicato in un sito compare subito anche negli altri.

Per accenderlo:

1. In ogni sito che deve mostrare gli eventi accendi il modulo **Eventi**.
2. Nel sito principale accendi **Eventi di rete**, in **SupermegaYeah toolkit > Pannello**.
3. Nel sito principale apri la scheda **Eventi di rete**: trovi i siti che partecipano e quelli con un fuso orario diverso. Gli orari sono giusti solo se il fuso è uguale dappertutto.

Come funziona:

- **Mostra su**, nella schermata dell'evento, sceglie i siti dove compare. All'inizio sono tutti accesi. Il sito che lo ha creato non si può togliere.
- Ogni sito modifica solo gli eventi creati lì. Dal sito principale si modificano tutti.
- Una modifica, un annullamento o il cestino valgono subito in tutti i siti.
- Le immagini caricate dagli eventi vanno nella libreria del sito principale. Categorie e campi in più si gestiscono da lì.
- Una categoria con lo stesso nome del sito viene proposta da sola negli eventi nuovi. Se non c'è, viene proposta l'ultima usata.
- Le prenotazioni sono spente in tutti i siti che partecipano.

Dove si apre un evento condiviso lo scegli nel sito principale, nella scheda **Eventi di rete**, con **Gli eventi condivisi si aprono**:

| Scelta | Cosa succede |
| --- | --- |
| sul sito in cui ti trovi | Ogni sito apre la sua pagina, con il suo aspetto. È la scelta iniziale |
| sul sito che li ha creati | Elenchi, calendario, tag di Bricks, file del calendario e pulsante **Vedi** portano al sito che ha creato l'evento. Le pagine degli altri siti ci rimandano da sole e conservano la data scelta |

In tutti e due i casi per i motori di ricerca vale una pagina sola, quella del sito che ha creato l'evento, e l'evento sta solo nella sitemap di quel sito. Funziona con il modulo SEO, con Yoast e con la sitemap di WordPress. Quando cambi scelta il plugin svuota la cache di pagina di tutti i siti; se usi una CDN, svuotala tu.

Limiti:

- Gli eventi di rete hanno una lingua sola.
- La ricerca generale di un sito secondario non trova gli eventi. La ricerca dentro gli elenchi di eventi sì.
- Gli eventi già presenti nel sito principale restano solo lì, finché non scegli gli altri siti in **Mostra su**.
- Gli eventi creati prima negli altri siti non si vedono finché il modulo è acceso.

Se spegni **Eventi di rete** non si cancella nulla: gli eventi restano nel sito principale e gli altri siti tornano a mostrare i loro.

### Mostrare gli eventi

In Bricks:

- **SupermegaYeah Eventi** mostra l'elenco. Scegli layout, filtri per i visitatori, quali eventi e aspetto delle schede.
- **SupermegaYeah Scheda evento** mostra le parti di un singolo evento, da usare nel modello della pagina evento.
- **Query eventi**, tra i tipi di query, serve per costruire schede tue con i tag dinamici del gruppo "SupermegaYeah Eventi".

#### Categoria automatica

Serve quando ogni edizione di un evento ha il suo contenuto e la sua categoria: così non devi cambiare la categoria a mano ogni anno. La trovi in Bricks tra le opzioni di **Query eventi** e in **SupermegaYeah Eventi > Eventi da mostrare**.

| Scelta | Quali eventi mostra |
| --- | --- |
| No, scelgo io | Quelli delle categorie scelte a mano |
| La stessa della pagina | In un evento, quelli delle sue categorie. Nell'archivio di una categoria, quelli della categoria. In ogni altra pagina, quelli della categoria con lo stesso nome del titolo |
| Quella dell'ultimo contenuto | Quelli della categoria con lo stesso nome del contenuto pubblicato per ultimo |

Con **Quella dell'ultimo contenuto** scegli anche:

- **Tipo di contenuto**: dove cercare, per esempio gli articoli o le edizioni. Bozze, programmati, privati e protetti da password non contano.
- **Il più recente secondo**: la data di pubblicazione, oppure lo slug. Con lo slug `2026` viene dopo `2025`, ma uno slug che comincia con una lettera viene dopo tutti i numeri.

Il nome della categoria deve essere uguale al titolo per intero. Maiuscole e spazi in più non contano. Le sottocategorie sono comprese. Se la categoria non esiste, l'elenco resta vuoto: in Bricks puoi nascondere la sezione con `{query_results_count}`.

Quando pubblichi un nuovo contenuto il plugin svuota la cache di pagina di SiteGround, WP Rocket, LiteSpeed, W3 Total Cache e WP Super Cache. Se usi una CDN o un'altra cache dell'hosting, svuotala tu.

Con altri temi incolla un codice nella pagina:

- `[ad_events layout="grid"]` mostra gli eventi in programma.
- `[ad_events layout="list" per_page="6" cats="musica" filters="cat,when,search" paging="more"]` aggiunge filtri e pagine.
- `[ad_events scope="past" cats="musica" paging="numbers"]` mostra gli eventi passati di una categoria, dal più recente, in pagine numerate.
- `[ad_event id="123" parts="info,booking,map"]` mostra alcune parti di un evento.

| Layout | Valore nel codice |
| --- | --- |
| Calendario | `calendar` |
| Lista per mese | `list` |
| Griglia di schede | `grid` |
| Griglia con immagine a tutta scheda | `cover` |
| Griglia a tinta unita | `color` |
| Slider | `slider` |
| Righe con la data colorata | `rows` |
| Elenco piccolo con immagine | `mini` |

Per mostrare nello slider solo gli eventi scelti, usa **Solo in evidenza** in Bricks o `featured="1"` nel codice.

Nella stessa pagina puoi mettere più elenchi, per esempio uno con gli eventi in programma e uno con i passati della stessa categoria. Ognuno ha i suoi filtri e le sue pagine. In Bricks aggiungi due volte **SupermegaYeah Eventi** e in **Quali eventi** scegli **Passati** nel secondo.

Con il layout **Calendario** gli eventi del giorno scelto compaiono accanto, sul telefono sotto. In **Opzioni del calendario** puoi:

- rendere cliccabile ogni giorno, anche quelli senza eventi;
- mostrare l'immagine negli eventi del giorno;
- aggiungere il pulsante **Oggi** e il menu per scegliere il mese;
- aprire l'ultimo mese con eventi quando non c'è nulla in programma;
- aprire gli eventi del giorno in una finestra, invece che accanto.

In **Opzioni delle schede** aggiungi l'indirizzo e il segnaposto, oppure togli la scritta "Scaduto". **Formato della data** cambia come è scritta la data: `d.m.Y` diventa 07.11.2027.

Nei codici le stesse scelte sono `calendar="days,images,today,picker,outside,letters,last,popup"`, `show="address,pin,quiet"` e `date="d.m.Y"`.

La pagina di ogni evento è già pronta: sotto il testo compaiono data, luogo, prenotazione, galleria e mappa. Se in Bricks crei un modello per gli eventi, comanda il modello.

Nel modello aggiungi **SupermegaYeah Scheda evento**. La galleria può essere una griglia o scorrere con le frecce, anche da sola. Un clic ingrandisce l'immagine.

La mappa usa OpenStreetMap e il segnaposto dell'evento. Se molti eventi non hanno il segnaposto, in **Impostazioni > Mappa** scegli **Google Maps**, che cerca l'indirizzo da sola.

Se costruisci due cicli con **Query eventi** nella stessa pagina, il numero di pagina muove solo il ciclo scelto nell'elemento Paginazione di Bricks. L'elemento Paginazione funziona con Bricks 2.2 o successivo.

### Prenotazioni ed email

I posti valgono per ogni data. Vuoto vuol dire senza limite. Chi prenota riceve la conferma con il link per annullare, e tu ricevi un avviso.

Le trovi in **Eventi > Prenotazioni**, dove puoi annullarle, ripristinarle o scaricarle per Excel. Se annulli tu una prenotazione, la persona non riceve nessuna email.

Prima di aprire le prenotazioni:

- Imposta un SMTP sul sito, altrimenti le email finiscono spesso nello spam.
- Su SiteGround crea un cron reale ogni ora in Site Tools > Devs > Cron Jobs. Senza, i promemoria partono solo quando qualcuno visita il sito.
- In **Pannello > Eventi** controlla l'email che riceve gli avvisi e i testi delle email.
- Scegli dopo quanti giorni cancellare i dati delle prenotazioni. Con 0 restano sempre.
- Fai una prenotazione di prova con una tua email.

La mappa si carica solo dopo il consenso ai cookie di CookieFirst o quando il visitatore preme il pulsante. Lo scegli in **Consenso per la mappa**.

### Lingua delle scritte per i visitatori

In **Eventi > Impostazioni** scegli **Lingua delle scritte per i visitatori**: automatica, italiano, inglese o francese. Cambiano etichette, pulsanti, date, modulo di prenotazione ed email. I pannelli seguono la lingua del tuo profilo.

- **Automatica** segue la lingua di WordPress. Se il sito è in francese ma WordPress è in inglese, scegli **Francese**.
- Se il sito ha più lingue, ogni pagina usa la sua, qualunque sia la scelta.
- Un testo o un'email che hai cambiato tu parte come l'hai scritto.

### Passare da Events Manager

Se nel sito c'è Events Manager, in **Eventi** compare la scheda **Da Events Manager**. Funziona anche se l'hai già disattivato, finché non lo elimini con i suoi dati.

1. Fai un backup del sito.
2. Apri la scheda e leggi **Da sapere**: elenca quello che non si può convertire e le pagine da ricontrollare, con i link.
3. Premi **Importa tutto**. Gli originali non cambiano e nessuna email parte.
4. Se degli indirizzi non hanno il segnaposto, premi **Trova gli indirizzi sulla mappa**.
5. Se il sito è in francese, imposta la **Lingua delle scritte per i visitatori**. Poi guarda gli eventi importati. Finché Events Manager è attivo stanno a un indirizzo provvisorio, nascosto ai motori di ricerca.
6. Disattiva Events Manager. Da quel momento gli eventi hanno gli indirizzi di prima e i vecchi link funzionano ancora.

| Cosa | Come arriva |
| --- | --- |
| Titolo, testo, immagine, categorie con il colore, tag, SEO | Uguali |
| Eventi che si ripetono | Un evento solo con tutte le sue date. Le date con un testo diverso restano eventi a sé |
| Luoghi | Nome, indirizzo e mappa dentro ogni evento. Se non vuoi il paese alla fine degli indirizzi, attiva **Lascia il paese fuori dagli indirizzi** |
| Eventi segnati "tutto il giorno" ma con un orario | Tengono l'orario |
| Campi personalizzati | Campi in più, modificabili nella schermata Eventi |
| Galleria | Nella galleria dell'evento. Se manca un'immagine le altre arrivano, e **Da sapere** dice dove |
| Prenotazioni | Con nome, posti e stato. Quelle in attesa hanno una nota |
| Modello di Bricks per gli eventi | Una copia con le stesse condizioni. L'originale resta |

Se il sito ha del codice scritto apposta che chiama Events Manager, va cambiato prima di disattivarlo: altrimenti il sito può andare in errore. La scheda dice dove si trova.

I codici `[event]`, `[events_list]` e `[events_calendar]` continuano a funzionare, con i loro segnaposto più comuni. Gli altri codici di Events Manager restano vuoti.

Se hai importato con una versione precedente, nella scheda può comparire **Correggi gli eventi importati**. Il pulsante sistema luoghi, orari e indirizzi degli eventi che ci sono già, senza importarli di nuovo. Quello che hai cambiato a mano resta.

Per tornare indietro riattiva Events Manager. **Annulla l'importazione** mette nel cestino gli eventi e i modelli creati.
