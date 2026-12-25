// SPDX-License-Identifier: GPL-2.0-or-later
document.addEventListener('click', async (event) => {
  const button = event.target.closest('[data-bredc-editor] button[data-tag-action]');
  if (!button) return;
  const row = button.closest('li');
  const field = row.querySelector('input[readonly]');
  const status = row.querySelector('[role="status"]');
  try {
    if (button.dataset.tagAction === 'COPY') {
      await navigator.clipboard.writeText(field.value);
    } else {
      const textarea = button.form.querySelector('textarea[name="jform[articletext]"]');
      const id = textarea?.id || 'jform_articletext';
      const { JoomlaEditor } = await import('editor-api');
      const editor = JoomlaEditor.get(id);
      if (!editor) throw new Error('Editor unavailable');
      const panel = textarea?.closest('joomla-tab-element,[role="tabpanel"]');
      const tab = panel && Array.from(document.querySelectorAll('[aria-controls]'))
        .find((el) => el.getAttribute('aria-controls') === panel.id && el.getClientRects().length);
      editor.replaceSelection(field.value);
      if (tab && tab.getAttribute('aria-expanded') !== 'true') tab.click();
      editor.focus?.();
    }
    status.textContent = button.dataset.success;
  } catch {
    field.select();
    status.textContent = button.dataset.failure;
  }
});
