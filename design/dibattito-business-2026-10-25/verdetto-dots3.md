# Verdetto di dots3 (dots-studio/dots-3-note-preview:free)

gettoni in entrata: 8154 | in uscita: 14830 | secondi: 163 | tentativo: 1

---



**1. Confronto modelli: stime clienti e incasso nei primi 12 mesi**

*Assunzioni di base (stima conservativa):*
- Installazioni免费 in 12 mesi: **3.000** (nessun budget pubblicitari, pochi backlink, crescita organica).
- Utenti che necessitano di >2 lingue: **30%** → 900.
- Tasso di conversione medio: varia a seconda del modello.

| Modello | Prezzo | Conversione stimata | Clienti paganti | Incasso 12 mesi | Vantaggio / Svantaggio |
|---------|--------|---------------------|-----------------|-----------------|------------------------|
| **(a) Abbonamento annuale** | 50 €/anno (fino a 5 lingue), 60 €/anno (illimitate + 3 siti) | 10% | 90 | **~4.600 €** | Ricorrente, ma percepito come WPML; rischio di churn alto dopo il primo anno. |
| **(b) Licenza una tantum a vita** | 99 € unico (fino a 5 lingue, WooCommerce incluso) | 20% | 180 | **~17.800 €** | Niente costi ricorrenti, alto incasso iniziale; zero ricorrente. |
| **(c) Una tantum + update facoltativi** | 49 € iniziale + 29 €/anno opzionale | 25% | 225 | 11.025 € (iniziale) + 1.960 € (update) = **~12.985 €** | Bassa barriera, ma solo il 30% compra gli update. |
| **(d) SaaS traduzioni a crediti** | Plugin gratis, crediti a consumo (es. 30 €/anno medi) | 5% | 45 | **~1.350 €** | Basso incasso, ma attraente per chi non vuole upfront. |
| **(e) Mix (licenza + supporto + SaaS)** | 99 € licenza + 29 €/anno supporto + crediti traduzione | 15% licenza, 20% supporto, 5% SaaS | 135+27+10 = 172 | 13.365 € + 783 € + 300 € = **~14.448 €** | Flessibile, copre più segmenti, ma complesso. |

**Modello che fa più clienti E più incasso: (b) licenza a vita a 99 €.**  
Motivo: elimina la barriera del ricorrente, attraente per piccoli proprietari che vogliono pagare una volta, e l’unico 99 € è inferiore a Polylang Pro (99 €) + WooCommerce (99 €) separati (PIANO.md:101). Inoltre, si differenzia da WPML che è abbonamento annuale (PIANO.md:101).

---

**2. Il rischio “fatte le pagine lo tolgo”: quanto è reale e quale modello lo neutralizza meglio**

Il rischio è **reale ma non estremo**, perché il plugin è necessario per mantenere hreflang, indirizzi /en/… e la traduzione di WooCommerce (verificato nel codice: rimuovendo mee-lang, le pagine tradotte restano “sciolte” ma gli indirizzi danno 404, spariscono hreflang e selettore, e il negozio torna in una sola lingua). Tuttavia, il cliente non ha incentivi finanziari a rimuoverlo se non vuole rompere il sito.

Il modello che lo neutralizza meglio **senza sembrare un ricatto** è la **licenza una tantum (b)** (o il modello (c) con update facoltativi): una volta pagato, il cliente non ha più costi ricorrenti e non viene “costretto” a rinnovare; se toglie il plugin, lo fa per scelta, non per mancanza di fondi. Al contrario, l’abbonamento annuale (a) rischia di essere percepito come un ricatto: se il cliente non vede valore negli update, potrebbe cancellare e rompere il sito.

---

**3. Come NON essere WPML: tre cose che gli utenti odiano e come le evitiamo**

1. **Prezzo alto e struttura a scaglioni** – WPML richiede 99 €/anno solo per il negozio WooCommerce (PIANO.md:101), mentre mee-lang include il webshop in tutti i piani (PIANO.md:102,154).  
2. **Complessità** – WPML è “decine di schermate” (PIANO.md:153); noi abbiamo un bottone per la copia della pagina e un pannello solo (PIANO.md:153).  
3. **Dipendenza dal plugin** – WPML memorizza le traduzioni in tabelle personalizzate e, se disinstalla, le perde (readme.txt:74); noi salviamo le traduzioni come pagine WordPress vere (readme.txt:43-45) e, anche rimuovendo il plugin, le pagine restano (verificato nel codice).

---

**4. Prezzo esatto proposto per ogni piano (modello consigliato: licenza a vita + supporto opzionale)**

- **Gratuito**: fino a 2 lingue (italiano + una), WooCommerce incluso, per sempre.  
- **Pro (licenza una tantum)**: **99 €** – fino a 5 lingue, WooCommerce incluso, aggiornamenti a vita.  
  *Perché 99 €: in linea con Polylang Pro (99 €) ma con il negozio già incluso, unica nel suo genere.*  
- **Pro Plus (licenza una tantum)**: **149 €** – lingue illimitate, 3 siti, aggiornamenti a vita.  
  *Perché 149 €: per agenzie che gestono più clienti, ancora sotto il piano WPML da 199 €/anno (PIANO.md:101).*  
- **Supporto Annuale (opzionale)**: **29 €/anno** – assistenza prioritaria, backup, accesso a versioni beta.  
  *Perché 29 €: genera ricorrente senza obbligare il cliente; copre costi di manutenzione.*  
- **Servizio di traduzione automatica (opzionale)**: crediti da **9 €** (10.000 parole) a **49 €** (illimitate mensili).  
  *Perché: per chi non vuole gestire una chiave API; il plugin resta gratis.*

---

**5. Verdetto in 3 righe**

La licenza a vita a 99 € (modello b) massimizza clienti e incasso nel primo anno, evita il ricatto dell’abbonamento annuale e si differenzia netamente da WPML.  
Si abbina un piano di supporto opzionale a 29 €/anno per chi vuole assistenza, senza creare dipendenza.  
In sintesi: prezzo unico competitivo, traduzioni come pagine vere, niente costi ricorrenti obbligatori.