const path = require('path');
const { test, expect } = require('@playwright/test');

const SCRIPT = path.join(__dirname, '../../Resources/Public/JavaScript/ConstraintValidation.js');

async function openForm(page, fields) {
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
  await page.addScriptTag({ path: SCRIPT });
}

const submit = (page) => page.getByRole('button', { name: 'Next' }).click();
const expectSubmitted = (page) => expect(page.locator('body')).toHaveText('Submitted');

const REQUIRED = '<input id="a" name="a" required data-validation-id="a" data-validation-required="Mandatory" aria-describedby="a-desc">';

test('shows the error, links it and focuses the first invalid field', async ({ page }) => {
  await openForm(page, `${REQUIRED}<input id="b" name="b" required data-validation-id="b" data-validation-required="Also mandatory">`);
  await submit(page);

  await expect(page.locator('#a-errors')).toHaveText('Mandatory');
  await expect(page.locator('#b-errors')).toHaveText('Also mandatory');
  await expect(page.locator('#a')).toHaveAttribute('aria-invalid', 'true');
  await expect(page.locator('#a')).toHaveAttribute('aria-describedby', 'a-desc a-errors');
  await expect(page.locator('#a')).toBeFocused();
});

test('removes the error while typing and submits the valid form', async ({ page }) => {
  await openForm(page, REQUIRED);
  await submit(page);
  await page.locator('#a').pressSequentially('x');

  await expect(page.locator('#a-errors')).toHaveText('');
  await expect(page.locator('#a')).not.toHaveAttribute('aria-invalid');
  await expect(page.locator('#a')).toHaveAttribute('aria-describedby', 'a-desc');

  await submit(page);
  await expectSubmitted(page);
});

test('does not validate for the previous button', async ({ page }) => {
  await openForm(page, REQUIRED);
  await page.getByRole('button', { name: 'Previous' }).click();
  await expectSubmitted(page);
});

test('uses an existing error container', async ({ page }) => {
  await openForm(page, `${REQUIRED}<p id="a-errors">Error of the server</p>`);
  await submit(page);
  await expect(page.locator('p#a-errors')).toHaveText('Mandatory');
});

test('falls back to the message of the browser', async ({ page }) => {
  await openForm(page, '<input type="url" id="a" name="a" value="nope">');
  await submit(page);
  await expect(page.locator('#a-errors')).not.toHaveText('');
});

const FIELD_RULES = [
  { rule: 'alphanumeric', valid: ['Zürich1', '١'], invalid: ['a b', 'a-b'] },
  { rule: 'integer', valid: ['0', '-12', '+5', ' 5 '], invalid: ['1.5', '05', 'a'] },
  { rule: 'float', valid: ['1.5', '-1.5e3'], invalid: ['1', '1,5', 'a.b'] },
  { rule: 'number', valid: ['1', '1.5', '.5', '-1e3'], invalid: ['1,5', 'a'] },
  { rule: 'email', valid: ['me@example.com'], invalid: ['me', 'me@'] },
  { rule: 'min', attributes: 'min="5"', valid: ['5', '10'], invalid: ['4.9'] },
  { rule: 'max', attributes: 'max="10"', valid: ['9', '10'], invalid: ['10.1'] },
  { rule: 'length', attributes: 'minlength="3"', valid: ['abc'], invalid: ['ab'] },
];

for (const element of ['input', 'textarea']) {
  for (const { rule, attributes = '', valid, invalid } of FIELD_RULES) {
    test(`validates the rule ${rule} on ${element}`, async ({ page }) => {
      await openForm(page, `<${element} id="a" name="a" data-validation-id="a" data-validation-${rule}="Invalid" ${attributes}></${element}>`);
      const field = page.locator('#a');

      for (const value of ['', ...valid]) {
        await enter(field, value);
        await expect(field, `"${value}" is valid`).not.toHaveAttribute('aria-invalid');
      }
      for (const value of invalid) {
        await enter(field, value);
        await expect(page.locator('#a-errors'), `"${value}" is invalid`).toHaveText('Invalid');
        await enter(field, '');
      }
    });
  }
}

async function enter(field, value) {
  await field.fill('');
  await field.pressSequentially(value);
  await field.blur();
}

test('validates the range of a date', async ({ page }) => {
  await openForm(page, '<input type="date" id="a" name="a" min="2024-11-01" max="2024-11-30" data-validation-id="a" data-validation-min="Too early" data-validation-max="Too late">');
  const field = page.locator('#a');

  await field.fill('2024-10-31');
  await field.blur();
  await expect(page.locator('#a-errors')).toHaveText('Too early');
  await field.fill('2024-12-01');
  await field.blur();
  await expect(page.locator('#a-errors')).toHaveText('Too late');
  await field.fill('2024-11-30');
  await field.blur();
  await expect(page.locator('#a-errors')).toHaveText('');
});

