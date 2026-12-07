import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import vm from 'node:vm';

// Run against the local PHP 8.3 server: node tests/navigation.mjs [base URL].
// Requests only render pages; scripts and administration actions are never executed.
const base = process.argv[2] || 'http://127.0.0.1:8765/';
const root = path.resolve(import.meta.dirname, '..');
const pages = [
  'competitions.php', 'accueil.php', 'ChercheEpreuve.php', 'ChercheTireur.php',
  'ChercheArbitre.php', 'sportif.php', 'arbitre.php', 'adversaires.php',
  'listematchs.php', 'stats.php', 'statsarbitre.php', 'statsGoogle.php',
  'statsPlotly.php', 'administration.php', 'modifierEpreuve.php', 'MAJ.php',
  'dernier.php', 'derniers.php', 'lectureUnParUn.php', 'version.php', 'envoyer.php',
];
assert.equal(fs.existsSync(path.join(root, 'BD')), false, 'The BD directory must be removed');
for (const page of pages) {
  const response = await fetch(new URL(page, base));
  assert.equal(response.status, 200, page);
  const html = await response.text();
  assert(!/Fatal error:|Warning:|Parse error:/.test(html), `${page}: PHP errors`);
  assert(html.includes('<title>Greg 2.5</title>'), `${page}: site title`);
  assert(html.includes('rel="icon"'), `${page}: favicon`);
  for (const match of html.matchAll(/<script\b([^>]*)>([\s\S]*?)<\/script>/gi)) {
    if (!/\bsrc\s*=/.test(match[1]) && !/type="(?:application\/json|text\/ng-template)"/.test(match[1])) {
      new vm.Script(match[2], {filename: page});
    }
  }
  for (const match of html.matchAll(/(?:href|src)="([^"<>]+)"/g)) {
    const url = match[1].split(/[?#]/)[0].replace(/(\.php)\/.*$/, '$1');
    if (!url || url.includes(':') || url.includes('{') || url.includes('\\')) continue;
    assert(fs.existsSync(path.join(root, url)), `${page}: missing local resource ${url}`);
  }
  if (['competitions.php', 'envoyer.php', 'ChercheEpreuve.php', 'ChercheTireur.php', 'ChercheArbitre.php'].includes(page)) {
    assert(html.includes('class="navbar navbar-default"'), `${page}: shared navigation`);
    assert(html.includes('src="images/greg.png"'), `${page}: original logo`);
    for (const target of ['competitions.php','ChercheEpreuve.php','ChercheTireur.php','ChercheArbitre.php','envoyer.php']) {
      assert(html.includes(`href="${target}"`), `${page}: navigation to ${target}`);
    }
  }
  console.log(`OK ${page}`);
}
const home = await fetch(new URL('index.php', base), {redirect: 'manual'});
assert.equal(home.status, 302);
assert.equal(home.headers.get('location'), 'competitions.php');
const source = 'fichier=xml%2F20240331Melun%20Dimanche%20indiv.xml';
for (const mode of ['Inscrits', 'Poules', 'Tableau', 'Classement']) {
  const response = await fetch(new URL(`index.php?${source}&mode=${mode}`, base));
  const html = await response.text();
  assert.equal(response.status, 200);
  assert(html.includes('navbar navbar-default'));
  assert(html.includes('css/greg5.css'));
}
const fff = await fetch(new URL(`index.php?${source}&mode=fff`, base));
assert((await fff.text()).startsWith('FFF;WIN;competition;'));
const pdf = await fetch(new URL(`dossier.php?${source}`, base));
assert.equal(pdf.headers.get('content-type'), 'application/pdf');
assert.equal(Buffer.from(await pdf.arrayBuffer()).subarray(0, 5).toString(), '%PDF-');
console.log('OK home redirect, competition views, FFF and PDF');
