export default async function run(page, ui) {
  const out = {};
  const base = 'http://localhost:8003';

  await page.goto(base + '/buy');
  await page.waitForSelector('.prop-card a', { timeout: 25000 });
  await page.locator('.prop-card a').first().click();
  await page.waitForURL(/\/property\//, { timeout: 15000 });
  await page.waitForTimeout(2000);

  // Open report form, fill, submit
  await page.locator('button:has-text("Report this listing")').click();
  await page.waitForSelector('select.form-select', { timeout: 5000 });
  await page.locator('select.form-select').selectOption('duplicate');
  await page.locator('textarea[placeholder="Details (optional)"]').fill('This looks like a duplicate of another listing.');
  await page.locator('button:has-text("Submit report")').click();
  await page.waitForTimeout(1500);
  out.reportDialog = await page.locator('text=Our team will review').count();

  await page.screenshot({ path: 'c:/xampp8.2.4/htdocs/100acres/frontend/qa_report.png' });
  return out;
}
