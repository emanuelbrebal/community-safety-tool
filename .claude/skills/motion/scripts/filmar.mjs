#!/usr/bin/env node
// Grava um vídeo nítido de um roteiro no navegador, com o toque visível. Precisa de ffmpeg.
// Uso: node filmar.mjs <roteiro.mjs> --out video.mp4 [--largura 390] [--altura 844] [--escala 2] [--reduzido]
// Roteiro: export default async ({ pag, tocar, digitar, rolar, arrastar, legenda, espera }) => { await pag.goto('http://localhost:8000'); ... }
import { execFileSync } from 'node:child_process';
import { mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

let pw;
for (const base of [resolve('package.json'), fileURLToPath(import.meta.url)]) for (const m of ['@playwright/test', 'playwright']) { try { pw ??= createRequire(base)(m); } catch {} }
if (!pw) { console.error('No projeto: npm i -D @playwright/test && npx playwright install chromium'); process.exit(2); }
const op = { out: 'video.mp4', largura: '390', altura: '844', escala: '2' }; let roteiro;
const a = process.argv.slice(2);
for (let i = 0; i < a.length; i++) { if (a[i] === '--reduzido') op.reduzido = true; else if (a[i].startsWith('--')) op[a[i].slice(2)] = a[++i]; else roteiro = a[i]; }
if (!roteiro) { console.error('Uso: node filmar.mjs <roteiro.mjs> --out video.mp4 [--largura 390] [--altura 844] [--escala 2] [--reduzido]'); process.exit(2); }

const L = Number(op.largura), A = Number(op.altura), E = Number(op.escala), celular = L < 768;
const env = { ...process.env, LANGUAGE: 'pt_BR', LANG: 'pt_BR.UTF-8', LC_ALL: 'pt_BR.UTF-8' };
const nav = await pw.chromium.launch({ env, args: ['--lang=pt-BR'] }).catch(() => pw.chromium.launch({ env, channel: 'chrome' }));
const ctx = await nav.newContext({ viewport: { width: L, height: A }, deviceScaleFactor: E, isMobile: celular, hasTouch: celular, locale: 'pt-BR', reducedMotion: op.reduzido ? 'reduce' : 'no-preference' });
const pag = await ctx.newPage();
pag.on('pageerror', (e) => console.log('erro de JavaScript:', e.message));
// O dedo (ou cursor) e a legenda ficam na camada mais alta do navegador, acima de modal e de troca de tela.
await pag.addInitScript(() => {
  const criar = () => {
    if (document.getElementById('__dedo') || !document.body) return;
    const caixa = document.createElement('div');
    caixa.innerHTML = `<div id="__dedo" style="position:fixed;width:34px;height:34px;margin:-17px 0 0 -17px;border-radius:50%;background:rgb(20 20 40/.28);border:2px solid rgb(255 255 255/.85);box-shadow:0 0 0 1px rgb(0 0 0/.25);opacity:0;scale:1.5;transition:opacity .16s,scale .16s;z-index:2147483647;pointer-events:none"></div>`;
    document.documentElement.append(...caixa.children);
  };
  document.addEventListener('DOMContentLoaded', criar);
  window.__dedo = (x, y, baixo) => { criar(); const d = document.getElementById('__dedo'); if (!d) return; d.style.left = x + 'px'; d.style.top = y + 'px'; d.style.opacity = baixo ? 1 : 0; d.style.scale = baixo ? 1 : 1.5; };
});
const cdp = await ctx.newCDPSession(pag);
const quadros = [], pasta = mkdtempSync(join(tmpdir(), 'filme-'));
let gravando = false, legendas = [];
cdp.on('Page.screencastFrame', ({ data, metadata, sessionId }) => {
  cdp.send('Page.screencastFrameAck', { sessionId }).catch(() => {});
  if (!gravando) return;
  const arq = join(pasta, `${String(quadros.length).padStart(6, '0')}.jpg`);
  writeFileSync(arq, Buffer.from(data, 'base64')); quadros.push({ arq, t: metadata.timestamp });
});
const espera = (ms) => pag.waitForTimeout(ms);
const centro = async (alvo) => { const l = typeof alvo === 'string' ? pag.getByText(alvo, { exact: true }).filter({ visible: true }).first() : alvo; await l.scrollIntoViewIfNeeded(); const b = await l.boundingBox(); return [b.x + b.width / 2, b.y + b.height / 2]; };
const dedo = (x, y, b) => pag.evaluate(([x, y, b]) => window.__dedo?.(x, y, b), [x, y, b]).catch(() => {});
const toque = (type, x, y) => cdp.send('Input.dispatchTouchEvent', { type, touchPoints: type === 'touchEnd' ? [] : [{ x, y }] });
const api = {
  pag, espera,
  gravar: () => { gravando = true; },
  legenda: (texto) => { legendas.push({ texto, t: Date.now() / 1000 }); },
  async tocar(alvo, depois = 900) {
    const [x, y] = await centro(alvo);
    await dedo(x, y, true); await espera(170);
    if (celular) { await toque('touchStart', x, y); await espera(90); await toque('touchEnd', x, y); }
    else { await pag.mouse.move(x, y); await pag.mouse.down(); await espera(90); await pag.mouse.up(); }
    await dedo(x, y, false); await espera(depois);
  },
  async digitar(alvo, texto, ritmo = 32) { await alvo.click(); await alvo.pressSequentially(texto, { delay: ritmo }); await espera(250); },
  // Arrasta com o dedo: folha, trilho e rolagem de verdade. ate = deslocamento em px.
  async arrastar([x, y], [dx, dy], ms = 420, depois = 700) {
    const n = Math.max(6, Math.round(ms / 16));
    await dedo(x, y, true); await espera(140); await toque('touchStart', x, y);
    for (let i = 1; i <= n; i++) { const k = 1 - (1 - i / n) ** 2, px = x + dx * k, py = y + dy * k; await toque('touchMove', px, py); await dedo(px, py, true); await espera(12); }
    await toque('touchEnd'); await dedo(x + dx, y + dy, false); await espera(depois);
  },
  async rolar(px, ms = 700) { const de = await pag.evaluate(() => scrollY), n = Math.round(ms / 16); for (let i = 1; i <= n; i++) { const k = i / n; await pag.evaluate((y) => window.scrollTo(0, y), de + px * (k < 0.5 ? 2 * k * k : 1 - (-2 * k + 2) ** 2 / 2)); await espera(10); } await espera(350); },
};
await cdp.send('Page.startScreencast', { format: 'jpeg', quality: 92, maxWidth: L * E, maxHeight: A * E, everyNthFrame: 1 });
try { await (await import(pathToFileURL(resolve(roteiro)).href)).default(api); }
finally {
  await espera(400); await cdp.send('Page.stopScreencast').catch(() => {}); await nav.close();
}
if (quadros.length < 2) { console.error('Nada gravado. O roteiro chamou gravar()?'); process.exit(1); }
const fim = quadros.at(-1).t + 0.6;
writeFileSync(join(pasta, 'lista.txt'), quadros.map((q, i) => `file '${q.arq}'\nduration ${((quadros[i + 1]?.t ?? fim) - q.t).toFixed(4)}`).join('\n') + `\nfile '${quadros.at(-1).arq}'\n`);
execFileSync('ffmpeg', ['-y', '-loglevel', 'error', '-f', 'concat', '-safe', '0', '-i', join(pasta, 'lista.txt'), '-vf', `fps=60,scale=${Math.round((L * E) / 2) * 2}:${Math.round((A * E) / 2) * 2}:flags=lanczos,format=yuv420p`, '-c:v', 'libx264', '-crf', '20', '-preset', 'medium', '-movflags', '+faststart', op.out]);
if (legendas.length) writeFileSync(op.out.replace(/\.\w+$/, '') + '.legendas.json', JSON.stringify(legendas.map((l) => ({ texto: l.texto, s: Math.max(0, +(l.t - quadros[0].t).toFixed(2)) })), null, 1));
const ritmo = quadros.slice(1).map((q, i) => q.t - quadros[i].t).filter((d) => d < 0.15).sort((x, y) => x - y);
const seg = fim - quadros[0].t;
console.log(`${op.out}: ${seg.toFixed(1)} s, ${quadros.length} quadros capturados (~${Math.round(1 / (ritmo[ritmo.length >> 1] || 1))} por segundo em movimento).`);
rmSync(pasta, { recursive: true, force: true });
