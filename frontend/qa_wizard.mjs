export default async function run(page, ui) {
  const out = {};
  const base = 'http://localhost:5173';

  // Login as owner
  await page.goto(base + '/login');
  await page.locator('input[type=email]').fill('owner@100acres.test');
  await page.locator('input[type=password]').fill('Owner@12345');
  await page.locator('form button').first().click();
  await page.waitForURL(/dashboard/, { timeout: 15000 });

  // Wizard
  await page.goto(base + '/post-property');
  await page.waitForSelector('.wizard-step', { timeout: 15000 });
  out.step1Loaded = true;

  // Step 1: choose Sell
  await page.locator('label.tile', { hasText: 'Sale' }).click();
  out.sellSelected = await page.locator('label.tile.border-primary').count();
  await page.locator('button:has-text("Continue")').click();
  await page.waitForTimeout(1200);

  // Step 2: category — wait for category tiles to render, then click
  const catTile = page.locator('label.tile', { hasText: 'Apartment / Flat' });
  await catTile.waitFor({ timeout: 15000 });
  out.categoryTileVisible = await catTile.count();
  await catTile.click();
  await page.waitForTimeout(300);
  out.categorySelected = await page.locator('input[name=property_category]:checked').count();
  await page.locator('button:has-text("Continue")').first().click();
  await page.waitForTimeout(1200);

  // Step 3: location
  await page.locator('select').first().selectOption({ label: 'Warangal' });
  await page.waitForTimeout(800);
  await page.locator('select').nth(1).selectOption({ index: 1 });
  await page.locator('button:has-text("Continue")').click();
  await page.waitForTimeout(1200);

  // Step 4: specs
  await page.locator('button:has-text("Continue")').click();
  await page.waitForTimeout(1200);

  // Step 5: pricing
  await page.locator('input[type=number]').first().fill('4500000');
  await page.locator('button:has-text("Continue")').click();
  await page.waitForTimeout(1200);

  // Step 6: media (upload generated image via input)
  const fs = await import('node:fs');
  const png = 'c:/xampp8.2.4/htdocs/100acres/frontend/qa_home.png';
  if (fs.existsSync(png)) {
    await page.locator('input[type=file]').setInputFiles(png);
    await page.waitForTimeout(1500);
  }
  out.mediaThumbs = await page.locator('img[style*="object-fit"]').count();
  await page.locator('button:has-text("Continue")').click();
  await page.waitForTimeout(1200);

  // Step 7: amenities — pick two
  const boxes = page.locator('input[type=checkbox]');
  await boxes.nth(0).check();
  await boxes.nth(1).check();
  await page.locator('button:has-text("Continue")').click();
  await page.waitForTimeout(1200);

  // Step 8: description
  await page.locator('textarea').fill('Spacious 2 BHK flat near railway station with lift, covered parking, 24x7 water and power backup. Clear title, vastu compliant.');
  await page.locator('button:has-text("Continue")').click();
  await page.waitForTimeout(1200);

  // Step 9: contact
  await page.locator('input').nth(0).fill('Ravi Kumar');
  await page.locator('input').nth(1).fill('9888888888');
  await page.locator('button:has-text("Continue")').click();
  await page.waitForTimeout(1200);

  // Step 10: preview — wait for it to render before asserting
  const preview = page.locator('text=Preview & submit');
  await preview.waitFor({ timeout: 15000 });
  out.previewVisible = await preview.count();
  await page.locator('button:has-text("Submit for Approval")').click();
  await page.waitForURL(/dashboard\/properties/, { timeout: 20000 });
  out.submitted = true;

  // Dashboard properties shows the new pending listing
  await page.waitForTimeout(1500);
  out.pendingBadge = await page.locator('span.badge:has-text("pending")').count();

  // Console errors?
  return out;
}
