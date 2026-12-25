// SPDX-License-Identifier: GPL-2.0-or-later
// Inspect inert markup. Resolve article-relative hrefs against Joomla's public root,
// never the administrator URL. Only replace exact matches after an explicit click.
function inspectArticle(html, root, replace = null) {
  const template = document.createElement('template');
  template.innerHTML = html;
  const doc = template.content;
  const ignored = 'script,style,pre,code,textarea,noscript';
  const urls = new Set();
  const tags = new Set();
  let changed = 0;
  function visit(value) {
    if (!value || /^#/.test(value) || /[\s{}\\]/.test(value)) return null;
    try {
      const url = new URL(value, root);
      if (!['http:', 'https:'].includes(url.protocol) || url.username || url.password || url.href.length > 2048) return null;
      const destination = /^https?:\/\//i.test(value) ? value : url.href;
      urls.add(destination);
      if (replace && destination === replace.linkedUrl) {
        changed++;
        return replace.route;
      }
    } catch { /* Leave invalid destinations unchanged. */ }
    return null;
  }
  for (const a of doc.querySelectorAll('a[href]')) {
    if (a.closest(ignored)) continue;
    const next = visit(a.getAttribute('href').trim());
    if (next) a.setAttribute('href', next);
  }
  const walker = document.createTreeWalker(doc, NodeFilter.SHOW_TEXT);
  while (walker.nextNode()) {
    const node = walker.currentNode;
    if (node.parentElement?.closest(ignored + ',a')) continue;
    const text = node.data.replace(/\{bredcshortlinks\s+id\s+(\d+)[^{}]*\}|https?:\/\/[^\s<>"'{}]+/gi, (token, id) => {
      if (id) {
        tags.add(id);
        return token;
      }
      const raw = token.replace(/[.,;!?]+$/, '').replace(/\)$/, s => token.includes('(') ? s : '');
      const next = visit(raw);
      return next ? next + token.slice(raw.length) : token;
    });
    if (node.data !== text) node.data = text;
  }
  return { urls, tags, changed, html: changed ? template.innerHTML : html };
}

function collect(container, html) {
  const { urls, tags } = inspectArticle(html, container.dataset.root);
  const broken = new Set();
  for (const row of container.querySelectorAll('[data-linked-url]')) {
    const { linkedUrl, route, id, state } = row.dataset;
    const used = urls.has(route) || tags.has(id);
    if (used && state !== 'active') broken.add('#' + id);
    tags.delete(id);
    urls.delete(route);
    urls.delete(linkedUrl);
  }
  for (const id of tags) broken.add('#' + id);
  const notice = container.querySelector('[data-broken]');
  notice.hidden = !broken.size;
  notice.textContent = broken.size ? container.dataset.missing + ' · ' + [...broken].join(', ') : '';
  return [...urls].filter(url => !/com_bredcshortlinks/i.test(url));
}

function scan(container, initial = false) {
  const form = container.closest('form');
  const result = container.querySelector('[data-found]');
  const hidden = form.querySelector('[name="jform[bredc_detect]"]');
  const area = form.querySelector('textarea[name="jform[articletext]"]');
  import('editor-api').then(({ JoomlaEditor }) => {
    const html = initial ? area.value : (JoomlaEditor.get(area.id)?.getValue() ?? area.value);
    const found = collect(container, html);
    const selected = new Set(JSON.parse(hidden.value || '[]'));
    const limit = document.createElement('div');
    limit.className = 'text-danger';
    limit.setAttribute('role', 'status');
    const update = () => {
      const values = Array.from(result.querySelectorAll('input:checked'), el => el.value);
      limit.textContent = values.length > 20 ? container.dataset.limit : '';
      hidden.value = values.length ? JSON.stringify(values) : '';
    };
    result.replaceChildren(found.length ? result.dataset.help : result.dataset.empty);
    if (found.length) {
      const controls = document.createElement('div');
      controls.className = 'd-flex flex-wrap gap-2 my-2';
      for (const [text, checked] of [[container.dataset.all, true], [container.dataset.none, false]]) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-sm btn-secondary';
        button.textContent = text;
        button.addEventListener('click', () => {
          result.querySelectorAll('input').forEach(box => { box.checked = checked; });
          update();
        });
        controls.append(button);
      }
      result.append(controls, limit);
    }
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

// Joomla can restore the selected tab without dispatching a button click.
function scanRestoredForms() {
  document.querySelectorAll('[data-bredc-editor]').forEach(container => {
    if (container.getClientRects().length) scan(container, true);
  });
}
if (document.readyState === 'complete') scanRestoredForms();
else window.addEventListener('load', scanRestoredForms, { once: true });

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
      if (button.dataset.tagAction === 'REPLACE') {
        const container = row.closest('[data-bredc-editor]');
        const result = inspectArticle(editor.getValue(), container.dataset.root, row.dataset);
        if (!result.changed) {
          status.textContent = container.dataset.noMatch;
          return;
        }
        editor.setValue(result.html);
        scan(container);
      } else {
        const value = button.dataset.tagAction === 'INSERT_URL' ? field.dataset.shortUrl : field.value;
        editor.replaceSelection(textarea.closest('joomla-editor-tinymce') ? value.replaceAll('&', '&amp;') : value);
      }
      if (tab && tab.getAttribute('aria-expanded') !== 'true') tab.click();
      editor.focus?.();
    }
    status.textContent = button.dataset.success;
  } catch {
    field.select();
    status.textContent = button.dataset.failure;
  }
});
