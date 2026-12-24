[![Latest Stable Version](https://poser.pugx.org/r3h6/form-frontend-validation/v/stable)](https://extensions.typo3.org/extension/form_frontend_validation/)
[![TYPO3 13](https://img.shields.io/badge/TYPO3-13-green.svg?style=flat-square)](https://get.typo3.org/version/13)
[![TYPO3 12](https://img.shields.io/badge/TYPO3-12-green.svg?style=flat-square)](https://get.typo3.org/version/12)
[![Total Downloads](https://poser.pugx.org/r3h6/form-frontend-validation/d/total)](https://packagist.org/packages/r3h6/form-frontend-validation)
[![Monthly Downloads](https://poser.pugx.org/r3h6/form-frontend-validation/d/monthly)](https://packagist.org/packages/r3h6/form-frontend-validation)

# form_frontend_validation

Frontend validation for the TYPO3 form framework.

Adds data attributes to form elements for the [Parsley](https://parsleyjs.org/) JavaScript form validation library.<br>
Currently implemented validators:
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

### Site set (TYPO3 v13)

Add the set `form-frontend-validation/parsley` to the dependencies of your site.
It includes Parsley, jQuery and the default styles. Each asset can be disabled
in the site settings:
- `formFrontendValidation.parsley`
- `formFrontendValidation.jquery`
- `formFrontendValidation.styles`

### Static templates (TYPO3 v12 and v13)

Include in your TypoScript template following static templates:
- Form Validation "Parsley"
- Form Validation "jQuery" _(Optional, Parsley requires jQuery)_
- Form Validation "Parsley JavaScript" _(Optional)_
- Form Validation "Parsley Styles" _(Optional)_

### Templates

New template paths will be added to the form framework on key 110.
If you changed the form field partial template you must add following HTML code to your partial:
```html
<span id="{element.uniqueIdentifier}-errors" class="error form-text"></span>
```

## Upgrade

### From version 2 to 3

- TYPO3 v11 and PHP versions below 8.1 are no longer supported.
- The template paths moved from key 11 to key 110. Register your own form
  templates on a higher key to override them.
- The field partial uses the CSS classes of the TYPO3 core templates:
  `form-label` instead of `control-label` and `form-text` instead of
  `help-block`. Adjust your styles if they rely on the old classes.
- `FormElementFrontendValidatorInterface` has been removed. Implement
  `FrontendValidatorInterface` instead.
- The signature of `FrontendValidatorInterface::__invoke()` changed, the
  validator is now optional:
  `__invoke(FormElementInterface $formElement, ?ValidatorInterface $validator = null): void`
- The classes of this extension are final and can no longer be extended.
