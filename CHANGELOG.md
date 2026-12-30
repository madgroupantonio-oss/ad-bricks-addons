# Registro delle modifiche

## 0.15.10

- Il plugin parla inglese quando WordPress lavora in inglese: impostazioni, pannelli, elementi e controlli di Bricks, widget, email, testi per i visitatori e guida. Con le altre lingue resta in italiano. Nell'amministrazione vale la lingua del profilo, sul sito quella di WordPress.
- Eventi: "Inglese" tra le lingue delle scritte per i visitatori. Un sito in italiano può avere gli eventi in inglese, e viceversa.
- Traduzioni: nelle pagine in inglese le scritte del plugin sono già pronte. Quelle scritte in "Testi del sito" vincono sempre.
- Eventi: le email per chi prenota e per chi gestisce restano nella lingua del sito, anche se il profilo di chi lavora è in un'altra lingua.
- Le email e i testi che non hai cambiato seguono la lingua. Quelli scritti da te restano come sono.
- SEO: gli orari di apertura accettano anche i giorni in inglese, per esempio "mon-fri 9-18".

## 0.15.9

- Eventi di rete: nuova opzione "Gli eventi condivisi si aprono", nella scheda "Eventi di rete" del sito principale. Con "sul sito che li ha creati" elenchi, calendario, tag di Bricks, file del calendario e pulsante "Vedi" portano a quel sito, e le pagine degli altri ci rimandano con un 301 che conserva la data. Con "sul sito in cui ti trovi" tutto resta come prima.
- Eventi di rete con Yoast: la sitemap degli eventi contiene solo quelli creati nel sito. Prima quella del sito principale li elencava tutti, anche quelli che lì danno 404, e quella degli altri siti era vuota.
- Eventi di rete con Yoast: canonical, og:url e dati strutturati indicano la pagina del sito che ha creato l'evento.
- I siti che partecipano si vedono nella nuova scheda "Eventi di rete", non più in quella di "Eventi".

## 0.15.8

- Eventi: "Categoria automatica" nella Query eventi e nell'elemento Eventi. L'elenco prende la categoria della pagina aperta, oppure quella con lo stesso nome dell'ultimo contenuto pubblicato. Se la categoria non c'è, l'elenco resta vuoto. Gli elenchi già fatti non cambiano.
- Eventi: quando pubblichi o cambi un contenuto usato da "Quella dell'ultimo contenuto", o una categoria di eventi, il plugin svuota la cache di pagina di SiteGround, WP Rocket, LiteSpeed, W3 Total Cache e WP Super Cache.
- Eventi: "Escludi l'evento della pagina" vale anche quando Bricks ricarica il ciclo in sottofondo, per esempio con la paginazione.
- Eventi: con la cache dei query loop di Bricks accesa, pagine e lingue diverse non ricevono lo stesso elenco salvato.

## 0.15.7

- Nuovo modulo "Eventi di rete" per i multisiti: un evento pubblicato in un sito compare anche negli altri, senza copie. Si accende dal sito principale; "Mostra su" sceglie i siti per ogni evento. Ogni sito modifica i suoi eventi, il principale quelli di tutti. Con il modulo acceso le prenotazioni sono spente.
- Nuovo ruolo "Gestore eventi": vede solo gli eventi e il suo profilo. Funziona anche su un sito singolo.
- Il cestino degli eventi è nel pannello Eventi, con il pulsante "Recupera".

## 0.15.6
- Traduzioni: gli articoli in evidenza seguono la lingua della pagina. Prima WordPress li aggiungeva in cima agli elenchi in tutte le lingue.
- Traduzioni: con la cache dei query loop di Bricks accesa, una lingua non riceve più l'elenco salvato da un'altra.
- Traduzioni: anche nell'anteprima dell'editor di Bricks e nelle query che passano un elenco di articoli già trovati compare solo la lingua della pagina.
- Traduzioni: controllo "Lingua" nei query loop di Bricks, con lingua della pagina, tutte le lingue o una lingua precisa.
- Traduzioni: un articolo scelto a mano in un query loop non compare nelle lingue in cui non è tradotto. Per mostrarlo scegli "Tutte le lingue".
- Traduzioni: filtri e paginazione di Bricks tengono la lingua anche se il sito nasconde l'indirizzo della pagina di partenza.

