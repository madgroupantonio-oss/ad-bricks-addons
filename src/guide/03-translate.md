## Traduzioni

Traduce pagine, articoli ed eventi con un servizio esterno e li mette in bozza, così li rileggi prima di pubblicarli. Traduce anche testi di Bricks, campi SEO, testi alternativi e categorie.

Delle lingue si occupa **Polylang**, un plugin gratuito: indirizzi come `/en/`, menu, selettore della lingua e segnali per Google (hreflang).

### Preparare il sito

1. Installa e attiva **Polylang** da Plugin > Aggiungi nuovo.
2. Nel menu Lingue di Polylang aggiungi prima la lingua del sito, poi le altre.
3. Quando Polylang lo chiede, assegna la lingua principale ai contenuti che hai già. Quelli senza lingua non compaiono nel pannello.
4. In **SupermegaYeah toolkit > Pannello** accendi **Traduzioni** e premi Salva.
5. Nella scheda **Traduzioni** scegli il servizio e incolla la sua chiave.

Per tradurre anche testata, piè di pagina e altri modelli di Bricks, apri le impostazioni di Polylang e accendi i modelli tra i tipi di contenuto da tradurre.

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

### Tradurre e pubblicare

1. Apri **SupermegaYeah toolkit > Traduzioni** e scegli la lingua.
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
| Scritta a mano | L'hai creata tu con Polylang: il plugin non la tocca |

### Quando cambi una pagina

Lo stato diventa **Originale cambiato**. Premi **Aggiorna**: si traducono solo i testi nuovi o diversi, e le tue correzioni agli altri restano.

La struttura della traduzione segue sempre l'originale. Se nella pagina tradotta aggiungi o sposti blocchi a mano, l'aggiornamento li toglie.

### Glossario e campi personalizzati

- **Glossario**: una parola da sola, come `SupermegaYeah`, non viene mai tradotta. `en: preventivo = quote` usa sempre quella parola in inglese.
- **Campi personalizzati da tradurre**: i nomi dei campi di testo, per esempio di ACF, uno per riga. Gli altri campi si copiano come sono.

### Eventi in più lingue

Date, orari, stato e posti si cambiano nell'evento originale e passano da soli alle traduzioni. I posti sono in comune: chi prenota in inglese occupa un posto anche in italiano.

### Selettore della lingua

Polylang lo aggiunge ai menu e come blocco. In qualunque punto della pagina puoi usare anche il codice `[ad_lingue]`.

### Cosa resta da fare a mano

- I menu: Polylang ne vuole uno per lingua.
- Nome e motto del sito, che si traducono nella pagina delle stringhe di Polylang.
- I testi dentro le Scene a livelli: crea una scena per ogni lingua.
