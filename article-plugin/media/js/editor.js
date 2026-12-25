// SPDX-License-Identifier: GPL-2.0-or-later
// Read inert HTML only. Do not fetch destinations or modify article text.
function destinations(html) {
  const template = document.createElement('template');
  template.innerHTML = html;
  const doc = template.content;
  doc.querySelectorAll('script,style,pre,code,textarea').forEach(el => el.remove());
  const urls = new Set();
  const add = (value) => {
    if (!/^https?:\/\//i.test(value) || value.length > 2048 || /\s/.test(value)) return;
    try {
      const url = new URL(value);
      if (!url.username && !url.password && !value.includes('com_bredcshortlinks')) urls.add(value);
    } catch { /* Invalid URL. */ }
  };
  doc.querySelectorAll('a[href]').forEach(a => {
    add(a.getAttribute('href').trim());
    a.remove();
  });
  const walker = document.createTreeWalker(doc, NodeFilter.SHOW_TEXT);
  while (walker.nextNode()) {
    const text = walker.currentNode.data.replace(/\{bredcshortlinks\s+id\s+[^{}]*\}/gi, ' ');
    for (const match of text.matchAll(/https?:\/\/[^\s<>"']+/gi)) {
      add(match[0].replace(/[.,;!?]+$/, '').replace(/\)$/, s => match[0].includes('(') ? s : ''));
    }
  }
  return urls;
}

function scan(container) {
  const form = container.closest('form');
  const result = container.querySelector('[data-found]');
  const hidden = form.querySelector('[name="jform[bredc_detect]"]');
  const area = form.querySelector('textarea[name="jform[articletext]"]');
  import('editor-api').then(({ JoomlaEditor }) => {
    const html = JoomlaEditor.get(area.id)?.getValue() ?? area.value;
    const found = destinations(html);
    container.querySelectorAll('[data-short-url]').forEach(el => found.delete(el.dataset.shortUrl));
    container.querySelectorAll('[data-linked-url]').forEach(el => found.delete(el.dataset.linkedUrl));
    const selected = new Set(JSON.parse(hidden.value || '[]'));
    const update = () => {
      const values = Array.from(result.querySelectorAll('input:checked'), el => el.value);
      hidden.value = values.length ? JSON.stringify(values) : '';
    };
    result.replaceChildren(found.size ? result.dataset.help : result.dataset.empty);
    for (const url of found) {
      const label = document.createElement('label');
      label.className = 'd-block text-break';
      const checkbox = document.createElement('input');
      checkbox.type = 'checkbox';
      checkbox.value = url;
      checkbox.checked = selected.has(url);
      checkbox.addEventListener('change', update);
      label.append(checkbox, ' ' + url);
      result.append(label);
    }
    update();
  }).catch(() => { result.textContent = result.dataset.error; });
}

document.addEventListener('input', event => {
  if (!event.target.matches('[data-bredc-editor] [data-anchor]')) return;
  const field = event.target.closest('li').querySelector('[data-link-id]');
  const text = event.target.value.trim().replace(/[{}<>"]/g, '').replaceAll('&', '&amp;');
  field.value = '{bredcshortlinks id ' + field.dataset.linkId + (text ? ' text="' + text + '"' : '') + '}';
});

document.addEventListener('click', event => {
  const trigger = event.target.closest('[data-scan],button[aria-controls="attrib-bredcshortlinks"]');
  if (!trigger) return;
  const container = trigger.closest('[data-bredc-editor]') || document.getElementById('attrib-bredcshortlinks')?.querySelector('[data-bredc-editor]');
  if (container) scan(container);
});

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
      const value = button.dataset.tagAction === 'INSERT_URL' ? field.dataset.shortUrl : field.value;
      editor.replaceSelection(textarea.closest('joomla-editor-tinymce') ? value.replaceAll('&', '&amp;') : value);
      if (tab && tab.getAttribute('aria-expanded') !== 'true') tab.click();
      editor.focus?.();
    }
    status.textContent = button.dataset.success;
  } catch {
    field.select();
    status.textContent = button.dataset.failure;
  }
});