## 0.15.5
- Modulo nuovo "Immagini WebP e video WebM", spento all'inizio. Crea copie più leggere di JPG, PNG e video, da solo a ogni caricamento o con un pulsante per tutta la libreria. Gli originali restano e pagine, gallerie e sfondi di Bricks non si toccano.
- I video li converte il browser di chi li carica (Chrome o Edge), senza servizi esterni. L'originale resta come riserva per i browser vecchi.

## 0.15.4
- Esporta e importa: la schermata di controllo dice che non è ancora cambiato nulla, mostra "Adesso" e "Dopo" con parole al posto dei codici, e un avviso nelle altre schede ricorda il file non ancora applicato.

## 0.15.3
- Scala progressiva: "Titoli sulle stesse righe" conta bene le righe dei titoli che contengono altri blocchi, e adatta allo stesso modo le slide copiate dai caroselli.
- Scala progressiva: i titoli si riadattano se un carosello parte in ritardo.

## 0.15.2
- Eventi: con Bricks le immagini compaiono anche dopo aver cambiato mese o pagina, filtrato o caricato altri eventi.

## 0.15.1
- Eventi: l'elemento Paginazione di Bricks mostra i numeri di pagina anche per i cicli con Query eventi. Serve Bricks 2.2 o successivo.
- Passaggio da Events Manager: niente più barra davanti all'apostrofo nei nomi dei luoghi e negli indirizzi.
- Passaggio da Events Manager: gli eventi segnati "tutto il giorno" ma con un orario vero tengono l'orario.
- Passaggio da Events Manager: opzione per lasciare il paese fuori dagli indirizzi.
- Passaggio da Events Manager: il pulsante "Correggi gli eventi importati" sistema quelli già presenti, senza importarli di nuovo e senza toccare le modifiche fatte a mano.

## 0.15.0
- Eventi: due layout nuovi, "Righe con la data colorata" ed "Elenco piccolo con immagine".
- Eventi: il calendario può avere giorni sempre cliccabili, immagini negli eventi del giorno, pulsante Oggi, scelta del mese, giorni dei mesi vicini, finestra al clic, apertura sull'ultimo mese con eventi.
- Eventi: indirizzo, segnaposto e formato della data nelle schede; pagine numerate con le frecce; più controlli di stile.
- Eventi: gli elenchi dei passati partono dal più recente. Più elenchi nella stessa pagina non si azzerano a vicenda, e due cicli di Bricks non si muovono insieme.
- Eventi: galleria con ingrandimento, anche a scorrimento. Mappa di Google come alternativa, che cerca l'indirizzo da sola.
- Eventi: in francese gli orari si leggono 20h00.
- Passaggio da Events Manager: se nella galleria manca un'immagine, le altre si importano.

## 0.14.0
- Scala progressiva: può applicarsi solo con un certo ingrandimento dello schermo, per esempio il 125% di Windows.
- Scala progressiva: opzioni per tenere i testi alla loro dimensione e i titoli sulle stesse righe del progetto. Spente all'inizio: i siti esistenti non cambiano.

## 0.13.0
- Eventi: scritte per i visitatori in francese (etichette, pulsanti, date, modulo di prenotazione, email). Si sceglie in Eventi > Impostazioni > "Lingua delle scritte per i visitatori", anche se WordPress è in un'altra lingua. I testi e le email cambiati da te restano come li hai scritti.

## 0.12.0
- Eventi: passaggio da Events Manager. Importa eventi, ricorrenze, luoghi, categorie con i colori, tag, gallerie, campi personalizzati e prenotazioni, senza toccare gli originali. Prima di cominciare elenca quello che non si può convertire.
- Eventi: dopo il passaggio gli indirizzi restano quelli di prima, i modelli di Bricks per gli eventi hanno già la loro copia, e cicli e codici più comuni di Events Manager continuano a funzionare.
- Eventi: ripetizione "In date scelte da me", per le serie senza una regola. Tag degli eventi.

