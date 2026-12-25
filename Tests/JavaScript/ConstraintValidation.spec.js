const { test, expect } = require('@playwright/test');
const form = require('./form');
const { submit, expectSubmitted, checkboxes } = form;

const openForm = (page, fields) => form.openForm(page, fields, ['ConstraintValidation.js']);
const expectMessage = (control, message) => expect(control).toHaveJSProperty('validationMessage', message);

const REQUIRED = '<input id="a" name="a" required data-validation-id="a" data-validation-required="Mandatory">';

test('sets the message of TYPO3 and leaves the page to the browser', async ({ page }) => {
  await openForm(page, REQUIRED);
  const html = await page.locator('form').innerHTML();
  await submit(page);

  await expectMessage(page.locator('#a'), 'Mandatory');
  await expect(page.locator('#a')).toBeFocused();
  expect(await page.locator('form').innerHTML()).toBe(html);
  await expect(page.locator('form')).toHaveJSProperty('noValidate', false);

  await page.locator('#a').pressSequentially('x');
  await submit(page);
  await expectSubmitted(page);
});

test('submits values that were set without an event', async ({ page }) => {
  await openForm(page, REQUIRED);
  await page.locator('#a').evaluate((control) => { control.value = 'restored'; });
  await submit(page);
  await expectSubmitted(page);
});

test('submits with the enter key', async ({ page }) => {
  await openForm(page, REQUIRED);
  // The enter key triggers the first button
  await page.getByRole('button', { name: 'Previous' }).evaluate((button) => button.remove());
  await page.locator('#a').press('Enter');
  await expect(page).toHaveURL('https://example.com/');
  await page.locator('#a').pressSequentially('x');
  await page.locator('#a').press('Enter');
  await expect(page).toHaveURL(/submitted/);
});

test('does not validate for the previous button', async ({ page }) => {
  await openForm(page, REQUIRED);
  await page.getByRole('button', { name: 'Previous' }).click();
  await expectSubmitted(page);
});

test('falls back to the message of the browser', async ({ page }) => {
  await openForm(page, '<input type="url" id="a" name="a" value="nope">');
  await expect(page.locator('#a')).not.toHaveJSProperty('validationMessage', '');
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
        await expect(field, `"${value}" is valid`).toHaveJSProperty('validationMessage', '');
      }
      for (const value of invalid) {
        await enter(field, value);
        await expect(field, `"${value}" is invalid`).toHaveJSProperty('validationMessage', 'Invalid');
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
  await expectMessage(page.locator('#a'), 'Too early');
  await field.fill('2024-12-01');
  await field.blur();
  await expectMessage(page.locator('#a'), 'Too late');
  await field.fill('2024-11-30');
  await field.blur();
  await expectMessage(page.locator('#a'), '');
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
      await expectMessage(page.locator('#a'), 'Invalid');
    }
  });
}

test('requires one checkbox of a group', async ({ page }) => {
  await openForm(page, checkboxes('data-validation-required="Mandatory"'));
  await submit(page);
  await expectMessage(page.locator('#a-0'), 'Mandatory');
  await expect(page.locator('#a-0')).toBeFocused();

  await page.locator('#a-1').check();
  await submit(page);
  await expectSubmitted(page);
});

test('counts the checkboxes of a group', async ({ page }) => {
  await openForm(page, checkboxes('data-validation-count="Select 2" data-validation-count-min="2" data-validation-count-max="2"'));
  await page.locator('#a-0').check();
  await expectMessage(page.locator('#a-0'), 'Select 2');
  await page.locator('#a-1').check();
  await expectMessage(page.locator('#a-0'), '');
  await page.locator('#a-2').check();
  await expectMessage(page.locator('#a-0'), 'Select 2');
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
  await expectMessage(page.locator('#a'), 'Select 2');
  await page.locator('#a').selectOption(['1', '2']);
  await expectMessage(page.locator('#a'), '');
});

test('compares the password with its confirmation', async ({ page }) => {
  const attributes = 'type="password" data-validation-id="a" data-validation-confirmation="No match"';
  await openForm(page, `<input id="a" name="a[password]" ${attributes}><input id="a-confirmation" name="a[confirmation]" ${attributes}>`);

  await page.locator('#a').fill('secret');
  await expectMessage(page.locator('#a'), '');
  await expectMessage(page.locator('#a-confirmation'), 'No match');
  await page.locator('#a-confirmation').fill('secret');
  await expectMessage(page.locator('#a-confirmation'), '');
});

test('does not require a file that is already uploaded', async ({ page }) => {
  await openForm(page, '<input type="hidden" id="a-file-reference" value="file:1"><input type="file" id="a" name="a" required data-validation-id="a" data-validation-required="Mandatory">');
  await submit(page);
  await expectSubmitted(page);
});
