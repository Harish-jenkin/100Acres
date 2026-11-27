export default async function run(page, ui) {
  const base = 'http://localhost:5173';
  await page.goto(base + '/login');
  await page.locator('input[type=email]').fill('owner@100acres.test');
  await page.locator('input[type=password]').fill('Owner@12345');
  await page.locator('form button').first().click();
  await page.waitForURL(/dashboard/);

  await page.goto(base + '/post-property');
  await page.waitForSelector('.wizard-step');
  await page.locator('label.tile', { hasText: 'Sale' }).click();
  await page.locator('button:has-text("Continue")').click();
  await page.locator('label.tile', { hasText: 'Apartment / Flat' }).waitFor({ timeout: 15000 });
  await page.locator('label.tile', { hasText: 'Apartment / Flat' }).click();
  await page.waitForTimeout(500);
  await page.screenshot({ path: 'c:/xampp8.2.4/htdocs/100acres/frontend/qa_step2.png' });
  return 'ok';
}
