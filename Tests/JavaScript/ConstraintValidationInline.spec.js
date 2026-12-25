const { test, expect } = require('@playwright/test');
const form = require('./form');
const { submit, expectSubmitted, checkboxes } = form;

const openForm = (page, fields) => form.openForm(page, fields, ['ConstraintValidation.js', 'ConstraintValidationInline.js']);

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

test('shows errors of hidden fields', async ({ page }) => {
  await openForm(page, `<div>${REQUIRED.replace('<input', '<input style="display: none"')}</div>`);
  await submit(page);
  await expect(page.locator('#a-errors')).toHaveText('Mandatory');
});

test('does not lose the click on the submit button when an error moves it', async ({ page }) => {
  await openForm(page, `<style>.form-validation-error { display: block; height: 100px; }</style>
    <input id="a" name="a" data-validation-id="a" data-validation-integer="Invalid">
    <input id="b" name="b" required>`);
  await page.locator('#a').pressSequentially('1.5');

  const button = await page.getByRole('button', { name: 'Next' }).boundingBox();
  await page.mouse.move(button.x + button.width / 2, button.y + button.height / 2);
  await page.mouse.down();
  await page.waitForTimeout(100);
  await page.mouse.up();

  await expect(page.locator('#a-errors')).toHaveText('Invalid');
  await expect(page.locator('#b-errors')).not.toHaveText('');
  await expect(page.locator('#a')).toBeFocused();
});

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
