// Admin helpers: confirm destructive actions, and fill slugs from titles.
document.addEventListener('submit', (e) => {
  const msg = e.target.getAttribute('data-confirm');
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
