export default async function run(page, ui) {
  const out = {};
  const base = 'http://localhost:8003';

  await page.goto(base + '/login');
  await page.locator('input[type=email]').fill('admin@100acres.test');
  await page.locator('input[type=password]').fill('Admin@12345');
  await page.locator('form button').first().click();
  await page.waitForURL(/admin|dashboard/, { timeout: 20000 });
  out.afterLogin = page.url();

  await page.goto(base + '/admin/users');
  await page.waitForSelector('table', { timeout: 15000 });
  out.userRows = await page.locator('tbody tr').count();

  await page.goto(base + '/admin/masters');
  await page.waitForSelector('table', { timeout: 15000 });
  out.masterRows = await page.locator('tbody tr').count();

  await page.goto(base + '/admin/exports');
  out.exportButtons = await page.locator('button:has-text("Download")').count();

  await page.goto(base + '/profile');
  await page.waitForSelector('input', { timeout: 15000 });
  out.profileLoaded = await page.locator('text=Change password').count();

  await page.goto(base + '/buy');
  await page.waitForSelector('.prop-card', { timeout: 20000 });
  out.buyCards = await page.locator('.prop-card').count();

  await page.screenshot({ path: 'c:/xampp8.2.4/htdocs/100acres/frontend/qa_profile.png' });
  return out;
}
