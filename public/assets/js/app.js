/* Hindustan Waste Food Recycling: site behaviour (no dependencies besides Bootstrap's bundle). */
(function () {
  'use strict';
  document.documentElement.classList.remove('no-js');

  // Header shadow once the page scrolls
  var header = document.querySelector('.site-header');
  if (header) {
    var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 8); };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!reduceMotion) document.documentElement.classList.add('js-motion');

  // Stagger: [data-reveal] items inside a [data-reveal-group] start one after another.
  document.querySelectorAll('[data-reveal-group]').forEach(function (group) {
    group.querySelectorAll('[data-reveal]').forEach(function (el, i) { el.style.setProperty('--reveal-delay', (Math.min(i, 8) * 0.09) + 's'); });
  });

  // Count-up for the optional home page figures. The server renders the final value; this only animates to it.
  var countUp = function (el) {
    var target = parseFloat(el.getAttribute('data-count')), suffix = el.getAttribute('data-suffix') || '';
    var decimals = (el.getAttribute('data-count').split('.')[1] || '').length, start = null, dur = 1800;
    if (reduceMotion || !isFinite(target)) return;
    var step = function (t) {
      if (start === null) start = t;
      var p = Math.min((t - start) / dur, 1), eased = 1 - Math.pow(1 - p, 3);
      el.textContent = (target * eased).toLocaleString('en-IN', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }) + suffix;
      if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  };

  // Gentle parallax on [data-parallax] (hero image), desktop only, one rAF per frame.
  var parallax = document.querySelectorAll('[data-parallax]');
  if (parallax.length && !reduceMotion && window.matchMedia('(min-width: 992px)').matches) {
    var ticking = false;
    var applyParallax = function () {
      ticking = false;
      parallax.forEach(function (el) { el.style.transform = 'translate3d(0,' + (window.scrollY * parseFloat(el.getAttribute('data-parallax'))).toFixed(1) + 'px,0)'; });
    };
    window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(applyParallax); } }, { passive: true });
  }

  // Image slider: Bootstrap handles arrows, dots and swipe; the timer lives here so that Pause really stops it.
  document.querySelectorAll('[data-slider]').forEach(function (el) {
    if (!window.bootstrap) return;
    var car = bootstrap.Carousel.getOrCreateInstance(el, { interval: false, ride: false, pause: false, touch: true });
    var secs = parseInt(el.getAttribute('data-slider'), 10), btn = el.querySelector('[data-slider-pause]');
    if (!secs || !btn || reduceMotion) return;
    var paused = false, held = false, timer;
    var arm = function () {
      clearTimeout(timer);
      timer = setTimeout(function () { if (!paused && !held && !document.hidden) car.next(); else arm(); }, secs * 1000);
    };
    el.addEventListener('slid.bs.carousel', arm);
    el.addEventListener('mouseenter', function () { held = true; });
    el.addEventListener('mouseleave', function () { held = false; });
    el.addEventListener('focusin', function (e) { held = e.target.matches(':focus-visible'); });
    el.addEventListener('focusout', function () { held = false; });
    btn.classList.remove('d-none');
    btn.addEventListener('click', function () {
      paused = !paused;
      btn.setAttribute('aria-label', paused ? 'Play slides' : 'Pause slides');
      btn.querySelector('[data-on]').classList.toggle('d-none', paused);
      btn.querySelector('[data-off]').classList.toggle('d-none', !paused);
    });
    arm();
  });

  // Gallery: category buttons and photo preview
  document.querySelectorAll('[data-gallery]').forEach(function (g) {
    var links = Array.prototype.slice.call(g.querySelectorAll('[data-lightbox]')), current = 0;
    var cell = function (a) { return a.closest('[data-category]'); };
    g.querySelectorAll('[data-filter]').forEach(function (b, i, all) {
      b.addEventListener('click', function () {
        all.forEach(function (o) { o.classList.toggle('active', o === b); o.setAttribute('aria-pressed', o === b); });
        var f = b.getAttribute('data-filter');
        links.forEach(function (a) { cell(a).classList.toggle('d-none', f !== '' && cell(a).getAttribute('data-category') !== f); });
      });
    });
    var modalEl = g.querySelector('.gallery-modal');
    if (!modalEl || !window.bootstrap) return;
    var modal = new bootstrap.Modal(modalEl), img = modalEl.querySelector('[data-lightbox-img]'), cap = modalEl.querySelector('[data-lightbox-caption]');
    var shown = function () { return links.filter(function (a) { return !cell(a).classList.contains('d-none'); }); };
    var show = function (i) {
      var list = shown(), a = list[(i + list.length) % list.length];
      current = list.indexOf(a);
      img.src = a.href; img.alt = a.querySelector('img') ? a.querySelector('img').alt : '';
      cap.textContent = a.getAttribute('data-caption');
    };
    links.forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); show(shown().indexOf(a)); modal.show(); }); });
    modalEl.querySelectorAll('[data-step]').forEach(function (b) { b.addEventListener('click', function () { show(current + parseInt(b.getAttribute('data-step'), 10)); }); });
    modalEl.addEventListener('keydown', function (e) { if (e.key === 'ArrowLeft') show(current - 1); if (e.key === 'ArrowRight') show(current + 1); });
  });

  // Animated scenes play only while visible, to keep scrolling smooth and save battery.
  var scenes = document.querySelectorAll('[data-scene]');
  if (scenes.length && !reduceMotion && 'IntersectionObserver' in window) {
    var so = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { en.target.classList.toggle('is-playing', en.isIntersecting); });
    }, { threshold: 0.15 });
    scenes.forEach(function (el) { so.observe(el); });
  }

  // Reveal-on-scroll (CSS disables it for prefers-reduced-motion)
  var items = document.querySelectorAll('[data-reveal], .steps-line');
  if ('IntersectionObserver' in window && items.length) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          entry.target.querySelectorAll('[data-count]').forEach(countUp);
          io.unobserve(entry.target);
        }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.1 });
    items.forEach(function (el) { io.observe(el); });
  } else {
    items.forEach(function (el) { el.classList.add('is-visible'); });
  }

  var meta = function (n) { var m = document.querySelector('meta[name="' + n + '"]'); return m ? m.getAttribute('content') : ''; };
  // GTM reads dataLayer events itself; with GA4 only (no GTM) the same events are sent through gtag().
  var push = function (o) {
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push(o);
    if (window.hwfrAnalytics === 'ga4' && typeof window.gtag === 'function') {
      var params = {};
      Object.keys(o).forEach(function (k) { if (k !== 'event') params[k] = o[k]; });
      window.gtag('event', o.event, params);
    }
  };

  // Contact-link clicks → dataLayer (whatsapp_click / phone_click / email_click) and a server-side count.
  document.addEventListener('click', function (ev) {
    var link = ev.target.closest('[data-track]');
    if (!link) return;
    var type = link.getAttribute('data-track');
    push({ event: type + '_click', link_location: link.getAttribute('data-track-location') || '' });
    if (navigator.sendBeacon) {
      var fd = new FormData();
      fd.append('type', type);
      fd.append('page', location.pathname);
      navigator.sendBeacon(meta('site-url').replace(/\/?$/, '/') + 'track/click', fd);
    }
  });

  // First-touch UTM values for this visit, so they survive navigating to the form page.
  var utm = (function () {
    var out = {}, sp = new URLSearchParams(location.search);
    ['utm_source', 'utm_medium', 'utm_campaign'].forEach(function (k) { var v = sp.get(k); if (v) out[k] = v.slice(0, 100); });
    try {
      if (Object.keys(out).length) sessionStorage.setItem('hwfr_utm', JSON.stringify(out));
      else out = JSON.parse(sessionStorage.getItem('hwfr_utm') || '{}') || {};
    } catch (e) { /* storage unavailable */ }
    return out;
  })();

  // Enquiry forms: the same checks as the server (LeadService), then a fetch POST. The server validates again.
  var MOBILE = /^[6-9]\d{9}$/, EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  var MIN = { name: 2, contact_person: 2, company_name: 2, location: 2, address: 10, message: 10 };
  var tracked = {};
  var mobileDigits = function (v) {
    var d = v.replace(/\D+/g, '');
    if (d.length === 12 && d.indexOf('91') === 0) d = d.slice(2);
    else if (d.length === 11 && d.charAt(0) === '0') d = d.slice(1);
    return d;
  };

  document.querySelectorAll('[data-enquiry]').forEach(function (root) {
    var type = root.getAttribute('data-enquiry');
    var form = root.querySelector('[data-enquiry-form]');
    var okBox = root.querySelector('[data-enquiry-success]');
    var errBox = root.querySelector('[data-enquiry-error]');
    var btn = root.querySelector('[data-enquiry-submit]');
    if (!form) return;
    Object.keys(utm).forEach(function (k) { if (form.elements[k]) form.elements[k].value = utm[k]; });

    var fields = Array.prototype.filter.call(form.elements, function (el) {
      return el.name && el.type !== 'hidden' && el.name !== 'website' && el.type !== 'submit';
    });
    var setError = function (el, msg) {
      var fb = document.getElementById(el.id + '-error');
      el.classList.toggle('is-invalid', !!msg);
      if (msg) el.setAttribute('aria-invalid', 'true'); else el.removeAttribute('aria-invalid');
      if (fb) fb.textContent = msg || '';
    };
    var check = function (el) {
      var v = el.value.trim();
      if (!v) return el.required ? (el.tagName === 'SELECT' ? 'Please choose an option.' : 'This field is required.') : '';
      if (el.type === 'tel' && !MOBILE.test(mobileDigits(v))) return 'Please enter a valid 10-digit Indian mobile number.';
      if (el.type === 'email' && !EMAIL.test(v)) return 'Please enter a valid email address.';
      if (MIN[el.name] && el.required && v.length < MIN[el.name]) return 'Please enter at least ' + MIN[el.name] + ' characters.';
      return '';
    };
    var showFormError = function (msg) { errBox.textContent = msg || ''; errBox.classList.toggle('d-none', !msg); };
    var busy = function (on) {
      btn.disabled = on;
      btn.querySelector('[data-idle]').classList.toggle('d-none', on);
      btn.querySelector('[data-busy]').classList.toggle('d-none', !on);
    };
    var refreshCsrf = function (hash) {
      if (!hash) return;
      document.querySelectorAll('input[name="' + meta('csrf-name') + '"]').forEach(function (i) { i.value = hash; });
      var m = document.querySelector('meta[name="csrf-hash"]');
      if (m) m.setAttribute('content', hash);
    };

    fields.forEach(function (el) {
      el.addEventListener(el.tagName === 'SELECT' ? 'change' : 'input', function () { if (el.classList.contains('is-invalid')) setError(el, check(el)); });
      el.addEventListener('blur', function () { if (el.value.trim()) setError(el, check(el)); });
    });

    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var first = null;
      fields.forEach(function (el) { var m = check(el); setError(el, m); if (m && !first) first = el; });
      if (first) { showFormError('Please check the highlighted fields.'); first.focus(); return; }
      showFormError('');
      busy(true);

      var headers = { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' };
      headers[meta('csrf-header')] = meta('csrf-hash');
      fetch(form.action, { method: 'POST', body: new FormData(form), headers: headers, credentials: 'same-origin' })
        .then(function (res) { return res.json().catch(function () { return { ok: false }; }); })
        .then(function (data) {
          busy(false);
          refreshCsrf(data.csrf);
          if (!data.ok) {
            var fe = data.fieldErrors || {};
            fields.forEach(function (el) { if (fe[el.name]) setError(el, fe[el.name]); });
            showFormError(data.error || 'Your enquiry could not be sent. Please try again, or call or WhatsApp us.');
            var bad = fields.filter(function (el) { return fe[el.name]; })[0];
            if (bad) bad.focus();
            return;
          }
          root.querySelector('[data-enquiry-success-text]').textContent = data.message;
          form.classList.add('d-none');
          okBox.classList.remove('d-none');
          okBox.focus();
          // Conversion events fire only for a newly saved lead, once per reference.
          if (!data.duplicate && !tracked[data.reference]) {
            tracked[data.reference] = true;
            push({ event: 'form_submit', form_type: type });
            push({ event: 'generate_lead', form_type: type, lead_reference: data.reference });
            push({ event: type + '_enquiry', lead_reference: data.reference });
          }
          form.reset();
        })
        .catch(function () {
          busy(false);
          showFormError('We could not reach the server. Please check your connection and try again, or call or WhatsApp us.');
        });
    });

    var again = root.querySelector('[data-enquiry-again]');
    if (again) again.addEventListener('click', function () {
      okBox.classList.add('d-none');
      form.classList.remove('d-none');
      fields.forEach(function (el) { setError(el, ''); });
      fields[0].focus();
    });
  });
  // Live chat widget. The conversation token stays in this browser (localStorage); replies arrive by polling:
  // every 4 s while the chat is open, every 30 s otherwise (for the unread badge), paused in background tabs.
  (function () {
    var root = document.querySelector('[data-chat]');
    if (!root) return;
    var box = root.querySelector('.chat-box'), log = root.querySelector('[data-chat-log]');
    var startForm = root.querySelector('[data-chat-start]'), sendForm = root.querySelector('[data-chat-send]');
    var errBox = root.querySelector('[data-chat-error]'), badge = root.querySelector('[data-chat-unread]');
    var launcher = root.querySelector('.chat-launcher');
    var base = meta('site-url').replace(/\/?$/, '/') + 'chat/';
    var KEY = 'hwfr_chat', state = {}, timer = null, busy = false;
    try { state = JSON.parse(localStorage.getItem(KEY) || '{}') || {}; } catch (e) { state = {}; }
    var save = function () { try { localStorage.setItem(KEY, JSON.stringify(state)); } catch (e) { /* private mode */ } };
    var isOpen = function () { return !box.hidden; };
    var error = function (msg) { errBox.textContent = msg || ''; errBox.classList.toggle('d-none', !msg); };
    var setCsrf = function (hash) {
      if (!hash) return;
      var m = document.querySelector('meta[name="csrf-hash"]');
      if (m) m.setAttribute('content', hash);
      document.querySelectorAll('input[name="' + meta('csrf-name') + '"]').forEach(function (i) { i.value = hash; });
    };
    var headers = function () {
      var h = { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json', 'X-Form-Token': meta('form-token') };
      h[meta('csrf-header')] = meta('csrf-hash');
      if (state.token) h['X-Chat-Token'] = state.token;
      return h;
    };
    var add = function (m) {
      if (m.id <= (state.lastId || 0)) return;
      state.lastId = m.id;
      var line = document.createElement('div');
      line.className = 'chat-line chat-line-' + (m.sender === 'visitor' ? 'out' : 'in');
      var text = document.createElement('div');
      text.className = 'chat-text';
      text.textContent = m.body; // text only, never HTML
      var time = document.createElement('div');
      time.className = 'chat-time';
      time.textContent = (m.name ? m.name + ' · ' : '') + m.time;
      line.appendChild(text); line.appendChild(time);
      log.appendChild(line);
      log.scrollTop = log.scrollHeight;
    };
    var showUnread = function (n) { badge.textContent = n > 9 ? '9+' : String(n); badge.classList.toggle('d-none', !n || isOpen()); };
    var reset = function () {
      state = {}; save();
      Array.prototype.slice.call(log.querySelectorAll('.chat-line')).slice(1).forEach(function (el) { el.remove(); });
      sendForm.classList.add('d-none'); startForm.classList.remove('d-none');
    };
    var active = function () { startForm.classList.add('d-none'); sendForm.classList.remove('d-none'); };

    var poll = function () {
      if (!state.token || document.hidden || busy) return;
      fetch(base + 'messages?after=' + (state.lastId || 0) + (isOpen() ? '&read=1' : ''), { headers: headers(), credentials: 'same-origin' })
        .then(function (r) { return r.json().catch(function () { return {}; }); })
        .then(function (d) {
          if (d.reset) { reset(); return; }
          if (!d.ok) return;
          d.messages.forEach(add); save();
          showUnread(d.unread);
        }).catch(function () {});
    };
    var schedule = function () {
      clearInterval(timer);
      if (state.token) timer = setInterval(poll, isOpen() ? 4000 : 30000);
    };
    var loadHistory = function () { state.lastId = 0; poll(); };

    var toggle = function () {
      var open = box.hidden;
      box.hidden = !open;
      launcher.setAttribute('aria-expanded', String(open));
      root.classList.toggle('is-open', open);
      if (open) {
        showUnread(0);
        poll();
        (state.token ? sendForm : startForm).querySelector('input:not([tabindex]), textarea').focus();
      } else {
        launcher.focus();
      }
      schedule();
    };
    root.querySelectorAll('[data-chat-toggle]').forEach(function (b) { b.addEventListener('click', toggle); });
    root.addEventListener('keydown', function (e) { if (e.key === 'Escape' && isOpen()) toggle(); });

    var post = function (url, fd, done) {
      busy = true;
      fetch(url, { method: 'POST', body: fd, headers: headers(), credentials: 'same-origin' })
        .then(function (r) { return r.json().catch(function () { return { ok: false }; }); })
        .then(function (d) { busy = false; setCsrf(d.csrf); done(d); })
        .catch(function () { busy = false; error('We could not reach the server. Please try again, or call or WhatsApp us.'); });
    };

    startForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var f = startForm.elements, name = f.name.value.trim(), mobile = mobileDigits(f.mobile.value), msg = f.message.value.trim();
      if (name.length < 2) { error('Please enter your name.'); f.name.focus(); return; }
      if (!MOBILE.test(mobile)) { error('Please enter a valid 10-digit Indian mobile number.'); f.mobile.focus(); return; }
      if (!msg) { error('Please write a message.'); f.message.focus(); return; }
      error('');
      var fd = new FormData(startForm);
      fd.set('mobile', mobile);
      fd.append('source_page', location.pathname);
      fd.append(meta('csrf-name'), meta('csrf-hash'));
      post(base + 'start', fd, function (d) {
        if (!d.ok) { error(d.fieldErrors ? Object.keys(d.fieldErrors).map(function (k) { return d.fieldErrors[k]; }).join(' ') : d.error); return; }
        state = { token: d.token, lastId: 0 }; save();
        d.messages.forEach(add); save();
        startForm.reset(); active();
        sendForm.elements.body.focus();
        push({ event: 'chat_start' });
        schedule();
      });
    });

    var body = sendForm.elements.body;
    body.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendForm.requestSubmit ? sendForm.requestSubmit() : sendForm.dispatchEvent(new Event('submit')); } });
    sendForm.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!body.value.trim() || busy) return;
      error('');
      var fd = new FormData(sendForm);
      fd.append(meta('csrf-name'), meta('csrf-hash'));
      post(base + 'send', fd, function (d) {
        if (d.reset) { reset(); error(d.error); return; }
        if (!d.ok) { error(d.error || 'Your message was not sent. Please try again.'); return; }
        add(d.message); save();
        body.value = '';
      });
    });

    document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });
    if (state.token) { active(); loadHistory(); schedule(); }
  })();
})();
