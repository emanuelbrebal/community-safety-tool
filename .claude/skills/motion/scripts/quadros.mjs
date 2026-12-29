#!/usr/bin/env node
// Congela as animações disparadas por um clique e fotografa em 0, 25, 50, 75 e 100%.
// Uso: node quadros.mjs <url> [--clicar "texto"]... [--sair] [--reduzido] [--largura 390] [--out quadros]
//   O último --clicar é o filmado. --sair filma o Escape depois dele (saída de menu ou modal).
//   Sem --clicar, filma a entrada da página.
import { mkdirSync } from 'node:fs';
import { createRequire } from 'node:module';
import { join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

let pw;
for (const base of [resolve('package.json'), fileURLToPath(import.meta.url)]) for (const m of ['@playwright/test', 'playwright']) { try { pw ??= createRequire(base)(m); } catch {} }
if (!pw) { console.error('No projeto: npm i -D @playwright/test && npx playwright install chromium'); process.exit(2); }

const cliques = []; const op = { largura: '1280', out: 'quadros' }; let url;
const a = process.argv.slice(2);
for (let i = 0; i < a.length; i++) {
  if (a[i] === '--clicar') cliques.push(a[++i]);
  else if (a[i] === '--sair' || a[i] === '--reduzido') op[a[i].slice(2)] = true;
  else if (a[i].startsWith('--')) op[a[i].slice(2)] = a[++i];
  else url = a[i];
}
if (!url) { console.error('Uso: node quadros.mjs <url> [--clicar "texto"]... [--sair] [--reduzido] [--largura 390] [--out pasta]'); process.exit(2); }
mkdirSync(op.out, { recursive: true });

const largura = Number(op.largura), celular = largura < 768;
const nav = await pw.chromium.launch().catch(() => pw.chromium.launch({ channel: 'chrome' }));
const ctx = await nav.newContext({ viewport: { width: largura, height: celular ? 812 : 800 }, isMobile: celular, hasTouch: celular, locale: 'pt-BR', reducedMotion: op.reduzido ? 'reduce' : 'no-preference' });
const pag = await ctx.newPage();
// Pausa cada animação assim que nasce. O valor de cada quadro sai do próprio navegador.
await pag.addInitScript(() => {
  window.__pegas = []; window.__filmar = false;
  const pegar = () => {
    if (window.__filmar) for (const an of document.getAnimations()) if (!window.__pegas.includes(an)) { an.pause(); an.currentTime = 0; window.__pegas.push(an); }
    requestAnimationFrame(pegar);
  };
  requestAnimationFrame(pegar);
});
const filmar = () => pag.evaluate(() => { window.__pegas = []; window.__filmar = true; });
const alvo = (t) => pag.getByRole('button', { name: t }).or(pag.getByRole('link', { name: t })).or(pag.getByRole('menuitem', { name: t })).or(pag.getByLabel(t)).filter({ visible: true }).last();

if (!cliques.length) await pag.addInitScript(() => { window.__filmar = true; });
await pag.goto(url, { waitUntil: 'load' });
if (cliques.length) await pag.waitForTimeout(600);
for (const [i, c] of cliques.entries()) {
  if (i === cliques.length - 1 && !op.sair) await filmar();
  await alvo(c).click();
  await pag.waitForTimeout(i === cliques.length - 1 && !op.sair ? 900 : 700);
}
if (op.sair) { await filmar(); await pag.keyboard.press('Escape'); await pag.waitForTimeout(300); }
if (!cliques.length) await pag.waitForTimeout(700);

const lista = await pag.evaluate(() => window.__pegas.map((an) => {
  const t = an.effect.getComputedTiming(), q = an.effect.getKeyframes(), el = an.effect.target;
  const props = [...new Set(q.flatMap((k) => Object.keys(k)))].filter((k) => !['offset', 'computedOffset', 'easing', 'composite'].includes(k));
  const css = getComputedStyle(el);
  return { quem: `${el.tagName.toLowerCase()}${el.getAttribute('role') ? `[${el.getAttribute('role')}]` : ''}${an.effect.pseudoElement || ''} "${(el.innerText || '').trim().replace(/\s+/g, ' ').slice(0, 30)}"`, props, ms: Number(t.duration), atraso: t.delay, fim: Number(t.endTime), curva: q[0]?.easing && q[0].easing !== 'linear' ? q[0].easing : t.easing !== 'linear' ? t.easing : css.animationTimingFunction };
}));
if (!lista.length) console.log('Nada se moveu.');
const vistos = new Map();
for (const l of lista) { const k = `${l.props.join('+')} · ${l.ms} ms${l.atraso ? ` (atraso ${l.atraso})` : ''} · ${l.curva}`; vistos.set(k, [...(vistos.get(k) || []), l.quem]); }
for (const [k, q] of vistos) console.log(`${k}\n    ${q.slice(0, 3).join(' · ')}${q.length > 3 ? ` · +${q.length - 3}` : ''}`);

const fim = Math.min(Math.max(0, ...lista.map((l) => l.fim).filter(Number.isFinite)), 3000);
for (const p of lista.length ? [0, 25, 50, 75, 100] : [100]) {
  await pag.evaluate((t) => window.__pegas.forEach((an) => { an.currentTime = Math.min(t, an.effect.getComputedTiming().endTime - 0.01); }), (fim * p) / 100);
  await pag.screenshot({ path: join(op.out, `${String(p).padStart(3, '0')}.png`), animations: 'allow', scale: 'css' });
}
console.log(`Quadros em ${op.out}/ (0 a ${fim} ms). Abra e olhe.`);
await nav.close();