## 0.11.2
- Traduzioni: nuova scheda "Header e footer" con tutti i modelli di Bricks, lo stato in ogni lingua e i pulsanti per creare o modificare la traduzione.
- Traduzioni: un modello tradotto compare solo nella sua lingua. Le condizioni che indicano pagine o categorie valgono da sole anche per le loro traduzioni.

## 0.11.1
- Traduzioni: una lingua per volta nel backend. Il menu nella barra in alto vale per pagine, articoli, categorie, eventi e SEO, e la scelta resta. Sopra ogni elenco ci sono gli stessi pulsanti con i numeri.
- Traduzioni: se una lingua non compare nel selettore perché la sua home non è pubblicata, un avviso lo dice nel menu, nel pannello e sul sito (solo a chi lo gestisce), con il link alla pagina.
- Nomi: elementi, gruppi di opzioni, blocchi e widget ora cominciano con "SupermegaYeah" al posto di "AD". Le pagine già fatte non cambiano, e in Bricks cercando "AD" si trovano ancora. Gli elementi stanno tutti nel raccoglitore "SupermegaYeah".
- Testi animati: nuovo elemento di Bricks "SupermegaYeah Testo animato" da trascinare nella pagina. Traduzioni legge anche le frasi e le parole che si alternano.

## 0.11.0
- Traduzioni: le lingue ora le gestisce il plugin, senza Polylang. Indirizzi in cartella o per dominio, home nella lingua del browser, hreflang, canonical, sitemap e redirect.
- Traduzioni: un menu solo per tutte le lingue, con voci tradotte da sole. Selettore della lingua per menu, blocchi, widget, Bricks e codice.
- Traduzioni: testi del sito, widget, scene ed email degli eventi in ogni lingua. Una sola libreria media, con testi alternativi per lingua.
- Traduzioni: riquadro nell'editor, colonna e filtro negli elenchi, lingua assegnata a molti contenuti insieme, campi tenuti uguali tra le lingue.
- Traduzioni: chi usa Polylang lo disattiva e ritrova tutto; il ritorno a Polylang resta possibile.
- Eventi: chi prenota riceve risposta ed email nella lingua dell'evento.

## 0.10.0
- Traduzioni: pagine, articoli, eventi, testi di Bricks, SEO, testi alternativi e categorie tradotti con Google, DeepL o un'AI, sopra Polylang gratuito. Ogni traduzione resta in bozza finché non la rileggi.
- Traduzioni: quando cambi l'originale si traducono solo i testi nuovi, e le tue correzioni restano. Glossario e massimo di caratteri al mese.
- Eventi: nelle varie lingue le date sono le stesse e i posti sono in comune.
- Guida dentro il plugin, con un link da ogni modulo.
- Nuova icona.

## 0.9.0
- SEO: confronto con un competitor. Leggi le sue pagine pubbliche e vedi, accanto alle tue, quelle simili, le frasi su cui puntano e gli argomenti che ha solo lui.
- SEO: dati di Search Console, con ricerche, clic e posizione delle tue pagine, e le ricerche vicine alla prima pagina.
- SEO: dati strutturali per pagina: servizio, prodotto e domande frequenti.

## 0.8.1
- SEO: il semaforo visto nella pagina ora arriva sempre anche negli elenchi. Prima, salvando dall'editor di WordPress, restava su "da analizzare".
- SEO: aprendo il pannello, le pagine mai lette o cambiate si analizzano da sole.
- SEO: l'anteprima mostra il titolo e la descrizione che il sito pubblica davvero, anche per la home e per quelli scritti in Bricks.
- SEO: si salvano solo i campi cambiati, così una pagina rimasta aperta non cancella le modifiche fatte altrove.

