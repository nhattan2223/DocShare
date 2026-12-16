(() => {
  const dialog = document.getElementById('message-dialog');
  const title = document.getElementById('message-title');
  const body = document.getElementById('message-body');
  const cancel = dialog.querySelector('[value="cancel"]');
  const ok = dialog.querySelector('[value="ok"]');
  const queue = [];
  let active;

  function openNext() {
    if (active || !queue.length) return;
    active = queue.shift();
    title.textContent = active.confirm ? 'Xác nhận thao tác' : 'Thông báo';
    body.replaceChildren(active.content);
    cancel.hidden = !active.confirm;
    ok.textContent = active.confirm ? 'Xác nhận' : 'Đã hiểu';
    dialog.returnValue = '';
    dialog.showModal();
    (active.confirm ? cancel : ok).focus();
  }

  function enqueue(content, confirm, afterClose) {
    queue.push({ content, confirm, afterClose });
    openNext();
  }

  window.showMessage = content => enqueue(content);

  let displayedMessages = [];
  window.reloadAfterMessages = function reloadAfterMessages() {
    if (dialog.open) {
      dialog.addEventListener('close', reloadAfterMessages, { once: true });
      return;
    }
    history.replaceState({ ...history.state, displayedMessages }, '');
    location.reload();
  };

  dialog.addEventListener('close', () => {
    const finished = active;
    active = null;
    if (dialog.returnValue === 'ok') finished.confirm?.();
    finished.afterClose?.();
    openNext();
  });

  let approvedForm;
  document.addEventListener('submit', event => {
    const form = event.target;
    if (form === approvedForm || !form.hasAttribute('data-confirm')) return;
    event.preventDefault();
    const submitter = event.submitter;
    enqueue(form.dataset.confirm, () => {
      approvedForm = form;
      try {
        form.requestSubmit(submitter);
      } finally {
        approvedForm = null;
      }
    });
  });

  // One submission may report several invalid fields. Start with the first one.
  document.addEventListener('invalid', event => {
    event.preventDefault();
    if (active) return;
    const field = event.target;
    enqueue(field.validationMessage, null, () => field.focus());
  }, true);

  document.addEventListener('click', async event => {
    const button = event.target.closest('[data-copy-link]');
    if (!button) return;
    try {
      await navigator.clipboard.writeText(document.getElementById(button.dataset.copyLink).value);
      showMessage('Đã sao chép đường dẫn.');
    } catch {
      showMessage('Chưa sao chép được. Bạn có thể chọn và sao chép đường dẫn trong ô chia sẻ.');
    }
  });

  document.addEventListener('DOMContentLoaded', () => {
    const previous = history.state?.displayedMessages || [];
    if (previous.length) history.replaceState({ ...history.state, displayedMessages: [] }, '');
    const messages = Array.from(document.querySelectorAll('[data-page-message]')).filter(message => {
      displayedMessages.push(message.textContent);
      return !previous.includes(message.textContent);
    });
    if (!messages.length) return;
    const group = document.createElement('div');
    group.className = 'd-grid gap-2';
    group.append(...messages);
    showMessage(group);
  });
})();
