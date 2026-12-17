// Admin helpers: confirm destructive actions, and fill slugs from titles.
document.addEventListener('submit', (e) => {
  const msg = (e.submitter && e.submitter.getAttribute('data-confirm-click')) || e.target.getAttribute('data-confirm');
  if (msg && !window.confirm(msg)) e.preventDefault();
});

document.querySelectorAll('[data-slug-from]').forEach((slug) => {
  const source = document.getElementById(slug.getAttribute('data-slug-from'));
  if (!source) return;
  let touched = slug.value !== '';
  slug.addEventListener('input', () => { touched = true; });
  source.addEventListener('input', () => {
    if (touched) return;
    slug.value = source.value.toLowerCase().normalize('NFKD').replace(/[^\w\s-]/g, '').trim().replace(/[\s_-]+/g, '-').slice(0, 190);
  });
});

// Live chat menu badge: unread visitor messages, refreshed every 20 s while the tab is visible.
const chatBadge = document.querySelector('[data-chat-badge]');
if (chatBadge) {
  const refreshBadge = () => {
    if (document.hidden) return;
    fetch(chatBadge.getAttribute('data-chat-badge'), { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then((r) => (r.ok ? r.json() : null))
      .then((d) => {
        if (!d) return;
        chatBadge.textContent = d.chats;
        chatBadge.classList.toggle('d-none', !d.chats);
      })
      .catch(() => {});
  };
  setInterval(refreshBadge, 20000);
}

// Open conversation: send replies without reloading and poll for new visitor messages every 4 s.
const chatPanel = document.querySelector('[data-admin-chat]');
if (chatPanel) {
  const base = chatPanel.getAttribute('data-admin-chat');
  const log = chatPanel.querySelector('[data-chat-log]');
  const form = chatPanel.querySelector('[data-chat-reply]');
  const errBox = chatPanel.querySelector('[data-chat-error]');
  const visitor = document.querySelector('h1').firstChild.textContent.trim();
  let lastId = parseInt(chatPanel.getAttribute('data-last-id'), 10) || 0;
  const headers = { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' };

  const add = (m) => {
    if (m.id <= lastId) return;
    lastId = m.id;
    const row = document.createElement('div');
    row.className = 'chat-msg chat-msg-' + (m.sender === 'admin' ? 'out' : 'in');
    const bubble = document.createElement('div');
    bubble.className = 'chat-bubble';
    bubble.textContent = m.body; // text only, never HTML
    const meta = document.createElement('div');
    meta.className = 'chat-meta';
    meta.textContent = (m.sender === 'admin' ? m.name : visitor) + ' · ' + m.time;
    row.append(bubble, meta);
    log.append(row);
    log.scrollTop = log.scrollHeight;
  };
  // CSRF tokens rotate after each POST: update every form on the page with the new one.
  const csrfName = form.querySelector('input[type=hidden]').name;
  const setCsrf = (hash) => { if (hash) document.querySelectorAll('input[name="' + csrfName + '"]').forEach((i) => { i.value = hash; }); };
  log.scrollTop = log.scrollHeight;

  const poll = () => {
    if (document.hidden) return;
    fetch(base + '/messages?after=' + lastId, { headers, credentials: 'same-origin' })
      .then((r) => (r.ok ? r.json() : null))
      .then((d) => { if (d && d.ok) d.messages.forEach(add); })
      .catch(() => {});
  };
  setInterval(poll, 4000);

  const textarea = form.querySelector('textarea');
  textarea.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit(); }
  });
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    if (!textarea.value.trim()) return;
    const btn = form.querySelector('button');
    btn.disabled = true;
    errBox.classList.add('d-none');
    fetch(form.action, { method: 'POST', body: new FormData(form), headers, credentials: 'same-origin' })
      .then((r) => r.json().catch(() => ({ ok: false })))
      .then((d) => {
        btn.disabled = false;
        setCsrf(d.csrf);
        if (!d.ok) { errBox.textContent = d.error || 'The reply was not sent. Refresh the page and try again.'; errBox.classList.remove('d-none'); return; }
        add(d.message);
        textarea.value = '';
        textarea.focus();
      })
      .catch(() => { btn.disabled = false; errBox.textContent = 'Could not reach the server. Check the connection and try again.'; errBox.classList.remove('d-none'); });
  });
}

