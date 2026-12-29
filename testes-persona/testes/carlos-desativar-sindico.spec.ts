// Gerado por navegador.mjs a partir do caminho de "carlos". Roda sem IA:
//   BASE_URL=http://127.0.0.1:8000 npx playwright test testes-persona/testes
import { devices, expect, test, type Page } from '@playwright/test';

const { defaultBrowserType: _, ...aparelho } = devices['Desktop Chrome'];
test.use({ ...aparelho, baseURL: process.env.BASE_URL ?? 'http://127.0.0.1:8000', locale: 'pt-BR', timezoneId: 'America/Maceio', colorScheme: 'light', viewport: {"width":1366,"height":768} });

// Defeito conhecido não derruba o teste: aparece como anotação, e avisa quando for corrigido.
async function defeito(page: Page, motivo: string, checar: () => Promise<void>) {
  await page.waitForTimeout(1000); // a tela assenta antes de dizer que o defeito sumiu
  const type = await checar().then(() => 'defeito corrigido', () => 'defeito conhecido');
  test.info().annotations.push({ type, description: motivo });
  console.log(`${type}: ${motivo}`);
}

test('carlos · desativar-sindico', async ({ page }) => {
  await page.goto('/');
  await page.getByRole('button', { name: 'Entrar como síndico', exact: true }).nth(0).click();
  await page.waitForURL('**/feed*');
  await page.getByRole('link', { name: 'Membros', exact: true }).click();
  await page.waitForURL('**/list-users*');
  await defeito(page, 'Meu perfil some do menu na tela Membros', () => expect(page.getByText('Meu perfil').filter({ visible: true }).first()).toBeVisible({ timeout: 3000 }));
  await page.evaluate(() => window.scrollTo(0, 109));
  await page.getByRole('button', { name: 'Desativar', exact: true }).click();
  await page.getByRole('button', { name: 'Desativar', exact: true }).click();
  await expect(page.getByText('Na demonstração esta conta não pode ser banida').filter({ visible: true }).first()).toBeVisible();
  await expect(page.getByText('Na demonstração esta conta não pode ser banida').filter({ visible: true }).first()).toBeInViewport(); // corrigido em dez/2026: a resposta aparecia fora da tela
  await page.evaluate(() => window.scrollTo(0, 0));
});
