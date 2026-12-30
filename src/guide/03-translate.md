## Traduzioni

Mette il sito in più lingue: indirizzi come `/en/`, menu, selettore della lingua e segnali per Google. Le traduzioni le scrivi tu, oppure le prepara un servizio esterno e il plugin le mette in bozza, così le rileggi prima di pubblicarle.

Funziona con ogni tema e non serve Polylang. Se sul sito c'è già, leggi [Da Polylang e ritorno](#translate-da-polylang-e-ritorno).

### Preparare il sito

1. In **SupermegaYeah toolkit > Pannello** accendi **Traduzioni** e premi Salva.
2. Apri **SupermegaYeah toolkit > Traduzioni**: scegli la lingua principale, spunta le altre e premi **Crea le lingue**.
3. Le pagine che hai già prendono la lingua principale e il loro indirizzo non cambia.
4. Traduci e pubblica per prima la home. Una lingua compare nel selettore solo quando la sua home è online: finché è in bozza i visitatori non vedono nulla, e a te un avviso dice quale pagina pubblicare.

Se vuoi che un servizio traduca al posto tuo, scegline uno nella scheda **Traduzioni** del Pannello.

### Vedere una lingua per volta

Nella barra nera in alto, il menu con la bandiera (**Tutte le lingue**) sceglie cosa vedere negli elenchi: pagine, articoli, categorie, eventi e SEO. La scelta resta finché non la cambi, e vale solo per te. Le pagine nuove nascono nella lingua scelta.

Gli stessi pulsanti, con il numero di contenuti, sono sopra ogni elenco. **Senza lingua** compare solo se c'è qualcosa da sistemare.

### Tradurre a mano

Nell'editor, a destra, c'è il riquadro **Lingua e traduzioni**. Con **Crea** apri una copia della pagina da riscrivere nell'altra lingua, già collegata all'originale. Se la traduzione esiste già, scegli il suo titolo dall'elenco e salva.

La stessa cosa si fa dagli elenchi: nella colonna **Lingue** premi `+EN` per creare la versione inglese. Categorie e tag funzionano allo stesso modo. Per dare la lingua a molti contenuti insieme, selezionali e usa **Azioni di gruppo > Imposta lingua**.

### Scegliere il servizio

| Servizio | Quando conviene | Cosa serve |
| --- | --- | --- |
| Google Traduttore | Per cominciare: i primi 500.000 caratteri di ogni mese sono gratuiti | Una chiave API di Google Cloud, con un metodo di pagamento registrato |
| DeepL | Se preferisci il suo stile | Una chiave API di DeepL |
| AI collegata a WordPress | Se vuoi dare indicazioni sul tono | Un servizio AI collegato in Impostazioni > Connettori. Di solito si paga a consumo |

Quote e prezzi li decidono i servizi e possono cambiare: controllali sul loro sito prima di tradurre molto.

### Creare la chiave di Google

> La chiave è un segreto, come una password. Chi la trova può usare la tua quota.

