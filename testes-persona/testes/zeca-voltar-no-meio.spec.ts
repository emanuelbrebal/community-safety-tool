// Gerado por navegador.mjs a partir do caminho de "zeca". Roda sem IA:
//   BASE_URL=http://127.0.0.1:8000 npx playwright test testes-persona/testes
import { devices, expect, test } from '@playwright/test';

const { defaultBrowserType: _, ...aparelho } = devices['Pixel 7'];
test.use({ ...aparelho, baseURL: process.env.BASE_URL ?? 'http://127.0.0.1:8000', locale: 'pt-BR', timezoneId: 'America/Maceio', colorScheme: 'light' });

test('zeca · voltar-no-meio', async ({ page }) => {
  const unico = Date.now().toString(36);
  await page.goto('/');
  await page.getByRole('button', { name: 'Entrar como morador', exact: true }).nth(0).click();
  await page.waitForURL('**/feed*');
  await page.getByRole('link', { name: 'Nova publicação', exact: true }).click();
  await page.waitForURL('**/publication/create*');
  await page.getByRole('textbox', { name: 'Título', exact: true }).fill(`Vazamento no corredor ${unico}`);
  await page.getByRole('combobox', { name: 'Tipo de ocorrência', exact: true }).selectOption({ label: 'Alagamento' });
  await page.getByRole('textbox', { name: 'O que aconteceu', exact: true }).fill('Água escorrendo pela parede.');
  await page.evaluate(() => window.scrollTo(0, 562));
  await page.getByRole('button', { name: 'Continuar para Onde', exact: true }).click();
  await expect(page.getByText('Onde aconteceu?').filter({ visible: true }).first()).toBeVisible();
  await page.goBack();
  // corrigido em dez/2026: o voltar saía da tela e apagava o aviso
  await expect(page.getByText('O que aconteceu?').filter({ visible: true }).first()).toBeVisible();
  await expect(page.getByRole('textbox', { name: 'Título', exact: true })).toHaveValue(`Vazamento no corredor ${unico}`);
});
