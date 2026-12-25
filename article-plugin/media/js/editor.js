// SPDX-License-Identifier: GPL-2.0-or-later
// Inspect inert markup. Resolve article-relative hrefs against Joomla's public root,
// never the administrator URL. Only replace exact matches after an explicit click.
function inspectArticle(html, root, replace = null, fix = null) {
  const template = document.createElement('template');
  template.innerHTML = html;
  const doc = template.content;
  const ignored = 'script,style,pre,code,textarea,noscript';
  const urls = new Set();
  const tags = new Set();
  const occurrences = new Map();
  const seen = key => occurrences.set(key,(occurrences.get(key) || 0)+1);
  const counts = new Map();
  let changed = 0;
  function visit(value) {
    if (!value || /^#/.test(value) || /[\s{}\\]/.test(value)) return null;
    try {
      const url = new URL(value, root);
      if (!['http:', 'https:'].includes(url.protocol) || url.username || url.password || url.href.length > 2048) return null;
      const destination = /^https?:\/\//i.test(value) ? value : url.href;
      seen(destination);
      urls.add(destination);
      if (replace?.has(destination)) {
        counts.set(destination, (counts.get(destination) || 0) + 1);
        changed++;
        return replace.get(destination);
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
        if (fix && id === fix.dataset.id) {
          changed++;
          counts.set(token, (counts.get(token) || 0) + 1);
          return fix.dataset.linkedUrl;
        }
        seen(id);
        tags.add(id);
        return token;
      }
      const raw = token.replace(/[.,;!?]+$/, '').replace(/\)$/, s => token.includes('(') ? s : '');
      const next = visit(raw);
      return next ? next + token.slice(raw.length) : token;
    });
    if (node.data !== text) node.data = text;
  }
  return { urls, tags, occurrences, counts, changed, html: changed ? template.innerHTML : html };
}

