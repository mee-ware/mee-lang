/* [26/10/2026] LA PERSONA FINTA: prova di usabilita' fatta da un browser vero.
   Ordine del titolare: «ci vuole un modello che faccia l'usability da solo, che clicchi da solo,
   vero come fa una persona vera, a tradurre in maniera confortevole».
   Questo script fa il giro di chi deve tradurre una pagina, misura quanto ci mette e cosa vede,
   e fotografia ogni passo. Le fotografie le guarda poi un modello con la vista.
   USO: BASE=http://127.0.0.1:9450 node tests/usabilita-persona.js */
'use strict';
const { chromium } = require('playwright');
const fs = require('fs');

const BASE = process.env.BASE || 'http://127.0.0.1:9450';
const UTENTE = process.env.WP_USER || 'breedartstudios';
const PASSWORD = process.env.WP_PASS || 'password';
const USCITA = process.env.FOTO || '/tmp/usabilita';
const passo = [];
function nota(nome, valore) { passo.push({ nome, valore }); console.log(nome + ': ' + valore); }

(async () => {
  fs.mkdirSync(USCITA, { recursive: true });
  const b = await chromium.launch();
  const p = await b.newPage({ viewport: { width: 1400, height: 900 } });
  const errori = [];
  p.on('pageerror', (e) => errori.push(String(e.message).slice(0, 120)));

  // 1. accesso
  let t0 = Date.now();
  await p.goto(BASE + '/wp-login.php', { waitUntil: 'domcontentloaded' });
  await p.fill('#user_login', UTENTE); await p.fill('#user_pass', PASSWORD);
  await Promise.all([p.waitForNavigation({ waitUntil: 'domcontentloaded' }).catch(()=>{}), p.click('#wp-submit')]);
  nota('secondi per entrare', ((Date.now() - t0) / 1000).toFixed(1));

  // 2. elenco pagine: si capisce la lingua?
  t0 = Date.now();
  await p.goto(BASE + '/wp-admin/edit.php?post_type=page', { waitUntil: 'domcontentloaded' });
  await p.waitForTimeout(1500);
  const elenco = await p.evaluate(() => {
    const barra = document.querySelector('#mee-lang-barra-lingua');
    const colonna = [...document.querySelectorAll('th, td')].some((t) => /lingua/i.test(t.textContent || ''));
    const filtro = !!document.querySelector('select[name="mee_lang_filtro"]');
    return { barra: !!barra, barraTesto: barra ? barra.innerText.replace(/\n/g, ' | ') : '', colonna, filtro };
  });
  nota('elenco: barra della lingua', elenco.barra ? 'SI (' + elenco.barraTesto + ')' : 'NO');
  nota('elenco: colonna lingua', elenco.colonna ? 'SI' : 'NO');
  nota('elenco: filtro per lingua', elenco.filtro ? 'SI' : 'NO');
  await p.screenshot({ path: USCITA + '/1-elenco.png', animations: 'disabled', timeout: 60000 }).catch(() => console.log('foto elenco non riuscita'));

  // 3. filtrare per italiano: quanti clic?
  t0 = Date.now();
  await p.selectOption('select[name="mee_lang_filtro"]', 'it').catch(() => {});
  await Promise.all([p.waitForNavigation({ waitUntil: 'domcontentloaded' }).catch(()=>{}), p.press('select[name="mee_lang_filtro"]', 'Enter').catch(()=>{})]);
  await p.waitForTimeout(1500);
  const righe = await p.evaluate(() => {
    const celle = [...document.querySelectorAll('td.column-mee_lang_lingua, .column-mee_lang_lingua')];
    return { quante: celle.length, esempio: celle.length ? celle[0].innerText.trim() : '', url: location.href };
  });
  nota('dopo il filtro italiano: righe', righe.quante + ' (es. "' + righe.esempio + '")');
  nota('secondi per filtrare', ((Date.now() - t0) / 1000).toFixed(1));
  await p.screenshot({ path: USCITA + '/2-filtrato.png', animations: 'disabled', timeout: 60000 }).catch(() => console.log('foto filtro non riuscita'));

  // 4. aprire la modifica di una pagina italiana
  const linkModifica = await p.$('td.column-mee_lang_lingua a, a.row-title');
  t0 = Date.now();
  if (linkModifica) {
    await Promise.all([p.waitForNavigation({ waitUntil: 'domcontentloaded' }).catch(()=>{}), linkModifica.click().catch(()=>{})]);
  }
  await p.waitForTimeout(4000);
  nota('secondi per aprire una pagina da modificare', ((Date.now() - t0) / 1000).toFixed(1));
  nota('indirizzo dopo Modifica', p.url().replace(BASE, ''));

  // 5. dentro l'editor: vedo la lingua? vedo l'originale?
  const dentro = await p.evaluate(() => {
    const barra = document.querySelector('#mee-lang-barra-lingua');
    const testo = document.body.innerText || '';
    return {
      barra: !!barra,
      barraTesto: barra ? barra.innerText.replace(/\n/g, ' | ') : '',
      campiTraduzione: document.querySelectorAll('textarea[name^="mee_lang"]').length,
      originaleVisibile: /Recording|Geluids/i.test(testo) && (testo.match(/Recording|Geluids/gi) || []).length >= 2,
    };
  });
  nota('editor: barra della lingua', dentro.barra ? 'SI (' + dentro.barraTesto + ')' : 'NO');
  nota('editor: campi per la traduzione', dentro.campiTraduzione);
  nota('editor: si vede anche il testo originale?', dentro.originaleVisibile ? 'SI' : 'NO');
  await p.screenshot({ path: USCITA + '/3-editor.png', animations: 'disabled', timeout: 60000 }).catch(() => console.log('foto editor non riuscita'));

  nota('errori JavaScript nella pagina', errori.length ? errori.join(' ; ') : 'nessuno');

  fs.writeFileSync(USCITA + '/misure.json', JSON.stringify(passo, null, 2));
  await b.close();
  console.log('\nfotografie in ' + USCITA);
})();
