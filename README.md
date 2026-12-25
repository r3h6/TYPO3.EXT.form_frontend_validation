[![Latest Stable Version](https://poser.pugx.org/r3h6/form-frontend-validation/v/stable)](https://extensions.typo3.org/extension/form_frontend_validation/)
[![TYPO3 14](https://img.shields.io/badge/TYPO3-14-green.svg?style=flat-square)](https://get.typo3.org/version/14)
[![TYPO3 13](https://img.shields.io/badge/TYPO3-13-green.svg?style=flat-square)](https://get.typo3.org/version/13)
[![Total Downloads](https://poser.pugx.org/r3h6/form-frontend-validation/d/total)](https://packagist.org/packages/r3h6/form-frontend-validation)
[![Monthly Downloads](https://poser.pugx.org/r3h6/form-frontend-validation/d/monthly)](https://packagist.org/packages/r3h6/form-frontend-validation)

# form_frontend_validation

Frontend validation for the TYPO3 form framework.

Validates the fields of a form in the browser with one of these variants:
- [Parsley](https://parsleyjs.org/), a JavaScript form validation library that requires jQuery
- [Constraint Validation API](https://developer.mozilla.org/en-US/docs/Learn_web_development/Extensions/Forms/Form_validation#the_constraint_validation_api) of the browser with a small script of this extension, without external libraries

Both variants show the error messages of the form framework. Currently
implemented validators:
- AdvancedPassword
- AlphanumericValidator
- CountValidator
- DateRangeValidator
- EmailAddressValidator
- FloatValidator
- IntegerValidator
- NotEmptyValidator
- NumberRangeValidator
- NumberValidator
- RegularExpressionValidator
- StringLengthValidator


## Installation

```
$ composer req r3h6/form-frontend-validation
```

## Integration

Choose one variant per site, only one of them can be active.

### Constraint Validation API

Add one of these sets to the dependencies of your site:
- `form-frontend-validation/constraint-validation` shows the native messages of
  the browser when the form is submitted.
- `form-frontend-validation/constraint-validation-inline` shows the errors below
  the fields. It includes the first set.

Each asset can be disabled in the site settings:
- `formFrontendValidation.constraintValidation.script`
- `formFrontendValidation.constraintValidationInline.script`
- `formFrontendValidation.constraintValidationInline.styles`

Without site sets, include following static templates in this order:
- Form Validation "Constraint Validation API"
- Form Validation "Constraint Validation API JavaScript"
- Form Validation "Constraint Validation API Inline Errors JavaScript" _(Optional)_
- Form Validation "Constraint Validation API Inline Errors Styles" _(Optional)_

The colors of the inline errors can be adjusted in the site settings or with the
constant editor:
- `formFrontendValidation.constraintValidationInline.colors.text`
- `formFrontendValidation.constraintValidationInline.colors.border`

Browsers do not submit a form if an invalid field is hidden with CSS, but can not
show the native message for it. Use inline errors if your styles hide fields, for
example for custom checkboxes.

#### Adjust inline errors

No template changes are required. Errors are shown in the element with the id
`{element.uniqueIdentifier}-errors`. Add it to your partial to choose its place
and markup, otherwise the script creates an element with the class
`form-validation-error`. Invalid fields get the attribute `aria-invalid="true"`.

To show errors in your own way, use the first set and handle the event `invalid`,
which browsers trigger for each invalid field on submit:
```js
document.querySelector('form[data-validation]').addEventListener('invalid', (event) => {
  event.preventDefault(); // Hides the native message
  console.log(event.target, event.target.validationMessage);
}, true);
```

#### Limits

The server validates every value again. The browser leaves these cases to it:
- Regular expressions with syntax or modifiers that JavaScript does not support
- Regular expressions without the modifier `u` for values with characters
  outside of ASCII
- The length of texts that the user did not edit
- File sizes and MIME types

### Parsley

Regular expressions with the modifiers `u` or `s` or with syntax that JavaScript
does not support are only validated on the server.

#### Site set

Add the set `form-frontend-validation/parsley` to the dependencies of your site.
It includes Parsley, jQuery and the default styles. Each asset can be disabled
in the site settings:
- `formFrontendValidation.parsley`
- `formFrontendValidation.jquery`
- `formFrontendValidation.styles`

#### Static templates

Include in your TypoScript template following static templates:
- Form Validation "Parsley"
- Form Validation "jQuery" _(Optional, Parsley requires jQuery)_
- Form Validation "Parsley JavaScript" _(Optional)_
- Form Validation "Parsley Styles" _(Optional)_

#### Colors

The colors of the default styles can be adjusted in the site settings or with
the constant editor:
- `formFrontendValidation.colors.text`
- `formFrontendValidation.colors.background`
- `formFrontendValidation.colors.border`

#### Templates

New template paths will be added to the form framework on key 110.
If you changed the form field partial template you must add following HTML code to your partial:
```html
<span id="{element.uniqueIdentifier}-errors" class="error form-text"></span>
```

In TYPO3 v14 the partial is named `Field.fluid.html`. The form framework
renders an element with the same id for server-side errors, so add the
container only when there are none:
```html
<f:if condition="!{validationResults.flattenedErrors}">
    <span id="{element.uniqueIdentifier}-errors" class="error form-text"></span>
</f:if>
```

## Upgrade

### From version 2 to 3

- TYPO3 v11, v12 and PHP versions below 8.2 are no longer supported.
- The template paths moved from key 11 to key 110. Register your own form
  templates on a higher key to override them.
- The field partial uses the CSS classes of the TYPO3 core templates:
  `form-label` instead of `control-label` and `form-text` instead of
  `help-block`. Adjust your styles if they rely on the old classes.
- In TYPO3 v14 the field partial is based on the new core template. Adjust your
  styles and custom partials to its markup, for example `fieldset` and `legend`
  around checkbox groups.
- The default styles use constants for their colors. If you import the file
  `Parsley/Styles/setup.typoscript` instead of including the static template,
  import `constants.typoscript` of the same directory in your constants.
- `FormElementFrontendValidatorInterface` has been removed. Implement
  `FrontendValidatorInterface` instead.
- The signature of `FrontendValidatorInterface::__invoke()` changed, it
  receives the form runtime and the validator is now optional:
  `__invoke(FormRuntime $formRuntime, FormElementInterface $formElement, ?ValidatorInterface $validator = null): void`
- The classes of this extension are final and can no longer be extended.

## Development

The package `Build/SitePackage` provides a site with one form that uses every
supported validator. Set it up with [DDEV](https://ddev.com/):

```bash
ddev start
ddev composer install
ddev restart # Creates the TYPO3 configuration of DDEV
ddev setup
```

- Form: https://form-frontend-validation.ddev.site/
- Backend: https://form-frontend-validation.ddev.site/typo3/ with the user
  `admin` and the password `Password.1`

The site uses the Constraint Validation API. To test Parsley, replace the
dependency `form-frontend-validation/constraint-validation` in
`config/sites/main/config.yaml` with `form-frontend-validation/parsley` and run
`ddev typo3 cache:flush`. The setup creates this file, Git ignores it.

To start over, run `ddev delete --omit-snapshot`, remove the directory `config`
and repeat the steps above.