## 0.8.0
- SEO: due semafori per pagina, SEO e leggibilità, nella pagina, nell'elenco SEO e negli elenchi di WordPress.
- SEO: ogni controllo dice cosa fare e diventa una spunta verde quando lo sistemi. Titolo, descrizione e frase chiave si aggiornano mentre scrivi. Nuovi controlli su link in uscita, sottotitoli e paragrafi.
- SEO: "Analizza tutto" controlla tutte le pagine in una volta.
- SEO: redirect, creati da soli quando cambia l'indirizzo di una pagina, ed elenco delle pagine non trovate senza dati dei visitatori.
- SEO: testi alternativi in massa, validi anche per le pagine già scritte.
- SEO: link rotti e pagine isolate.

## 0.7.1
- Corretto il pannello SEO, che con il nuovo nome del plugin restava vuoto.

## 0.7.0
- Nuovo nome: SupermegaYeah toolkit. Cartella, impostazioni salvate e aggiornamenti restano gli stessi.
- Scene a livelli: immagini, testi, SVG e forme su una linea del tempo, con ingresso, uscita, movimento continuo, profondità, disegno e trasformazione dei tracciati. Funzionano con ogni tema e senza GSAP.
- Scene: editor nel menu Scene con anteprima, trascinamento, linea del tempo e disposizione separata per tablet e telefono. Si inseriscono con [ad_scene id="1"]; con più numeri si alternano.
- Scene in Bricks: elementi "AD Scena" e "AD Scene in sequenza", e gruppo "AD Livello" sugli elementi.

## 0.6.0
- Eventi: singoli, su più giorni e ricorrenti. Ogni data si può spostare, annullare o togliere da sola.
- Eventi: sei layout (calendario, lista, griglia, immagine a tutta scheda, tinta unita, slider) con filtri, ricerca e pagine.
- Eventi: prenotazioni con posti, email di conferma, promemoria, annullamento dal link e file per Excel.
- Eventi: mappa OpenStreetMap solo dopo il consenso, file per il calendario, dati strutturali per Google.
- Eventi in Bricks: elementi "AD Eventi" e "AD Scheda evento", "Query eventi" e tag dinamici. Con gli altri temi ci sono i codici [ad_events] e [ad_event].
- Animazioni GSAP e Testi animati restano spenti se non trovano insieme i temi Bricks e SNN Child. Le scelte salvate restano.

## 0.5.0
- SEO: titolo, descrizione, canonical, noindex e condivisione per ogni contenuto, con anteprima di Google.
- SEO: dati strutturali dell'attività, briciole e articoli, sitemap senza le pagine nascoste, righe extra in robots.txt e llms.txt.
- SEO: pagina con tutti i contenuti per scrivere in massa, elenco delle pagine che si fanno concorrenza sulla stessa frase chiave.
- SEO: analisi della pagina vera, compresi i contenuti di Bricks: frase chiave, struttura, immagini, leggibilità Gulpease, link interni consigliati.
- SEO: copia dei dati da Yoast, Rank Math e SNN. Quando il modulo è acceso, i meta di Bricks e SNN si spengono. Se è attivo un altro plugin SEO, il modulo aspetta.

## 0.4.0
- Animazioni GSAP: gruppo "AD Animazione" in ogni elemento di Bricks, con modelli pronti per scroll, ingresso, caricamento, mouse e clic.
- Testi animati: gruppo "AD Testo animato" su titoli e testi, con nove effetti.
- Smooth scroll con Lenis, sincronizzato con ScrollTrigger. Quando è acceso sostituisce quello di SNN.
- Modalità manutenzione con titolo, testo e logo.
- Esporta e importa le impostazioni, con elenco delle differenze prima di confermare.
- Pannello ridisegnato, con una scheda per ogni modulo.

## 0.3.0
- Aggiornamenti da GitHub: WordPress avvisa quando esce una nuova versione e la installa con un clic.
- Il pannello ha una voce propria, "AD Addons", nel menu di WordPress: non sta più dentro Impostazioni.

## 0.2.0
- Interruttori dei moduli in Impostazioni > AD Addons: un modulo spento non carica nulla e conserva i suoi valori.
- Il modulo Scala progressiva del prototipo 0.1.0 è stato portato nel nuovo scheletro, senza cambiare come funziona.
