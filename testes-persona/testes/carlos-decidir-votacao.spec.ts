// Gerado por navegador.mjs a partir do caminho de "carlos". Roda sem IA:
//   BASE_URL=http://127.0.0.1:8000 npx playwright test testes-persona/testes
import { devices, expect, test } from '@playwright/test';

const { defaultBrowserType: _, ...aparelho } = devices['Desktop Chrome'];
test.use({ ...aparelho, baseURL: process.env.BASE_URL ?? 'http://127.0.0.1:8000', locale: 'pt-BR', timezoneId: 'America/Maceio', colorScheme: 'light', viewport: {"width":1366,"height":768} });

test('carlos · decidir-votacao', async ({ page }) => {
  await page.goto('/');
  await page.getByRole('button', { name: 'Entrar como síndico', exact: true }).nth(0).click();
  await page.waitForURL('**/feed*');
  await page.evaluate(() => window.scrollTo(0, 614));
  await page.getByRole('button', { name: 'Rejeitar : Infiltração na parede da escada', exact: true }).click();
  await expect(page.getByText('Rejeitado pelo síndico').filter({ visible: true }).first()).toBeVisible();
  await page.getByRole('button', { name: 'Aprovar : Portão da garagem não está fechando', exact: true }).click();
});
