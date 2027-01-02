/**
 * Shows a new temporary password once (plan section 9, gap 1).
 * The page also needs the view master/temporary-password.php.
 */
(function (global) {
  'use strict';

  const element = document.getElementById('password-modal');
  const modal = new bootstrap.Modal(element);
  const input = document.getElementById('temporary-password');
  const copyButton = document.getElementById('password-copy');

  element.addEventListener('shown.bs.modal', () => input.select());
  element.addEventListener('hidden.bs.modal', () => {
    input.value = '';
  });
  copyButton.addEventListener('click', async () => {
    input.select();
    try {
      await navigator.clipboard.writeText(input.value);
      copyButton.textContent = 'Đã sao chép';
    } catch (error) {
      // Without HTTPS the browser may refuse; the text is selected, so Ctrl+C works.
      copyButton.textContent = 'Nhấn Ctrl+C';
    }
  });

  global.TemporaryPassword = {
    /** @param {{full_name: string, email: string}} user */
    show(user, password) {
      element.querySelector('[data-user-name]').textContent = user.full_name + ' (' + user.email + ')';
      input.value = password;
      copyButton.textContent = 'Sao chép';
      modal.show();
    },
  };
})(window);
