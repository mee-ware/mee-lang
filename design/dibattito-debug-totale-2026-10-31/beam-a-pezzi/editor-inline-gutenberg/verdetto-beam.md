# Verdetto di beam (beam)

gettoni in entrata: 8888 | in uscita: 1005 | secondi: 8 | tentativo: 1

---

assets/js/editor-inline-gutenberg.js:245 | media | dangerouslySetInnerHTML senza sanitizzazione del contenuto copia | `dangerouslySetInnerHTML: { __html: valore }` | XSS se il contenuto tradotto e' compromesso
assets/js/editor-inline-gutenberg.js:150 | media | innerHTML su HTML non sanitizzato durante abbinamento | `d.innerHTML = h;` | XSS DOM se l'attributo del blocco e' malevolo
assets/js/editor-inline-gutenberg.js:299 | alta | apiFetch con path da copie[cod].rotta senza verifica | `path: copie[cod].rotta, method: 'POST', data: payload` | se rotta mancante la traduzione non viene salvata