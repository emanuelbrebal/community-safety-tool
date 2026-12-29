#!/usr/bin/env node
// Motorista de Android via adb (celular por USB ou emulador): mesma ideia do navegador.mjs, sem gravar teste.
// Ideia de mobile-agent-testers (Pierre Raffalli, MIT). Código próprio do claude-kit.
import { execFileSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { existsSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { LIMITE_ACOES, LIMITE_REPETIDAS, lerArgs, nn, pastas, personas, registrarAchado, registrarOpiniao, sair } from './comum.mjs';

const AJUDA = `Uso: node celular.mjs <comando> --persona <id>
  abrir <pacote>                    abre o app já instalado, com letra e tema da persona
  ver | tocar N | segurar N | digitar N "texto" | digitar N --env NOME
  rolar baixo|cima | voltar | enter | reabrir
  achado ... | opiniao ...          iguais aos do navegador.mjs
  fechar                            devolve letra e tema originais do aparelho`;

const adb = (...a) => execFileSync(process.env.ADB || 'adb', a, { maxBuffer: 64 * 1024 * 1024, stdio: ['ignore', 'pipe', 'pipe'] });
const shell = (...a) => adb('shell', ...a).toString().trim();
const dormir = (ms) => new Promise((r) => setTimeout(r, ms));

const [cmd, ...resto] = process.argv.slice(2);
const { soltos, op } = lerArgs(resto);
if (!cmd || cmd === 'ajuda') { console.log(AJUDA); process.exit(0); }
const lugar = pastas(op);
const arq = join(lugar.rodada, 'sessao-celular.json');
if (cmd === 'achado') { console.log(registrarAchado(lugar, op)); process.exit(0); }
if (cmd === 'opiniao') { console.log(registrarOpiniao(lugar, op, soltos[0])); process.exit(0); }

const persona = personas(lugar.raiz).get(lugar.id) || sair(`Persona desconhecida: ${lugar.id}`);
let s = existsSync(arq) ? JSON.parse(readFileSync(arq, 'utf8')) : null;
const guardar = () => writeFileSync(arq, JSON.stringify(s));

const naFrente = () => (shell('dumpsys', 'window').match(/mCurrentFocus=.*?\s([\w.]+)\//) || [])[1] || 'desconhecido';
const doSistema = (p) => /permissioncontroller|packageinstaller/.test(p);
const foraDoApp = (p) => p !== s.pacote && !doSistema(p);

try {
  if (cmd === 'abrir') await abrir(soltos[0]);
  else if (!s) sair('Nenhuma sessão aberta. Comece com: abrir <pacote>');
  else if (cmd === 'ver') console.log(await ver());
  else if (cmd === 'fechar') { restaurar(); shell('am', 'force-stop', s.pacote); rmSync(arq); console.log('Aparelho devolvido ao estado original.'); }
  else await agir();
} catch (e) { sair(e.code === 'ENOENT' ? 'adb não encontrado. Instale o Android Platform Tools.' : `adb falhou: ${String(e.stderr || e.message).trim().slice(0, 400)}`); }

async function abrir(pacote) {
  if (!/^[A-Za-z][\w]*(\.[A-Za-z]\w*)+$/.test(pacote || '')) sair('Uso: abrir com.exemplo.app --persona <id>');
  const ligados = adb('devices').toString().split('\n').slice(1).filter((l) => /\tdevice$/.test(l.trimEnd()));
  if (ligados.length !== 1 && !process.env.ANDROID_SERIAL) sair(`Preciso de 1 aparelho; achei ${ligados.length}. Com mais de um, defina ANDROID_SERIAL.`);
  if (!shell('pm', 'list', 'packages', pacote).split('\n').some((l) => l.trim() === `package:${pacote}`)) sair(`${pacote} não está instalado.`);
  // Guarda o estado original uma vez só: reabrir sem fechar não pode gravar o estado da persona por cima.
  const original = s?.original || { letra: shell('settings', 'get', 'system', 'font_scale'), noite: /yes/.test(shell('cmd', 'uimode', 'night')) ? 'yes' : 'no' };
  s = { pacote, original, print: 0, acoes: 0, repetidas: 0, digital: '', itens: [] };
  while (existsSync(join(lugar.rodada, `${nn(s.print + 1)}.png`))) s.print++;
  guardar();
  shell('settings', 'put', 'system', 'font_scale', String(persona.letra || 1));
  shell('cmd', 'uimode', 'night', persona.tema === 'escuro' ? 'yes' : 'no');
  iniciar();
  await dormir(3000);
  console.log(await ver());
}

function iniciar() { shell('am', 'force-stop', s.pacote); shell('monkey', '-p', s.pacote, '-c', 'android.intent.category.LAUNCHER', '1'); }
function restaurar() {
  shell('settings', 'put', 'system', 'font_scale', /^[\d.]+$/.test(s.original.letra) ? s.original.letra : '1.0');
  shell('cmd', 'uimode', 'night', s.original.noite);
}

async function ver() {
  s.print++;
  const destino = join(lugar.rodada, `${nn(s.print)}.png`);
  const png = adb('exec-out', 'screencap', '-p');
  writeFileSync(destino, png);
  const frente = naFrente();
  // A barra de status muda o relógio: a repetição é medida pela árvore da tela, não pela imagem.
  let xml = '';
  try { shell('uiautomator', 'dump', '/sdcard/tp.xml'); xml = adb('exec-out', 'cat', '/sdcard/tp.xml').toString(); } catch {}
  s.itens = lerTela(xml, s.pacote, frente);
  const digital = createHash('sha1').update(JSON.stringify(s.itens) + frente).digest('hex');
  s.repetidas = digital === s.digital ? s.repetidas + 1 : 0; s.digital = digital;
  guardar();
  const l = [`print ${nn(s.print)}: ${destino}`, `na frente: ${frente} · ações: ${s.acoes}/${LIMITE_ACOES}`, '', ...s.itens.map((i, k) => `[${k + 1}] ${i.tipo} "${i.nome}"${i.notas.length ? '  · ' + i.notas.join(' · ') : ''}`)];
  if (!xml) l.push('(não consegui ler os elementos: tela animada? espere e rode ver)');
  if (foraDoApp(frente)) l.push('', `SAIU DO APP para ${frente}. Só voltar ou reabrir funcionam aqui (o teste não toca em nada fora do app).`);
  if (s.repetidas >= LIMITE_REPETIDAS) l.push('', 'PARE: tela igual muitas vezes. Registre o beco e use reabrir.');
  if (s.acoes >= LIMITE_ACOES) l.push('', 'ORÇAMENTO ESGOTADO: registre achados e opinião e feche.');
  return l.join('\n');
}

function lerTela(xml, pacote, frente) {
  const desfazer = (t = '') => t.replace(/&#(\d+);/g, (_, n) => String.fromCodePoint(n)).replace(/&quot;/g, '"').replace(/&apos;/g, "'").replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&amp;/g, '&').replace(/\s+/g, ' ').trim();
  const nos = [...xml.matchAll(/<node ([^>]*?)\/?>/g)].map((m) => {
    const a = Object.fromEntries([...m[1].matchAll(/([\w-]+)="([^"]*)"/g)].map((x) => [x[1], x[2]]));
    const [x1, y1, x2, y2] = (a.bounds || '').match(/-?\d+/g)?.map(Number) || [0, 0, 0, 0];
    return { ...a, texto: desfazer(a.text) || desfazer(a['content-desc']), x1, y1, x2, y2 };
  }).filter((n) => n.x2 > n.x1 && n.y2 > n.y1 && (n.package === pacote || n.package === frente));
  const usavel = (n) => n.clickable === 'true' || n['long-clickable'] === 'true' || /EditText/.test(n.class);
  const dentro = (f, p) => f !== p && f.x1 >= p.x1 && f.y1 >= p.y1 && f.x2 <= p.x2 && f.y2 <= p.y2;
  const lista = nos.filter(usavel).map((n) => {
    const campo = /EditText/.test(n.class);
    const nome = (n.texto || nos.filter((f) => f.texto && dentro(f, n)).map((f) => f.texto).join(' ')).slice(0, 120);
    const notas = [];
    if (!nome && !campo) notas.push('SEM NOME (TalkBack não diz o que é)');
    if (n.password === 'true') notas.push('senha');
    if (n.checked === 'true') notas.push('marcado');
    if (n.enabled === 'false') notas.push('desativado');
    return { tipo: campo ? 'campo' : 'botão', nome: n.password === 'true' ? '' : nome, notas, x: (n.x1 + n.x2) >> 1, y: (n.y1 + n.y2) >> 1 };
  });
  const cobertos = nos.filter(usavel);
  const soTexto = nos.filter((n) => n.texto && !usavel(n) && !cobertos.some((u) => dentro(n, u))).map((n) => ({ tipo: 'texto', nome: n.texto.slice(0, 160), notas: [], x: (n.x1 + n.x2) >> 1, y: (n.y1 + n.y2) >> 1 }));
  return [...lista, ...soTexto];
}

async function agir() {
  if (!['tocar', 'segurar', 'digitar', 'rolar', 'voltar', 'enter', 'reabrir'].includes(cmd)) sair(`Comando desconhecido: ${cmd}\n${AJUDA}`);
  if (s.acoes >= LIMITE_ACOES) sair('ORÇAMENTO ESGOTADO: registre achados e opinião e feche.');
  if (foraDoApp(naFrente()) && !['voltar', 'reabrir'].includes(cmd)) sair('Fora do app: só voltar ou reabrir.');
  const item = () => s.itens[soltos[0] - 1] || sair(`Não existe [${soltos[0]}] na última tela. Rode: ver`);
  if (cmd === 'tocar') { const i = item(); shell('input', 'tap', String(i.x), String(i.y)); }
  if (cmd === 'segurar') { const i = item(); shell('input', 'swipe', ...[i.x, i.y, i.x, i.y, 800].map(String)); }
  if (cmd === 'voltar') shell('input', 'keyevent', 'KEYCODE_BACK');
  if (cmd === 'enter') shell('input', 'keyevent', 'KEYCODE_ENTER');
  if (cmd === 'reabrir') { iniciar(); await dormir(2000); }
  if (cmd === 'rolar') {
    const [l, a] = shell('wm', 'size').match(/(\d+)x(\d+)\s*$/).slice(1).map(Number);
    const [de, ate] = soltos[0] === 'cima' ? [0.35, 0.75] : [0.75, 0.35];
    shell('input', 'swipe', ...[l / 2, a * de, l / 2, a * ate, 400].map((v) => String(Math.round(v))));
  }
  if (cmd === 'digitar') {
    const i = item(), texto = op.env ? process.env[op.env] : soltos[1];
    if (!texto) sair('Uso: digitar N "texto" (ou --env NOME com a variável definida)');
    // Limite do Android: "input text" só aceita ASCII. Melhor recusar do que digitar outra coisa em silêncio.
    if (!/^[\x20-\x7e]+$/.test(texto)) sair('O adb não digita acento nem emoji. Use texto sem acento; isso é limite da ferramenta, não defeito do app.');
    shell('input', 'tap', String(i.x), String(i.y)); await dormir(500);
    shell('input', 'text', `'${texto.replace(/ /g, '%s').replace(/'/g, `'\\''`)}'`);
  }
  s.acoes++; guardar();
  await dormir(1200);
  console.log(await ver());
}
