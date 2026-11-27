/* Robot dei bottoni di mee-lang: clicca il pannello come una persona e controlla che ogni bottone
   FACCIA quello che dice (contratti). Struttura copiata da mee-table-fixed/tests/ogni-pagina-pannello.js.
   Si lancia con: bash tests/robot-bottoni.sh   (esce 1 se un contratto e' rosso o non provato). */
import { createRequire } from 'module';
const require = createRequire(import.meta.url); // la cartella padre e' type:module; playwright arriva da NODE_PATH
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');

const BASE = process.env.BASE || 'http://127.0.0.1:9460';
const WP_DIR = process.env.WP_DIR;
const UTENTE = process.env.ROBOT_USER || 'robot-mee-lang';
const PASSWORD = process.env.ROBOT_PASS;
const IMPORTA = BASE + '/wp-admin/admin.php?page=mee-lang&scheda=importa';
const TESTI_ROSSI = ['Fatal error', 'Warning:', 'Notice:', 'not allowed', 'Internal Server Error'];
const T_PROVA = 'Let\'s see what would be imported';
const SOLO_RAW = (process.env.SOLO || '').trim();
const SOLO = SOLO_RAW ? new Set(SOLO_RAW.split(',').map((s) => parseInt(s.trim(), 10)).filter((n) => n > 0)) : null;
const SALVA_DOPO_IMPORT = process.env.SALVA_DOPO_IMPORT === '1';
const SNAPSHOT_PATH = process.env.SNAPSHOT_PATH || '';

let falliti = 0;
let t = ''; /* testo dell'ultima scheda Importa aperta: lo usano piu' contratti (1, 4, 5, 6) */
const rosso = (n, msg) => { falliti++; console.log('ROSSO contratto ' + n + ': ' + msg); };
const nonProvato = (n, why) => { falliti++; console.log('NON PROVATO contratto ' + n + ': ' + why); };
const verde = (n, msg) => console.log('VERDE contratto ' + n + ': ' + msg);
const deve = (n) => !SOLO || SOLO.has(n);
const salta = (n) => { if (SOLO && !SOLO.has(n)) { console.log('SALTATO contratto ' + n); return true; } return false; };

