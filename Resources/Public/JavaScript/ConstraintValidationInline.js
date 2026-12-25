/**
 * Shows the errors of ConstraintValidation.js below the fields instead of the
 * messages of the browser. It has to be included after that script.
 */
(() => {
  'use strict';

  function isChoice(control) {
    return control.type === 'checkbox' || control.type === 'radio';
  }

  function getId(control) {
    return control.dataset.validationId || control.id;
  }

  /**
   * A checkbox group or a password with its confirmation share one error
   * message.
   */
  function getGroup(control) {
    return [...control.form.elements].filter((other) => other.willValidate && getId(other) === getId(control));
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
   * Shows the first error of the changed controls or removes the error.
   */
  function report(group, changedControls) {
    const invalidControls = group.filter((control) => changedControls.has(control) && !control.validity.valid);
    const containerId = `${getId(group[0])}-errors`;

    let container = document.getElementById(containerId);
    if (!container && invalidControls.length > 0) {
      container = createErrorContainer(containerId, group);
    }
    if (container) {
      container.textContent = invalidControls.length > 0 ? invalidControls[0].validationMessage : '';
    }

    group.forEach((control) => {
      const isInvalid = invalidControls.includes(control);
      if (isInvalid) {
        control.setAttribute('aria-invalid', 'true');
      } else {
        control.removeAttribute('aria-invalid');
      }
      toggleDescription(control, containerId, isInvalid);
    });
  }

  let isMousePressed = false;
  document.addEventListener('mousedown', () => { isMousePressed = true; }, true);
  document.addEventListener('mouseup', () => { isMousePressed = false; }, true);

  /**
   * Leaving a field by pressing a button would move the button away before the
   * mouse is released, and the browser would not notice the click.
   */
  function afterClick(callback) {
    if (isMousePressed) {
      document.addEventListener('mouseup', () => setTimeout(callback), { capture: true, once: true });
    } else {
      callback();
    }
  }

  function initialize(form) {
    const changedControls = new WeakSet();
    let firstInvalidControl = null;

    const reportControl = (control) => {
      const group = getGroup(control);
      (isChoice(control) ? group : [control]).forEach((changed) => changedControls.add(changed));
      report(group, changedControls);
    };

    form.addEventListener('change', ({ target }) => {
      if (target.willValidate) {
        afterClick(() => reportControl(target));
      }
    });

    form.addEventListener('input', ({ target }) => {
      if (target.willValidate && getGroup(target).some((control) => control.hasAttribute('aria-invalid'))) {
        reportControl(target);
      }
    });

    // The browser triggers this event for each invalid field on submit
    form.addEventListener('invalid', (event) => {
      event.preventDefault();
      reportControl(event.target);
      if (firstInvalidControl === null) {
        firstInvalidControl = event.target;
        setTimeout(() => {
          firstInvalidControl.focus();
          firstInvalidControl = null;
        });
      }
    }, true);
  }

  document.querySelectorAll('form[data-validation]').forEach(initialize);
})();