const PATTERNS = [
  { name: 'matches a part of the value', source: 'zzz', value: 'azzzb', isValid: true },
  { name: 'rejects other values', source: '^z+$', value: 'azzz', isValid: false },
  { name: 'supports flags', source: '^z+$', flags: 'i', value: 'ZZ', isValid: true },
  { name: 'supports unicode', source: '^\\p{Lu}+$', flags: 'u', value: 'ä', isValid: false },
  { name: 'leaves unicode values to the server without the flag', source: '^.{5}$', value: 'äää', isValid: true },
  { name: 'leaves unknown syntax to the server', source: '^[[:alpha:]]+$', value: '1', isValid: true },
];

for (const { name, source, flags = '', value, isValid } of PATTERNS) {
  test(`pattern ${name}`, async ({ page }) => {
    await openForm(page, `<input id="a" name="a" value="${value}" data-validation-id="a" data-validation-pattern="${source}" data-validation-pattern-flags="${flags}" data-validation-pattern-message="Invalid">`);
    await submit(page);
    if (isValid) {
      await expectSubmitted(page);
    } else {
      await expect(page.locator('#a-errors')).toHaveText('Invalid');
    }
  });
}

const checkboxes = (attributes) => `<div id="a">${[0, 1, 2]
  .map((index) => `<label><input type="checkbox" id="a-${index}" name="a[]" value="${index}" data-validation-id="a" ${attributes}>${index}</label>`)
  .join('')}</div>`;

test('requires one checkbox of a group', async ({ page }) => {
  await openForm(page, checkboxes('data-validation-required="Mandatory"'));
  await submit(page);
  await expect(page.locator('#a + #a-errors')).toHaveText('Mandatory');

  await page.locator('#a-1').check();
  await expect(page.locator('#a-errors')).toHaveText('');
  await submit(page);
  await expectSubmitted(page);
});

test('counts the checkboxes of a group', async ({ page }) => {
  await openForm(page, checkboxes('data-validation-count="Select 2" data-validation-count-min="2" data-validation-count-max="2"'));
  await page.locator('#a-0').check();
  await expect(page.locator('#a-errors')).toHaveText('Select 2');
  await page.locator('#a-1').check();
  await expect(page.locator('#a-errors')).toHaveText('');
  await page.locator('#a-2').check();
  await expect(page.locator('#a-errors')).toHaveText('Select 2');
});

test('ignores the count of an optional group without selection', async ({ page }) => {
  await openForm(page, checkboxes('data-validation-count="Select 2" data-validation-count-min="2"'));
  await submit(page);
  await expectSubmitted(page);
});

test('counts the selected options', async ({ page }) => {
  await openForm(page, `<select multiple id="a" name="a[]" data-validation-id="a" data-validation-count="Select 2" data-validation-count-min="2">
    <option value="">None</option><option value="1">1</option><option value="2">2</option></select>`);
  await page.locator('#a').selectOption(['', '1']);
  await expect(page.locator('#a-errors')).toHaveText('Select 2');
  await page.locator('#a').selectOption(['1', '2']);
  await expect(page.locator('#a-errors')).toHaveText('');
});

test('requires one radio button', async ({ page }) => {
  await openForm(page, `<div id="a">${[0, 1].map((index) => `<input type="radio" id="a-${index}" name="a" value="${index}" required data-validation-id="a" data-validation-required="Mandatory">`).join('')}</div>`);
  await submit(page);
  await expect(page.locator('#a + #a-errors')).toHaveText('Mandatory');
  await page.locator('#a-1').check();
  await expect(page.locator('#a-errors')).toHaveText('');
});

test('shows the error of a single checkbox after its label', async ({ page }) => {
  await openForm(page, '<div><input type="checkbox" id="a" name="a" value="1" required data-validation-id="a" data-validation-required="Mandatory"><label for="a">Terms</label></div>');
  await submit(page);
  await expect(page.locator('label + #a-errors')).toHaveText('Mandatory');
});

test('compares the password with its confirmation', async ({ page }) => {
  const attributes = 'type="password" data-validation-id="a" data-validation-confirmation="No match"';
  await openForm(page, `<input id="a" name="a[password]" ${attributes}><input id="a-confirmation" name="a[confirmation]" ${attributes}>`);

  await page.locator('#a').fill('secret');
  await page.locator('#a').blur();
  await expect(page.locator('#a')).not.toHaveAttribute('aria-invalid');
  await expect(page.locator('#a-errors')).toHaveCount(0);

  await page.locator('#a-confirmation').fill('other');
  await page.locator('#a-confirmation').blur();
  await expect(page.locator('#a-confirmation + #a-errors')).toHaveText('No match');
  await expect(page.locator('#a-confirmation')).toHaveAttribute('aria-invalid', 'true');

  await page.locator('#a').fill('other');
  await expect(page.locator('#a-errors')).toHaveText('');
});

test('does not require a file that is already uploaded', async ({ page }) => {
  await openForm(page, '<input type="hidden" id="a-file-reference" value="file:1"><input type="file" id="a" name="a" required data-validation-id="a" data-validation-required="Mandatory">');
  await submit(page);
  await expectSubmitted(page);
});
