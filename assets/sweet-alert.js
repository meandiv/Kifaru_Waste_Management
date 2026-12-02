(function () {
  function makeElement(tag, className, text) {
    var element = document.createElement(tag);
    if (className) element.className = className;
    if (text) element.textContent = text;
    return element;
  }

  function confirmAction(options) {
    return new Promise(function (resolve) {
      var dialog = makeElement('dialog', 'sweet-alert-dialog');
      var body = makeElement('div', 'sweet-alert-body');
      var icon = makeElement('span', 'sweet-alert-icon' + (options.tone === 'error' ? ' error' : ' warning'), options.symbol || '!');
      var title = makeElement('h2', 'sweet-alert-title', options.title);
      var message = makeElement('p', 'sweet-alert-message', options.message);
      var actions = makeElement('div', 'sweet-alert-actions');
      var cancel = makeElement('button', 'sweet-alert-cancel', options.cancelLabel);
      var confirm = makeElement('button', 'sweet-alert-confirm', options.confirmLabel);
      var settled = false;

      cancel.type = 'button';
      confirm.type = 'button';
      cancel.addEventListener('click', function () {
        dialog.close('cancel');
      });
      confirm.addEventListener('click', function () {
        dialog.close('confirm');
      });
      dialog.addEventListener('close', function () {
        if (settled) return;
        settled = true;
        resolve(dialog.returnValue === 'confirm');
        dialog.remove();
      }, { once: true });

      actions.append(cancel, confirm);
      body.append(icon, title, message, actions);
      dialog.appendChild(body);
      document.body.appendChild(dialog);
      dialog.showModal();
      confirm.focus();
    });
  }

  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-sweet-alert-confirm')) return;
    if (form.dataset.sweetAlertApproved === 'true') {
      delete form.dataset.sweetAlertApproved;
      return;
    }
    if (form.dataset.sweetAlertPending === 'true') {
      event.preventDefault();
      return;
    }

    event.preventDefault();
    form.dataset.sweetAlertPending = 'true';
    confirmAction({
      title: form.getAttribute('data-sweet-alert-title') || 'Please confirm',
      message: form.getAttribute('data-sweet-alert-confirm'),
      confirmLabel: form.getAttribute('data-sweet-alert-confirm-label') || 'Continue',
      cancelLabel: form.getAttribute('data-sweet-alert-cancel-label') || 'Go back',
      tone: form.getAttribute('data-sweet-alert-tone') || 'warning'
    }).then(function (confirmed) {
      delete form.dataset.sweetAlertPending;
      if (!confirmed) return;
      form.dataset.sweetAlertApproved = 'true';
      if (typeof form.requestSubmit === 'function') {
        form.requestSubmit(event.submitter || undefined);
      } else {
        form.submit();
      }
    });
  });

  document.querySelectorAll('.alert.success').forEach(function (alert) {
    var message = alert.textContent.trim();
    if (!message) return;
    alert.className = 'sweet-alert-toast';
    alert.setAttribute('role', 'status');
    alert.setAttribute('aria-live', 'polite');

    var icon = makeElement('span', 'sweet-alert-toast-icon', '✓');
    var content = makeElement('span', 'sweet-alert-toast-message', message);
    var close = makeElement('button', 'sweet-alert-toast-close', '×');
    close.type = 'button';
    close.setAttribute('aria-label', 'Dismiss notification');
    close.addEventListener('click', function () {
      alert.remove();
    });
    alert.replaceChildren(icon, content, close);
    window.setTimeout(function () {
      if (alert.isConnected) alert.remove();
    }, 7000);
  });
})();
