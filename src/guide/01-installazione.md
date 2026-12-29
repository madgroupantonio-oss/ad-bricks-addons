## Installazione, pannello e aggiornamenti

### Installare

1. Scarica `ad-bricks-addons.zip` dalla [pagina delle versioni su GitHub](https://github.com/madgroupantonio-oss/ad-bricks-addons/releases/latest).
2. In WordPress apri **Plugin > Aggiungi nuovo > Carica plugin** e scegli lo zip.
3. Attivalo. Nel menu compare **SupermegaYeah toolkit**.

Cartella e file si chiamano ancora `ad-bricks-addons`. Non rinominarli: gli aggiornamenti smetterebbero di arrivare.

### Accendere i moduli

In **SupermegaYeah toolkit > Pannello** ogni modulo ha un interruttore. All'inizio sono tutti spenti. Accendi quelli che usi e premi **Salva**.

- Un modulo spento non carica nulla sul sito e conserva le sue impostazioni.
- I moduli con impostazioni aggiungono una scheda in alto nel Pannello.
- Eventi e Scene aggiungono una voce propria nel menu di WordPress. SEO, Traduzioni e questa guida stanno sotto SupermegaYeah toolkit.

| Modulo | Con Bricks e SNN Child | Con altri temi |
| --- | --- | --- |
| SEO, Traduzioni, Eventi, Scene a livelli | Sì | Sì |
| Scala progressiva, Smooth scroll, Modalità manutenzione | Sì | Sì |
| Immagini WebP e video WebM | Sì | Sì |
| Animazioni GSAP, Testi animati | Sì | No: l'interruttore resta bloccato |

### Se una pagina si rompe

Aggiungi uno di questi codici in fondo all'indirizzo per vederla senza quel modulo. Vale solo per quella visita.

| Modulo | Codice |
| --- | --- |
| Scala progressiva | `?ad-scale=off` |
| Animazioni GSAP | `?ad-gsap=off` |
| Testi animati | `?ad-text=off` |
| Smooth scroll | `?ad-lenis=off` |
| Scene a livelli | `?ad-scene=off` |
| Immagini WebP e video WebM | `?ad-media=off` |

### Aggiornare

Dalla versione 0.3.0 WordPress avvisa quando esce una nuova versione e la installa con un clic, come per gli altri plugin. L'avviso può arrivare dopo circa 12 ore. Per non aspettare apri **Bacheca > Aggiornamenti** e controlla di nuovo.

Un sito con una versione più vecchia, come la 0.2.0, va aggiornato una volta a mano: carica lo zip nuovo e conferma la sostituzione.

### Copiare le impostazioni su un altro sito

1. Sul primo sito apri **Pannello > Esporta e importa** e premi **Scarica il file**.
2. Sul secondo sito, nella stessa scheda, scegli il file e premi **Controlla il file**.
3. Leggi le differenze e premi **Applica le modifiche**, oppure Annulla.

Il file contiene interruttori e impostazioni dei moduli, anche i dati dell'attività: correggili sul nuovo sito. Non contiene i dati SEO delle pagine, i redirect, gli eventi, le prenotazioni, le scene, le traduzioni e le chiavi segrete dei servizi.
