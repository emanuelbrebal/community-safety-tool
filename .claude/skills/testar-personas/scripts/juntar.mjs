#!/usr/bin/env node
// Junta os achados de todas as personas em RELATORIO.md. Uso: node juntar.mjs [--pasta testes-persona]
import { existsSync, readdirSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { lerAchados, lerArgs, personas, sair } from './comum.mjs';

const { op } = lerArgs(process.argv.slice(2));
const raiz = typeof op.pasta === 'string' ? op.pasta : 'testes-persona';
const base = join(raiz, 'rodadas');
if (!existsSync(base)) sair(`Nada em ${base}. Rode as personas antes.`);

const NOMES = { 4: 'impede a tarefa', 3: 'grave', 2: 'menor', 1: 'cosmético' };
const cel = (t) => String(t).replace(/\|/g, '\\|').replace(/\s+/g, ' ');
const palavras = (t) => new Set(t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').match(/[a-z0-9]{4,}/g) || []);
const parecidos = (a, b) => { const x = palavras(a), y = palavras(b), c = [...x].filter((p) => y.has(p)).length; return c / Math.max(1, Math.min(x.size, y.size)) >= 0.6; };

const mapa = personas(raiz), rodadas = readdirSync(base, { withFileTypes: true }).filter((d) => d.isDirectory()).map((d) => ({ id: d.name, ...lerAchados(join(base, d.name)) }));
const todos = rodadas.flatMap((r) => r.achados).sort((a, b) => b.gravidade - a.gravidade || a.persona.localeCompare(b.persona));
todos.forEach((a, i) => { a.id = i + 1; a.igual = todos.slice(0, i).find((b) => b.persona !== a.persona && parecidos(a.titulo, b.titulo))?.id; });

const md = ['# Teste por personas', '', `${rodadas.length} persona(s) · ${todos.length} achado(s) · ${todos.filter((a) => a.gravidade >= 3).length} grave(s) ou pior`, '',
  '| Persona | Aparelho | Chegou ao objetivo? | Nota | Achados | O que diria |', '|---|---|---|---|---|---|',
  ...rodadas.map((r) => `| ${r.id} | ${mapa.get(r.id)?.aparelho || '?'} | ${r.opiniao?.objetivo ?? 'sem relatório'} | ${r.opiniao?.nota ?? '–'} | ${r.achados.length} | ${cel(r.opiniao?.texto ?? '–')} |`), '',
  '## Achados', '',
  ...todos.flatMap((a) => [`### ${a.id}. [${a.gravidade} · ${NOMES[a.gravidade]}] ${a.titulo}`, '',
    `- Quem e onde: ${a.persona}, \`${a.onde}\`${a.certeza === 'duvida' ? ' · **em dúvida, conferir**' : ''}${a.igual ? ` · parece repetir o #${a.igual}` : ''}`,
    `- Passos: ${a.passos}`, `- Aconteceu: ${a.obtido}`, `- Esperado: ${a.esperado}`,
    `- Prints: ${a.prints.map((p) => `[${p}](rodadas/${a.persona}/${p}.png)`).join(' ')}`, ''])];
writeFileSync(join(raiz, 'RELATORIO.md'), md.join('\n'));
console.log(`${join(raiz, 'RELATORIO.md')}: ${todos.length} achado(s) de ${rodadas.length} persona(s).`);
const mudos = rodadas.filter((r) => !r.opiniao).map((r) => r.id);
if (mudos.length) console.log(`Sem opinião registrada (rodada incompleta?): ${mudos.join(', ')}`);
