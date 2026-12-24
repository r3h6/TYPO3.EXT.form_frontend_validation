/**
 * Validates forms with the Constraint Validation API of the browser.
 *
 * Native attributes like "required" are evaluated by the browser. The
 * "data-validation-*" attributes contain the error messages of TYPO3 and the
 * rules that HTML does not provide.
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
   * A checkbox group or a password with its confirmation share one id and one
   * error message.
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
   * Returns the error message or an empty string for valid controls.
   */
  function validate(control) {
    control.setCustomValidity('');
    if (hasUploadedFile(control)) {
      return '';
    }
    if (!control.validity.valid) {
      return getNativeError(control);
    }
    control.setCustomValidity(getCustomError(control));
    return control.validationMessage;
  }

  function createErrorContainer(id, group) {
    const container = document.createElement('span');
    container.id = id;
    container.className = 'form-validation-error';
    container.setAttribute('role', 'alert');

    const lastControl = group[group.length - 1];
    const groupElement = document.getElementById(getId(lastControl));
    if (groupElement && !group.includes(groupElement)) {
      groupElement.after(container);
    } else if (isChoice(lastControl)) {
      (lastControl.closest('label') || lastControl).parentElement.append(container);
    } else {
      lastControl.after(container);
    }
    return container;
  }

  function toggleDescription(control, id, isInvalid) {
    const ids = new Set((control.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean));
    if (isInvalid) {
      ids.add(id);
    } else {
      ids.delete(id);
    }
    if (ids.size > 0) {
      control.setAttribute('aria-describedby', [...ids].join(' '));
    } else {
      control.removeAttribute('aria-describedby');
    }
  }

  /**
   * Validates the controls, shows the first error and returns the first
   * invalid control.
   */
  function report(group, controls) {
    const errors = new Map(controls.map((control) => [control, validate(control)]));
    const invalidControl = controls.find((control) => errors.get(control) !== '');
    const containerId = `${getId(group[0])}-errors`;

    let container = document.getElementById(containerId);
    if (!container && invalidControl) {
      container = createErrorContainer(containerId, group);
    }
    if (container) {
      container.textContent = invalidControl ? errors.get(invalidControl) : '';
    }

    group.forEach((control) => {
      const isInvalid = Boolean(errors.get(control));
      if (isInvalid) {
        control.setAttribute('aria-invalid', 'true');
      } else {
        control.removeAttribute('aria-invalid');
      }
      toggleDescription(control, containerId, isInvalid);
    });
    return invalidControl;
  }

  function initialize(form) {
    const changedControls = new WeakSet();

    const reportChange = (control) => {
      changedControls.add(control);
      const group = getGroup(control);
      report(group, group.filter((other) => isChoice(other) || changedControls.has(other)));
    };

    form.noValidate = true;

    form.addEventListener('change', ({ target }) => {
      if (target.willValidate) {
        reportChange(target);
      }
    });

    form.addEventListener('input', ({ target }) => {
      if (target.willValidate && getGroup(target).some((control) => control.hasAttribute('aria-invalid'))) {
        reportChange(target);
      }
    });

    form.addEventListener('submit', (event) => {
      if (event.submitter && event.submitter.formNoValidate) {
        return;
      }
      const controls = [...form.elements].filter((control) => control.willValidate && control.type !== 'submit');
      const groups = new Map(controls.map((control) => [getId(control), getGroup(control)]));
      const invalidControls = [...groups.values()].map((group) => {
        group.forEach((control) => changedControls.add(control));
        return report(group, group);
      }).filter(Boolean);

      if (invalidControls.length > 0) {
        event.preventDefault();
        event.stopImmediatePropagation();
        invalidControls[0].focus();
      }
    });
  }

  document.querySelectorAll('form[data-validation]').forEach(initialize);
})();
