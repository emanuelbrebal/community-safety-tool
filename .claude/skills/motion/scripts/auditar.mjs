#!/usr/bin/env node
// Caça no código os erros de movimento da skill motion. Uso: node auditar.mjs <pasta|arquivo> [...]
import { readFileSync, readdirSync, statSync } from 'node:fs';
import { extname, join } from 'node:path';

const alvos = process.argv.slice(2);
if (!alvos.length) { console.error('Uso: node auditar.mjs <pasta ou arquivo> [...]'); process.exit(2); }
const EXT = new Set(['.css', '.scss', '.vue', '.jsx', '.tsx', '.js', '.ts', '.html', '.php', '.svelte']);
const PULAR = new Set(['node_modules', 'vendor', '.git', 'dist', 'build', 'public', 'storage']);
const arquivos = [];
const andar = (p) => {
  if (statSync(p).isFile()) { if (EXT.has(extname(p))) arquivos.push(p); return; }
  for (const d of readdirSync(p, { withFileTypes: true })) if (!d.isDirectory() || !PULAR.has(d.name)) andar(join(p, d.name));
};
alvos.forEach(andar);

const REGRAS = [
  [/transition(?:-property)?:\s*all\b|\btransition-all\b/, 'transição em "all"', 'nomeie as propriedades'],
  [/transition:\s*[\d.]+m?s/, 'transição sem propriedade (vira "all")', 'nomeie as propriedades'],
  [/(?:transition|animation)[^;{}]*\bease-in\b(?!-out)|(?<![\w-])ease-in(?![\w-])(?=[^'"`]*['"`])/, 'ease-in em interface', 'use --ease-out'],
  [/scale\(0\)|\bscale:\s*0(?![.\d])|(?<![\w-])scale-0(?![\w.])/, 'nasce de scale(0)', 'scale 0.96 + opacidade'],
  [/transition(?:-property)?:[^;{}]*\b(?:width|height|top|left|right|bottom|margin|padding)\b|transition-\[[^\]]*\b(?:width|height|top|left|margin|padding)\b/, 'anima propriedade de layout', 'transform (sanfona medida é exceção)'],
  [/whileInView|data-aos=|animate-on-scroll/, 'revelação ao rolar', 'mantenha uma entrada por página'],
  [/hover:(?:scale|-?translate)-|whileHover=\{\{[^}]*\b(?:scale|y|x)\b/, 'movimento no hover', 'só em alvo clicável e com hover real'],
  [/\banimate-(?:pulse|bounce|ping)\b|animation:[^;]*\binfinite\b/, 'laço infinito', 'só para carregando de verdade'],
  [/duration-(?:[5-9]\d\d|\d{4,})\b|(?:transition|animation)[^;{}]*\b(?:[5-9]\d\d|\d{4,})ms/, 'duração de 500 ms ou mais', 'até 300 ms na interface; gaveta e página de venda são exceção'],
];
let total = 0, anima = false, reduz = false;
for (const f of arquivos) {
  const linhas = readFileSync(f, 'utf8').split('\n');
  linhas.forEach((l, i) => {
    if (/transition|animation|animate|motion\./.test(l)) anima = true;
    if (/prefers-reduced-motion|motion-reduce:|motion-safe:|useReducedMotion|reducedMotion|ReduceMotion/.test(l)) reduz = true;
    if (/^\s*(?:\/\/|\*|\/\*|<!--)/.test(l)) return;
    for (const [re, erro, troca] of REGRAS) if (re.test(l)) { total++; console.log(`${f}:${i + 1}  ${erro} → ${troca}\n    ${l.trim().slice(0, 140)}`); }
  });
}
if (anima && !reduz) { total++; console.log('Projeto anima e não trata prefers-reduced-motion em lugar nenhum.'); }
console.log(`\n${arquivos.length} arquivo(s), ${total} ponto(s) para olhar. É busca por texto: confirme cada um antes de mexer.`);
