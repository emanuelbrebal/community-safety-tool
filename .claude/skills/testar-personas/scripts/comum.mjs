// Partes comuns aos dois motoristas (navegador.mjs e celular.mjs).
import { existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const AQUI = dirname(fileURLToPath(import.meta.url));
export const LIMITE_ACOES = Number(process.env.LIMITE_ACOES || 40);
export const LIMITE_REPETIDAS = 6;

export function sair(msg) { console.error(msg); process.exit(1); }

// Separa "--chave valor" dos argumentos soltos. Chave sem valor vira true.
export function lerArgs(argv) {
  const soltos = [], op = {};
  for (let i = 0; i < argv.length; i++) {
    if (!argv[i].startsWith('--')) { soltos.push(argv[i]); continue; }
    const prox = argv[i + 1];
    if (prox === undefined || prox.startsWith('--')) op[argv[i].slice(2)] = true;
    else { op[argv[i].slice(2)] = prox; i++; }
  }
  return { soltos, op };
}

// Personas do projeto (testes-persona/personas.json) somam às do kit; mesmo id = a do projeto vence.
export function personas(raiz) {
  const ler = (f) => (existsSync(f) ? JSON.parse(readFileSync(f, 'utf8')) : []);
  const mapa = new Map();
  for (const p of [...ler(join(AQUI, '../references/personas.json')), ...ler(join(raiz, 'personas.json'))]) mapa.set(p.id, { ...mapa.get(p.id), ...p });
  return mapa;
}

export function pastas(op) {
  const raiz = typeof op.pasta === 'string' ? op.pasta : 'testes-persona';
  const id = op.persona;
  if (!id || id === true || !/^[a-z0-9-]+$/.test(id)) sair('Informe --persona <id>. Veja a lista com: personas');
  const rodada = join(raiz, 'rodadas', id);
  mkdirSync(rodada, { recursive: true });
  mkdirSync(join(raiz, 'testes'), { recursive: true });
  const gi = join(raiz, '.gitignore');
  if (!existsSync(gi)) writeFileSync(gi, 'rodadas/\nRELATORIO.md\n');
  return { raiz, id, rodada };
}

const arqAchados = (rodada) => join(rodada, 'achados.json');
export function lerAchados(rodada) {
  return existsSync(arqAchados(rodada)) ? JSON.parse(readFileSync(arqAchados(rodada), 'utf8')) : { achados: [], opiniao: null };
}

// Achado só entra com print que existe, passos e gravidade. É o que separa achado de palpite.
export function registrarAchado({ id, rodada }, op) {
  const faltam = ['titulo', 'gravidade', 'onde', 'passos', 'obtido', 'esperado', 'prints'].filter((c) => typeof op[c] !== 'string');
  if (faltam.length) sair(`Achado recusado. Faltam: ${faltam.map((c) => '--' + c).join(' ')}`);
  if (!/^[1-4]$/.test(op.gravidade)) sair('Achado recusado. --gravidade vai de 1 (cosmético) a 4 (impede a tarefa).');
  const prints = op.prints.split(',').map((p) => p.trim().padStart(2, '0'));
  const semArquivo = prints.filter((p) => !existsSync(join(rodada, `${p}.png`)));
  if (semArquivo.length) sair(`Achado recusado. Print inexistente: ${semArquivo.join(', ')}`);
  const dados = lerAchados(rodada);
  dados.achados.push({
    n: dados.achados.length + 1, persona: id, titulo: op.titulo, gravidade: Number(op.gravidade), onde: op.onde,
    passos: op.passos, obtido: op.obtido, esperado: op.esperado, prints, certeza: op.certeza === 'duvida' ? 'duvida' : 'certo',
  });
  writeFileSync(arqAchados(rodada), JSON.stringify(dados, null, 2));
  return `Achado ${dados.achados.length} registrado.`;
}

export function registrarOpiniao({ rodada }, op, texto) {
  if (!/^(sim|parcial|nao)$/.test(op.objetivo || '') || !/^(10|\d)$/.test(op.nota || '') || !texto) {
    sair('Uso: opiniao "<o que a persona diria>" --objetivo sim|parcial|nao --nota 0..10');
  }
  const dados = lerAchados(rodada);
  dados.opiniao = { objetivo: op.objetivo, nota: Number(op.nota), texto };
  writeFileSync(arqAchados(rodada), JSON.stringify(dados, null, 2));
  return 'Opinião registrada.';
}

export const nn = (n) => String(n).padStart(2, '0');