/* WP-CLI: le Deprecated di wp-cli sporcano l'uscita, quindi il valore e' dopo "R=". */
function wpRaw(args) {
  return execFileSync('wp', args, { cwd: WP_DIR, encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'], maxBuffer: 1 << 26 });
}
function php(codice) {
  const out = wpRaw(['eval', 'echo "\\nR=" . (' + codice + ');']);
  const m = out.match(/R=([\s\S]*)$/);
  return m ? m[1].trim() : '';
}
function plugAttivi() {
  return wpRaw(['plugin', 'list', '--status=active', '--field=name']).split('\n')
    .map((s) => s.trim()).filter((s) => s && !/^(PHP )?Deprecated/.test(s));
}

const pause = (ms) => new Promise((r) => setTimeout(r, ms));
let pagina;
const visitate = new Set();

async function testo() {
  try { return await pagina.evaluate(() => (document.body ? document.body.innerText : '')); } catch (e) { return ''; }
}
/* Contratto 8: ogni pagina vista viene scansionata. */
async function scansiona(dove) {
  let t = await testo();
  /* Le frasi raccolte nella tabella «Strings» sono contenuto del sito (anche «not allowed» di WordPress), non messaggi d'errore del plugin: non si scansionano. */
  const frasi = await pagina.evaluate(() => {
    if (!document.getElementById('mee-lang-frasi-stringhe')) { return ''; }
    const corpo = document.querySelector('.mee-lang-tabella-lingue tbody');
    return corpo ? corpo.innerText : '';
  }).catch(() => '');
  if (frasi) t = t.split(frasi).join('');
  for (const f of TESTI_ROSSI) {
    if (t.includes(f) && !/wp-content\/plugins\/(?!mee-lang)[^\s]*\.php/.test(t.slice(t.indexOf(f), t.indexOf(f) + 400))) rosso(8, dove + ' dice «' + f + '»: ...' + t.slice(Math.max(0, t.indexOf(f) - 40), t.indexOf(f) + 200).replace(/\n/g, ' ') + '...');
  }
  visitate.add(dove);
  return t;
}
async function apri(url, dove) {
  /* [19/11/2026] WordPress ricorda il pannello Meta Boxes aperto: lasciato da un contratto, copriva la tela dei successivi (19 e 20 rossi solo nel giro intero). Ogni editor parte chiuso. */
  if (/post(-new)?\.php/.test(url)) php('(function(){$u=get_user_by("login","robot-mee-lang");if(!$u){return "no";}$k=$GLOBALS["wpdb"]->get_blog_prefix()."persisted_preferences";$p=get_user_meta($u->ID,$k,true);if(is_array($p)&&isset($p["core/edit-post"])){unset($p["core/edit-post"]["metaBoxesMainIsOpen"],$p["core/edit-post"]["metaBoxesMainOpenHeight"]);update_user_meta($u->ID,$k,$p);}return "ok";})()');
  await pagina.goto(url, { waitUntil: 'domcontentloaded', timeout: 120000 });
  await pagina.waitForTimeout(800);
  return scansiona(dove || url.replace(BASE, ''));
}
const bottone = (nome) => pagina.locator('button, input[type=submit]').filter({ hasText: nome }).first();
async function haBottone(nome) { return (await bottone(nome).count()) > 0; }
async function aspetta(cond, ms, passo) {
  const fine = Date.now() + ms;
  while (Date.now() < fine) {
    try { if (await cond()) return true; } catch (e) { /* pagina in navigazione */ }
    await pause(passo || 1000);
  }
  return false;
}

/* Contratto 2 */
async function annulla(n) {
  const b = bottone('Undo the import');
  /* Un bottone che una persona non puo' vedere non e' cliccabile: si dice com'e' la pagina. */
  if (!(await b.isVisible().catch(() => false))) {
    const info = await pagina.evaluate(() => { const x = document.querySelector('.mee-lang-bottone-rifai'); const r = x ? x.getBoundingClientRect() : null; const cs = x ? getComputedStyle(x) : null; return { url: location.href, htmlLen: document.documentElement.outerHTML.length, bodyTxt: (document.body.innerText || '').length, rect: r && [r.x, r.y, r.width, r.height], display: cs && cs.display, vis: cs && cs.visibility, genitoreDisplay: x && x.closest('form') ? getComputedStyle(x.closest('form')).display : null }; }).catch((e) => ({ err: String(e) }));
    await pagina.screenshot({ path: '/tmp/robot-undo-invisibile.png' }).catch(() => {});
    rosso(n, '«Undo the import» c\'e\' nel DOM ma non e\' visibile: ' + JSON.stringify(info) + ' (schermata /tmp/robot-undo-invisibile.png)');
    return;
  }
  const diag = await pagina.evaluate(() => { const x = document.querySelector('.mee-lang-bottone-rifai'); const r = x.getBoundingClientRect(); const top = document.elementFromPoint(r.x + r.width / 2, r.y + r.height / 2); return { disabled: x.disabled, ariaDis: x.getAttribute('aria-disabled'), fieldsetDis: !!x.closest('fieldset:disabled'), rect: [r.x, r.y, r.width, r.height], inView: r.y < innerHeight, topEl: top ? top.tagName + '.' + top.className + '#' + top.id : null, sameEl: top === x, scrollY: scrollY, docH: document.documentElement.scrollHeight }; }).catch((e) => ({ err: String(e) }));
  /* Come una persona: scorre fino al bottone e controlla che niente ci stia sopra; poi clic (force: Playwright resta
     in attesa di «stabile» perche' la scheda ridisegna di continuo, ma il bottone e' li' e si preme). */
  await pagina.evaluate(() => document.querySelector('.mee-lang-bottone-rifai').scrollIntoView({ block: 'center' }));
  await pagina.waitForTimeout(300);
  const sopra = await pagina.evaluate(() => { const x = document.querySelector('.mee-lang-bottone-rifai'); const r = x.getBoundingClientRect(); const t = document.elementFromPoint(r.x + r.width / 2, r.y + r.height / 2); return t === x || x.contains(t) ? '' : (t ? t.tagName + '.' + t.className : 'niente'); });
  if (sopra) { rosso(n, '«Undo the import» e\' coperto da un altro elemento: ' + sopra); return; }
  const campioni = [];
  for (let i = 0; i < 6; i++) { campioni.push(JSON.stringify(await b.boundingBox().catch(() => null))); await pagina.waitForTimeout(500); }
  if (new Set(campioni).size > 1) { await pagina.screenshot({ path: '/tmp/robot-undo-instabile.png' }).catch(() => {}); console.log('DIAGNOSI Undo instabile, posizioni: ' + campioni.join(' ') + ' url ' + pagina.url()); }
  await Promise.all([
    pagina.waitForURL(/mee_lang_esito=import_annullato/, { timeout: 240000 }).catch(() => {}),
    b.click({ timeout: 240000, force: true }), // l'annullamento puo' durare minuti: il clic aspetta la risposta
  ]);
  await pagina.waitForTimeout(800);
  const url = pagina.url();
  const t = await scansiona('dopo Undo the import');
  const problemi = [];
  if (!/mee_lang_esito=import_annullato/.test(url)) problemi.push('atteso redirect con mee_lang_esito=import_annullato, trovato ' + url.replace(BASE, ''));
  const gruppi = php('mee_lang_import_gruppi_gia_fatti("wpml")');
  if (gruppi !== '0') problemi.push('gruppi gia fatti atteso 0, trovato "' + gruppi + '"');
  if (!plugAttivi().includes('sitepress-multilingual-cms')) problemi.push('WPML atteso attivo, trovato spento');
  if (php('get_option("mee_lang_import_fatto", null) === null ? "assente" : "presente"') !== 'assente') problemi.push('opzione mee_lang_import_fatto attesa assente, presente');
  if (!t.includes(T_PROVA)) problemi.push('la pagina non mostra «' + T_PROVA + '»');
  if (!t.includes('Import now')) problemi.push('la pagina non mostra «Import now»');
  if (problemi.length) problemi.forEach((p) => rosso(n, p)); else verde(n, 'Undo the import: redirect, 0 gruppi, WPML attivo, opzione assente, bottoni tornati');
}

(async () => {
  const inizio = Date.now();
  if (!WP_DIR || !PASSWORD) { console.log('NON PROVATO: servono WP_DIR e ROBOT_PASS (usa tests/robot-bottoni.sh)'); process.exit(2); }
  const browser = await chromium.launch();
  const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 } });
  pagina = await ctx.newPage();
  pagina.on('dialog', (d) => d.accept().catch(() => {})); // conferme tipo «Cancel the import?»
  try {
    // [13/11/2026] Cookie di accesso generati da WordPress (wp_generate_auth_cookie): niente modulo di login.
    const biscotti = JSON.parse(php('(function(){$u=get_user_by("login","' + UTENTE + '");$s=time()+7200;return wp_json_encode(array(array("name"=>AUTH_COOKIE,"value"=>wp_generate_auth_cookie($u->ID,$s,"auth"),"path"=>"/wp-admin"),array("name"=>LOGGED_IN_COOKIE,"value"=>wp_generate_auth_cookie($u->ID,$s,"logged_in"),"path"=>"/")));})()'));
    await ctx.addCookies(biscotti.map((b) => ({ name: b.name, value: b.value, path: b.path, domain: '127.0.0.1' })));
    await pagina.goto(BASE + '/wp-admin/', { waitUntil: 'commit', timeout: 300000 });
    await pagina.waitForURL((u) => !u.href.includes('wp-login.php'), { timeout: 240000, waitUntil: 'commit' }).catch(() => {}); // il primo admin dopo il ripristino e' lento
    if (pagina.url().includes('wp-login.php')) { console.log('NON PROVATO: login'); await browser.close(); process.exit(2); }

    /* 1. Partenza */
    let undoPendente = !!SOLO && deve(2); /* con SOLO il contratto 1 e' saltato e non lo imposta: lo stato salvato e' gia' dopo l'import, l'Undo si fa in fondo */
    if (salta(1)) {
      // contratto 1 saltato
    } else {
    wpRaw(['plugin', 'activate', 'sitepress-multilingual-cms', 'wp-seo-multilingual']);
    wpRaw(['option', 'delete', 'mee_lang_import_fatto']);
    /* Partenza senza Undo da provare: via anche il segno dell'import vivo, altrimenti la scheda Importa rispegne WPML (ed e' giusto che lo faccia). */
    if (!deve(2) && php('get_option("mee_lang_import_lingue", null) === null ? "assente" : "presente"') === 'presente') wpRaw(['option', 'delete', 'mee_lang_import_lingue']);
    t = await apri(IMPORTA, 'scheda Importa (partenza)');
    const attivi0 = plugAttivi();
    if (!attivi0.includes('sitepress-multilingual-cms')) rosso(1, 'WPML atteso attivo dopo wp plugin activate, trovato spento');
    else verde(1, 'WPML e WPML SEO attivi, opzione cancellata, scheda Importa aperta');
    if (deve(2) && await haBottone('Undo the import')) {
      await annulla(2);
      await apri(IMPORTA, 'scheda Importa (dopo undo)');
    } else { undoPendente = !deve(2) ? false : true; if (!deve(2) && SOLO) salta(2); }
    }

    /* 3. Anteprima */
    if (salta(3)) {
      // saltato
    } else if (!(await haBottone(T_PROVA))) nonProvato(3, 'il bottone «' + T_PROVA + '» non c\'e\'');
    else {
      await bottone(T_PROVA).click();
      const scatola = pagina.locator('.mee-lang-importa-prova').first();
      const ok = await aspetta(async () => (await scatola.innerText()).includes('Importing'), 120000, 1500);
      const s = await scatola.innerText().catch(() => '');
      if (!ok) rosso(3, 'entro 120s la scatola doveva contenere «Importing», trovato: «' + s.slice(0, 160).replace(/\n/g, ' ') + '»');
      else if (s.includes('already imported')) rosso(3, 'la scatola contiene «already imported»: «' + s.slice(0, 160).replace(/\n/g, ' ') + '»');
      else verde(3, 'anteprima: «' + s.slice(0, 80).replace(/\n/g, ' ') + '»');
      await scansiona('dopo anteprima');
    }

    /* 4. Import now */
    let importFinitoOk = false;
    if (salta(4)) {
      // saltato
    } else if (!(await haBottone('Import now'))) nonProvato(4, 'il bottone «Import now» non c\'e\'');
    else {
      await bottone('Import now').click();
      await pagina.waitForTimeout(3000);
      let finito = false;
      const limite = Date.now() + 15 * 60000;
      let giro = 0;
      while (Date.now() < limite && !finito) {
        await pause(10000);
        giro++;
        if (giro % 6 === 0) { try { await pagina.goto(IMPORTA, { waitUntil: 'domcontentloaded', timeout: 120000 }); } catch (e) { /* riprova al giro dopo */ } }
        finito = (await testo()).includes('Import complete');
      }
      if (!finito) rosso(4, 'entro 15 minuti doveva comparire «Import complete», non comparso');
      else {
        const p = [];
        const att = plugAttivi();
        const sp = att.filter((x) => x === 'sitepress-multilingual-cms' || x === 'wp-seo-multilingual' || x === 'woocommerce-multilingual' || x.startsWith('wpml-'));
        if (sp.length) p.push('plugin WPML attesi spenti, ancora attivi: ' + sp.join(', '));
        if (!att.includes('woocommerce')) p.push('woocommerce atteso attivo, trovato spento');
        t = await apri(IMPORTA, 'scheda Importa (dopo import)');
        if (t.includes(T_PROVA)) p.push('la scheda mostra ancora «' + T_PROVA + '»');
        if (t.includes('Import now')) p.push('la scheda mostra ancora «Import now»');
        if (!t.includes('Undo the import')) p.push('«Undo the import» non visibile');
        if (p.length) p.forEach((x) => rosso(4, x)); else { verde(4, 'import finito, WPML spento, woocommerce attivo, scheda pulita, Undo visibile'); importFinitoOk = true; }
        if (SALVA_DOPO_IMPORT && importFinitoOk && SNAPSHOT_PATH) {
          try {
            wpRaw(['db', 'export', SNAPSHOT_PATH]);
            const st = require('fs').statSync(SNAPSHOT_PATH);
            console.log('SNAPSHOT dopo l\'import salvato: ' + st.size);
          } catch (e) {
            nonProvato(4, 'snapshot dopo import fallito: ' + String(e && e.message ? e.message : e));
          }
        }
        if (process.env.MEE_DIAG) console.log('DIAG\n' + require('child_process').execSync('wp eval-file ' + process.env.MEE_DIAG + ' 2>&1', { cwd: process.env.WP_DIR }).toString()); // diagnosi a import fatto, solo se richiesta
        // contratto 10 [15/11/2026]: a import fatto la tabella delle lingue ha UNA riga per pagina e la tendina «What» (Pages, Posts, Products)
        if (!salta(10)) {
        await apri(BASE + '/wp-admin/admin.php?page=mee-lang&scheda=traduci', 'scheda Translate (tabella)');
        const tab = await pagina.evaluate(() => { const t = [...document.querySelectorAll('.mee-lang-tabella-lingue tbody tr td:first-child strong')].map((e) => e.textContent.trim()); return { righe: t.length, doppie: [...new Set(t.filter((x, i) => t.indexOf(x) !== i))], tendina: !!document.querySelector('#mee-lang-tabella-cosa'), tendine: document.querySelectorAll('select[name=cosa], select[name=mee_lang_tipo]').length }; });
        if (tab.righe > 0 && tab.doppie.length === 0 && tab.tendina && tab.tendine === 1) verde(10, 'tabella delle lingue: ' + tab.righe + ' righe, nessun titolo ripetuto, tendina What presente');
        else rosso(10, 'tabella delle lingue: ' + tab.righe + ' righe, titoli ripetuti: ' + tab.doppie.slice(0, 5).join(', ') + ', tendina What: ' + (tab.tendina ? 'si' : 'NO') + ', tendine di scelta del tipo: ' + tab.tendine + ' (deve essere 1)');
        }
      }
    }

    /* 5. Riaccendo WPML a mano */
    if (salta(5)) {
      // saltato
    } else {
    wpRaw(['plugin', 'activate', 'sitepress-multilingual-cms']);
    t = await apri(IMPORTA, 'scheda Importa (WPML riacceso)');
    const p5 = [];
    if (plugAttivi().includes('sitepress-multilingual-cms')) p5.push('WPML atteso di nuovo spento, trovato attivo');
    if (t.includes(T_PROVA)) p5.push('la scheda propone di nuovo «' + T_PROVA + '»');
    if (t.includes('Import now')) p5.push('la scheda mostra «Import now»');
    if (p5.length) p5.forEach((x) => rosso(5, x)); else verde(5, 'WPML riacceso a mano viene rispento, nessuna anteprima, nessun Import now');
    }
    // contratto 9 [13/11/2026]: nella barra nera il selettore e' un menu a tendina, lingua attuale in vista e le altre dentro
    if (salta(9)) {
      // saltato
    } else {
    await pagina.reload({ waitUntil: 'domcontentloaded', timeout: 120000 }); // nella richiesta di prima WPML era ancora caricato
    const barra = await pagina.evaluate(() => ({ sopra: (document.querySelector('#wp-admin-bar-mee-lang-lingue > .ab-item') || {}).textContent || '', immagini: document.querySelectorAll('#wp-admin-bar-mee-lang-lingue img').length, dentro: [...document.querySelectorAll('#wp-admin-bar-mee-lang-lingue .ab-submenu li')].map((l) => l.textContent.trim()) }));
    // [15/11/2026] «c'e' un'immagine rotta»: la bandierina e' un'emoji, WordPress la cambia in un'immagine che non carica se manca wp-exclude-emoji
    if (barra.immagini > 0) rosso(9, 'barra nera: ' + barra.immagini + ' immagini al posto della bandierina (icona rotta)');
    else if (barra.sopra.trim() && barra.dentro.length >= 1) verde(9, 'barra nera: in vista «' + barra.sopra.trim() + '», dentro ' + barra.dentro.join(', '));
    else rosso(9, 'barra nera: selettore a tendina atteso, trovato in vista «' + barra.sopra.trim() + '» e dentro ' + barra.dentro.length + ' lingue. Dati: ' + php('wp_json_encode(array("altro"=>mee_lang_altro_plugin_attivo(),"attive"=>mee_lang_lingue_attive(),"home"=>(int)get_option("page_on_front"),"links"=>mee_lang_links_traduzioni((int)get_option("page_on_front"))))'));
    }

    /* 6. Pagine nella lingua sbagliata */
    if (salta(6)) {
      // saltato
    } else {
    const haTit = t.includes('Pages in the wrong language');
    if (!haTit) nonProvato(6, 'la sezione «Pages in the wrong language» non c\'e\' (nessuna lingua di traduzione?)');
    else {
      const fine = await aspetta(async () => {
        const s = await pagina.locator('#mee-lang-controllo-stato').innerText().catch(() => '');
        const carte = await pagina.locator('.mee-lang-controllo-gruppo').count();
        const noPrb = (await pagina.locator('#mee-lang-controllo-scatola').count()) && /No problems found/.test(s);
        return carte > 0 || noPrb || (!/Checking pages/.test(s) && (await pagina.locator('#mee-lang-controllo-carica').count()) === 0);
      }, 300000, 2000);
      if (!fine) nonProvato(6, 'il controllo non e\' finito entro 300s');
      else {
        const carte = await pagina.locator('.mee-lang-controllo-gruppo').evaluateAll((els) => els.map((e) => ({
          tipo: e.getAttribute('data-mee-lang-tipo') || '', testo: e.innerText, forte: [...e.querySelectorAll('p > strong')].map((x) => x.innerText).join(' | '),
        })));
        const p = [];
        carte.forEach((c, i) => {
          for (const f of ['exactly the same as the original', 'the text is still in']) if (c.testo.includes(f)) p.push('carta ' + (i + 1) + ' contiene «' + f + '»');
          if (c.tipo === 'raggruppamento') {
            const segs = c.forte.split(' | ')[0].split('; ').filter(Boolean).slice(-1);
            segs.forEach((s) => { if (!s.includes(' + ')) p.push('carta ' + (i + 1) + ' propone un gruppo di una sola pagina: «' + s.slice(0, 80) + '». Testo carta: «' + c.testo.slice(0, 300).replace(/\n/g, ' ') + '»'); });
          }
        });
        await scansiona('controllo pagine in lingua sbagliata');
        if (p.length) p.forEach((x) => rosso(6, x)); else verde(6, carte.length + ' carte controllate, nessuna frase vietata, nessun gruppo di una pagina');
      }
    }
    }

    /* 7. Finestra di traduzione nell'editor (prima dell'Undo: l'Undo toglie i gruppi) */
    const vuoleEditor = deve(7) || deve(11) || deve(12) || deve(13) || deve(14) || deve(15) || deve(16) || deve(17) || deve(18) || deve(19) || deve(20);
    if (!vuoleEditor) {
      salta(7); salta(11); salta(12); salta(13); salta(14); salta(15); salta(16);
    } else {
    const id = php('(function(){global $wpdb;$t=$wpdb->prefix."icl_translations";$r=$wpdb->get_var("SELECT element_id FROM $t WHERE language_code=\'it\' AND source_language_code=\'en\' AND element_type IN (\'post_page\',\'post_post\') ORDER BY element_id LIMIT 1");return $r?(string)$r:"";})()');
    await apri(BASE + '/wp-admin/admin.php?page=mee-lang&scheda=traduci', 'scheda Translate'); // [14/11/2026] il contratto 8 la legge: niente avvisi PHP nella tabella delle lingue
    if (!/^\d+$/.test(id)) { if (deve(7)) nonProvato(7, 'nessuna pagina italiana con originale inglese trovata'); else console.log('NON PROVATO editor: nessuna pagina italiana con originale inglese trovata'); }
    else {
      await apri(BASE + '/wp-admin/post.php?post=' + id + '&action=edit', 'editor pagina ' + id);
      const ok = await aspetta(async () => (await pagina.locator('#mee-lang-traduzione').count()) > 0, 45000, 1000);
      // [14/11/2026] presente non basta: le finestre devono VEDERSI (nella tela, o col pannello «Meta Boxes» aperto da solo)
      const visto = ok && await aspetta(async () => {
        for (const f of pagina.frames()) if ((await f.locator('.mee-lang-inline-editor').count().catch(() => 0)) > 0) return true;
        const b = await pagina.locator('#mee-lang-traduzione textarea').first().boundingBox().catch(() => null);
        return !!(b && b.height > 10);
      }, 15000, 1000);
      if (!deve(7)) { salta(7); } else {
      if (!ok) rosso(7, 'editor della pagina ' + id + ': atteso riquadro #mee-lang-traduzione, non trovato');
      else if (!visto) rosso(7, 'editor della pagina ' + id + ': il riquadro di traduzione c\'e\' ma non si vede (pannello chiuso)');
      else {
        let dentro = 0; for (const f of pagina.frames()) dentro += await f.locator('.mee-lang-inline-editor').count().catch(() => 0);
        const blocchi = await (async () => { let n = 0; for (const f of pagina.frames()) n += await f.locator('.wp-block').count().catch(() => 0); return n; })();
        console.log('INLINE pagina ' + id + ': finestre dentro la tela ' + dentro + ', blocchi nella tela ' + blocchi);
        // [15/11/2026] «Perche' i meta box stanno sotto e non nell'editor, come volevo?»: il ripiego del pannello non basta, le finestre devono stare DENTRO la tela, sotto i blocchi di testo
        if (dentro > 0) verde(7, 'finestre di traduzione visibili nell\'editor della pagina ' + id + ' (dentro la tela: ' + dentro + ' su ' + blocchi + ' blocchi)');
        else rosso(7, 'editor della pagina ' + id + ': nessuna finestra di traduzione dentro la tela (' + blocchi + ' blocchi): ci sono solo nel pannello Meta Boxes');
      }
      }
      if (process.env.MEE_EDITOR) {
        const elenco = php('(function(){global $wpdb;$t=$wpdb->prefix."icl_translations";return implode(",",$wpdb->get_col("SELECT t.element_id FROM $t t JOIN {$wpdb->posts} p ON p.ID=t.element_id WHERE t.language_code=\'it\' AND t.source_language_code=\'en\' AND p.post_status IN (\'publish\',\'draft\') AND t.element_type IN (\'post_post\',\'post_page\') ORDER BY t.element_type DESC, t.element_id DESC LIMIT 14"));})()').split(',').filter((x) => /^\d+$/.test(x));
        for (const pid of elenco) {
          await apri(BASE + '/wp-admin/post.php?post=' + pid + '&action=edit', 'editor ' + pid);
          await aspetta(async () => (await pagina.locator('#mee-lang-traduzione').count()) > 0, 30000, 1000);
          await pagina.waitForTimeout(8000);
          let din = 0, blk = 0, txt = 0;
          for (const f of pagina.frames()) { din += await f.locator('.mee-lang-inline-editor').count().catch(() => 0); blk += await f.locator('.wp-block').count().catch(() => 0); txt += await f.locator('.wp-block-paragraph, .wp-block-heading, p.wp-block, h1.wp-block, h2.wp-block, h3.wp-block').count().catch(() => 0); }
          const tipo = php('get_post_type(' + pid + ')');
          const meta = await pagina.locator('#mee-lang-traduzione textarea').count().catch(() => 0);
          console.log('EDITOR ' + tipo + ' ' + pid + ': finestre nella tela ' + din + ', blocchi ' + blk + ', blocchi di testo ' + txt + ', campi nel riquadro Meta Boxes ' + meta);
        }
      }
      const codicePrima = php('md5(implode("",array_column(array_filter(mee_lang_segmenta(get_post(20827)->post_content),function($s){return "testo"!==$s["tipo"];}),"valore")))'); // [15/11/2026] contratto 12: il codice della copia 20827 prima del salvataggio del contratto 11
      /* 11. [15/11/2026] */
      if (salta(11)) {} else
      /* «Mostrare finestre con qualsiasi editore»: sotto il blocco Classic ci sono le finestre nella tela, salvano davvero, e dove c'erano gia' il numero non cambia. */
      {
        const finestre = async (pid, sel) => {
          await apri(BASE + '/wp-admin/post.php?post=' + pid + '&action=edit', 'editor ' + pid);
          await aspetta(async () => (await pagina.locator('#mee-lang-traduzione').count()) > 0, 30000, 1000);
          await pagina.waitForTimeout(8000);
          let n = 0; for (const f of pagina.frames()) n += await f.locator(sel).count().catch(() => 0);
          return n;
        };
        const testi = (pid) => { try { return JSON.parse(php('wp_json_encode(array_map(\"trim\",array_column(mee_lang_segmenti_da_tradurre(get_post(' + pid + ')->post_content),\"testo\")))') || '[]'); } catch (e) { return []; } };
        const PRIMA = { 274468: 21, 272684: 21, 136437: 8, 63677: 9, 30285: 20, 28068: 11, 22569: 10, 20766: 14, 20752: 16, 20638: 22, 20628: 23 };
        const guasti = [];
        for (const pid of Object.keys(PRIMA)) {
          const n = await finestre(pid, '.mee-lang-inline-editor:not(.mee-lang-url)');
          if (n !== PRIMA[pid]) guasti.push(pid + ': ' + n + ' finestre, erano ' + PRIMA[pid]);
        }
        for (const pid of [24886, 20836, 20827]) {
          const n = await finestre(pid, '.mee-lang-inline-classic');
          console.log('CLASSIC ' + pid + ': finestre nella tela ' + n);
          const visibile = await pagina.locator('#mee-lang-traduzione').evaluate((e) => !!(e.offsetWidth || e.offsetHeight)).catch(() => false);
          console.log('CLASSIC ' + pid + ': riquadro «Translate this page» visibile ' + visibile);
          if (visibile) guasti.push(pid + ': le finestre sono nella tela e il riquadro Meta Boxes e\' ancora visibile: doppione');
          if (n < 1) guasti.push(pid + ': nessuna finestra sotto il blocco Classic');
        }
        const prima = testi(20827);
        await finestre(20827, '.mee-lang-inline-classic');
        let campo = null;
        for (const f of pagina.frames()) { const c = f.locator('.mee-lang-inline-classic textarea').first(); if ((await c.count().catch(() => 0)) > 0) { campo = c; break; } }
        if (!campo) guasti.push('20827: campo della finestra non trovato');
        else {
          await campo.fill('ROBOT finestra Classic');
          const nomiPulsanti = await pagina.locator('.editor-header button, .edit-post-header button, [role=toolbar] button').evaluateAll((bs) => bs.map((b) => (b.getAttribute('aria-label') || b.textContent || '').trim()).filter(Boolean).slice(0, 14)).catch(() => []);
          console.log('CLASSIC pulsanti in testata: ' + nomiPulsanti.join(' | '));
          await pagina.keyboard.press('Control+s'); await pagina.keyboard.press('Meta+s');
          const scritto = await aspetta(async () => testi(20827).join(' ').includes('ROBOT finestra Classic'), 30000, 2000);
          const dopo = testi(20827);
          const diversi = dopo.length === prima.length ? dopo.filter((t, i) => t !== prima[i]).length : -1;
          console.log('CLASSIC salvataggio 20827: scritto ' + scritto + ', pezzi cambiati ' + diversi);
          if (!scritto) guasti.push('20827: il testo scritto nella finestra non e\' arrivato nella copia');
          else if (diversi !== 1) guasti.push('20827: dopo il salvataggio i pezzi cambiati sono ' + diversi + ' (atteso 1; -1 = numero di pezzi diverso)');
        }
        if (guasti.length) rosso(11, guasti.join(' | ')); else verde(11, 'finestre sotto il blocco Classic in 24886, 20836 e 20827; salvataggio di un solo pezzo; invariati gli altri 11');
      }
      /* 12. [15/11/2026] */
      if (salta(12)) {} else
      /* «almeno i testi: le finestre sopra il video, come nell'editor»: nel blocco Classic ogni finestra sta subito sotto il SUO testo e prima del testo che viene dopo, non tutte in fondo; e il salvataggio del contratto 11 non ha cambiato il codice della copia. */
      {
        const ordine = async (pid) => {
          const attesi = JSON.parse(php('wp_json_encode(array_map(function($p){return trim(preg_replace("/\\\\s+/u"," ",html_entity_decode($p["testo"],ENT_QUOTES|ENT_HTML5,"UTF-8")));},mee_lang_segmenti_da_tradurre(get_post(' + pid + ')->post_content)))') || '[]');
          await apri(BASE + '/wp-admin/post.php?post=' + pid + '&action=edit', 'editor ' + pid);
          await aspetta(async () => (await pagina.locator('#mee-lang-traduzione').count()) > 0, 30000, 1000);
          await pagina.waitForTimeout(8000);
          for (const f of pagina.frames()) {
            const r = await f.evaluate((attesi) => {
              const v = document.querySelector('.mee-lang-vista-classic');
              if (!v) return null;
              const c = v.cloneNode(true);
              c.querySelectorAll('.mee-lang-inline-classic').forEach((w) => w.replaceWith(' §§ '));
              const s = c.textContent.replace(/\s+/g, ' ');
              const sbagli = []; let pos = 0;
              attesi.forEach((t, i) => {
                const a = s.indexOf(t, pos);
                if (a < 0) { sbagli.push('testo ' + (i + 1) + ' non trovato nella vista'); return; }
                const b = s.indexOf('§§', a + t.length);
                if (b < 0 || s.slice(a + t.length, b).trim() !== '') sbagli.push('la finestra ' + (i + 1) + ' non e\' subito sotto il suo testo');
                pos = b < 0 ? a + t.length : b + 2;
              });
              return { attesi: attesi.length, dentro: v.querySelectorAll('.mee-lang-inline-classic').length, tutte: document.querySelectorAll('.mee-lang-inline-classic').length, sbagli, foto: [...v.querySelectorAll('img')].filter((i) => i.naturalWidth > 0).length, img: v.querySelectorAll('img').length };
            }, attesi).catch(() => null);
            if (r) return r;
          }
          return null;
        };
        const guasti = [];
        for (const pid of [20836, 24886, 20827]) {
          const r = await ordine(pid);
          console.log('ORDINE ' + pid + ': ' + JSON.stringify(r));
          if (!r) guasti.push(pid + ': nella tela non c\'e\' la vista del testo (.mee-lang-vista-classic): le finestre sono tutte in fondo');
          else if (r.attesi < 1 || r.dentro !== r.attesi || r.tutte !== r.attesi) guasti.push(pid + ': finestre dentro il testo ' + r.dentro + ', in tutto ' + r.tutte + ', testi ' + r.attesi + ' (devono essere uguali)');
          else if (r.sbagli.length) guasti.push(pid + ': ' + r.sbagli.slice(0, 3).join('; '));
        }
        const codiceDopo = php('md5(implode("",array_column(array_filter(mee_lang_segmenta(get_post(20827)->post_content),function($s){return "testo"!==$s["tipo"];}),"valore")))');
        if (codiceDopo !== codicePrima) guasti.push('20827: dopo il salvataggio il codice della copia (tag, shortcode) e\' cambiato: il contenuto salvato non deve cambiare');
        if (guasti.length) rosso(12, guasti.join(' | ')); else verde(12, 'blocco Classic: ogni finestra subito sotto il suo testo in 20836, 24886 e 20827; codice della copia 20827 invariato dopo il salvataggio');
      }
      /* 14. [16/11/2026] */
      if (salta(14)) {} else
      /* «Voglio editare la galleria dell'originale inglese, come faccio se non si vede?»: nell'ORIGINALE il blocco Classic resta quello normale, senza vista di sola lettura e senza finestre sotto il Classic. */
      {
        const base = php('mee_lang_base_id(20827)');
        if (!/^\d+$/.test(base) || String(base) === '20827') nonProvato(14, 'originale di 20827 non trovato (' + base + ')');
        else {
          await apri(BASE + '/wp-admin/post.php?post=' + base + '&action=edit', 'editor originale ' + base);
          await pagina.waitForTimeout(12000);
          let vista = 0, classicWin = 0, classic = 0;
          for (const f of pagina.frames()) {
            vista += await f.locator('.mee-lang-vista-classic').count().catch(() => 0);
            classicWin += await f.locator('.mee-lang-inline-classic').count().catch(() => 0);
            classic += await f.locator('[data-type="core/freeform"]').count().catch(() => 0);
          }
          console.log('ORIGINALE ' + base + ': blocchi Classic ' + classic + ', vista di sola lettura ' + vista + ', finestre sotto il Classic ' + classicWin);
          /* [18/11/2026] Dal 17/11 (478b0a5) l'originale ha le finestre sotto il Classic: resta vietata solo la vista di sola lettura. */
          if (vista > 0) rosso(14, 'originale ' + base + ': la vista di sola lettura compare anche sull\'originale (' + vista + ')');
          else if (classic < 1) nonProvato(14, 'originale ' + base + ': nessun blocco Classic nella tela, non si puo\' dire');
          else if (classicWin < 1) rosso(14, 'originale ' + base + ': nessuna finestra di traduzione sotto il Classic (ordine del 17/11)');
          else verde(14, 'originale ' + base + ': il Classic resta modificabile (nessuna vista di sola lettura) e sotto ci sono le finestre di traduzione (' + classicWin + ')');
        }
      }
      /* 15. [16/11/2026] */
      if (salta(15)) {} else
      /* «Dentro Breed ci sono gia' pagine fatte con Elementor»: una copia Elementor vera, con Elementor 4.4.0 attivo, mostra i campi el: nel riquadro e salva UN solo testo senza rompere _elementor_data. */
      {
        const EID = 17663;
        const guasti = [];
        try { wpRaw(['plugin', 'activate', 'elementor']); } catch (e) { guasti.push('Elementor non si attiva: ' + String(e.message).slice(0, 120)); }
        const prima = php('get_post_meta(' + EID + ',"_elementor_data",true)');
        await apri(BASE + '/wp-admin/post.php?post=' + EID + '&action=edit', 'editor Elementor ' + EID);
        await pagina.waitForTimeout(10000);
        const vista = await pagina.evaluate(() => {
          const b = document.getElementById('mee-lang-traduzione');
          const campi = [...document.querySelectorAll('#mee-lang-traduzione [name^="mee_lang_trad[el"]')];
          return { visibile: !!(b && (b.offsetWidth || b.offsetHeight)), campi: campi.length, bottone: !!document.querySelector('#elementor-editor-button, .elementor-switch-mode-button, [id*="elementor-edit-mode"]') };
        });
        console.log('ELEMENTOR ' + EID + ': riquadro visibile ' + vista.visibile + ', campi el: ' + vista.campi + ', bottone Edit with Elementor ' + vista.bottone);
        if (!vista.visibile || vista.campi < 1) guasti.push(EID + ': con Elementor il riquadro deve essere visibile e avere campi el: (visibile ' + vista.visibile + ', campi ' + vista.campi + ')');
        else {
          await pagina.locator('#mee-lang-traduzione [name^="mee_lang_trad[el"]').first().fill('ROBOT Elementor');
          const pulsante = pagina.locator('#publish, #save-post').first();
          if ((await pulsante.count()) > 0) await pulsante.click(); else { await pagina.keyboard.press('Control+s'); await pagina.keyboard.press('Meta+s'); }
          await pagina.waitForTimeout(9000);
          const dopo = php('get_post_meta(' + EID + ',"_elementor_data",true)');
          const foglie = (x, acc) => { if (typeof x === 'string') acc.push(x); else if (x && typeof x === 'object') Object.values(x).forEach((v) => foglie(v, acc)); return acc; };
          let a = null, b = null;
          try { a = foglie(JSON.parse(prima), []); b = foglie(JSON.parse(dopo), []); } catch (e) { guasti.push(EID + ': _elementor_data non e\' piu\' JSON valido dopo il salvataggio'); }
          if (a && b) {
            const diversi = a.length === b.length ? a.filter((t, i) => t !== b[i]).length : -1;
            console.log('ELEMENTOR salvataggio ' + EID + ': stringhe ' + a.length + ' prima, ' + b.length + ' dopo, cambiate ' + diversi + ', testo nuovo presente ' + b.includes('ROBOT Elementor'));
            if (!b.includes('ROBOT Elementor')) guasti.push(EID + ': il testo scritto nel campo el: non e\' arrivato in _elementor_data');
            else if (diversi !== 1) guasti.push(EID + ': dopo il salvataggio le stringhe cambiate sono ' + diversi + ' (atteso 1; -1 = numero di stringhe diverso)');
          }
        }
        if (guasti.length) rosso(15, guasti.join(' | ')); else verde(15, 'copia Elementor ' + EID + ' di Breed con Elementor 4.4.0 attivo: campi el: nel riquadro, un solo testo salvato, _elementor_data ancora valido');
      }
      /* 16. [16/11/2026] */
      if (salta(16)) {} else
      /* Blocco Classic della copia: niente tasto Preview/Edit (la vista resta sempre), la vista segue quello che si scrive nella finestra, e un pezzo che e' SOLO un indirizzo non si traduce e non cambia dopo il salvataggio. */
      {
        const guasti = [];
        /* Elementor acceso dal contratto 15: sulla copia 24886 c'e' _elementor_data vecchio e la vista
           del Classic non si stampa piu'. Qui si misura il Classic, quindi Elementor si spegne. */
        try { wpRaw(['plugin', 'deactivate', 'elementor']); } catch (e) { guasti.push('Elementor non si spegne: ' + String(e.message).slice(0, 120)); }
        const apriCopia = async (pid) => {
          await apri(BASE + '/wp-admin/post.php?post=' + pid + '&action=edit', 'editor ' + pid + ' (classic)');
          await aspetta(async () => (await pagina.locator('#mee-lang-traduzione').count()) > 0, 30000, 1000);
          const comparse = await aspetta(async () => {
            let n = 0;
            for (const f of pagina.frames()) n += await f.locator('.mee-lang-inline-classic').count().catch(() => 0);
            return n > 0;
          }, 30000, 1500);
          if (comparse) await pagina.waitForTimeout(2500);
          return comparse;
        };
        /* 16a: il tasto Preview/Edit non deve esistere. */
        const comparse = await apriCopia(24886);
        let apriBottoni = 0;
        for (const f of pagina.frames()) apriBottoni += await f.locator('.mee-lang-classic-apri').count().catch(() => 0);
        console.log('CONTRATTO16 24886: finestre comparse ' + comparse + ', bottoni Preview/Edit ' + apriBottoni);
        if (!comparse) guasti.push('16a: le finestre della copia 24886 non sono comparse');
        else if (apriBottoni !== 0) guasti.push('16a: il tasto Preview/Edit e\' ancora nel DOM (' + apriBottoni + ' bottoni .mee-lang-classic-apri)');
        /* 16b: scrivendo nella finestra, la vista in alto si aggiorna entro 2 secondi. */
        let tela = null;
        let campo16 = null;
        for (const f of pagina.frames()) {
          const c = f.locator('.mee-lang-inline-classic textarea').first();
          if ((await c.count().catch(() => 0)) > 0) { tela = f; campo16 = c; break; }
        }
        if (!campo16) guasti.push('16b: nessuna finestra con textarea nella copia 24886');
        else {
          const pezzo16 = await campo16.evaluate((e) => { const m = e.closest('[data-mee-lang-pezzo]'); return m ? m.getAttribute('data-mee-lang-pezzo') : ''; }).catch(() => '');
          await campo16.fill('ROBOT-VIVO');
          const vivo = await aspetta(async () => tela.evaluate((n) => {
            const v = document.querySelector('.mee-lang-vista-classic');
            if (!v) return false;
            const s = n ? v.querySelector('[data-mee-lang-testo="' + n + '"]') : null;
            return !!(s && s.textContent.indexOf('ROBOT-VIVO') >= 0);
          }, pezzo16).catch(() => false), 2000, 250);
          console.log('CONTRATTO16 24886: pezzo ' + pezzo16 + ', vista aggiornata ' + vivo);
          if (!vivo) guasti.push('16b: dopo aver scritto ROBOT-VIVO la vista in alto non lo mostra entro 2s nel suo span [data-mee-lang-testo]');
        }
        /* 16c: un pezzo che e' solo un URL non e' una finestra e non cambia dopo il salvataggio. */
        const prova16 = (() => {
          try {
            return JSON.parse(php('(function(){$righe=array("Testo originale per prova.","[embed]https://www.youtube.com/watch?v=wHta_9uJhGY&feature=youtu.be[/embed]","[embed]https://www.youtube.com/watch?v=wHta_9uJhGY&amp;feature=youtu.be[/embed]");$id=wp_insert_post(array("post_title"=>"ROBOT EMBED","post_content"=>implode("\\n\\n",$righe),"post_status"=>"publish","post_type"=>"post"),true);if(is_wp_error($id)){return "ERR:".$id->get_error_message();}$copia=mee_lang_crea_traduzione((int)$id,"it");return wp_json_encode(array("id"=>(int)$id,"copia"=>(int)$copia));})()'));
          } catch (e) { return { errore: String(e.message || e) }; }
        })();
        if (!prova16 || !prova16.id || !prova16.copia) guasti.push('16c: originale di prova non creato (' + JSON.stringify(prova16) + ')');
        else {
          const md5Embed = (pid) => php('(function(){preg_match_all("/\\[embed\\].*?\\[\\/embed\\]/s",(string)get_post(' + pid + ')->post_content,$m);return md5(implode("|",$m[0]));})()');
          const prima16 = md5Embed(prova16.copia);
          const comparse16 = await apriCopia(prova16.copia);
          let conUrl = 0;
          let finestre16 = 0;
          for (const f of pagina.frames()) {
            finestre16 += await f.locator('.mee-lang-inline-classic').count().catch(() => 0);
            conUrl += await f.locator('.mee-lang-inline-classic textarea').evaluateAll((as) => as.filter((a) => /youtu/i.test(a.value || '')).length).catch(() => 0);
          }
          console.log('CONTRATTO16 prova ' + prova16.copia + ': finestre ' + finestre16 + ', con youtu ' + conUrl);
          if (!comparse16) guasti.push('16c: le finestre della copia di prova non sono comparse');
          if (conUrl !== 0) guasti.push('16c: ' + conUrl + ' finestre offrono da tradurre un indirizzo (la textarea contiene youtu)');
          let campoScrivi = null;
          for (const f of pagina.frames()) {
            const c = f.locator('.mee-lang-inline-classic textarea').first();
            if ((await c.count().catch(() => 0)) > 0) { campoScrivi = c; break; }
          }
          if (!campoScrivi) guasti.push('16c: nessuna finestra di testo su cui scrivere');
          else {
            await campoScrivi.fill('ROBOT EMBED VIVO');
            await pagina.keyboard.press('Control+s'); await pagina.keyboard.press('Meta+s');
            const scritto16 = await aspetta(async () => php('(string)get_post(' + prova16.copia + ')->post_content').indexOf('ROBOT EMBED VIVO') >= 0, 30000, 2000);
            const dopo16 = md5Embed(prova16.copia);
            console.log('CONTRATTO16 prova salvataggio: scritto ' + scritto16 + ', embed prima ' + prima16 + ', dopo ' + dopo16);
            if (!scritto16) guasti.push('16c: il testo scritto in un\'altra finestra non e\' arrivato nella copia');
            if (dopo16 !== prima16) guasti.push('16c: dopo il salvataggio la riga [embed]...[/embed] non e\' piu\' identica byte per byte');
          }
        }
        /* 16d: un indirizzo si cambia SOLO aprendo la sua riga col tasto Translate. */
        const prova16d = (() => {
          try {
            return JSON.parse(php('(function(){$righe=array("Testo originale per il link.","[embed]https://www.youtube.com/watch?v=wHta_9uJhGY&feature=youtu.be[/embed]","Coda originale.");$id=wp_insert_post(array("post_title"=>"ROBOT URL","post_content"=>implode("\\n\\n",$righe),"post_status"=>"publish","post_type"=>"post"),true);if(is_wp_error($id)){return "ERR:".$id->get_error_message();}$copia=mee_lang_crea_traduzione((int)$id,"it");return wp_json_encode(array("id"=>(int)$id,"copia"=>(int)$copia));})()'));
          } catch (e) { return { errore: String(e.message || e) }; }
        })();
        const md5Contenuto = (pid) => php('md5((string)get_post(' + pid + ')->post_content)');
        const md5SenzaEmbed = (pid) => php('(function(){return md5(preg_replace("/\\[embed\\].*?\\[\\/embed\\]/s","[embed][/embed]",(string)get_post(' + pid + ')->post_content));})()');
        if (!prova16d || !prova16d.id || !prova16d.copia) guasti.push('16d: originale di prova non creato (' + JSON.stringify(prova16d) + ')');
        else {
          const primaSenza16d = md5SenzaEmbed(prova16d.copia);
          const comparse16d = await apriCopia(prova16d.copia);
          let riga16d = null;
          for (const f of pagina.frames()) {
            const r = f.locator('.mee-lang-inline-editor.mee-lang-url-chiusa:visible').first();
            /* la riga cambia classe (chiusa -> aperta) quando si preme Translate: dopo averla trovata chiusa la si segue con la classe che non cambia. Solo righe VISIBILI: nel riquadro nascosto ce n'e' una uguale. */
            if ((await r.count().catch(() => 0)) > 0) { riga16d = f.locator('.mee-lang-inline-editor.mee-lang-url:visible').first(); break; }
          }
          console.log('CONTRATTO16d prova ' + prova16d.copia + ': finestre ' + comparse16d + ', riga URL chiusa ' + !!riga16d);
          if (!comparse16d) guasti.push('16d: le finestre della copia di prova non sono comparse');
          if (!riga16d) guasti.push('16d: la riga URL chiusa (.mee-lang-url-chiusa) non c\'e\'');
          else {
            const testoRiga = (await riga16d.innerText().catch(() => '')) || '';
            /* Su un articolo nuovo Gutenberg apre una finestra (guida/modelli) che copre i tasti: si chiude prima di cliccare. */
            for (let i = 0; i < 3; i++) {
              if ((await pagina.locator('.components-modal__screen-overlay').count().catch(() => 0)) < 1) break;
              await pagina.keyboard.press('Escape').catch(() => {});
              await pagina.waitForTimeout(500);
            }
            const tasto16d = riga16d.locator('button', { hasText: 'Translate' }).first();
            if (!/youtu/i.test(testoRiga)) guasti.push('16d: la riga chiusa non mostra l\'indirizzo');
            if ((await tasto16d.count().catch(() => 0)) < 1) guasti.push('16d: la riga chiusa non ha il tasto Translate');
            else {
              /* click diretto dal browser: nel giro completo la riga viene ridisegnata di continuo e Playwright non la trova mai "stabile". */
              await tasto16d.evaluate((b) => b.click());
              const aperta16d = await aspetta(async () => (await riga16d.locator('input[type="text"]').count().catch(() => 0)) > 0, 5000, 250);
              console.log('CONTRATTO16d: riga aperta ' + aperta16d);
              if (!aperta16d) guasti.push('16d: dopo Translate il campo modificabile non compare');
              else {
                const campoUrl16d = riga16d.locator('input[type="text"]').first();
                const nuovo16d = 'https://example.com/video?x=1&y=2';
                await campoUrl16d.fill(nuovo16d);
                await pagina.keyboard.press('Control+s'); await pagina.keyboard.press('Meta+s');
                const arrivato16d = await aspetta(async () => php('(string)get_post(' + prova16d.copia + ')->post_content').indexOf(nuovo16d) >= 0, 30000, 2000);
                const contenuto16d = php('(string)get_post(' + prova16d.copia + ')->post_content');
                const dopo16d = md5SenzaEmbed(prova16d.copia);
                console.log('CONTRATTO16d salvataggio: nuovo URL ' + arrivato16d + ', resto identico ' + (dopo16d === primaSenza16d) + ', &amp; nuovo ' + (contenuto16d.indexOf('&amp;y=2') >= 0));
                if (!arrivato16d) guasti.push('16d: il nuovo indirizzo non e\' arrivato nella copia');
                if (dopo16d !== primaSenza16d) guasti.push('16d: il resto del contenuto non e\' rimasto identico');
                if (contenuto16d.indexOf('&amp;y=2') >= 0) guasti.push('16d: il salvataggio ha creato &amp; nell\'indirizzo');
                const riaperta = await apriCopia(prova16d.copia);
                let rigaAperta = null;
                for (const f of pagina.frames()) {
                  const r = f.locator('.mee-lang-inline-editor.mee-lang-url-aperta').first();
                  if ((await r.count().catch(() => 0)) > 0) { rigaAperta = r; break; }
                }
                console.log('CONTRATTO16d riapertura: finestre ' + riaperta + ', riga gia\' aperta ' + !!rigaAperta);
                if (!riaperta) guasti.push('16d: le finestre non sono tornate dopo la riapertura');
                if (!rigaAperta) guasti.push('16d: riaprendo la copia la riga con l\'indirizzo cambiato non e\' gia\' aperta');
                else {
                  const stesso16d = rigaAperta.locator('button', { hasText: 'Same as original' }).first();
                  if ((await stesso16d.count().catch(() => 0)) < 1) guasti.push('16d: la riga aperta non ha il tasto Same as original');
                  else {
                    await stesso16d.evaluate((b) => b.click());
                    await pagina.keyboard.press('Control+s'); await pagina.keyboard.press('Meta+s');
                    const md5Originale = md5Contenuto(prova16d.id);
                    const tornato16d = await aspetta(async () => md5Contenuto(prova16d.copia) === md5Originale, 30000, 2000);
                    console.log('CONTRATTO16d Same as original: contenuto identico all\'originale ' + tornato16d);
                    if (!tornato16d) guasti.push('16d: dopo Same as original la copia non e\' tornata identica all\'originale');
                  }
                }
              }
            }
          }
        }
        if (guasti.length) rosso(16, guasti.join(' | ')); else verde(16, 'blocco Classic della copia: nessun tasto Preview/Edit, la vista segue il testo scritto, indirizzi non tradotti e [embed] invariato dopo il salvataggio; la riga URL si apre col tasto Translate, si salva con & intatta, si riapre gia\' aperta e torna identica con Same as original');
      }
      /* 17. [16/11/2026] Scheda Translate > «Strings»: la voce c'e' nella tendina
         «What», l'elenco mostra le frasi raccolte con un campo per lingua, e il
         tasto Save scrive la traduzione nella memoria. Si prova solo quello che
         si vede: una frase, ROBOT-17, e la memoria che la contiene. */
      if (salta(17)) {} else
      {
        const guasti = [];
        const leggiRaccolte = () => {
          try { return JSON.parse(php('wp_json_encode(get_option("mee_lang_stringhe_da_tradurre", array()))') || '{}'); } catch (e) { return {}; }
        };
        const contaFrasi = (raccolte) => Object.keys(raccolte).reduce((n, l) => n + (raccolte[l] && typeof raccolte[l] === 'object' ? Object.keys(raccolte[l]).length : 0), 0);
        let raccolte = leggiRaccolte();
        let quante = contaFrasi(raccolte);
        if (!quante) {
          try {
            const lingua = php('(function(){foreach((array)mee_lang_lingue_attive() as $l){if((string)$l!==(string)mee_lang_lingua_del_sito())return (string)$l;}return "";})()');
            const links = lingua ? JSON.parse(php('wp_json_encode(array_values(array_map("get_permalink", get_posts(array("post_type"=>array("page","post"),"numberposts"=>3,"post_status"=>"publish","fields"=>"ids","meta_key"=>"mee_lang","meta_value"=>"' + lingua + '")))))') || '[]') : [];
            for (const u of links) { try { await apri(u, 'pagina tradotta per raccogliere le frasi'); } catch (e) { /* una pagina che non si apre non ferma il contratto */ } }
          } catch (e) { guasti.push('non sono riuscito a visitare le pagine tradotte: ' + String(e.message).slice(0, 120)); }
          raccolte = leggiRaccolte();
          quante = contaFrasi(raccolte);
        }
        console.log('CONTRATTO17 frasi raccolte: ' + quante);
        await apri(BASE + '/wp-admin/admin.php?page=mee-lang&scheda=traduci&cosa=strings', 'scheda Translate (Strings)');
        const scelta = await pagina.evaluate(() => { const s = document.querySelector('#mee-lang-tabella-cosa'); return s ? { valore: s.value, opzioni: [...s.options].map((o) => o.value) } : null; });
        console.log('CONTRATTO17 tendina: ' + JSON.stringify(scelta));
        if (!scelta || !scelta.opzioni.includes('strings')) guasti.push('la tendina What non ha la voce strings');
        else if (scelta.valore !== 'strings') guasti.push('con cosa=strings la tendina mostra «' + scelta.valore + '»');
        const righeTabella = await pagina.locator('.mee-lang-tabella-lingue tbody tr').count();
        const campo = pagina.locator('input[name^="mee_lang_str["]').first();
        const quantiCampi = await campo.count();
        console.log('CONTRATTO17 tabella: righe ' + righeTabella + ', campi ' + quantiCampi);
        /* [16/11/2026] la lingua vera di ogni frase: nessuna colonna dice Original text; ogni riga ha il suo menu della lingua e nessun campo nella lingua scelta. */
        const esame17 = await pagina.evaluate(() => {
          const teste = [...document.querySelectorAll('.mee-lang-tabella-lingue thead th')].map((t) => t.innerText.trim());
          const righe = [...document.querySelectorAll('.mee-lang-tabella-lingue tbody tr')].filter((r) => r.querySelector('select.mee-lang-lingua-frase'));
          let campoNellaSua = 0;
          for (const r of righe) {
            const lingua = r.querySelector('select.mee-lang-lingua-frase').value;
            if (r.querySelector('input[name$="][' + lingua + ']"]')) campoNellaSua++;
          }
          return { teste, righe: righe.length, campoNellaSua };
        }).catch(() => ({ teste: [], righe: 0, campoNellaSua: 0 }));
        console.log('CONTRATTO17 righe con menu lingua: ' + esame17.righe + ', campi nella lingua della frase: ' + esame17.campoNellaSua + ', teste: ' + esame17.teste.join('/'));
        if (esame17.teste.some((t) => /original text/i.test(t))) guasti.push('17: una colonna dice ancora Original text');
        if (esame17.righe < 1) guasti.push('17: nessuna riga ha il menu della lingua della frase');
        if (esame17.campoNellaSua > 0) guasti.push('17: ' + esame17.campoNellaSua + ' righe hanno un campo nella lingua della frase stessa');
        const extra17 = await pagina.evaluate(() => ({ bozze: !!document.querySelector('.mee-lang-tabella-lingue input[name="bozze"]'), tendina: !!document.querySelector('#mee-lang-tabella-dominio'), sezioni: document.querySelectorAll('tr.mee-lang-sezione').length }));
        const lingueIt = php('implode(",",array_map(function($f){return mee_lang_stringa_lingua($f,mee_lang_lingue_attive(),mee_lang_lingua_del_sito());},array("Dom","Lun","Aggiungi pagina","Nuova pagina","Nuovo articolo")))');
        const conDominio = php('count(array_filter(array_map("mee_lang_stringa_dominio",mee_lang_frasi_raccolte(mee_lang_lingue_attive()))))');
        console.log('CONTRATTO17 bozze ' + extra17.bozze + ', tendina plugin ' + extra17.tendina + ', sezioni ' + extra17.sezioni + ', lingue: ' + lingueIt + ', frasi con plugin: ' + conDominio);
        if (extra17.bozze) guasti.push('17: la casella Show drafts compare su Strings');
        if (!extra17.tendina) guasti.push('17: manca la tendina del plugin');
        if (extra17.sezioni < 1) guasti.push('17: la tabella non e divisa per plugin');
        if (lingueIt !== 'it,it,it,it,it') guasti.push('17: abbreviazioni e frasi italiane non riconosciute: ' + lingueIt);
        if (!(parseInt(conDominio, 10) > 0)) guasti.push('17: nessuna frase ha il plugin');
        if (!quante) guasti.push('nessuna frase raccolta: non c\'e\' niente da mostrare (visitate le pagine tradotte?)');
        else if (righeTabella < 1 || quantiCampi < 1) guasti.push('la tabella Strings non ha almeno una frase con il campo da tradurre');
        else {
          const nome17 = (await campo.getAttribute('name')) || '';
          const m17 = /\[([0-9a-f]{32})\]\[([a-z_-]+)\]/.exec(nome17);
          await campo.fill('ROBOT-17');
          const salva = pagina.locator('button[form="mee-lang-frasi-stringhe"]').first();
          if ((await salva.count()) < 1) guasti.push('il tasto Save della tabella Strings non c\'e\'');
          else {
            await salva.evaluate((b) => b.click()); /* click diretto: nel giro completo Playwright non trova il tasto "stabile" */
            await pagina.waitForLoadState('domcontentloaded').catch(() => {});
            /* il salvataggio fa un reindirizzamento: si aspetta che finisca, se no il contratto dopo (13) trova la pagina ancora in navigazione */
            await pagina.waitForLoadState('networkidle', { timeout: 20000 }).catch(() => {});
            await pagina.waitForTimeout(1500);
            const trovato = await aspetta(async () => 'trovato' === php('(function(){$h="' + (m17 ? m17[1] : '') + '";$t="' + (m17 ? m17[2] : '') + '";foreach(mee_lang_frasi_raccolte(mee_lang_lingue_attive()) as $fr){if(md5($fr)!==$h){continue;}$r=mee_lang_memoria_cerca((string)$fr,mee_lang_stringa_lingua((string)$fr,mee_lang_lingue_attive(),mee_lang_lingua_del_sito()),$t);return (is_array($r)&&false!==strpos((string)$r["tradotto"],"ROBOT-17"))?"trovato":"assente";}return "assente";})()'), 30000, 2000);
            console.log('CONTRATTO17 memoria: ROBOT-17 ' + (trovato ? 'trovato' : 'assente'));
            if (!trovato) guasti.push('dopo il salvataggio la memoria non contiene ROBOT-17');
          }
        }
        if (guasti.length) rosso(17, guasti.join(' | ')); else verde(17, 'scheda Translate > Strings: voce nella tendina What, ' + righeTabella + ' righe, ROBOT-17 salvato in memoria');
      }
      /* 20. [17/11/2026] Originale a blocchi con la copia ancora in un solo blocco Classic: le finestre della lingua ci sono lo stesso e nessun errore JavaScript. */
      if (salta(20)) {} else
      {
        const guasti = [];
        try { wpRaw(['plugin', 'deactivate', 'elementor']); } catch (e) { /* Elementor non e' installato o e' gia' spento */ }
        const coppia = php('(function(){$ids=get_posts(array("post_type"=>array("page","post"),"post_status"=>"publish","numberposts"=>400,"fields"=>"ids"));foreach($ids as $id){$g=mee_lang_gruppo($id);if(count($g)<2){continue;}foreach($g as $cod=>$cid){if((int)$cid===(int)$id){continue;}$a=0;foreach(parse_blocks((string)get_post_field("post_content",$cid)) as $b){if($b["blockName"]==="core/paragraph"){$a++;}}$c=0;foreach(parse_blocks((string)get_post_field("post_content",$id)) as $b){if($b["blockName"]==="core/paragraph"){$c++;}}if($a>=3&&$c>=3){return $id.",".$cid.",".$cod;}}}return ",,";})()').split(',');
        const salvato = coppia[0] ? php('base64_encode((string)get_post_field("post_content",' + coppia[1] + '))') : '';
        const errori = [];
        pagina.on('pageerror', (e) => errori.push(String(e.message).slice(0, 160)));
        if (!coppia[0]) { nonProvato(20, 'nessuna pagina con gruppo mee-lang e copia con almeno 3 paragrafi'); } else try {
          php('(function(){$h="";foreach(parse_blocks((string)get_post_field("post_content",' + coppia[1] + ')) as $b){$h.=render_block($b)."\\n\\n";}wp_update_post(array("ID"=>' + coppia[1] + ',"post_content"=>$h));return "ok";})()');
          php('(function(){$c=(string)get_post_field("post_content",' + coppia[1] + ');wp_update_post(array("ID"=>' + coppia[1] + ',"post_content"=>$c."Prima [gallery ids=1,2,3] dopo"));return "ok";})()');
          await apri(BASE + '/wp-admin/post.php?post=' + coppia[0] + '&action=edit', 'editor originale con copia Classic ' + coppia[0]);
          await pagina.waitForTimeout(10000);
          let finestre = 0; let campi = 0;
          for (const f of pagina.frames()) {
            finestre += await f.locator('.mee-lang-inline-editor, .mee-lang-inline-classic').count().catch(() => 0);
            campi += await f.locator('.mee-lang-inline-editor [contenteditable="true"], .mee-lang-inline-classic textarea').count().catch(() => 0);
          }
          console.log('CONTRATTO20 pagina ' + coppia[0] + ' con copia Classic ' + coppia[1] + ': finestre ' + finestre + ', campi scrivibili ' + campi + ', errori JS ' + errori.length + ' ' + errori.join(' | '));
          await pagina.screenshot({ path: '/tmp/robot-20.png' }).catch(() => {});
          if (finestre < 1) guasti.push('20: nessuna finestra sotto i blocchi');
          if (errori.length) guasti.push('20: errori JavaScript: ' + errori.join(' | '));
          await apri(BASE + '/wp-admin/post.php?post=' + coppia[1] + '&action=edit', 'editor della copia Classic ' + coppia[1]);
          await pagina.waitForTimeout(10000);
          await pagina.evaluate(() => { try { window.wp.data.dispatch('core/preferences').set('core/edit-post', 'welcomeGuide', false); } catch (e) {} });
          await pagina.keyboard.press('Escape');
          let bottone20 = 0; let tasto20 = null; for (const f of pagina.frames()) { const t = f.locator('.mee-lang-converti button'); const n = await t.count().catch(() => 0); if (n > 0 && !tasto20) { tasto20 = t.first(); } bottone20 += n; }
          console.log('CONTRATTO20 bottone Convert to blocks nella copia: ' + bottone20);
          await pagina.screenshot({ path: '/tmp/robot-20-copia.png' }).catch(() => {});
          if (bottone20 < 1) guasti.push('20: la copia con un solo blocco Classic non ha il bottone Convert to blocks');
          else {
            await tasto20.click({ force: true });
            await aspetta(async () => { let n = 0; for (const f of pagina.frames()) n += await f.locator('[data-type="core/paragraph"], [data-type="core/heading"]').count().catch(() => 0); return n >= 1; }, 40000, 2000);
            let blocchi20 = 0; for (const f of pagina.frames()) blocchi20 += await f.locator('[data-type="core/paragraph"], [data-type="core/heading"]').count().catch(() => 0);
            console.log('CONTRATTO20 blocchi di testo dopo la conversione: ' + blocchi20);
            let gal20 = 0; let testo20 = 0; for (const f of pagina.frames()) { gal20 += await f.locator('[data-type="core/gallery"]').count().catch(() => 0); testo20 += await f.locator('[data-type="core/paragraph"]:has-text("[gallery")').count().catch(() => 0); }
            console.log('CONTRATTO20 galleria dopo la conversione: blocchi Gallery ' + gal20 + ', paragrafi con [gallery ' + testo20);
            if (gal20 < 1 || testo20 > 0) guasti.push('20: la galleria scritta dentro una frase non e\' diventata un blocco Gallery');
            if (blocchi20 < 1) guasti.push('20: dopo Convert to blocks non ci sono blocchi di testo');
          }
        } finally {
          php('(function(){wp_update_post(array("ID"=>' + coppia[1] + ',"post_content"=>base64_decode("' + salvato + '")));return "ok";})()');
        }
        if (!coppia[0]) {} else if (guasti.length) rosso(20, guasti.join(' | ')); else verde(20, 'copia Classic: finestre presenti e nessun errore JS');
      }
      /* 19. [17/11/2026] Un blocco Classic con una galleria nell'originale: il bottone Convert to blocks c'e', e dopo la conversione si vedono le foto. */
      if (salta(19)) {} else
      {
        const guasti = [];
        try { wpRaw(['plugin', 'deactivate', 'elementor']); } catch (e) { /* Elementor non e' installato o e' gia' spento */ }
        const idc = php('(function(){$ids=get_posts(array("post_type"=>array("post","page"),"post_status"=>"publish","numberposts"=>300,"fields"=>"ids"));array_unshift($ids,1182);foreach(array(1,0) as $sc){foreach($ids as $id){$c=(string)get_post_field("post_content",$id);if(false===strpos($c,"<!-- wp:")&&false!==strpos($c,"[gallery")){if($sc&&(int)mee_lang_base_id($id)===(int)$id){continue;}return $id;}}}return 0;})()');
        if (!/^[1-9]\d*$/.test(idc)) { nonProvato(19, 'nessuna pagina Classic con una galleria'); } else {
          await apri(BASE + '/wp-admin/post.php?post=' + idc + '&action=edit', 'editor Classic con galleria ' + idc);
          await pagina.waitForTimeout(9000);
          await pagina.evaluate(() => { try { window.wp.data.dispatch('core/preferences').set('core/edit-post', 'welcomeGuide', false); } catch (e) {} });
          await pagina.keyboard.press('Escape');
          let trovato = false;
          for (const f of pagina.frames()) {
            const b = f.locator('[data-type="core/freeform"]').first();
            if ((await b.count().catch(() => 0)) > 0) { await b.click({ position: { x: 30, y: 10 }, force: true }).catch(() => {}); trovato = true; break; }
          }
          await pagina.waitForTimeout(2000);
          await pagina.screenshot({ path: '/tmp/robot-19-prima.png' }).catch(() => {});
          const conv = pagina.locator('button', { hasText: /convert to blocks/i });
          const trovaBottone = async () => { for (const f of pagina.frames()) { const b = f.locator('[data-type="core/freeform"]').first(); if ((await b.count().catch(() => 0)) > 0) { await b.click({ position: { x: 30, y: 10 }, force: true }).catch(() => {}); break; } } return (await conv.count()) > 0; };
          await aspetta(trovaBottone, 40000, 3000);
          const nConv = await conv.count();
          console.log('CONTRATTO19 pagina ' + idc + ': blocco Classic ' + trovato + ', bottoni Convert to blocks ' + nConv);
          if (!nConv) guasti.push('19: nel blocco Classic non c e il bottone Convert to blocks');
          else {
            await conv.first().click({ force: true });
            await pagina.waitForTimeout(7000);
            let foto = 0; for (const f of pagina.frames()) foto += await f.locator('.wp-block-gallery img, .wp-block-image img, [data-type="core/gallery"] img, [data-type="core/image"] img').count().catch(() => 0);
            await pagina.screenshot({ path: '/tmp/robot-19-dopo.png' }).catch(() => {});
            console.log('CONTRATTO19 foto dopo la conversione: ' + foto);
            let testoGalleria = 0; let bloccoGalleria = 0; for (const f of pagina.frames()) { testoGalleria += await f.locator('[data-type="core/paragraph"]:has-text("[gallery")').count().catch(() => 0); bloccoGalleria += await f.locator('[data-type="core/gallery"]').count().catch(() => 0); }
            console.log('CONTRATTO19 galleria: blocchi Gallery ' + bloccoGalleria + ', paragrafi con il testo [gallery ' + testoGalleria);
            if (testoGalleria > 0) guasti.push('19: la galleria e\' diventata testo ([gallery ...] in un paragrafo) invece di un blocco Gallery con le foto');
            if (foto < 1) guasti.push('19: dopo Convert to blocks non si vede nessuna foto');
          }
          if (guasti.length) rosso(19, guasti.join(' | ')); else verde(19, 'blocco Classic: Convert to blocks c\'e\' e si vedono le foto');
        }
      }
      /* 18. [17/11/2026] Un blocco della pagina senza compagno nella copia: la finestra della lingua e' scrivibile e al salvataggio il blocco entra nella copia. */
      if (salta(18)) {} else
      {
        const guasti = [];
        const coppia = php('(function(){$ids=get_posts(array("post_type"=>array("page","post"),"post_status"=>"publish","numberposts"=>400,"fields"=>"ids"));foreach($ids as $id){$g=mee_lang_gruppo($id);if(count($g)<2){continue;}foreach($g as $cod=>$cid){if((int)$cid===(int)$id){continue;}$a=0;foreach(parse_blocks((string)get_post_field("post_content",$cid)) as $b){if($b["blockName"]==="core/paragraph"){$a++;}}$c=0;foreach(parse_blocks((string)get_post_field("post_content",$id)) as $b){if($b["blockName"]==="core/paragraph"){$c++;}}if($a>=3&&$c>=3){return $id.",".$cid.",".$cod;}}}return ",,";})()').split(',');
        const baseId = coppia[0];
        const copiaId = coppia[1];
        const nomeNativo = coppia[0] ? php('mee_lang_nome_nativo("' + coppia[2] + '")') : '';
        const salvato = coppia[0] ? php('base64_encode((string)get_post_field("post_content",' + copiaId + '))') : '';
        if (!coppia[0]) { nonProvato(18, 'nessuna pagina con gruppo mee-lang e copia con almeno 3 paragrafi'); } else try {
          php('(function(){$b=parse_blocks((string)get_post_field("post_content",' + copiaId + '));for($i=count($b)-1;$i>=0;$i--){if($b[$i]["blockName"]==="core/paragraph"){array_splice($b,$i,1);break;}}wp_update_post(array("ID"=>' + copiaId + ',"post_content"=>serialize_blocks($b)));return "ok";})()');
          php('update_option("mee_lang_selettore_scritta","sigla")');
          await apri(BASE + '/wp-admin/post.php?post=' + baseId + '&action=edit', 'editor della pagina originale ' + baseId);
          await aspetta(async () => (await pagina.locator('.mee-lang-inline-editor').count()) > 0, 30000, 1000);
          await pagina.waitForTimeout(9000);
          await pagina.evaluate(() => { try { window.wp.data.dispatch('core/preferences').set('core/edit-post', 'welcomeGuide', false); } catch (e) {} });
          await pagina.keyboard.press('Escape');
          await pagina.waitForTimeout(800);
          let scritto = false;
          for (const f of pagina.frames()) {
            const caselle = f.locator('.mee-lang-inline-editor [contenteditable="true"]');
            const n = await caselle.count().catch(() => 0);
            for (let i = n - 1; i >= 0 && !scritto; i--) {
              const c = caselle.nth(i);
              const vuota = ((await c.innerText().catch(() => 'x')).trim() === '');
              const scatola = await c.locator('xpath=ancestor::*[contains(@class,"mee-lang-inline-editor")][1]').innerText().catch(() => '');
              if (vuota && scatola.toLowerCase().includes(String(nomeNativo).toLowerCase())) { await pagina.keyboard.press('Escape'); await c.focus(); await pagina.keyboard.type('ROBOT-18'); scritto = true; }
            }
          }
          const diag18 = [];
          for (const f of pagina.frames()) { diag18.push(await f.evaluate(() => [...document.querySelectorAll('.mee-lang-inline-editor')].map((s) => (s.innerText || '').replace(/\s+/g, ' ').slice(0, 60) + '|ce=' + s.querySelectorAll('[contenteditable]').length).join(' ## ')).catch(() => '')); }
          console.log('CONTRATTO18 scatole: ' + diag18.join(' || '));
          const barra18 = await pagina.evaluate(() => { const v = document.querySelector('#wp-admin-bar-mee-lang-bandiera > .ab-item'); return v ? v.textContent.trim() : ''; });
          console.log('CONTRATTO18 barra nera: ' + barra18);
          if (!/^(\S+\s)?[a-z]{2,3}$/.test(barra18)) guasti.push('18: la barra nera non dice la sigla (en, it, nl): ' + barra18);
          console.log('CONTRATTO18 campo scrivibile trovato: ' + scritto);
          if (!scritto) guasti.push('18: nessuna finestra scrivibile per il blocco senza compagno');
          await pagina.waitForTimeout(1000);
          await pagina.evaluate(() => { const e = window.wp.data.select('core/editor'); if (!e.isSavingPost()) window.wp.data.dispatch('core/editor').savePost(); });
          const dentro = await aspetta(async () => php('strpos((string)get_post_field("post_content",' + copiaId + '),"ROBOT-18")!==false?"si":"no"') === 'si', 40000, 2000);
          console.log('CONTRATTO18 testo nella copia: ' + (dentro ? 'si' : 'no'));
          if (scritto && !dentro) guasti.push('18: il testo scritto nella finestra non e entrato nella copia');
        } finally {
          php('(function(){wp_update_post(array("ID"=>' + copiaId + ',"post_content"=>base64_decode("' + salvato + '")));return "ok";})()');
        }
        if (!coppia[0]) {} else if (guasti.length) rosso(18, guasti.join(' | ')); else verde(18, 'blocco senza compagno: campo scrivibile e testo salvato nella copia');
      }
      /* 13. [16/11/2026] «Le finestre in un posto solo»: sotto il titolo della tela c'e' l'originale; un titolo scritto nella tela si salva e il riquadro (nascosto) non lo rimette al valore vecchio. */
      if (salta(13)) {} else
      {
        const guasti = [];
        php('update_option("mee_lang_selettore_scritta","sigla")'); // [17/11/2026] Impostazione Code (nl): la barra nera dell'editor dice la sigla
        await apri(BASE + '/wp-admin/post.php?post=20836&action=edit', 'editor 20836 titolo');
        await aspetta(async () => (await pagina.locator('#mee-lang-traduzione').count()) > 0, 30000, 1000);
        await pagina.waitForTimeout(9000);
        let originale = 0; for (const f of pagina.frames()) originale += await f.locator('.mee-lang-titolo-originale').count().catch(() => 0);
        console.log('TITOLO 20836: righe con il titolo originale sotto il titolo ' + originale);
        if (originale !== 1) guasti.push('20836: attesa 1 riga con il titolo originale sotto il titolo della tela, trovate ' + originale);
        // [16/11/2026] «Grafica uniforme»: l'originale del titolo ha la stessa etichetta delle finestre (bandierina + nome) e la barra nera scrive la sigla minuscola, non il nome per esteso
        const grafica = await pagina.evaluate(() => {
          const d = (document.querySelector('iframe[name="editor-canvas"]') || {}).contentDocument || document;
          const r = d.querySelector('.mee-lang-titolo-originale');
          const barra = document.querySelector('#wp-admin-bar-mee-lang-bandiera > .ab-item');
          return { etichetta: r && r.children[0] ? r.children[0].textContent : '', barra: barra ? barra.textContent.trim() : '' };
        });
        console.log('GRAFICA 20836: etichetta del titolo «' + grafica.etichetta + '», barra nera «' + grafica.barra + '»');
        if (!(/[\u{1F1E6}-\u{1F1FF}]/u.test(grafica.etichetta) && /english/i.test(grafica.etichetta))) guasti.push('20836: l\'originale del titolo non ha bandierina e nome come le finestre («' + grafica.etichetta + '»)');
        if (!/^\S+\s+it$/.test(grafica.barra)) guasti.push('20836: la barra nera dovrebbe dire la sigla minuscola (bandierina + it), dice «' + grafica.barra + '»');
        await pagina.evaluate(() => { window.wp.data.dispatch('core/editor').editPost({ title: 'ROBOT titolo nella tela' }); });
        await pagina.waitForTimeout(1500);
        await pagina.keyboard.press('Control+s'); await pagina.keyboard.press('Meta+s');
        await pagina.evaluate(() => { const e = window.wp.data.select('core/editor'); if (e.isEditedPostDirty() && !e.isSavingPost()) window.wp.data.dispatch('core/editor').savePost(); }); /* se la scorciatoia non e' arrivata all'editor, salva l'editor stesso */
        await pagina.waitForTimeout(2500);
        const statoSalva = await pagina.evaluate(() => { const e = window.wp.data.select('core/editor'); const n = window.wp.data.select('core/notices').getNotices().map((x) => x.status + ':' + String(x.content).slice(0, 80)); return { sporco: e.isEditedPostDirty(), salvando: e.isSavingPost(), fallito: e.didPostSaveRequestFail(), avvisi: n }; }).catch((err) => ({ errore: String(err.message).slice(0, 120) }));
        console.log('SALVA 20836 stato dopo Ctrl+S: ' + JSON.stringify(statoSalva));
        await aspetta(async () => php('get_the_title(20836)') === 'ROBOT titolo nella tela', 30000, 2000);
        await pagina.waitForTimeout(6000);
        const titolo = php('get_the_title(20836)');
        console.log('TITOLO 20836 dopo il salvataggio: ' + titolo);
        if (titolo !== 'ROBOT titolo nella tela') guasti.push('20836: il titolo scritto nella tela non e\' rimasto (' + titolo + ')');
        if (guasti.length) rosso(13, guasti.join(' | ')); else verde(13, 'originale del titolo sotto il titolo della tela; titolo scritto nella tela salvato e non rimesso al vecchio dal riquadro');
      }
    }
    }

    /* Undo rimandato: se all'inizio non c'era nulla da annullare, ora si prova */
    if (undoPendente && deve(2)) {
      await apri(IMPORTA, 'scheda Importa (per Undo)');
      if (await haBottone('Undo the import')) await annulla(2); else nonProvato(2, 'nessun «Undo the import» disponibile, ne\' all\'inizio ne\' dopo l\'import');
    }
  } catch (e) {
    try { await pagina.screenshot({ path: '/tmp/robot-errore.png' }); } catch (e2) { /* niente */ }
    nonProvato('?', 'il robot si e\' fermato: ' + String(e && e.message ? e.message : e).slice(0, 900).replace(/\n/g, ' | '));
  } finally {
    await browser.close();
  }
  console.log('contratto 8: ' + visitate.size + ' viste scansionate' + (falliti ? '' : ', nessuna frase d\'errore'));
  console.log('CONTRATTI NON VERDI: ' + falliti + ', durata ' + Math.round((Date.now() - inizio) / 1000) + 's');
  if (!falliti && !SOLO) require('fs').writeFileSync('/Users/test/Sviluppo_Locale/mee-lang/tests/.robot-ok', require('child_process').execSync('git -C /Users/test/Sviluppo_Locale/mee-lang rev-parse HEAD').toString().trim());
  process.exit(falliti ? 1 : 0);
})();