function collect(container, html) {
  const { urls, tags, occurrences } = inspectArticle(html, container.dataset.root);
  const broken = new Set();
  const repairs = [];
  for (const row of container.querySelectorAll('[data-linked-url]')) {
    const { linkedUrl, route, id, state } = row.dataset;
    row.querySelector('[data-uses]').textContent = (occurrences.get(route)||0)+(occurrences.get(id)||0);
    const used = urls.has(route) || tags.has(id);
    if (used && state !== 'active') broken.add('#' + id);
    if (used && state === 'disabled' && row.dataset.blocked === '0') {
      const source = [];
      if (urls.has(route)) source.push(route);
      if (tags.has(id)) source.push('{bredcshortlinks id ' + id + '}');
      repairs.push('#' + id + ' · ' + source.join(' / ') + ' → ' + linkedUrl);
    }
    tags.delete(id);
    urls.delete(route);
    urls.delete(linkedUrl);
  }
  const unlinked = [...tags].map(id => '#' + id);
  const notice = container.querySelector('[data-broken]');
  notice.hidden = !broken.size;
  notice.textContent = broken.size ? container.dataset.missing + ' · ' + [...broken].join(', ') : '';
  if (repairs.length) {
    const details = document.createElement('details');
    const summary = document.createElement('summary');
    summary.textContent = container.dataset.repair;
    details.append(summary);
    for (const repair of repairs) {
      const line = document.createElement('div');
      line.textContent = repair;
      details.append(line);
    }
    notice.append(details);
  }
  const samples = JSON.parse(container.dataset.samples || '[]').map(value => new URL(value, container.dataset.root));
  const marker = 'bredc-route-sample';
  const candidates = [...urls].filter(value => {
    const url = new URL(value);
    if (url.origin === new URL(container.dataset.root).origin
        && url.searchParams.get('option') === 'com_bredcshortlinks'
        && (url.searchParams.get('view') !== 'go' || !url.searchParams.get('code'))) return false;
    const local = samples.some(sample => {
      if (url.origin !== sample.origin) return false;
      if (url.searchParams.get('option') === 'com_bredcshortlinks') {
        return url.searchParams.get('view') === 'go' && url.searchParams.has('code');
      }
      const [prefix, suffix] = sample.pathname.split(marker);
      if (suffix === undefined || !url.pathname.startsWith(prefix)) return false;
      const tail = url.pathname.slice(prefix.length);
      return [suffix, '', '.html'].some(ext => tail.endsWith(ext)
        && /^[a-z0-9][a-z0-9-]{2,47}$/.test(tail.slice(0, tail.length - ext.length)));
    });
    if (local) unlinked.push(value);
    return !local;
  });
  if (unlinked.length) {
    const note = document.createElement('div');
    note.textContent = container.dataset.unlinked + ' ' + unlinked.join(', ');
    notice.append(note);
    notice.hidden = false;
  }
  return candidates;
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
      limit.textContent = values.length > Number(container.querySelector("[data-picker]").dataset.max) ? container.dataset.limit : '';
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

// One preview and one undo point per form, held only for this edit session.
const plans = new WeakMap();
const undos = new WeakMap();

function showContent(area, editor) {
  const panel = area.closest('joomla-tab-element,[role="tabpanel"]');
  const tab = panel && Array.from(document.querySelectorAll('[aria-controls]'))
    .find(el => el.getAttribute('aria-controls') === panel.id && el.getClientRects().length);
  if (tab && tab.getAttribute('aria-expanded') !== 'true') tab.click();
  editor.focus?.();
}

function selection(container, single) {
  const rows = single ? [single] : Array.from(container.querySelectorAll('[data-choose]:checked'), el => el.closest('li'));
  if (single?.querySelector('[data-fix]')) return single.querySelector('[name$="[]"]')?.checked ? [] : rows;
  return rows.filter(row => row.dataset.state === 'active' && !row.querySelector('[name$="[]"]')?.checked);
}

async function reviewAction(container, button) {
  const review = container.querySelector('[data-review]');
  const feedback = container.querySelector('[data-feedback]');
  const undo = container.querySelector('[data-undo]');
  const area = button.form.querySelector('textarea[name="jform[articletext]"]');
  const close = () => {
    plans.delete(container);
    review.hidden = true;
  };
  feedback.textContent = '';
  if (button.hasAttribute('data-cancel')) return close();
  const { JoomlaEditor } = await import('editor-api');
  const editor = JoomlaEditor.get(area.id);
  const current = editor.getValue();
  if (button.hasAttribute('data-undo')) {
    const last = undos.get(container);
    close();
    if (!last || current !== last.after) {
      feedback.textContent = container.querySelector('[data-plan]').dataset.stale;
      return;
    }
    editor.setValue(last.before);
    undo.hidden = true;
    undos.delete(container);
    feedback.textContent = container.querySelector('[data-plan]').dataset.restored;
  } else if (button.hasAttribute('data-apply')) {
    const plan = plans.get(container);
    close();
    if (!plan || current !== plan.before ||
        selection(container, plan.single).map(row => row.dataset.id).join() !== plan.ids) {
      feedback.textContent = container.querySelector('[data-plan]').dataset.stale;
      return;
    }
    editor.setValue(plan.after);
    undos.set(container, { before: current, after: editor.getValue() });
    undo.hidden = false;
  } else {
    close();
    const single = button.closest('li');
    const rows = selection(container, single);
    const replacements = new Map(rows.map(row => [row.dataset.linkedUrl, row.dataset.route]));
    const fix = button.hasAttribute('data-fix') && rows[0];
    if (fix) {
      replacements.clear();
      replacements.set(fix.dataset.route, fix.dataset.linkedUrl);
    }
    const result = inspectArticle(current, container.dataset.root, replacements, fix);
    if (fix) for (const key of result.counts.keys()) replacements.set(key, fix.dataset.linkedUrl);
    if (!result.changed) {
      feedback.textContent = container.dataset.noMatch;
      return;
    }
    const list = review.querySelector('[data-changes]');
    list.replaceChildren();
    for (const [destination, route] of replacements) {
      const item = document.createElement('li');
      item.textContent = destination + ' → ' + route + ' (×' + (result.counts.get(destination) || 0) + ')';
      list.append(item);
    }
    plans.set(container, { single, ids: rows.map(row => row.dataset.id).join(), before: current, after: result.html });
    review.hidden = false;
    review.scrollIntoView({block: 'nearest'});
    review.querySelector('[data-apply]').focus();
    return;
  }
  scan(container);
  showContent(area, editor);
}

document.addEventListener('click', async event => {
  const button = event.target.closest('[data-bredc-editor] button');
  if (!button) return;
  const container = button.closest('[data-bredc-editor]');
  if (button.matches('[data-fix],[data-preview],[data-apply],[data-cancel],[data-undo],[data-tag-action="REPLACE"]')) {
    try {
      await reviewAction(container, button);
    } catch {
      container.querySelector('[data-feedback]').textContent = container.querySelector('[data-found]').dataset.error;
    }
    return;
  }
  if (!button.dataset.tagAction) return;
  const row = button.closest('li');
  const field = row.querySelector('input[readonly]');
  const status = row.querySelector('[role="status"]');
  try {
    if (button.dataset.tagAction === 'COPY') {
      await navigator.clipboard.writeText(field.value);
    } else {
      const area = button.form.querySelector('textarea[name="jform[articletext]"]');
      const { JoomlaEditor } = await import('editor-api');
      const editor = JoomlaEditor.get(area.id);
      const value = button.dataset.tagAction === 'INSERT_URL' ? field.dataset.shortUrl : field.value;
      const label = row.querySelector('[data-anchor]').value.trim();
      if (label && button.dataset.tagAction === 'INSERT_URL') {
        const a = document.createElement('a');
        a.href = value;
        a.textContent = label;
        editor.replaceSelection(a.outerHTML);
      } else editor.replaceSelection(area.closest('joomla-editor-tinymce') ? value.replaceAll('&', '&amp;') : value);
      showContent(area, editor);
    }
    status.textContent = button.dataset.success;
  } catch {
    field.select();
    status.textContent = button.dataset.failure;
  }
});

for (const picker of document.querySelectorAll('[data-picker]')) {
  const form = picker.closest('form');
  const field = form.querySelector('[name="jform[bredc_attach]"]');
  const suggestion = form.querySelector('[name="jform[bredc_suggestion]"]');
  const title = form.querySelector('[name="jform[title]"]');
  if (suggestion && title && !suggestion.value) {
    const suggest = () => { suggestion.value = title.value.slice(0,160); };
    suggest();
    title.addEventListener('input', suggest);
    suggestion.addEventListener('input', () => title.removeEventListener('input',suggest), {once:true});
  }
  const choices = [...picker.querySelectorAll('[data-pick]')];
  picker.querySelector('[data-find]').addEventListener('input', event => {
    for (const input of choices) {
      const match = input.parentElement.textContent.toLowerCase().includes(event.target.value.trim().toLowerCase());
      input.parentElement.classList.toggle('d-block',match);
      input.parentElement.hidden = !match;
    }
  });
  picker.addEventListener('change', () => {
    const ids = choices.filter(input => input.checked).map(input => Number(input.value));
    field.value = ids.length ? JSON.stringify(ids) : '';
  });
}
