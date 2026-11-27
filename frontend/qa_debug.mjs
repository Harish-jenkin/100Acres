export default async function run(page, ui) {
  const base = 'http://localhost:5173';
  await page.goto(base + '/login');
  await page.locator('input[type=email]').fill('owner@100acres.test');
  await page.locator('input[type=password]').fill('Owner@12345');
  await page.locator('form button').first().click();
  await page.waitForURL(/dashboard/, { timeout: 15000 });

  await page.goto(base + '/post-property');
  await page.waitForSelector('.wizard-step');

  // Step 1
  await page.locator('label.tile', { hasText: 'Sale' }).click();
  await page.waitForTimeout(200);
  const radio1 = await page.locator('input[name=transaction_type]:checked').count();
  await page.locator('button:has-text("Continue")').click();
  await page.waitForTimeout(1500); // wait for saveStep + step change

  // Now on step 2?
  const heading = await page.locator('h5').first().innerText();
  const tileCount = await page.locator('label.tile').count();

  // click category
  await page.locator('label.tile', { hasText: 'Independent House' }).click();
  await page.waitForTimeout(300);
  const checked = await page.locator('input[name=property_category]:checked').count();
  const contDisabled = await page.locator('button:has-text("Continue")').first().isDisabled();

  return { radio1, heading, tileCount, checked, contDisabled };
}
