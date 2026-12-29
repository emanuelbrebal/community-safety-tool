// Gerado por navegador.mjs a partir do caminho de "carlos". Roda sem IA:
//   BASE_URL=http://127.0.0.1:8000 npx playwright test testes-persona/testes
import { devices, expect, test } from '@playwright/test';

const { defaultBrowserType: _, ...aparelho } = devices['Desktop Chrome'];
test.use({ ...aparelho, baseURL: process.env.BASE_URL ?? 'http://127.0.0.1:8000', locale: 'pt-BR', timezoneId: 'America/Maceio', colorScheme: 'light', viewport: {"width":1366,"height":768} });

test('carlos · desativar-sindico', async ({ page }) => {
  await page.goto('/');
  await page.getByRole('button', { name: 'Entrar como síndico', exact: true }).nth(0).click();
  await page.waitForURL('**/feed*');
  await page.getByRole('link', { name: 'Membros', exact: true }).click();
  await page.waitForURL('**/list-users*');
  await expect(page.getByRole('link', { name: 'Meu perfil' }).filter({ visible: true }).first()).toBeVisible(); // corrigido em dez/2026
  await page.evaluate(() => window.scrollTo(0, 109));
  await page.getByRole('button', { name: 'Desativar', exact: true }).click();
  await page.getByRole('button', { name: 'Desativar', exact: true }).click();
  await expect(page.getByText('Na demonstração esta conta não pode ser banida').filter({ visible: true }).first()).toBeVisible();
  await expect(page.getByText('Na demonstração esta conta não pode ser banida').filter({ visible: true }).first()).toBeInViewport(); // corrigido em dez/2026: a resposta aparecia fora da tela
  await page.evaluate(() => window.scrollTo(0, 0));
});
