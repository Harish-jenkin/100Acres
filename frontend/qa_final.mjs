export default async function run(page, ui) {
  const out = {};
  const base = 'http://localhost:8003';

  // 1. Header/footer everywhere?
  await page.goto(base + '/login');
  await page.locator('input[type=email]').fill('admin@100acres.test');
  await page.locator('input[type=password]').fill('Admin@12345');
  await page.locator('form button').first().click();
  await page.waitForURL(/admin/, { timeout: 15000 });

  const checkChrome = async (path) => {
    await page.goto(base + path);
    await page.waitForTimeout(1200);
    return {
      header: await page.locator('nav.navbar').isVisible(),
      footer: await page.locator('footer.site-footer').isVisible(),
    };
  };
  out.chromeAdmin = await checkChrome('/admin');
  out.chromeAdminUsers = await checkChrome('/admin/users');
  out.chromeAdminMasters = await checkChrome('/admin/masters');
  out.chromeDashboard = await checkChrome('/dashboard');

  // 2. Plans page renders with 4 seeded plans
  await page.goto(base + '/plans');
  await page.waitForSelector('.card', { timeout: 15000 });
  out.planCards = await page.locator('.card .fw-bold').count();
  out.mockNotice = await page.locator('text=mock mode').count();

  // 3. Agent analytics (login as agent)
  await page.evaluate(() => { localStorage.removeItem('token'); localStorage.removeItem('user'); });
  await page.goto(base + '/login');
  await page.locator('input[type=email]').fill('agent@100acres.test');
  await page.locator('input[type=password]').fill('Agent@12345');
  await page.locator('form button').first().click();
  await page.waitForURL(/dashboard/, { timeout: 15000 });
  await page.goto(base + '/dashboard?tab=analytics');
  await page.waitForTimeout(1500);
  out.analyticsRows = await page.locator('.border-bottom.py-2').count();

  // 4. District landing page SEO + content
  await page.goto(base + '/in/telangana/warangal-urban');
  await page.waitForSelector('.hero', { timeout: 20000 });
  out.landingTitle = await page.title();
  out.landingHeading = await page.locator('h1').first().innerText();
  out.landingLocalities = await page.locator('.badge-soft').count();
  await page.screenshot({ path: 'c:/xampp8.2.4/htdocs/100acres/frontend/qa_landing.png' });

  return out;
}
