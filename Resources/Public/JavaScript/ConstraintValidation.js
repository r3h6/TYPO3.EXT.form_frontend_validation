/**
 * Validates forms with the Constraint Validation API of the browser.
 *
 * Native attributes like "required" are evaluated by the browser. The
 * "data-validation-*" attributes contain the error messages of TYPO3 and the
 * rules that HTML does not provide.
 *
 * The browser shows the errors on submit. To show them in another way, listen
 * to the event "invalid" of the fields and prevent its default action.
 */
(() => {
  'use strict';

  const MESSAGES_BY_VALIDITY_STATE = {
    valueMissing: 'validationRequired',
    typeMismatch: 'validationEmail',
    badInput: 'validationNumber',
    rangeUnderflow: 'validationMin',
    rangeOverflow: 'validationMax',
    tooShort: 'validationLength',
    tooLong: 'validationLength',
  };

  /**
   * Rules for a single value. They follow the validators of TYPO3 and are only
   * applied to values that are not empty.
   */
  const VALUE_RULES = {
    validationAlphanumeric: (value) => /^[\p{L}\p{Nd}]*$/u.test(value),
    validationInteger: (value) => /^[+-]?(0|[1-9]\d*)$/.test(value.trim()),
    validationFloat: (value) => value.includes('.') && /^[0-9.e+-]+$/.test(value),
    validationNumber: (value) => /^[+-]?(\d+\.?\d*|\.\d+)(e[+-]?\d+)?$/i.test(value.trim()),
    validationMin: (value, control) => isDate(control) || Number(value) >= Number(control.getAttribute('min')),
    validationMax: (value, control) => isDate(control) || Number(value) <= Number(control.getAttribute('max')),
    validationEmail: isEmail,
  };

  function isDate(control) {
    return control.type === 'date';
  }

  function isChoice(control) {
    return control.type === 'checkbox' || control.type === 'radio';
  }

  function isEmail(value) {
    const input = document.createElement('input');
    input.type = 'email';
    input.value = value;
    return input.checkValidity();
  }

  function matchesPattern(control) {
    const { validationPattern: source, validationPatternFlags: flags = '' } = control.dataset;
    // Without the modifier "u" PHP compares bytes instead of characters
    if (!flags.includes('u') && /[^\x00-\x7f]/.test(control.value)) {
      return true;
    }
    let expression;
    try {
      expression = new RegExp(source, flags.includes('u') ? flags : flags + 'u');
    } catch (error) {
      console.warn(`The pattern of "${control.name}" is only validated on the server.`, error);
      return true;
    }
    return expression.test(control.value);
  }

  function getId(control) {
    return control.dataset.validationId || control.id;
  }

  /**
   * A checkbox group or a password with its confirmation share one id.
   */
  function getGroup(control) {
    return [...control.form.elements].filter((other) => other.willValidate && getId(other) === getId(control));
  }

  function hasUploadedFile(control) {
    return control.type === 'file' && document.querySelector(`[id^="${CSS.escape(control.id)}-file-reference"]`) !== null;
  }

  function countSelected(control) {
    if (control.type === 'file') {
      return control.files.length;
    }
    if (control.type === 'select-multiple') {
      return [...control.selectedOptions].filter((option) => option.value !== '').length;
    }
    return getGroup(control).filter((other) => other.checked).length;
  }

  function getChoiceError(control) {
    const { validationRequired, validationCount, validationCountMin = 0, validationCountMax = Infinity } = control.dataset;
    const count = countSelected(control);
    if (count === 0) {
      return control.type === 'checkbox' && validationRequired ? validationRequired : '';
    }
    const isValid = !validationCount || (count >= Number(validationCountMin) && count <= Number(validationCountMax));
    return isValid ? '' : validationCount;
  }

  function getConfirmationError(control) {
    const password = document.getElementById(getId(control));
    const isConfirmation = control !== password;
    return isConfirmation && control.value !== password.value ? control.dataset.validationConfirmation : '';
  }

  function getValueError(control) {
    if (control.value === '') {
      return '';
    }
    const failedRule = Object.keys(VALUE_RULES)
      .find((rule) => rule in control.dataset && !VALUE_RULES[rule](control.value, control));
    if (failedRule) {
      return control.dataset[failedRule];
    }
    return 'validationPattern' in control.dataset && !matchesPattern(control) ? control.dataset.validationPatternMessage : '';
  }

  function getCustomError(control) {
    if (isChoice(control) || control.type === 'file' || control.type === 'select-multiple') {
      return getChoiceError(control);
    }
    return getValueError(control) || ('validationConfirmation' in control.dataset ? getConfirmationError(control) : '');
  }

  function getNativeError(control) {
    const state = Object.keys(MESSAGES_BY_VALIDITY_STATE).find((name) => control.validity[name]);
    return control.dataset[MESSAGES_BY_VALIDITY_STATE[state]] || control.validationMessage;
  }

  /**
   * Sets the error message, which the browser uses to block the submission.
   */
  function validate(control) {
    control.setCustomValidity('');
    if (hasUploadedFile(control)) {
      control.required = false;
      return;
    }
    control.setCustomValidity(control.validity.valid ? getCustomError(control) : getNativeError(control));
  }

  function initialize(form) {
    const validateForm = () => [...form.elements].filter((control) => control.willValidate).forEach(validate);
    const validateChange = ({ target }) => {
      if (target.willValidate) {
        getGroup(target).forEach(validate);
      }
    };

    validateForm();
    form.addEventListener('input', validateChange);
    form.addEventListener('change', validateChange);
    // Browsers can restore values without an event. They validate the form
    // after the click on the submit button, which the enter key triggers too.
    form.addEventListener('click', validateForm);
  }

  document.querySelectorAll('form[data-validation]').forEach(initialize);
})();
