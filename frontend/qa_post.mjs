export default async function run(page, ui) {
  const out = {};
  const base = 'http://localhost:8003';

  // Login as owner
  await page.goto(base + '/login');
  await page.locator('input[type=email]').fill('owner@100acres.test');
  await page.locator('input[type=password]').fill('Owner@12345');
  await page.locator('form button').first().click();
  await page.waitForURL(/dashboard/, { timeout: 15000 });

  // Wizard
  await page.goto(base + '/post-property');
  await page.waitForSelector('.wizard-progress', { timeout: 15000 });
  await page.waitForTimeout(800);

  // HEADER + FOOTER present?
  out.headerVisible = await page.locator('nav.navbar').isVisible();
  out.headerLinks = await page.locator('nav.navbar a').count();
  out.footerVisible = await page.locator('footer.site-footer').isVisible();
  out.sections = await page.locator('.wizard-progress .wizard-step').count();

  await page.screenshot({ path: 'c:/xampp8.2.4/htdocs/100acres/frontend/qa_post_step1.png' });

  // Section 1: Basics
  await page.locator('label.choice-tile', { hasText: 'Sale' }).click();
  await page.locator('label.choice-tile-sm', { hasText: 'Apartment / Flat' }).click();
  await page.locator('button:has-text("Continue")').click();
  await page.waitForTimeout(2500);
  out.step2Heading = await page.locator('h5').first().innerText();

  // Section 2: Location
  const sel = page.locator('select');
  await sel.nth(0).selectOption({ label: 'Telangana' });
  await page.waitForTimeout(900);
  await sel.nth(1).selectOption({ label: 'Warangal (Urban)' });
  await page.waitForTimeout(900);
  await sel.nth(2).selectOption({ index: 1 });
  await page.locator('button:has-text("Continue")').click();
  await page.waitForTimeout(2500);
  out.step3Heading = await page.locator('h5').first().innerText();
  await page.screenshot({ path: 'c:/xampp8.2.4/htdocs/100acres/frontend/qa_post_step3.png' });

  // Section 3: price + specs
  await page.locator('input[type=number]').first().fill('5200000');
  await page.locator('select').first().selectOption({ index: 2 }); // 2 BHK
  await page.locator('button:has-text("Continue")').click();
  await page.waitForTimeout(2500);

  // Section 4: photos + amenities
  const fs = await import('node:fs');
  const png = 'c:/xampp8.2.4/htdocs/100acres/frontend/qa_home.png';
  if (fs.existsSync(png)) {
    await page.locator('#mediaInput').setInputFiles([png, png]);
    await page.waitForTimeout(2500);
  }
  out.photoThumbs = await page.locator('img[style*="object-fit"]').count();
  const chips = page.locator('label.chip');
  await chips.nth(0).click();
  await chips.nth(1).click();
  await page.locator('button:has-text("Continue")').click();
  await page.waitForTimeout(2500);
  out.step5Heading = await page.locator('h5').first().innerText();

  // Section 5: description + contact → submit
  await page.locator('textarea').fill('Bright 2 BHK flat in a gated community with lift, covered parking, 24x7 water and power backup. Near school and market, clear title, vastu compliant.');
  await page.locator('input').nth(0).fill('Ravi Kumar');
  await page.locator('input').nth(1).fill('9888888888');
  await page.screenshot({ path: 'c:/xampp8.2.4/htdocs/100acres/frontend/qa_post_step5.png' });
  await page.locator('button:has-text("Submit for Approval")').click();
  await page.waitForURL(/dashboard\/properties/, { timeout: 25000 });
  out.submitted = true;

  return out;
}
