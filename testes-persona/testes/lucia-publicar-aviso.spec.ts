// Gerado por navegador.mjs a partir do caminho de "lucia". Roda sem IA:
//   BASE_URL=http://127.0.0.1:8000 npx playwright test testes-persona/testes
import { devices, expect, test, type Page } from '@playwright/test';

const { defaultBrowserType: _, ...aparelho } = devices['Galaxy S9+'];
test.use({ ...aparelho, baseURL: process.env.BASE_URL ?? 'http://127.0.0.1:8000', locale: 'pt-BR', timezoneId: 'America/Maceio', colorScheme: 'light', launchOptions: { args: ["--blink-settings=defaultFontSize=24"] } });

// Defeito conhecido não derruba o teste: aparece como anotação, e avisa quando for corrigido.
async function defeito(page: Page, motivo: string, checar: () => Promise<void>) {
  await page.waitForTimeout(1000); // a tela assenta antes de dizer que o defeito sumiu
  const type = await checar().then(() => 'defeito corrigido', () => 'defeito conhecido');
  test.info().annotations.push({ type, description: motivo });
  console.log(`${type}: ${motivo}`);
}

// O texto inteiro cabe na largura da tela? Pega título cortado sem rolagem lateral.
function cabeNaTela(el: Element) { const f = document.createRange(); f.selectNodeContents(el); const r = f.getBoundingClientRect(); return r.left >= -1 && r.right <= document.documentElement.clientWidth + 1; }

test('lucia · publicar-aviso', async ({ page }) => {
  const unico = Date.now().toString(36);
  await page.goto('/');
  await defeito(page, 'Título da página inicial cortado com letra em 150%', () => expect.poll(() => page.getByText('O aviso do condomínio').filter({ visible: true }).first().evaluate(cabeNaTela), { timeout: 3000 }).toBe(true));
  await page.evaluate(() => window.scrollTo(0, 665));
  await page.getByRole('button', { name: 'Entrar como morador', exact: true }).nth(0).click();
  await page.waitForURL('**/feed*');
  await defeito(page, 'Título do quadro cortado com letra em 150%', () => expect.poll(() => page.getByText('O que está acontecendo').filter({ visible: true }).first().evaluate(cabeNaTela), { timeout: 3000 }).toBe(true));
  await page.getByRole('link', { name: 'Nova publicação', exact: true }).click();
  await page.waitForURL('**/publication/create*');
  await page.getByRole('textbox', { name: 'Título', exact: true }).fill(`Lâmpada queimada na escada ${unico}`);
  await page.evaluate(() => window.scrollTo(0, 568));
  await page.getByRole('combobox', { name: 'Tipo de ocorrência', exact: true }).selectOption({ label: 'Falta de iluminação pública' });
  await page.getByRole('textbox', { name: 'O que aconteceu', exact: true }).fill('A lâmpada do 3º andar queimou ontem à noite.');
  await page.evaluate(() => window.scrollTo(0, 1136));
  await page.getByRole('button', { name: 'Continuar para Onde', exact: true }).click();
  await page.getByRole('textbox', { name: 'Local', exact: true }).fill('Escada do bloco B');
  await page.evaluate(() => window.scrollTo(0, 1136));
  await page.getByRole('button', { name: 'Continuar para Quando', exact: true }).click();
  await page.getByLabel('Data', { exact: true }).fill('2026-12-27');
  await page.evaluate(() => window.scrollTo(0, 568));
  await page.getByLabel('Hora aproximada', { exact: true }).fill('21:30');
  await page.getByRole('button', { name: 'Continuar para Anonimato', exact: true }).click();
  await defeito(page, 'Nomes das etapas se atropelam com letra em 150%', () => expect.poll(() => page.getByText('Anonimato').filter({ visible: true }).first().evaluate(cabeNaTela), { timeout: 3000 }).toBe(true));
  await page.evaluate(() => window.scrollTo(0, 1142));
  await page.getByRole('button', { name: 'Publicar aviso', exact: true }).click();
  await expect(page.getByText('Aviso enviado').filter({ visible: true }).first()).toBeVisible();
});
