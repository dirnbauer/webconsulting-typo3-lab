// Desiderio's client for the Powermail Conditions JSON endpoint (page type 3132).
(() => {
  'use strict';

  function connect(form) {
    const uid = form.querySelector('.powermail_form_uid')?.value;
    const url = form.closest('[data-condition-uri]')?.dataset.conditionUri;
    if (!uid || !url) return;

    const suspended = new Map();
    const stepForm = form.classList.contains('powermail_morestep');
    let pending = null;
    let changed = false;
    let submitting = false;
    let stepping = false;

    function visible(element, show) {
      if (!element) return;
      element.classList.toggle('powermail-cond-hidden', !show);
      element.style.display = show ? '' : 'none';
    }

    function toggleControl(control, show) {
      if (show) {
        const original = suspended.get(control);
        if (!original) return;
        control.disabled = false;
        for (const [name, value] of original) control.setAttribute(name, value);
        suspended.delete(control);
      } else if (!control.disabled) {
        const attributes = new Map();
        for (const name of ['required', 'data-powermail-required']) {
          if (control.hasAttribute(name)) {
            attributes.set(name, control.getAttribute(name));
            control.removeAttribute(name);
          }
        }
        control.disabled = true;
        suspended.set(control, attributes);
      }
    }

    function field(marker, show) {
      const wrappers = form.querySelectorAll('.powermail_fieldwrap_' + CSS.escape(marker));
      const name = 'tx_powermail_pi1[field][' + marker + ']';
      for (const wrapper of wrappers) {
        visible(wrapper, show);
        wrapper.querySelectorAll('input, textarea, select, button').forEach(control => toggleControl(control, show));
      }
      if (!wrappers.length) {
        for (const control of form.elements) {
          if ([name, name + '[]', name.slice(0, -1) + '_mirror]'].includes(control.name)) {
            visible(control.closest('.powermail_fieldwrap'), show);
            toggleControl(control, show);
          }
        }
      }
    }

    function render(result) {
      for (const [page, actions] of Object.entries(result.todo?.[uid] ?? {})) {
        for (const [marker, instruction] of Object.entries(actions)) {
          const action = marker === '#action' ? instruction : instruction?.['#action'];
          if (!['hide', 'un_hide'].includes(action)) continue;
          const show = action === 'un_hide';
          if (marker !== '#action') {
            field(marker, show);
            continue;
          }
          const id = CSS.escape(page);
          const section = form.querySelector('.powermail_fieldset_' + id);
          if (stepForm) {
            // Powermail owns the active step, including its display property.
            section?.classList.toggle('powermail-cond-hidden', !show);
            visible(form.querySelector('[data-powermail-fieldset="' + id + '"]'), show);
          } else {
            visible(section, show);
          }
        }
      }
      for (const section of form.querySelectorAll('.powermail_fieldset')) {
        if (getComputedStyle(section).visibility === 'hidden') {
          section.style.visibility = 'visible';
          section.style.opacity = '1';
        }
      }
      form.dispatchEvent(new CustomEvent('powermailcond:processed', { bubbles: true, detail: result }));
    }

    function values() {
      // Only include disabled values that this client hid. Never submit them to Powermail.
      for (const control of suspended.keys()) control.disabled = false;
      try {
        const data = new FormData(form);
        const exclude = form.dataset.powermailCondExcludedFields;
        if (exclude) {
          for (const control of form.querySelectorAll(exclude)) data.delete(control.name);
        }
        return data;
      } finally {
        for (const control of suspended.keys()) control.disabled = true;
      }
    }

    // The endpoint stores its last result in the session. Serialize requests so that
    // an older response cannot overwrite a more recent state on either side.
    async function update() {
      do {
        changed = false;
        try {
          const response = await fetch(url, { method: 'POST', body: values(), signal: AbortSignal.timeout(10000) });
          if (!response.ok) throw new Error('HTTP ' + response.status);
          const result = await response.json();
          if (!changed) render(result);
        } catch (error) {
          console.warn('Powermail conditions unavailable', error);
        }
      } while (changed);
      pending = null;
    }

    function refresh() {
      if (pending) changed = true;
      else pending = update();
    }

    form.addEventListener('change', event => {
      if (event.target.matches('input:not([type=hidden],[type=submit]), textarea, select')
          && event.target.dataset.powermailValidation !== 'disabled') refresh();
    });

    form.addEventListener('click', async event => {
      const button = event.target.closest('[data-powermail-morestep-show]');
      if (!button || !pending) return;
      event.preventDefault();
      event.stopImmediatePropagation();
      if (stepping) return;
      stepping = true;
      await pending;
      stepping = false;
      if (button.isConnected && !button.closest('.powermail-cond-hidden')) button.click();
    }, true);

    if (form.dataset.powermailAjax !== 'true') {
      document.addEventListener('submit', async event => {
        if (event.target !== form) return;
        if (form.contains(document.activeElement)) document.activeElement.blur();
        if (event.defaultPrevented) return;
        event.preventDefault();
        if (submitting) return;
        submitting = true;
        await pending;
        if (form.isConnected && !event.submitter?.disabled && form.reportValidity()
            && !form.classList.contains('powermail_form_error')) {
          form.submit();
        } else {
          submitting = false;
        }
      });
    }

    const initial = document.getElementById('form-' + uid + '-actions');
    if (initial) render(JSON.parse(initial.textContent));
    else refresh();
    const fingerprint = () => JSON.stringify([...values()].filter(([, value]) => typeof value === 'string'));
    const start = fingerprint();
    window.addEventListener('pageshow', event => {
      submitting = false;
      if (event.persisted || start !== fingerprint()) refresh();
    });
  }

  document.querySelectorAll('form.powermail_form').forEach(connect);
})();
