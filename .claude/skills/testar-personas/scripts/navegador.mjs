#!/usr/bin/env node
// Motorista de navegador: uma persona usa um site, passo a passo, e o caminho vira teste Playwright.
// Ideia de web-agent-testers / mobile-agent-testers (Pierre Raffalli, MIT). Código próprio do claude-kit.
import { spawn } from 'node:child_process';
import { createHash, randomBytes } from 'node:crypto';
import { appendFileSync, existsSync, openSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { createServer } from 'node:http';
import { createRequire } from 'node:module';
import { basename, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { LIMITE_ACOES, LIMITE_REPETIDAS, lerArgs, nn, pastas, personas, registrarAchado, registrarOpiniao, sair } from './comum.mjs';

const AJUDA = `Uso: node navegador.mjs <comando> --persona <id>
  personas                          lista as personas
  abrir <url> [--autorizado]        abre o site com o aparelho da persona (fora de localhost exige --autorizado)
  ver                               print + lista numerada do que está na tela
  tocar N [--duplo] | digitar N "texto" | digitar N --env NOME | escolher N "opção" | anexar N arquivo
  tecla Tab | rolar baixo|cima | voltar | recarregar | ir /rota | dialogo aceitar|recusar
  espera <checagem> "texto"         confere e grava a checagem no teste
  defeito <checagem> "texto" --motivo "..."   o que DEVERIA ser verdade e não é
                                    checagem: visivel | ausente | natela (à vista, sem rolar) | cabe (não cortado na lateral)
  achado --titulo --gravidade 1..4 --onde --passos --obtido --esperado --prints 03,04 [--certeza duvida]
  opiniao "texto" --objetivo sim|parcial|nao --nota 0..10
  salvar <nome>                     caminho vira testes/<persona>-<nome>.spec.ts e a sessão recomeça limpa
  fechar
{unico} dentro de um texto vira um valor diferente a cada execução (bom para e-mail de cadastro).`;

const [cmd, ...resto] = process.argv.slice(2);
if (cmd === '__servir') await servir(JSON.parse(resto[0]));
else await cliente();

// ───────────────────────── linha de comando ─────────────────────────
async function cliente() {
  const { soltos, op } = lerArgs(resto);
  if (!cmd || cmd === 'ajuda') return console.log(AJUDA);
  if (cmd === 'personas') {
    for (const p of personas(typeof op.pasta === 'string' ? op.pasta : 'testes-persona').values()) console.log(`${p.id.padEnd(8)} ${p.aparelho.padEnd(16)} ${p.perfil}`);
    return;
  }
  const lugar = pastas(op);
  const arq = join(lugar.rodada, 'sessao.json');
  if (cmd === 'achado') return console.log(registrarAchado(lugar, op));
  if (cmd === 'opiniao') return console.log(registrarOpiniao(lugar, op, soltos[0]));
  if (cmd === 'abrir') {
    const persona = personas(lugar.raiz).get(lugar.id) || sair(`Persona desconhecida: ${lugar.id}`);
    let url; try { url = new URL(soltos[0]); } catch { sair('Uso: abrir <url> --persona <id>'); }
    if (!/^https?:$/.test(url.protocol)) sair('Só http e https.');
    const local = /^(localhost|127\.0\.0\.1|\[::1\])$|\.(localhost|test)$/.test(url.hostname);
    if (!local && !op.autorizado) sair(`${url.hostname} não é local. Só siga com --autorizado se o dono do projeto confirmou que pode testar esse endereço.`);
    if (existsSync(arq)) { try { await pedir(arq, 'fechar', [], {}); } catch { rmSync(arq, { force: true }); } }
    const log = openSync(join(lugar.rodada, 'motorista.log'), 'w');
    const filho = spawn(process.execPath, [fileURLToPath(import.meta.url), '__servir', JSON.stringify({ lugar, persona, url: url.href })], { detached: true, stdio: ['ignore', log, log], windowsHide: true });
    filho.unref();
    for (let i = 0; i < 120 && !existsSync(arq); i++) {
      if (filho.exitCode !== null) break;
      await new Promise((r) => setTimeout(r, 250));
    }
    if (!existsSync(arq)) sair('O navegador não abriu:\n' + readFileSync(join(lugar.rodada, 'motorista.log'), 'utf8').slice(-1500));
    return console.log(await pedir(arq, 'ver', [], {}));
  }
  if (!existsSync(arq)) sair('Nenhuma sessão aberta para essa persona. Comece com: abrir <url>');
  console.log(await pedir(arq, cmd, soltos, op));
}

async function pedir(arq, comando, soltos, op) {
  const { porta, senha } = JSON.parse(readFileSync(arq, 'utf8'));
  let r;
  try { r = await fetch(`http://127.0.0.1:${porta}`, { method: 'POST', headers: { 'x-senha': senha }, body: JSON.stringify({ comando, soltos, op }) }); }
  catch { rmSync(arq, { force: true }); throw new Error('A sessão caiu. Abra de novo.'); }
  const texto = await r.text();
  if (!r.ok) sair(texto);
  return texto;
}

// ───────────────────────── processo que segura o navegador ─────────────────────────
async function servir({ lugar, persona, url }) {
  const pw = carregarPlaywright();
  const inicio = new URL(url);
  const { defaultBrowserType, ...aparelho } = pw.devices[persona.aparelho] || sair(`Aparelho desconhecido no Playwright: ${persona.aparelho}`);
  const avisos = [];
  const letra = persona.letra ? [`--blink-settings=defaultFontSize=${Math.round(16 * persona.letra)}`] : [];
  // Navegador em português: sem isso o campo de data aparece em mm/dd e vira achado falso.
  const args = ['--lang=pt-BR', ...letra], env = { ...process.env, LANGUAGE: 'pt_BR', LANG: 'pt_BR.UTF-8', LC_ALL: 'pt_BR.UTF-8' };
  let navegador, chromium = true;
  if (defaultBrowserType === 'webkit') {
    try { navegador = await pw.webkit.launch(); chromium = false; }
    catch { avisos.push('WebKit não instalado: tela de iPhone, mas motor Chrome. Não vale como teste de Safari (npx playwright install webkit).'); }
  }
  if (!navegador) navegador = await pw.chromium.launch({ args, env }).catch(() => pw.chromium.launch({ args, env, channel: 'chrome' }));

  const opcoes = {
    ...aparelho, ...(persona.tela ? { viewport: persona.tela } : {}), locale: 'pt-BR', timezoneId: persona.fuso || 'America/Maceio',
    colorScheme: persona.tema === 'escuro' ? 'dark' : 'light', reducedMotion: persona.menos_movimento ? 'reduce' : 'no-preference',
  };
  let contexto, pagina, passos, unico, emulado, itens = [], ocorrencias = [], politicaDialogo = null;
  const listadas = new Set();
  let ultimaAcao = 'abrir', print = 0, acoes = 0, telas = 0, repetidas = 0, ultimaTela = '';
  while (existsSync(join(lugar.rodada, `${nn(print + 1)}.png`))) print++;   // rodada nova continua a numeração

  async function novaSessao() {
    if (contexto) await contexto.close();
    contexto = await navegador.newContext(opcoes);
    abertos.clear(); passos = []; unico = Date.now().toString(36); politicaDialogo = null;
    // Navegação para outro site é barrada: o teste fica no app.
    await contexto.route('**/*', (rota) => {
      const q = rota.request();
      if (q.isNavigationRequest() && !q.frame().parentFrame() && /^https?:/.test(q.url()) && new URL(q.url()).host !== inicio.host) {
        ocorrencias.push(`link para fora, não aberto: ${q.url()}`);
        return rota.abort('aborted');
      }
      return rota.continue();
    });
    contexto.on('page', (nova) => { pagina = nova; ouvir(nova); });
    await contexto.newPage();
    await emulado;
    await pagina.goto(url, { waitUntil: 'load', timeout: 45000 });
    passos.push({ codigo: `await page.goto(${js(inicio.pathname + inicio.search)});` });
    await assentar();
  }

  const abertos = new Set(); let ultimoPedido = Date.now();
  function ouvir(p) {
    p.on('request', (r) => { if (['document', 'script', 'xhr', 'fetch'].includes(r.resourceType())) { abertos.add(r); ultimoPedido = Date.now(); } });
    for (const fim of ['requestfinished', 'requestfailed']) p.on(fim, (r) => { if (abertos.delete(r)) ultimoPedido = Date.now(); });
    p.on('console', (m) => m.type() === 'error' && ocorrencias.push(`erro no console: ${m.text().slice(0, 200)}`));
    p.on('pageerror', (e) => ocorrencias.push(`erro de JavaScript: ${String(e.message).slice(0, 200)}`));
    p.on('response', (r) => r.status() >= 400 && ocorrencias.push(`resposta ${r.status()}: ${r.request().method()} ${r.url().slice(0, 140)}`));
    p.on('dialog', async (d) => {
      const aceitar = politicaDialogo ? politicaDialogo === 'aceitar' : d.type() === 'alert';
      ocorrencias.push(`diálogo "${d.message().slice(0, 200)}" → ${aceitar ? 'aceito' : 'recusado'}`);
      politicaDialogo = null;
      await (aceitar ? d.accept() : d.dismiss()).catch(() => {});
    });
    p.on('close', () => { const vivas = contexto.pages(); if (p === pagina && vivas.length) pagina = vivas.at(-1); });
    if (chromium && (persona.daltonismo || persona.rede)) {
      emulado = contexto.newCDPSession(p).then(async (cdp) => {
        if (persona.daltonismo) await cdp.send('Emulation.setEmulatedVisionDeficiency', { type: persona.daltonismo });
        if (persona.rede === 'lenta') { await cdp.send('Network.enable'); await cdp.send('Network.emulateNetworkConditions', { offline: false, latency: 400, downloadThroughput: 62500, uploadThroughput: 31250 }); }
      }).catch((e) => avisos.push(`emulação falhou: ${e.message}`));
    }
  }

  async function assentar() {
    await pagina.waitForLoadState('load', { timeout: 15000 }).catch(() => ocorrencias.push('a página passou de 15 s carregando'));
    // "networkidle" do Playwright não vê pedido feito depois da carga (Inertia, SPA): contamos os pedidos aqui.
    const fim = Date.now() + 8000;
    while (Date.now() < fim && (abertos.size || Date.now() - ultimoPedido < 350)) await pagina.waitForTimeout(80);
    await pagina.waitForTimeout(150);
  }

  async function ver() {
    const { lista, resumo } = await pagina.evaluate(varrer, Boolean(aparelho.isMobile));
    itens = lista;
    for (const i of lista) if (i.opcoes && !listadas.has(i.opcoes)) { listadas.add(i.opcoes); i.notas.push(`opções: ${i.opcoes}`); }   // lista longa aparece uma vez só
    print++;
    const arq = join(lugar.rodada, `${nn(print)}.png`);
    const png = await pagina.screenshot({ path: arq, scale: 'css' });   // 1 px de CSS = 1 px de imagem: print leve
    appendFileSync(join(lugar.rodada, 'prints.txt'), `${nn(print)}  ${new URL(pagina.url()).pathname}  ${ultimaAcao}\n`);
    const digital = createHash('sha1').update(png).digest('hex');
    repetidas = digital === ultimaTela ? repetidas + 1 : 0;
    ultimaTela = digital;
    const linhas = [`print ${nn(print)}: ${arq}`, `endereço: ${pagina.url()}`, `título: ${await pagina.title()}`, `rolagem: ${resumo.rolagem}% da página · ações: ${acoes}/${LIMITE_ACOES}`];
    if (resumo.vaza) linhas.push('a página rola para o lado (conteúdo mais largo que a tela)');
    if (persona.so_teclado) linhas.push(`foco: ${resumo.foco || 'em nada'}`);
    linhas.push('', ...lista.map((i, k) => `[${k + 1}] ${i.papel} "${i.nome}"${i.notas.length ? '  · ' + i.notas.join(' · ') : ''}`));
    if (resumo.abaixo) linhas.push(`(+${resumo.abaixo} controles fora da tela: role para ver)`);
    const saidas = [...avisos.splice(0), ...new Set(ocorrencias.splice(0))];
    if (saidas.length) linhas.push('', 'DESDE A ÚLTIMA TELA:', ...saidas.map((s) => '- ' + s));
    if (repetidas >= LIMITE_REPETIDAS) linhas.push('', `PARE: ${repetidas} telas iguais seguidas. Registre o beco como achado e siga para outro caminho.`);
    if (acoes >= LIMITE_ACOES) linhas.push('', 'ORÇAMENTO ESGOTADO: registre achados e opinião, salve e feche.');
    return linhas.join('\n');
  }

  // Acha um localizador do Playwright que aponte exatamente para o elemento escolhido.
  async function localizar(n) {
    const item = itens[n - 1];
    if (!item) throw new Error(`Não existe [${n}] na última tela. Rode: ver`);
    const alvo = (await pagina.evaluateHandle((k) => window.__tp?.[k], n - 1)).asElement();
    if (!alvo) throw new Error('A tela mudou. Rode: ver');
    const { papel, nome, rotulo, dica, css } = item;
    const opcoesDeCodigo = [
      nome && papel !== 'elemento' && [`page.getByRole(${js(papel)}, { name: ${js(nome)}, exact: true })`, (p) => p.getByRole(papel, { name: nome, exact: true })],
      rotulo && [`page.getByLabel(${js(rotulo)}, { exact: true })`, (p) => p.getByLabel(rotulo, { exact: true })],
      dica && [`page.getByPlaceholder(${js(dica)}, { exact: true })`, (p) => p.getByPlaceholder(dica, { exact: true })],
      nome && [`page.getByText(${js(nome)}, { exact: true })`, (p) => p.getByText(nome, { exact: true })],
      [`page.locator(${js(css)})`, (p) => p.locator(css)],
    ].filter(Boolean);
    for (const [codigo, fazer] of opcoesDeCodigo) {
      const loc = fazer(pagina);
      const total = Math.min(await loc.count().catch(() => 0), 30);
      for (let i = 0; i < total; i++) {
        if (await loc.nth(i).evaluate((el, k) => el === window.__tp?.[k], n - 1).catch(() => false)) {
          return total === 1 ? { loc, codigo } : { loc: loc.nth(i), codigo: `${codigo}.nth(${i})` };
        }
      }
    }
    return { loc: alvo, codigo: `page.locator(${js(css)})` };
  }

  const semTeclado = () => { if (persona.so_teclado) throw new Error(`${persona.id} só usa o teclado. Use: tecla Tab, tecla Enter, digitar N (com o foco no campo).`); };
  const trocarUnico = (t) => t.replaceAll('{unico}', unico);
  const comUnico = (t) => (t.includes('{unico}') ? '`' + t.replace(/[`\\$]/g, '\\$&').replaceAll('{unico}', '${unico}') + '`' : js(t));

  const agir = {
    async tocar([n], op) { semTeclado(); const { loc, codigo } = await localizar(n); const m = op.duplo ? 'dblclick' : 'click'; await loc[m]({ timeout: 5000 }); return `await ${codigo}.${m}();`; },
    async digitar([n, texto], op) {
      const { loc, codigo } = await localizar(n);
      if (persona.so_teclado && !(await loc.evaluate((el) => el === document.activeElement))) throw new Error('O foco não está nesse campo. Chegue nele com: tecla Tab');
      if (op.env) {
        const v = process.env[op.env];
        if (!v) throw new Error(`Variável ${op.env} vazia. O dono do projeto define ela antes de abrir a sessão.`);
        await loc.fill(v, { timeout: 5000 }); return `await ${codigo}.fill(process.env.${op.env} ?? '');`;
      }
      if (texto === undefined) throw new Error('Uso: digitar N "texto"');
      await loc.fill(trocarUnico(texto), { timeout: 5000 }); return `await ${codigo}.fill(${comUnico(texto)});`;
    },
    async escolher([n, opcao]) { const { loc, codigo } = await localizar(n); await loc.selectOption({ label: opcao }, { timeout: 5000 }); return `await ${codigo}.selectOption({ label: ${js(opcao)} });`; },
    async anexar([n, arquivo]) {
      const nome = basename(arquivo || ''), caminho = join(lugar.raiz, 'arquivos', nome);
      if (!nome || !existsSync(caminho)) throw new Error(`Só anexo arquivos de ${join(lugar.raiz, 'arquivos')}/. Não achei: ${nome}`);
      const { loc, codigo } = await localizar(n);
      const espera = pagina.waitForEvent('filechooser', { timeout: 5000 });
      await loc.click({ timeout: 5000 }); await (await espera).setFiles(caminho);
      return `{ const escolha = page.waitForEvent('filechooser'); await ${codigo}.click(); await (await escolha).setFiles(${js(`${lugar.raiz}/arquivos/${nome}`)}); }`;
    },
    async tecla([t]) { await pagina.keyboard.press(t); return `await page.keyboard.press(${js(t)});`; },
    async rolar([d]) { await pagina.evaluate((s) => window.scrollBy({ top: s * innerHeight * 0.8, behavior: 'instant' }), d === 'cima' ? -1 : 1); return `await page.evaluate(() => window.scrollTo(0, ${await pagina.evaluate(() => Math.round(scrollY))}));`; },
    async voltar() { await pagina.goBack({ timeout: 15000 }); return 'await page.goBack();'; },
    async recarregar() { await pagina.reload({ timeout: 30000 }); return 'await page.reload();'; },
    async ir([rota]) { const u = new URL(rota, inicio); if (u.host !== inicio.host) throw new Error('Só rotas deste site.'); await pagina.goto(u.href, { timeout: 30000 }); return `await page.goto(${js(u.pathname + u.search)});`; },
  };

  // Cada checagem devolve se vale agora e o código que a repete no teste (com prazo curto quando é defeito).
  async function checar(tipo, texto) {
    if (!['visivel', 'ausente', 'natela', 'cabe'].includes(tipo) || !texto) throw new Error('Uso: visivel|ausente|natela|cabe "texto"');
    const loc = pagina.getByText(trocarUnico(texto)).filter({ visible: true });
    const codigo = `page.getByText(${comUnico(texto)}).filter({ visible: true })`;
    const total = await loc.count();
    if (tipo === 'visivel') return { ok: total > 0, codigo: (t) => `expect(${codigo}.first()).toBeVisible(${t})` };
    if (tipo === 'ausente') return { ok: total === 0, codigo: (t) => `expect(${codigo}).toHaveCount(0${t && ', ' + t})` };
    if (tipo === 'natela') return { ok: total > 0 && await loc.first().evaluate((el) => { const r = el.getBoundingClientRect(); return r.bottom > 0 && r.top < innerHeight; }), codigo: (t) => `expect(${codigo}.first()).toBeInViewport(${t})` };
    if (!total) throw new Error('Esse texto não está na página.');
    return { ok: await loc.first().evaluate(cabeNaTela), codigo: (t) => `expect.poll(() => ${codigo}.first().evaluate(cabeNaTela)${t && ', ' + t}).toBe(true)` };
  }

  function salvar(nome) {
    if (!/^[a-z0-9-]+$/.test(nome || '')) throw new Error('Uso: salvar nome-curto (minúsculas, números e hífen)');
    const usaDefeito = passos.some((p) => p.defeito), usaUnico = passos.some((p) => p.codigo.includes('${unico}')), usaCabe = passos.some((p) => p.codigo.includes('evaluate(cabeNaTela)'));
    const uso = ['...aparelho', `baseURL: process.env.BASE_URL ?? ${js(inicio.origin)}`, `locale: 'pt-BR'`, `timezoneId: ${js(opcoes.timezoneId)}`, `colorScheme: ${js(opcoes.colorScheme)}`];
    if (persona.tela) uso.push(`viewport: ${JSON.stringify(persona.tela)}`);
    if (persona.menos_movimento) uso.push(`contextOptions: { reducedMotion: 'reduce' }`);
    if (chromium && letra.length) uso.push(`launchOptions: { args: ${JSON.stringify(letra)} }`);
    const linhas = [
      `// Gerado por navegador.mjs a partir do caminho de "${persona.id}". Roda sem IA:`,
      `//   BASE_URL=${inicio.origin} npx playwright test ${lugar.raiz}/testes`,
      `import { devices, expect, test${usaDefeito ? ', type Page' : ''} } from '@playwright/test';`, '',
      `const { defaultBrowserType: _, ...aparelho } = devices[${js(persona.aparelho)}];`,
      `test.use({ ${uso.join(', ')} });`, '',
      ...(usaDefeito ? [
        '// Defeito conhecido não derruba o teste: aparece como anotação, e avisa quando for corrigido.',
        'async function defeito(page: Page, motivo: string, checar: () => Promise<void>) {',
        '  await page.waitForTimeout(1000); // a tela assenta antes de dizer que o defeito sumiu',
        `  const type = await checar().then(() => 'defeito corrigido', () => 'defeito conhecido');`,
        '  test.info().annotations.push({ type, description: motivo });',
        '  console.log(`${type}: ${motivo}`);', '}', ''] : []),
      ...(usaCabe ? ['// O texto inteiro cabe na largura da tela? Pega título cortado sem rolagem lateral.', cabeNaTela.toString().replace('(el)', '(el: Element)'), ''] : []),
      `test(${js(`${persona.id} · ${nome}`)}, async ({ page }) => {`,
      ...(usaUnico ? ['  const unico = Date.now().toString(36);'] : []),
      ...passos.filter((p, i) => !(p.rolagem && i === passos.length - 1)).map((p) => '  ' + p.codigo), '});', ''];
    const arq = join(lugar.raiz, 'testes', `${persona.id}-${nome}.spec.ts`);
    writeFileSync(arq, linhas.join('\n'));
    return arq;
  }

  async function atender({ comando, soltos, op }) {
    ultimaAcao = [comando, ...soltos].join(' ').slice(0, 80);
    if (comando === 'ver') return ver();
    if (comando === 'fechar') { rmSync(join(lugar.rodada, 'sessao.json'), { force: true }); setTimeout(async () => { await navegador.close().catch(() => {}); process.exit(0); }, 50); return 'Sessão fechada.'; }
    if (comando === 'dialogo') {
      if (!['aceitar', 'recusar'].includes(soltos[0])) throw new Error('Uso: dialogo aceitar|recusar (vale para o próximo)');
      politicaDialogo = soltos[0]; passos.push({ codigo: `page.once('dialog', (d) => d.${soltos[0] === 'aceitar' ? 'accept' : 'dismiss'}());` });
      return `O próximo diálogo será ${soltos[0] === 'aceitar' ? 'aceito' : 'recusado'}.`;
    }
    if (comando === 'espera') {
      const { ok, codigo } = await checar(...soltos);
      if (!ok) throw new Error('Isso não é verdade nesta tela. Se deveria ser, use: defeito');
      passos.push({ codigo: `await ${codigo('')};` }); return 'Conferido e gravado no teste.';
    }
    if (comando === 'defeito') {
      if (typeof op.motivo !== 'string') throw new Error('Faltou --motivo "..."');
      const { ok, codigo } = await checar(...soltos);
      if (ok) throw new Error('Isso já é verdade nesta tela, então não é defeito. Descreva o que DEVERIA acontecer e não acontece.');
      passos.push({ defeito: true, codigo: `await defeito(page, ${js(op.motivo)}, () => ${codigo('{ timeout: 3000 }')});` });
      return 'Defeito gravado no teste. Registre também o achado.';
    }
    if (comando === 'salvar') { const arq = salvar(soltos[0]); await novaSessao(); return `Teste salvo: ${arq}\nSessão nova, de volta ao começo.\n\n${await ver()}`; }
    if (!agir[comando]) throw new Error(`Comando desconhecido: ${comando}\n${AJUDA}`);
    if (acoes >= LIMITE_ACOES) throw new Error('ORÇAMENTO ESGOTADO: registre achados e opinião, salve e feche.');
    if (repetidas >= LIMITE_REPETIDAS && !['voltar', 'ir', 'recarregar'].includes(comando)) throw new Error('Tela travada. Só voltar, ir ou recarregar.');
    if (comando !== 'rolar') acoes++;   // rolar é olhar, não agir
    if (++telas > LIMITE_ACOES * 3) acoes = LIMITE_ACOES;
    const antes = new URL(pagina.url()).pathname; let gravou = false;
    try {
      const codigo = await agir[comando](soltos, op);
      if (comando === 'rolar' && passos.at(-1)?.rolagem) passos.pop();   // várias roladas viram uma
      passos.push({ codigo, rolagem: comando === 'rolar' }); gravou = true;
    }
    catch (e) { ocorrencias.push(`a ação não funcionou: ${String(e.message).split('\n').filter((l) => /intercepts|not visible|disabled|Timeout|foco|teclado|Só |Uso|existe|mudou|Variável|did not find/.test(l)).slice(0, 3).join(' | ') || String(e.message).split('\n')[0]}`); }
    await assentar();
    // O teste espera a troca de tela: sem isso ele confere a tela velha e mente que o defeito sumiu.
    const depois = new URL(pagina.url()).pathname;
    if (gravou && depois !== antes && comando !== 'ir') passos.push({ codigo: `await page.waitForURL(${js('**' + depois.replace(/\/\d+(?=\/|$)/g, '/*') + '*')});` });
    return ver();
  }

  await novaSessao();
  const senha = randomBytes(16).toString('hex');
  let fila = Promise.resolve();
  const servidor = createServer((q, r) => {
    let corpo = '';
    q.on('data', (c) => (corpo += c)).on('end', () => {
      if (q.headers['x-senha'] !== senha) { r.writeHead(403).end(); return; }
      fila = fila.then(() => atender(JSON.parse(corpo))).then((t) => r.end(t), (e) => r.writeHead(400).end(String(e.message)));
    });
  });
  servidor.listen(0, '127.0.0.1', () => writeFileSync(join(lugar.rodada, 'sessao.json'), JSON.stringify({ porta: servidor.address().port, senha }), { mode: 0o600 }));
  // Sessão esquecida não fica consumindo memória.
  let ocioso; const renovar = () => { clearTimeout(ocioso); ocioso = setTimeout(() => { rmSync(join(lugar.rodada, 'sessao.json'), { force: true }); process.exit(0); }, 20 * 60000); };
  servidor.on('request', renovar); renovar();
}

function js(t) { return `'${String(t).replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/\n/g, '\\n')}'`; }

function carregarPlaywright() {
  for (const base of [resolve('package.json'), fileURLToPath(import.meta.url)]) {
    const pedir = createRequire(base);
    for (const m of ['@playwright/test', 'playwright']) { try { return pedir(m); } catch {} }
  }
  sair('Playwright não encontrado. No projeto: npm i -D @playwright/test && npx playwright install chromium');
}

// Roda dentro da página: o texto inteiro cabe na largura da tela? (pega título cortado sem rolagem lateral)
function cabeNaTela(el) { const f = document.createRange(); f.selectNodeContents(el); const r = f.getBoundingClientRect(); return r.left >= -1 && r.right <= document.documentElement.clientWidth + 1; }

// Roda dentro da página: devolve o que a pessoa vê e pode usar agora.
function varrer(celular) {
  const limpo = (t) => (t || '').replace(/\s+/g, ' ').trim();
  const visivel = (el) => { const r = el.getBoundingClientRect(), s = getComputedStyle(el); return r.width > 1 && r.height > 1 && s.visibility !== 'hidden' && s.opacity !== '0'; };
  const rotuloDe = (el) => limpo(el.labels?.[0]?.innerText);
  const nomeDe = (el) => {
    const ids = el.getAttribute('aria-labelledby');
    return limpo(ids ? ids.split(/\s+/).map((i) => document.getElementById(i)?.innerText).join(' ') : '') || limpo(el.getAttribute('aria-label')) || rotuloDe(el)
      || (el.matches('input,select,textarea') ? '' : limpo(el.innerText)) || limpo(el.querySelector('img[alt]')?.alt) || (el.matches('input[type=submit],input[type=button]') ? el.value : '') || limpo(el.title) || limpo(el.placeholder);
  };
  const papelDe = (el) => {
    if (el.getAttribute('role')) return el.getAttribute('role');
    const t = el.tagName, tipo = el.type;
    if (t === 'A') return 'link'; if (t === 'BUTTON' || t === 'SUMMARY') return 'button'; if (t === 'SELECT') return 'combobox'; if (t === 'TEXTAREA') return 'textbox';
    if (t === 'INPUT') return { checkbox: 'checkbox', radio: 'radio', submit: 'button', button: 'button', range: 'slider', number: 'spinbutton', search: 'searchbox' }[tipo] || (['password', 'file', 'date', 'time', 'datetime-local', 'color'].includes(tipo) ? 'elemento' : 'textbox');
    return 'elemento';
  };
  const cssDe = (el) => {
    const partes = [];
    for (let e = el; e && e !== document.documentElement; e = e.parentElement) {
      if (e.id && /^[A-Za-z][\w-]*$/.test(e.id) && !/\d{3,}|^reka-|^radix-/.test(e.id)) { partes.unshift('#' + e.id); break; }
      partes.unshift(`${e.tagName.toLowerCase()}:nth-child(${[...e.parentElement.children].indexOf(e) + 1})`);
    }
    return partes.join(' > ');
  };
  const modal = [...document.querySelectorAll('[role=dialog],[role=alertdialog],dialog[open]')].filter(visivel).at(-1);
  const todos = [...(modal || document).querySelectorAll('a[href],button,input:not([type=hidden]),select,textarea,summary,[role=button],[role=link],[role=checkbox],[role=radio],[role=switch],[role=tab],[role=menuitem],[role=option],[role=combobox],label')].filter(visivel)
    .filter((el) => el.tagName !== 'LABEL' || (el.control && !visivel(el.control)));   // rótulo só conta quando o campo dele está escondido (foto, opção estilizada)
  const naTela = todos.filter((el) => { const r = el.getBoundingClientRect(); return r.bottom > 4 && r.top < innerHeight - 4 && r.right > 0 && r.left < innerWidth; });
  window.__tp = naTela;
  const lista = naTela.map((el) => {
    const r = el.getBoundingClientRect(), notas = [], nome = nomeDe(el).slice(0, 120);
    if (el.tagName === 'LABEL') notas.push(`abre campo ${el.control.type}${el.control.checked ? ' · marcado' : ''}`);
    if (!nome) notas.push('SEM NOME (leitor de tela não diz o que é)');
    if (el.matches('input,textarea') && !rotuloDe(el) && !el.getAttribute('aria-label') && !el.getAttribute('aria-labelledby') && el.placeholder) notas.push('só placeholder, sem rótulo');
    if (el.matches('input,textarea,select') && !['checkbox', 'radio', 'file', 'submit', 'button'].includes(el.type)) { const v = el.tagName === 'SELECT' ? el.selectedOptions[0]?.text : el.value; if (v) notas.push(el.type === 'password' ? 'preenchido' : `valor: ${v.slice(0, 60)}`); }
    if (el.type === 'password' || el.type === 'file' || el.type === 'date' || el.type === 'time') notas.push(`tipo ${el.type}`);
    if (el.checked || el.getAttribute('aria-checked') === 'true') notas.push('marcado');
    if (el.disabled || el.getAttribute('aria-disabled') === 'true') notas.push('desativado');
    if (el.getAttribute('aria-expanded')) notas.push(el.getAttribute('aria-expanded') === 'true' ? 'aberto' : 'fechado');
    if (celular && !(el.tagName === 'A' && getComputedStyle(el).display === 'inline') && !['checkbox', 'radio'].includes(el.type) && Math.min(r.width, r.height) < 32) notas.push(`alvo pequeno ${Math.round(r.width)}×${Math.round(r.height)}`);
    const cx = Math.min(Math.max(r.left + r.width / 2, 1), innerWidth - 1), cy = Math.min(Math.max(r.top + r.height / 2, 1), innerHeight - 1);
    const topo = document.elementFromPoint(cx, cy);
    if (topo && !el.contains(topo) && !topo.contains(el) && ![...(el.labels || [])].some((l) => l.contains(topo))) {
      let fixo = topo; while (fixo && !/fixed|sticky/.test(getComputedStyle(fixo).position)) fixo = fixo.parentElement;
      notas.push(fixo && !modal ? 'atrás de barra fixa' : `COBERTO por ${topo.tagName.toLowerCase()} "${limpo(topo.innerText).slice(0, 30)}"`);
    }
    return { papel: papelDe(el), nome, rotulo: rotuloDe(el), dica: limpo(el.placeholder), css: cssDe(el), notas, opcoes: el.tagName === 'SELECT' ? [...el.options].slice(0, 40).map((o) => o.text.trim()).join(', ') : '' };
  });
  const rol = document.scrollingElement, max = rol.scrollHeight - innerHeight, foco = document.activeElement;
  return { lista, resumo: { abaixo: todos.length - naTela.length, rolagem: max > 4 ? Math.round((rol.scrollTop / max) * 100) : 100, vaza: rol.scrollWidth > innerWidth + 1, foco: foco && foco !== document.body ? `${papelDe(foco)} "${nomeDe(foco).slice(0, 60)}"` : '' } };
}
