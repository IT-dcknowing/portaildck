/*
 * Test navigateur (Playwright) : aucun script tiers avant consentement.
 *
 * Lancer un serveur AVEC des identifiants de test, puis ce script :
 *   cd public && GA4_MEASUREMENT_ID=G-TEST1234 META_PIXEL_ID=123456789 \
 *     php -S 127.0.0.1:8134 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
 *   node tests/Browser/consentement.cjs http://127.0.0.1:8134
 *
 * Les requêtes vers Google / Meta sont interceptées (réponse vide) :
 * le test ne contacte aucun service externe.
 */
const { chromium } = require('playwright');

const BASE = process.argv[2] || 'http://127.0.0.1:8134';
const TIERS = /googletagmanager\.com|connect\.facebook\.net/;
let ok = true;
const check = (cond, label) => { console.log((cond ? 'OK     ' : 'ÉCHEC  ') + label); if (!cond) ok = false; };

async function nouveauContexte(browser) {
  const ctx = await browser.newContext({ viewport: { width: 1280, height: 800 } });
  const requetes = [];
  await ctx.route(TIERS, route => { requetes.push(route.request().url()); route.fulfill({ status: 200, contentType: 'text/javascript', body: '' }); });
  return { ctx, requetes };
}
const scriptsTiers = page => page.$$eval('script[src]', s => s.map(x => x.src).filter(u => /googletagmanager|fbevents/.test(u)));

(async () => {
  const browser = await chromium.launch();

  // 1. Première visite : bandeau visible, rien de chargé ; « Refuser » ne charge rien.
  let { ctx, requetes } = await nouveauContexte(browser);
  let page = await ctx.newPage();
  await page.goto(BASE + '/', { waitUntil: 'networkidle' });
  check(await page.isVisible('#dck-consent'), 'bandeau de consentement affiché à la première visite');
  check((await scriptsTiers(page)).length === 0 && requetes.length === 0, 'aucun script tiers avant consentement');
  await page.click('[data-consent="refuse"]');
  await page.reload({ waitUntil: 'networkidle' });
  check(!(await page.isVisible('#dck-consent')), 'choix « Refuser » mémorisé (bandeau masqué)');
  check((await scriptsTiers(page)).length === 0 && requetes.length === 0, 'après refus : toujours aucun script tiers');
  const cookie = (await ctx.cookies()).find(c => c.name === 'dck_consent');
  check(cookie && cookie.value === 'v1.a0.m0', 'cookie dck_consent = refus');
  check(cookie && cookie.expires * 1000 - Date.now() > 170 * 86400e3, 'cookie conservé environ 6 mois');
  await ctx.close();

  // 2. « Accepter » : GA4 et pixel chargés ; puis rechargés automatiquement.
  ({ ctx, requetes } = await nouveauContexte(browser));
  page = await ctx.newPage();
  await page.goto(BASE + '/cga', { waitUntil: 'networkidle' });
  check(requetes.length === 0, 'page de service : rien avant consentement');
  await page.click('[data-consent="accept"]');
  await page.waitForTimeout(400);
  const apres = await scriptsTiers(page);
  check(apres.some(u => u.includes('googletagmanager.com/gtag/js?id=G-TEST1234')), 'GA4 chargé après « Accepter »');
  check(apres.some(u => u.includes('fbevents.js')), 'pixel Meta chargé après « Accepter »');
  await page.goto(BASE + '/', { waitUntil: 'networkidle' });
  check((await scriptsTiers(page)).length === 2 && !(await page.isVisible('#dck-consent')), 'consentement mémorisé sur la page suivante');

  // 3. « Gestion des cookies » (pied de page) : retrait de la mesure publicitaire.
  await page.click('[data-dck-consent-open]');
  check(await page.isVisible('#dck-consent input[name="marketing"]'), 'préférences rouvertes depuis le pied de page');
  await page.uncheck('#dck-consent input[name="marketing"]');
  await Promise.all([page.waitForNavigation(), page.click('[data-consent="save"]')]);
  await page.waitForLoadState('networkidle');
  const finaux = await scriptsTiers(page);
  check(finaux.some(u => u.includes('googletagmanager')) && !finaux.some(u => u.includes('fbevents')), 'après retrait : GA4 seul, pixel non chargé');
  await ctx.close();

  // 4. « Paramétrer » : n'accepter que la mesure d'audience.
  ({ ctx, requetes } = await nouveauContexte(browser));
  page = await ctx.newPage();
  await page.goto(BASE + '/nos-offres', { waitUntil: 'networkidle' });
  await page.click('[data-consent="settings"]');
  await page.check('#dck-consent input[name="analytics"]');
  await page.click('[data-consent="save"]');
  await page.waitForTimeout(400);
  const param = await scriptsTiers(page);
  check(param.length === 1 && param[0].includes('googletagmanager'), '« Paramétrer » : seule la catégorie choisie est chargée');
  await ctx.close();

  await browser.close();
  process.exit(ok ? 0 : 1);
})();
