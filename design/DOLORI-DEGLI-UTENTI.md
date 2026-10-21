# Di cosa si lamenta la gente con i plugin multilingua (rilevato il 17/10/2026)

Fonte: feed delle discussioni di supporto di WordPress.org, discussioni tecniche su Stack
Exchange (WordPress), notizie su Hacker News. Sono lamentele reali, non ipotesi.

## I quattro dolori che tornano sempre

### 1. Un aggiornamento rompe le traduzioni
- Polylang: «No images in Media Gallery after Polylang update», «Translated post losing featured
  image», «Probable bug after latest update», «Elementor crash while using Polylang».
- TranslatePress: «Some of my German Translation disappeared on my website».
- WPML: «My variations are not showing after an update», «Deprecated elementor functions»,
  «Elementor save error».
**Cosa vuol dire per noi:** il cliente non perdona piu' un aggiornamento che cancella il lavoro.
Noi dobbiamo (a) non toccare mai i contenuti originali, (b) tenere una memoria delle traduzioni
e mostrare l'ultima versione buona, (c) avere il motore «sospetto» che dice «questo blocco e'
rimasto in italiano» invece di far credere che sia tradotto. Il motore c'e' gia'.

### 2. Gli editor di pagina (Elementor in testa) fanno a botte col multilingua
- «Elementor crash while using Polylang», «Incompatibility with Random Posts Widget plugin»,
  «Wrong logo position in Hebrew language mobile view».
**Cosa vuol dire per noi:** la compatibilita' con Elementor vale piu' di dieci funzioni nuove.
Va provata sui temi veri, non solo in laboratorio.

### 3. I sistemi a crediti e i rinnovi fanno arrabbiare
- TranslatePress: «How to purchase more AI words», «Enquiry Regarding Renewal»,
  «Account problem with TranslatePress Business».
- WPML: «Is there Google License limit on the translation».
**Cosa vuol dire per noi:** prezzo fisso e basta, nessun pacchetto di parole da ricomprare.
E' il nostro argomento di vendita piu' semplice da spiegare.

### 4. Indirizzi e rimandi sbagliati nella lingua seconda
- Polylang: «Home page with Polylang redirects to other page», «Polylang forces FR menu on EN/ES
  pages», «redirection to correct language».
- TranslatePress: «ERR_TOO_MANY_REDIRECTS on secondary language URL /en/».
**Cosa vuol dire per noi:** indirizzi /de/pagina fatti bene e hreflang giusti sono un
differenziatore visibile subito, e sono anche SEO.

## Altri dolori, in ordine sparso

- Database: «Database Deadlock in TranslatePress Machine Translation», «Database updater aborts»,
  WPML «Create Lock Recursion When Disk Out of space». -> i nostri lavori devono girare a pezzi
  piccoli, con ripresa, mai una transazione gigante.
- Domanda esplicita di alternativa: su Stack Exchange «Open Source replacement for WPML?» con 11
  voti. La domanda esiste ed e' scritta.
- Sicurezza: WPML ha avuto una Remote Code Execution (CVE-2024-6386) e una violazione con email
  dei clienti esposte. -> non facciamo chiamate di rete nel front-end, e lo diciamo.
- Fatica tecnica vera: WP_Query per lingua, stringhe personalizzate, campi di post tipo custom,
  slug della pagina iniziale. Sono i punti dove i clienti si arenano da soli.

## Le cinque cose che dobbiamo poter dire, e dimostrare

1. Nessun pacchetto di parole da ricomprare: prezzo fisso.
2. Gli aggiornamenti non cancellano le traduzioni (e se un blocco resta in italiano te lo diciamo).
3. Elementor e i temi veri: provati, non «dovrebbe funzionare».
4. Indirizzi per lingua e hreflang fatti bene, verificabili in un clic.
5. Si importa da WPML, Polylang, TranslatePress e dagli altri, senza rifare niente a mano.
