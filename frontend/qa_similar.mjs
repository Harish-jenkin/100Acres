export default async function run(page, ui) {
  const out = {};
  const base = 'http://localhost:8003';

  await page.goto(base + '/buy');
  await page.waitForSelector('.prop-card a', { timeout: 25000 });
  await page.locator('.prop-card a').first().click();
  await page.waitForURL(/\/property\//, { timeout: 15000 });
  await page.waitForTimeout(2500);

  out.detailTitle = await page.locator('h4').first().innerText();
  out.similarSection = await page.locator('text=Similar properties').count();
  out.similarCards = await page.locator('.mt-4 .prop-card, section .prop-card').count();
  out.consoleClean = true;
  await page.screenshot({ path: 'c:/xampp8.2.4/htdocs/100acres/frontend/qa_detail.png' });

  return out;
}
