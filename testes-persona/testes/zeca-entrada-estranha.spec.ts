// Gerado por navegador.mjs a partir do caminho de "zeca". Roda sem IA:
//   BASE_URL=http://127.0.0.1:8000 npx playwright test testes-persona/testes
import { devices, expect, test } from '@playwright/test';

const { defaultBrowserType: _, ...aparelho } = devices['Pixel 7'];
test.use({ ...aparelho, baseURL: process.env.BASE_URL ?? 'http://127.0.0.1:8000', locale: 'pt-BR', timezoneId: 'America/Maceio', colorScheme: 'light' });

test('zeca · entrada-estranha', async ({ page }) => {
  const unico = Date.now().toString(36);
  await page.goto('/');
  await page.getByRole('button', { name: 'Entrar como morador', exact: true }).nth(0).click();
  await page.waitForURL('**/feed*');
  await page.getByRole('link', { name: 'Nova publicação', exact: true }).click();
  await page.waitForURL('**/publication/create*');
  await page.getByRole('textbox', { name: 'Título', exact: true }).fill(`${unico} Vazamentão 💧 no corredor do 2º andar ção Vazamentão 💧 no corredor do 2º andar ção Vazamentão 💧 no corredor do 2º andar ção Vazamentão 💧 no corredor do 2º andar ção Vazamentão 💧 no corredor do 2º andar ção Vazamentão 💧 no corredor do 2º andar ção Vazamentão 💧 no corredor do 2º andar ção `);
  await page.getByRole('combobox', { name: 'Tipo de ocorrência', exact: true }).selectOption({ label: 'Alagamento' });
  await page.getByRole('textbox', { name: 'O que aconteceu', exact: true }).fill('Água 💧 <b>muito</b> & \'aspas\'');
  await page.evaluate(() => window.scrollTo(0, 671));
  await page.getByRole('button', { name: 'Continuar para Onde', exact: true }).click();
  await page.getByRole('textbox', { name: 'Local', exact: true }).fill('Rua 123 😀');
  await page.getByRole('button', { name: 'Continuar para Quando', exact: true }).click();
  await page.getByLabel('Data', { exact: true }).fill('2026-12-31');
  await page.getByLabel('Hora aproximada', { exact: true }).fill('21:00');
  await page.getByRole('button', { name: 'Continuar para Anonimato', exact: true }).click();
  await expect(page.getByText('A data não pode ser futura').filter({ visible: true }).first()).toBeVisible();
  await page.getByLabel('Data', { exact: true }).fill('2026-12-27');
  await page.getByRole('button', { name: 'Continuar para Anonimato', exact: true }).click();
  await page.evaluate(() => window.scrollTo(0, 481));
  await page.getByRole('button', { name: 'Publicar aviso', exact: true }).dblclick();
  await page.waitForURL('**/feed*');
  await expect(page.getByText('Aviso enviado').filter({ visible: true }).first()).toBeVisible();
  await page.evaluate(() => window.scrollTo(0, 671));
});
