export default async function run(page, ui) {
  const out = {};
  const base = 'http://localhost:5173';

  // 1. Home → Buy via nav
  await page.goto(base + '/buy', { waitUntil: 'networkidle' });
  out.buyCards = await page.locator('.prop-card').count();

  // 2. Open a property detail
  await page.locator('.prop-card a').first().click();
  await page.waitForURL(/\/property\//);
  await page.waitForSelector('.gallery-main', { timeout: 15000 });
  out.detailTitle = await page.locator('h4').first().innerText();

  // 3. Login as admin
  await page.goto(base + '/login');
  await page.locator('input[type=email]').fill('admin@100acres.test');
  await page.locator('input[type=password]').fill('Admin@12345');
  await page.locator('button[type=submit], form button').first().click();
  await page.waitForURL(/dashboard|admin/, { timeout: 15000 });
  out.afterLogin = page.url();

  // 4. Admin panel
  await page.goto(base + '/admin');
  await page.waitForSelector('.stat-value', { timeout: 15000 });
  out.adminStats = await page.locator('.stat-value').first().innerText();
  await page.goto(base + '/admin/moderation');
  await page.waitForTimeout(1500);
  out.queueCards = await page.locator('.card').count();

  // 5. Approve a pending listing if present
  const approveBtn = page.locator('button:has-text("Approve & Publish")');
  if (await approveBtn.count()) {
    await approveBtn.click();
    await page.waitForTimeout(1500);
    out.approved = true;
  }

  // 6. Notifications page
  await page.goto(base + '/notifications');
  await page.waitForTimeout(1200);
  out.notifications = await page.locator('.card').count();

  await page.evaluate(() => { localStorage.removeItem('token'); localStorage.removeItem('user'); });
  return out;
}
