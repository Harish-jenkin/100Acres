export default async function run(page, ui) {
  const out = {};
  const base = 'http://localhost:8003';

  // Home: India-wide hero + cascading state/district
  await page.goto(base + '/');
  await page.waitForSelector('select', { timeout: 25000 });
  await page.waitForTimeout(3000);
  out.heroTitle = await page.locator('h1').first().innerText();
  out.stateOptions = await page.locator('select').first().locator('option').count();
  await page.screenshot({ path: 'c:/xampp8.2.4/htdocs/100acres/frontend/qa_india_home.png' });

  // Cascading: pick Telangana → see its districts
  await page.locator('select').first().selectOption({ label: 'Telangana' });
  await page.waitForTimeout(1000);
  out.districtOptions = await page.locator('select').nth(1).locator('option').count();
  await page.screenshot({ path: 'c:/xampp8.2.4/htdocs/100acres/frontend/qa_india_cascade.png' });

  // Search buy
  await page.goto(base + '/buy');
  await page.waitForSelector('.prop-card', { timeout: 25000 });
  out.buyCards = await page.locator('.prop-card').count();

  // Wizard: state → district → locality cascade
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
  await page.locator('button:has-text("Continue")').click();
  await page.waitForTimeout(1500);

  // Now on location step
  const sel = page.locator('select');
  await sel.first().selectOption({ label: 'Karnataka' });
  await page.waitForTimeout(1000);
  out.karnatakaDistricts = await sel.nth(1).locator('option').count();
  await sel.nth(1).selectOption({ label: 'Bengaluru (Bangalore) Urban' });
  await page.waitForTimeout(1000);
  out.localityOptions = await sel.nth(2).locator('option').count();
  await page.screenshot({ path: 'c:/xampp8.2.4/htdocs/100acres/frontend/qa_india_wizard.png' });

  return out;
}