// Page builder, theme and menu editors: add, move, duplicate and remove rows; colour and image fields.
(() => {
  let seq = 0;
  const uid = (p) => p + Date.now().toString(36) + (seq++).toString(36);
  const fromTemplate = (tpl, token, id) => {
    const box = document.createElement('div');
    box.innerHTML = tpl.innerHTML.split(token).join(id);
    return box.firstElementChild;
  };

  document.addEventListener('click', (e) => {
    const t = e.target.closest('button');
    if (!t) return;

    if (t.matches('[data-add-section]')) {
      const type = document.querySelector('[data-new-type]').value;
      const el = fromTemplate(document.getElementById('tpl-' + type), '__S__', uid('n'));
      document.querySelector('[data-sections]').append(el);
      el.scrollIntoView({ behavior: 'smooth', block: 'start' });
      return;
    }
    if (t.matches('[data-add-item]')) {
      const box = t.closest('.items-box');
      const tpl = [...box.children].find((c) => c.matches('template[data-item-tpl]'));
      box.querySelector(':scope > [data-items]').append(fromTemplate(tpl, '__I__', uid('i')));
      return;
    }
    const row = t.closest('[data-row]');
    if (!row) return;
    if (t.matches('[data-move]')) {
      e.preventDefault(); // buttons sit in <summary>: do not toggle the section
      const sib = t.dataset.move === 'up' ? row.previousElementSibling : row.nextElementSibling;
      if (sib && sib.matches('[data-row]')) (t.dataset.move === 'up' ? sib.before(row) : sib.after(row));
      t.focus();
    } else if (t.matches('[data-remove]')) {
      e.preventDefault();
      const what = row.classList.contains('sec-card') ? 'this section' : 'this item';
      if (window.confirm('Remove ' + what + '? It is deleted when you save the page.')) row.remove();
    } else if (t.matches('[data-duplicate]')) {
      e.preventDefault();
      const old = (row.querySelector('input[name$="[type]"]').name.match(/^sections\[([^\]]+)\]/) || [])[1];
      const copy = row.cloneNode(true);
      const fresh = uid('d');
      copy.querySelectorAll('[name]').forEach((f) => { f.name = f.name.replace('sections[' + old + ']', 'sections[' + fresh + ']'); });
      copy.querySelectorAll('template').forEach((tp) => { tp.innerHTML = tp.innerHTML.split('sections[' + old + ']').join('sections[' + fresh + ']'); });
      // cloneNode does not copy typed values of selects
      row.querySelectorAll('select').forEach((s, i) => { copy.querySelectorAll('select')[i].value = s.value; });
      row.after(copy);
    } else if (t.matches('[data-color-clear]')) {
      t.parentElement.querySelector('[data-color-text]').value = '';
    }
  });

  document.addEventListener('change', (e) => {
    const t = e.target;
    if (t.matches('[data-visible]')) t.closest('.sec-card').classList.toggle('is-hidden', !t.checked);
    if (t.matches('[data-color-pick]')) t.parentElement.querySelector('[data-color-text]').value = t.value;
    if (t.matches('[data-color-text]') && /^#[0-9a-f]{6}$/i.test(t.value)) t.parentElement.querySelector('[data-color-pick]').value = t.value;
    if (t.matches('[data-image-select]')) {
      const img = t.closest('.image-field').querySelector('[data-image-preview]');
      img.src = t.value ? t.dataset.base + t.value : '';
      img.classList.toggle('d-none', !t.value);
    }
    if (t.matches('[data-image-upload]') && t.files.length) {
      const field = t.closest('.image-field');
      const msg = field.querySelector('[data-upload-msg]');
      const form = t.closest('form');
      const csrf = form.querySelector('input[type=hidden][name^="csrf"]');
      const body = new FormData();
      body.append('images[]', t.files[0]);
      body.append(csrf.name, csrf.value);
      msg.textContent = 'Uploading…';
      fetch(t.dataset.imageUpload, { method: 'POST', body, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' } })
        .then((r) => r.json())
        .then((d) => {
          if (d.csrf) document.querySelectorAll('input[name="' + csrf.name + '"]').forEach((i) => { i.value = d.csrf; });
          if (!d.path) { msg.textContent = d.error || 'Upload failed.'; return; }
          msg.textContent = '';
          // Offer the new image in every picker on the page, and select it here.
          document.querySelectorAll('[data-image-select]').forEach((s) => s.add(new Option(d.label, d.path), 1));
          document.querySelectorAll('template').forEach((tp) => tp.content.querySelectorAll('[data-image-select]').forEach((s) => s.add(new Option(d.label, d.path), 1)));
          const sel = field.querySelector('[data-image-select]');
          sel.value = d.path;
          sel.dispatchEvent(new Event('change', { bubbles: true }));
        })
        .catch(() => { msg.textContent = 'Upload failed.'; })
        .finally(() => { t.value = ''; });
    }
  });

  // Keep the section header in step with its title field.
  document.addEventListener('input', (e) => {
    if (e.target.matches('.sec-card input[name$="][title]"]') && e.target.closest('.sec-body-admin > .row')) {
      e.target.closest('.sec-card').querySelector('.sec-title').textContent = e.target.value;
    }
  });

  // Warn before leaving with unsaved builder changes.
  const form = document.querySelector('[data-builder]');
  if (form) {
    let dirty = false;
    form.addEventListener('input', () => { dirty = true; });
    form.addEventListener('click', (e) => { if (e.target.closest('[data-move],[data-remove],[data-add-section],[data-add-item],[data-duplicate]')) dirty = true; });
    form.addEventListener('submit', () => { dirty = false; });
    window.addEventListener('beforeunload', (e) => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  }
})();

// Page editor: one pill per section at the top; clicking opens and scrolls to that section.
(() => {
  const nav = document.querySelector('[data-sec-pills]');
  const list = document.querySelector('[data-sections]');
  if (!nav || !list) return;
  const label = (card) => {
    const t = card.querySelector('.sec-title');
    return (t && t.textContent.trim()) || card.querySelector('.sec-type').textContent.trim();
  };
  const build = () => {
    nav.replaceChildren(...[...list.querySelectorAll(':scope > .sec-card')].map((card) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.textContent = label(card);
      b.classList.toggle('is-hidden', card.classList.contains('is-hidden'));
      b.addEventListener('click', () => {
        const d = card.querySelector('.sec-details');
        if (d) d.open = true;
        card.scrollIntoView({ behavior: 'smooth', block: 'start' });
        card.classList.add('flash');
        setTimeout(() => card.classList.remove('flash'), 1200);
      });
      return b;
    }));
  };
  build();
  new MutationObserver(build).observe(list, { childList: true, subtree: true, attributes: true, attributeFilter: ['class'] });
  list.addEventListener('input', (e) => { if (e.target.name && /^sections\[[^\]]+\]\[title\]$/.test(e.target.name)) { const c = e.target.closest('.sec-card'); const t = c && c.querySelector('.sec-title'); if (t) { t.textContent = e.target.value; build(); } } });
})();
