## Animazioni GSAP

Questo modulo richiede Bricks e SNN Child, e sostituisce il `data-animate` scritto a mano.

1. In Bricks seleziona un elemento e apri il gruppo **SupermegaYeah Animazione**.
2. Scegli un **Modello**.
3. Se serve cambia **Quando parte**, durata, ritardo e curva. Vuoto vuol dire valore del modello.
4. Salva e guarda la pagina: nell'editor l'animazione non si vede.

| Gruppo di modelli | Esempi |
| --- | --- |
| Entrata | Dissolvenza, dal basso, ingrandimento, messa a fuoco, tendina |
| Scroll | Parallasse, scorrimento laterale, rotazione, uscita in dissolvenza |
| Continuo | Fluttuazione, oscillazione, pulsazione |
| SVG | Disegno del tracciato |
| Interazione | Sollevamento, calamita verso il mouse, inclinazione 3D |
| Layout e Personalizzata | Cambio di layout con una classe CSS, valori scritti da te |

- **Figli in sequenza (stagger)**, su un contenitore, anima gli elementi interni uno dopo l'altro.
- **Solo su tablet**, **Solo su telefono** e **Spegni su** cambiano o tolgono l'animazione per dispositivo.
- Se l'elemento ha già un `data-animate` scritto a mano, vince quello.