1. In [Google Cloud](https://console.cloud.google.com/projectcreate) crea un progetto, o usane uno che hai già, e collega un account di fatturazione.
2. Apri la pagina dell'[API Cloud Translation](https://console.cloud.google.com/apis/library/translate.googleapis.com) e premi **Abilita**.
3. In [Credenziali](https://console.cloud.google.com/apis/credentials) crea una **chiave API** e limitala alla sola API Cloud Translation.
4. Incollala in **Pannello > Traduzioni > Chiave di Google** e salva.

**Massimo di caratteri al mese** ferma le traduzioni prima di uscire dalla quota gratuita. Il conto vale per un sito solo: se usi la stessa chiave su più siti, dividi la quota tra loro.

### Tradurre con il servizio

1. Apri **SupermegaYeah toolkit > Traduzioni**, scheda **Contenuti**, e scegli la lingua.
2. Premi **Traduci** accanto a un contenuto, oppure traduci insieme tutti quelli che mancano. Prima di cominciare vedi quanti caratteri servono.
3. Premi **Rivedi**: a sinistra c'è l'originale, a destra la traduzione da correggere.
4. Premi **Salva e pubblica**, oppure **Salva bozza** se vuoi finire dopo.

Tieni aperta la pagina mentre traduce. Se la chiudi, i testi già tradotti restano per un giorno: ripremi Traduci e riparte da lì.

Nei testi con link o grassetti trovi segni come `<1>` e `</1>`. Lasciali attorno alle stesse parole: servono a rimettere link e formattazione.

| Stato | Cosa vuol dire |
| --- | --- |
| Da tradurre | Non c'è ancora una traduzione |
| Da rivedere | La traduzione è in bozza |
| Online | La traduzione è pubblicata e aggiornata |
| Originale cambiato | Hai modificato la pagina originale dopo la traduzione |
| Novità da rivedere | I testi nuovi sono tradotti, ma la pagina online non cambia finché non salvi |
| Scritta a mano | L'hai creata tu: il plugin non la tocca |

### Quando cambi una pagina

Lo stato diventa **Originale cambiato**. Premi **Aggiorna**: si traducono solo i testi nuovi o diversi, e le tue correzioni agli altri restano.

La struttura della traduzione segue sempre l'originale. Se nella pagina tradotta aggiungi o sposti blocchi a mano, l'aggiornamento li toglie.

### Glossario e campi personalizzati

- **Glossario**: una parola da sola, come `SupermegaYeah`, non viene mai tradotta. `en: preventivo = quote` usa sempre quella parola in inglese.
- **Campi personalizzati da tradurre**: i nomi dei campi di testo, per esempio di ACF, uno per riga. Gli altri campi si copiano come sono.

### Eventi in più lingue

Date, orari, stato e posti si cambiano nell'evento originale e passano da soli alle traduzioni. I posti sono in comune: chi prenota in inglese occupa un posto anche in italiano.

### Menu

Basta un menu solo. Nelle altre lingue ogni voce porta alla pagina tradotta e ne prende il titolo. Le pagine che non hanno ancora una traduzione online non compaiono.

Le voci con un nome scritto da te si traducono nella scheda **Testi del sito**. Se per una lingua vuoi un menu diverso, creane uno in Aspetto > Menu e sceglilo in **Traduzioni > Menu**.

### Header, footer e altri modelli

Con Bricks, header, footer, popup e gli altri modelli si traducono come le pagine. Li trovi tutti in **Traduzioni > Header e footer**, con lo stato in ogni lingua.

- **Se nell'header c'è solo un menu di WordPress** non serve una copia: le voci si traducono da sole.
- **Se ci sono testi, pulsanti o link scritti da te**, premi **Crea** accanto alla lingua, traduci il modello in Bricks e pubblicalo. Puoi partire anche da Bricks > Template, con `+EN` nella colonna **Lingue**.

Finché la versione tradotta non è pubblicata, in quella lingua si vede l'originale.

Le condizioni si copiano dall'originale e non vanno rifatte. Se un modello vale solo per alcune pagine o categorie, la sua traduzione vale per le stesse pagine e categorie nell'altra lingua. Un modello senza lingua si vede in tutte.

### Elenchi di articoli in Bricks

Ogni query loop mostra da solo i contenuti nella lingua della pagina: elenchi, articoli in evidenza, correlati, filtri e pagine successive. I contenuti senza lingua si vedono in tutte.

Per cambiare, seleziona l'elemento con il query loop e cerca **Lingua**, subito sotto la query:

| Scelta | Cosa mostra |
| --- | --- |
| Lingua della pagina | Solo i contenuti nella lingua che si sta visitando. È la scelta predefinita |
| Tutte le lingue | Tutti i contenuti insieme |
| Una lingua precisa | Sempre quella, in ogni pagina |

Se nella query scegli a mano un articolo o una categoria, nelle altre lingue compare la traduzione. Un articolo scelto a mano senza traduzione online non compare: per mostrarlo comunque usa **Tutte le lingue**.

Con il Query editor in PHP puoi scrivere `'lang' => 'en'` tra gli argomenti, oppure `'lang' => 'all'` per tutte. Vale più del controllo.

### Selettore della lingua

| Dove | Come |
| --- | --- |
| In un menu | Aspetto > Menu, riquadro **SupermegaYeah Selettore lingua**. Se non lo vedi, accendilo in Impostazioni schermata |
| In una pagina o in un tema a blocchi | Il blocco **SupermegaYeah Selettore lingua** |
| In Bricks | L'elemento **SupermegaYeah Selettore lingua** |
| In un'area widget | Il widget **SupermegaYeah Selettore lingua** |
| Ovunque | Il codice `[ad_lingue]` |

Se non lo vedi sul sito, controlla in **Traduzioni > Lingue**: accanto a ogni lingua nascosta trovi il motivo e il link alla home da pubblicare. In Bricks l'elemento **Nav (nestable)** non usa i menu di WordPress: lì aggiungi l'elemento **SupermegaYeah Selettore lingua**.

Puoi mostrare nomi, codici o bandiere, in fila o in un menu a tendina. Con il codice le opzioni si scrivono così: `[ad_lingue menu="1" bandiere="1"]`. Le altre sono `nomi`, `codici`, `senza_attuale` e `solo_tradotte`.

### Testi del sito

Nella scheda **Testi del sito** traduci quello che non sta in una pagina: nome e motto, voci di menu, widget, email degli eventi, scene e scritte del plugin. L'inglese delle scritte del plugin c'è già; quelle nelle altre lingue compaiono nell'elenco dopo che qualcuno le ha viste su una pagina tradotta.

Un campo vuoto mostra il testo originale. Qui non ci sono bozze: quello che salvi è subito online.

I testi alternativi delle immagini si traducono nella scheda di ogni immagine, e la libreria resta una sola. La biografia dell'autore si traduce nel suo profilo.

### Indirizzi delle lingue

In **Traduzioni > Lingue** scegli dove sta la lingua:

- **In una cartella**, come `sito.it/en/`. È la scelta più semplice.
- **In un dominio o sottodominio**, come `en.sito.it`. Prima il dominio deve già aprire questo stesso WordPress: lo prepara chi gestisce l'hosting. Al salvataggio il plugin controlla che risponda.

**Apri la home nella lingua del browser** vale solo per la prima visita alla home. Se usi una cache delle pagine, escludi la home.

> Cambiare gli indirizzi di un sito già su Google fa perdere posizioni per qualche tempo. Decidi all'inizio.

### Campi uguali in tutte le lingue

In **Da tenere uguale in tutte le lingue** scegli cosa cambia insieme: categorie, immagine in evidenza, ordine, data e altro. Per i campi personalizzati, per esempio un prezzo, scrivi i nomi uno per riga.

### Cosa vedono i motori di ricerca

Ogni pagina tradotta dichiara le altre versioni online (hreflang) e ha il suo canonical. La sitemap di WordPress contiene tutte le lingue. Se apri una pagina sotto la lingua sbagliata, il plugin porta all'indirizzo giusto.

### Da Polylang e ritorno

Lingue, collegamenti e testi si salvano negli stessi posti che usa Polylang, quindi non si converte nulla.

- **Da Polylang a qui**: accendi Traduzioni e disattiva Polylang. Ritrovi lingue, traduzioni, menu e indirizzi. Finché Polylang è attivo le lingue le gestisce lui.
- **Da qui a Polylang**: in **Traduzioni > Lingue** premi **Prepara il passaggio**, che crea un menu per ogni lingua, poi installa e attiva Polylang.

Con WPML le lingue di questo modulo restano spente.

### Se spegni il modulo

Pagine e traduzioni restano nel sito, ma senza `/en/` negli indirizzi e tutte insieme negli elenchi. Nei menu il selettore diventa una voce che non porta da nessuna parte: toglila. Riaccendendo il modulo torna tutto come prima.

### Cosa non fa

- Non usa lo stesso indirizzo per due lingue, come `sito.it/contatti/` e `sito.it/en/contatti/`: la seconda pagina prende `contatti-2`, che puoi cambiare.
- Non traduce le basi degli indirizzi: `/eventi/` resta `/en/eventi/`.
- Non legge i file di configurazione scritti per WPML.
