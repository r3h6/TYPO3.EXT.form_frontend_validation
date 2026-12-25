const path = require('path');
const { expect } = require('@playwright/test');

async function openForm(page, fields, scripts) {
  await page.route('https://example.com/**', (route) => {
    const isSubmitted = route.request().url().includes('submitted');
    return route.fulfill({
      contentType: 'text/html',
      body: isSubmitted ? 'Submitted' : `<!doctype html><html lang="en"><body>
        <form action="/submitted" data-validation="">${fields}
          <button formnovalidate>Previous</button>
          <button>Next</button>
        </form></body></html>`,
    });
  });
  await page.goto('https://example.com/');
  for (const script of scripts) {
    await page.addScriptTag({ path: path.join(__dirname, '../../Resources/Public/JavaScript', script) });
  }
}

const submit = (page) => page.getByRole('button', { name: 'Next' }).click();
const expectSubmitted = (page) => expect(page.locator('body')).toHaveText('Submitted');
const checkboxes = (attributes) => `<div id="a">${[0, 1, 2]
  .map((index) => `<label><input type="checkbox" id="a-${index}" name="a[]" value="${index}" data-validation-id="a" ${attributes}>${index}</label>`)
  .join('')}</div>`;

module.exports = { openForm, submit, expectSubmitted, checkboxes };
